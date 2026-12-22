<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchFeedRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Feed items from the inventory (category feed, unit kg)
function getFeedInventoryItems(){
    $con = getConnection();

    $sql = "SELECT id, item_name, quantity FROM inventory_items
            WHERE category = 'feed' AND LOWER(unit) = 'kg'
            ORDER BY item_name";

    return fetchFeedRows($con, $sql);
}

function getFeedInventoryItem($item_id){
    $con = getConnection();
    $item_id = (int)$item_id;

    $sql = "SELECT id, item_name, quantity FROM inventory_items
            WHERE id = {$item_id} AND category = 'feed' AND LOWER(unit) = 'kg'";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Feed of one day, pond by pond
function getFeedSummaryByDate($date){
    $con = getConnection();
    $date = mysqli_real_escape_string($con, $date);

    $sql = "SELECT p.pond_name, SUM(f.quantity_kg) AS total_kg, SUM(f.total_cost) AS total_cost
            FROM feed_records f
            JOIN ponds p ON f.pond_id = p.id
            WHERE f.feed_date = '{$date}'
            GROUP BY p.id, p.pond_name
            ORDER BY p.pond_name";

    return fetchFeedRows($con, $sql);
}

// Shared WHERE part of the history filters (dates are checked in the controller)
function buildFeedWhere($con, $pond_id, $from, $to){
    $pond_id = (int)$pond_id;
    $where = "WHERE 1 = 1";

    if($pond_id > 0){
        $where .= " AND f.pond_id = {$pond_id}";
    }

    if($from != ""){
        $from = mysqli_real_escape_string($con, $from);
        $where .= " AND f.feed_date >= '{$from}'";
    }

    if($to != ""){
        $to = mysqli_real_escape_string($con, $to);
        $where .= " AND f.feed_date <= '{$to}'";
    }

    return $where;
}

// Feed history (pond 0 = all ponds, empty date = no limit)
function searchFeedRecords($pond_id, $from, $to, $limit){
    $con = getConnection();
    $where = buildFeedWhere($con, $pond_id, $from, $to);
    $limit = (int)$limit;

    $sql = "SELECT f.feed_date, p.pond_name, f.feed_type, f.quantity_kg, f.price_per_kg, f.total_cost, u.full_name
            FROM feed_records f
            JOIN ponds p ON f.pond_id = p.id
            LEFT JOIN users u ON f.created_by = u.id
            {$where}
            ORDER BY f.feed_date DESC, f.id DESC
            LIMIT {$limit}";

    return fetchFeedRows($con, $sql);
}

// Totals of ALL records that match the filters (not only the rows shown)
function getFeedTotals($pond_id, $from, $to){
    $con = getConnection();
    $where = buildFeedWhere($con, $pond_id, $from, $to);

    $sql = "SELECT COUNT(*) AS total_records, IFNULL(SUM(f.quantity_kg), 0) AS total_kg, IFNULL(SUM(f.total_cost), 0) AS total_cost
            FROM feed_records f
            {$where}";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_records' => 0, 'total_kg' => 0, 'total_cost' => 0];
}

// Adds a feed record and takes the feed out of the inventory (one transaction)
// Returns ['success' => true, 'total_cost' => '112.50'] or ['success' => false, 'error' => 'no_stock' / 'no_item' / 'failed']
function addFeedRecord($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $item_id = (int)$data['item_id'];
    $created_by = (int)$data['created_by'];
    $feed_date = mysqli_real_escape_string($con, $data['feed_date']);

    $item = getFeedInventoryItem($item_id);
    if(!$item){
        return ['success' => false, 'error' => 'no_item'];
    }
    $feed_type = mysqli_real_escape_string($con, $item['item_name']);

    // Quantity, price and cost in hundredths (cost = kg x price, rounded to 2 decimals)
    $quantity100 = toHundredths($data['quantity_kg']);
    $price100 = toHundredths($data['price_per_kg']);
    $cost100 = intdiv($quantity100 * $price100 + 50, 100);

    $quantity = number_format($quantity100 / 100, 2, '.', '');
    $price = number_format($price100 / 100, 2, '.', '');
    $total_cost = number_format($cost100 / 100, 2, '.', '');

    mysqli_begin_transaction($con);

    // 1. Take the feed out of the inventory (only when enough stock is left)
    $sql = "UPDATE inventory_items SET quantity = quantity - {$quantity}
            WHERE id = {$item_id} AND quantity >= {$quantity}";
    $result = mysqli_query($con, $sql);

    if(!$result || mysqli_affected_rows($con) != 1){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'no_stock'];
    }

    // 2. Save the feed record
    $sql = "INSERT INTO feed_records (pond_id, feed_date, feed_type, quantity_kg, price_per_kg, total_cost, created_by)
            VALUES ({$pond_id}, '{$feed_date}', '{$feed_type}', {$quantity}, {$price}, {$total_cost}, {$created_by})";

    if(!mysqli_query($con, $sql)){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'failed'];
    }

    // 3. Write the stock movement (shown in the inventory history)
    $sql = "INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by)
            SELECT {$item_id}, 'out', {$quantity}, {$price}, '{$feed_date}', CONCAT('Feeding - ', pond_name), {$created_by}
            FROM ponds WHERE id = {$pond_id}";

    if(!mysqli_query($con, $sql)){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'failed'];
    }

    mysqli_commit($con);
    return ['success' => true, 'total_cost' => $total_cost];
}
?>