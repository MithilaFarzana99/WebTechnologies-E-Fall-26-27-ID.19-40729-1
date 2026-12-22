<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchInventoryRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Allowed categories and units (dropdown lists + server check)
function getInventoryCategories(){
    return ['feed', 'medicine', 'supplies'];
}

function getInventoryUnits(){
    return ['kg', 'g', 'litre', 'ml', 'pcs', 'bag', 'packet', 'bottle'];
}

// out = nothing left, low = at or below the reorder level, ok = enough stock
function getItemStockStatus($quantity, $reorder_level){
    if((float)$quantity <= 0){
        return 'out';
    }
    if((float)$quantity <= (float)$reorder_level){
        return 'low';
    }
    return 'ok';
}

function getInventoryItem($item_id){
    $con = getConnection();
    $item_id = (int)$item_id;

    $sql = "SELECT id, item_name, category, unit, quantity, reorder_level FROM inventory_items WHERE id = {$item_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// All items (used for the dropdown lists)
function getAllInventoryItems(){
    $con = getConnection();

    $sql = "SELECT id, item_name, category, unit, quantity, reorder_level FROM inventory_items
            ORDER BY FIELD(category, 'feed', 'medicine', 'supplies'), item_name";

    return fetchInventoryRows($con, $sql);
}

// Numbers for the cards at the top of the page
// low_items = quantity at or below the reorder level (out of stock items are included)
function getInventoryStats(){
    $con = getConnection();

    $sql = "SELECT COUNT(*) AS total_items,
            IFNULL(SUM(quantity <= reorder_level), 0) AS low_items,
            IFNULL(SUM(quantity <= 0), 0) AS out_items
            FROM inventory_items";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_items' => 0, 'low_items' => 0, 'out_items' => 0];
}

// Items at or below their reorder level (lowest stock first)
function getLowStockItems(){
    $con = getConnection();

    $sql = "SELECT id, item_name, unit, quantity, reorder_level FROM inventory_items
            WHERE quantity <= reorder_level
            ORDER BY quantity, item_name";

    return fetchInventoryRows($con, $sql);
}

// Search items by name + category + stock level (low / ok)
function searchInventoryItems($keyword, $category, $status){
    $con = getConnection();
    $keyword = mysqli_real_escape_string($con, $keyword);

    $sql = "SELECT id, item_name, category, unit, quantity, reorder_level FROM inventory_items WHERE 1 = 1";

    if($keyword != ""){
        $sql .= " AND item_name LIKE '%{$keyword}%'";
    }

    if(in_array($category, getInventoryCategories())){
        $sql .= " AND category = '{$category}'";
    }

    if($status == 'low'){
        $sql .= " AND quantity <= reorder_level";
    } elseif($status == 'ok'){
        $sql .= " AND quantity > reorder_level";
    }

    $sql .= " ORDER BY FIELD(category, 'feed', 'medicine', 'supplies'), item_name";

    return fetchInventoryRows($con, $sql);
}

function checkInventoryNameExists($item_name){
    $con = getConnection();
    $item_name = mysqli_real_escape_string($con, $item_name);

    $result = mysqli_query($con, "SELECT id FROM inventory_items WHERE item_name = '{$item_name}'");

    if($result && mysqli_num_rows($result) > 0){
        return true;
    }
    return false;
}

// Registers a new item. The opening stock is also written to the movement history
function addInventoryItem($data){
    $con = getConnection();

    if(!in_array($data['category'], getInventoryCategories()) || !in_array($data['unit'], getInventoryUnits())){
        return false;
    }

    $item_name = mysqli_real_escape_string($con, $data['item_name']);
    $category = $data['category'];
    $unit = $data['unit'];
    $created_by = (int)$data['created_by'];

    $opening100 = toHundredths($data['opening_quantity']);
    $quantity = number_format($opening100 / 100, 2, '.', '');
    $reorder_level = number_format(toHundredths($data['reorder_level']) / 100, 2, '.', '');

    mysqli_begin_transaction($con);

    $sql = "INSERT INTO inventory_items (item_name, category, unit, quantity, reorder_level)
            VALUES ('{$item_name}', '{$category}', '{$unit}', {$quantity}, {$reorder_level})";

    if(!mysqli_query($con, $sql)){
        mysqli_rollback($con);
        return false;
    }

    $item_id = mysqli_insert_id($con);

    if($opening100 > 0){
        $sql = "INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by)
                VALUES ({$item_id}, 'in', {$quantity}, 0, CURDATE(), 'Opening stock', {$created_by})";

        if(!mysqli_query($con, $sql)){
            mysqli_rollback($con);
            return false;
        }
    }

    mysqli_commit($con);
    return true;
}

// Purchase: adds to the stock and writes an "in" movement (one transaction)
// Returns ['success' => true] or ['success' => false, 'error' => 'too_large' / 'failed']
function addInventoryPurchase($data){
    $con = getConnection();

    $item_id = (int)$data['item_id'];
    $created_by = (int)$data['created_by'];
    $movement_date = mysqli_real_escape_string($con, $data['movement_date']);

    $quantity = number_format(toHundredths($data['quantity']) / 100, 2, '.', '');
    $unit_cost = number_format(toHundredths($data['unit_cost']) / 100, 2, '.', '');

    mysqli_begin_transaction($con);

    // 1. Add to the stock (the balance can never go above the column limit)
    $sql = "UPDATE inventory_items SET quantity = quantity + {$quantity}
            WHERE id = {$item_id} AND quantity + {$quantity} <= 99999999";
    $result = mysqli_query($con, $sql);

    if(!$result || mysqli_affected_rows($con) != 1){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'too_large'];
    }

    // 2. Write the stock movement
    $sql = "INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by)
            VALUES ({$item_id}, 'in', {$quantity}, {$unit_cost}, '{$movement_date}', 'Purchase', {$created_by})";

    if(!mysqli_query($con, $sql)){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'failed'];
    }

    mysqli_commit($con);
    return ['success' => true];
}

// Usage: takes from the stock and writes an "out" movement (one transaction)
// Returns ['success' => true] or ['success' => false, 'error' => 'no_stock' / 'failed']
function addInventoryUsage($data){
    $con = getConnection();

    $item_id = (int)$data['item_id'];
    $created_by = (int)$data['created_by'];
    $movement_date = mysqli_real_escape_string($con, $data['movement_date']);
    $purpose = mysqli_real_escape_string($con, $data['purpose']);

    $quantity = number_format(toHundredths($data['quantity']) / 100, 2, '.', '');

    mysqli_begin_transaction($con);

    // 1. Take from the stock (only when enough is left, so it can never go below zero)
    $sql = "UPDATE inventory_items SET quantity = quantity - {$quantity}
            WHERE id = {$item_id} AND quantity >= {$quantity}";
    $result = mysqli_query($con, $sql);

    if(!$result || mysqli_affected_rows($con) != 1){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'no_stock'];
    }

    // 2. Write the stock movement
    $sql = "INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by)
            VALUES ({$item_id}, 'out', {$quantity}, 0, '{$movement_date}', '{$purpose}', {$created_by})";

    if(!mysqli_query($con, $sql)){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'failed'];
    }

    mysqli_commit($con);
    return ['success' => true];
}

// ---------- Movement history ----------

// Shared WHERE part of the filters (dates are checked in the controller)
// item 0 = all items, type '' = received and used, empty date = no limit
function buildMovementWhere($con, $item_id, $type, $from, $to){
    $item_id = (int)$item_id;
    $where = "WHERE 1 = 1";

    if($item_id > 0){
        $where .= " AND m.item_id = {$item_id}";
    }

    if($type == 'in' || $type == 'out'){
        $where .= " AND m.movement_type = '{$type}'";
    }

    if($from != ""){
        $from = mysqli_real_escape_string($con, $from);
        $where .= " AND m.movement_date >= '{$from}'";
    }

    if($to != ""){
        $to = mysqli_real_escape_string($con, $to);
        $where .= " AND m.movement_date <= '{$to}'";
    }

    return $where;
}

function searchInventoryMovements($item_id, $type, $from, $to, $limit){
    $con = getConnection();
    $where = buildMovementWhere($con, $item_id, $type, $from, $to);
    $limit = (int)$limit;

    $sql = "SELECT m.movement_date, i.item_name, i.unit, m.movement_type, m.quantity, m.unit_cost,
            (m.quantity * m.unit_cost) AS total_cost, m.purpose, u.full_name
            FROM inventory_movements m
            JOIN inventory_items i ON m.item_id = i.id
            LEFT JOIN users u ON m.created_by = u.id
            {$where}
            ORDER BY m.movement_date DESC, m.id DESC
            LIMIT {$limit}";

    return fetchInventoryRows($con, $sql);
}

// Totals of ALL movements that match the filters (not only the rows shown)
function getMovementTotals($item_id, $type, $from, $to){
    $con = getConnection();
    $where = buildMovementWhere($con, $item_id, $type, $from, $to);

    $sql = "SELECT COUNT(*) AS total_records,
            IFNULL(SUM(CASE WHEN m.movement_type = 'in' THEN m.quantity ELSE 0 END), 0) AS total_in,
            IFNULL(SUM(CASE WHEN m.movement_type = 'out' THEN m.quantity ELSE 0 END), 0) AS total_out
            FROM inventory_movements m
            {$where}";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_records' => 0, 'total_in' => 0, 'total_out' => 0];
}
?>