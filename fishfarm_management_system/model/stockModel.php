<?php
require_once(__DIR__ . '/db.php');

function fetchStockRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Numbers for the cards at the top of the page
function getStockingStats(){
    $con = getConnection();

    $stats = [
        'total_stockings' => 0,
        'total_fingerlings' => 0,
        'total_cost' => 0,
        'net_adjustments' => 0
    ];

    $sql = "SELECT COUNT(*) AS total_stockings,
            IFNULL(SUM(fingerling_count), 0) AS total_fingerlings,
            IFNULL(SUM(total_cost), 0) AS total_cost
            FROM stockings";
    $result = mysqli_query($con, $sql);
    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            $stats['total_stockings'] = $row['total_stockings'];
            $stats['total_fingerlings'] = $row['total_fingerlings'];
            $stats['total_cost'] = $row['total_cost'];
        }
    }

    $sql = "SELECT IFNULL(SUM(adjustment_count), 0) FROM stock_adjustments";
    $result = mysqli_query($con, $sql);
    if($result){
        $row = mysqli_fetch_row($result);
        if($row){
            $stats['net_adjustments'] = $row[0];
        }
    }

    return $stats;
}

// Estimated stock for each pond + species
// estimate = stocked + adjustments - harvested fish count (harvest kg is never used)
// pond_id / species_id = 0 means "all"
function getStockEstimates($pond_id, $species_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;
    $species_id = (int)$species_id;

    $where = "WHERE 1 = 1";
    if($pond_id > 0){
        $where .= " AND s.pond_id = {$pond_id}";
    }
    if($species_id > 0){
        $where .= " AND s.species_id = {$species_id}";
    }

    $sql = "SELECT s.pond_id, s.species_id, p.pond_name, p.status AS pond_status, sp.species_name,
            SUM(s.fingerling_count) AS stocked,
            (SELECT IFNULL(SUM(a.adjustment_count), 0) FROM stock_adjustments a
                WHERE a.pond_id = s.pond_id AND a.species_id = s.species_id) AS adjusted,
            (SELECT IFNULL(SUM(h.harvested_count), 0) FROM harvests h
                WHERE h.pond_id = s.pond_id AND h.species_id = s.species_id) AS harvested,
            (SELECT COUNT(*) FROM harvests h2
                WHERE h2.pond_id = s.pond_id AND h2.species_id = s.species_id AND h2.harvested_count IS NULL) AS unknown_harvests
            FROM stockings s
            JOIN ponds p ON s.pond_id = p.id
            JOIN species sp ON s.species_id = sp.id
            {$where}
            GROUP BY s.pond_id, s.species_id, p.pond_name, p.status, sp.species_name
            ORDER BY p.pond_name, sp.species_name";

    $rows = fetchStockRows($con, $sql);

    for($i = 0; $i < count($rows); $i++){
        $estimate = (int)$rows[$i]['stocked'] + (int)$rows[$i]['adjusted'] - (int)$rows[$i]['harvested'];
        if($estimate < 0){
            $estimate = 0;
        }
        $rows[$i]['estimate'] = $estimate;
    }

    return $rows;
}

// Stocking history with pond / species filters (0 = all)
function searchStockings($pond_id, $species_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;
    $species_id = (int)$species_id;

    $sql = "SELECT s.id, s.stocking_date, p.pond_name, sp.species_name, s.fingerling_count, s.unit_price, s.total_cost
            FROM stockings s
            JOIN ponds p ON s.pond_id = p.id
            JOIN species sp ON s.species_id = sp.id
            WHERE 1 = 1";

    if($pond_id > 0){
        $sql .= " AND s.pond_id = {$pond_id}";
    }
    if($species_id > 0){
        $sql .= " AND s.species_id = {$species_id}";
    }

    $sql .= " ORDER BY s.stocking_date DESC, s.id DESC";

    return fetchStockRows($con, $sql);
}

// Adds a stocking record. Returns the total cost (like "1500.00") or false
function addStocking($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $species_id = (int)$data['species_id'];
    $stocking_date = mysqli_real_escape_string($con, $data['stocking_date']);
    $count = (int)$data['fingerling_count'];
    $created_by = (int)$data['created_by'];

    // Total is always calculated here: count x unit price
    $unit_price = number_format((float)$data['unit_price'], 2, '.', '');
    $total_cost = number_format($count * (float)$unit_price, 2, '.', '');

    $sql = "INSERT INTO stockings (pond_id, species_id, stocking_date, fingerling_count, unit_price, total_cost, created_by)
            VALUES ({$pond_id}, {$species_id}, '{$stocking_date}', {$count}, {$unit_price}, {$total_cost}, {$created_by})";

    if(mysqli_query($con, $sql)){
        return $total_cost;
    }
    return false;
}

// Adds a stock correction (decrease is saved as a negative number)
function addStockAdjustment($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $species_id = (int)$data['species_id'];
    $count = (int)$data['adjustment_count'];
    $created_by = (int)$data['created_by'];

    if($data['adjustment_type'] == 'decrease'){
        $count = -$count;
    }

    $reason = mysqli_real_escape_string($con, $data['reason']);
    $adjustment_date = mysqli_real_escape_string($con, $data['adjustment_date']);

    $sql = "INSERT INTO stock_adjustments (pond_id, species_id, adjustment_count, reason, adjustment_date, created_by)
            VALUES ({$pond_id}, {$species_id}, {$count}, '{$reason}', '{$adjustment_date}', {$created_by})";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// Adjustment history (newest first)
function searchStockAdjustments(){
    $con = getConnection();

    $sql = "SELECT a.adjustment_date, p.pond_name, sp.species_name, a.adjustment_count, a.reason, u.full_name
            FROM stock_adjustments a
            JOIN ponds p ON a.pond_id = p.id
            JOIN species sp ON a.species_id = sp.id
            LEFT JOIN users u ON a.created_by = u.id
            ORDER BY a.adjustment_date DESC, a.id DESC";

    return fetchStockRows($con, $sql);
}
?>