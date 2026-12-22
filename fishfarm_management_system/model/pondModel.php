<?php
require_once(__DIR__ . '/db.php');

// Run a SELECT and return all rows as an array
function fetchPondRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

function getPondById($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT * FROM ponds WHERE id = {$pond_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Numbers for the chips above the pond table
function getPondStats(){
    $con = getConnection();

    $sql = "SELECT COUNT(*) AS total_ponds,
            IFNULL(SUM(status = 'active'), 0) AS active_ponds,
            IFNULL(SUM(status = 'inactive'), 0) AS inactive_ponds,
            IFNULL(SUM(CASE WHEN status = 'active' THEN capacity ELSE 0 END), 0) AS active_capacity
            FROM ponds";
    $result = mysqli_query($con, $sql);

    if($result){
        return mysqli_fetch_assoc($result);
    }
    return ['total_ponds' => 0, 'active_ponds' => 0, 'inactive_ponds' => 0, 'active_capacity' => 0];
}

// Search ponds by name + status filter
function searchPonds($keyword, $status){
    $con = getConnection();
    $keyword = mysqli_real_escape_string($con, $keyword);

    $sql = "SELECT id, pond_name, area, depth, capacity, water_condition, status FROM ponds WHERE 1 = 1";

    if($keyword != ""){
        $sql .= " AND pond_name LIKE '%{$keyword}%'";
    }

    if($status == 'active' || $status == 'inactive'){
        $sql .= " AND status = '{$status}'";
    }

    $sql .= " ORDER BY FIELD(status, 'active', 'inactive'), pond_name";

    return fetchPondRows($con, $sql);
}

// Is this pond name already used? (exclude_id = the pond being edited, 0 when adding)
function checkPondNameExists($pond_name, $exclude_id){
    $con = getConnection();
    $pond_name = mysqli_real_escape_string($con, $pond_name);
    $exclude_id = (int)$exclude_id;

    $sql = "SELECT id FROM ponds WHERE pond_name = '{$pond_name}' AND id != {$exclude_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) > 0){
        return true;
    }
    return false;
}

function addPond($data){
    $con = getConnection();

    $allowed_conditions = ['good', 'average', 'poor'];
    if(!in_array($data['water_condition'], $allowed_conditions)){
        return false;
    }

    $pond_name = mysqli_real_escape_string($con, $data['pond_name']);
    $area = number_format((float)$data['area'], 2, '.', '');
    $depth = number_format((float)$data['depth'], 2, '.', '');
    $capacity = (int)$data['capacity'];
    $water_condition = $data['water_condition'];

    $sql = "INSERT INTO ponds (pond_name, area, depth, capacity, water_condition, status)
            VALUES ('{$pond_name}', {$area}, {$depth}, {$capacity}, '{$water_condition}', 'active')";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

function updatePond($pond_id, $data){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $allowed_conditions = ['good', 'average', 'poor'];
    if(!in_array($data['water_condition'], $allowed_conditions)){
        return false;
    }

    $pond_name = mysqli_real_escape_string($con, $data['pond_name']);
    $area = number_format((float)$data['area'], 2, '.', '');
    $depth = number_format((float)$data['depth'], 2, '.', '');
    $capacity = (int)$data['capacity'];
    $water_condition = $data['water_condition'];

    $sql = "UPDATE ponds SET pond_name = '{$pond_name}', area = {$area}, depth = {$depth},
            capacity = {$capacity}, water_condition = '{$water_condition}'
            WHERE id = {$pond_id}";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// Deactivate / reactivate (ponds are never deleted)
function updatePondStatus($pond_id, $status){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    if($status != 'active' && $status != 'inactive'){
        return false;
    }

    $sql = "UPDATE ponds SET status = '{$status}' WHERE id = {$pond_id}";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// ---------- History of one pond (used by the Pond Details page) ----------

function getPondStockings($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT s.stocking_date, sp.species_name, s.fingerling_count, s.unit_price, s.total_cost
            FROM stockings s
            JOIN species sp ON s.species_id = sp.id
            WHERE s.pond_id = {$pond_id}
            ORDER BY s.stocking_date DESC, s.id DESC";

    return fetchPondRows($con, $sql);
}

function getPondFeedRecords($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT feed_date, feed_type, quantity_kg, price_per_kg, total_cost
            FROM feed_records
            WHERE pond_id = {$pond_id}
            ORDER BY feed_date DESC, id DESC";

    return fetchPondRows($con, $sql);
}

function getPondWaterTests($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT test_date, ph, temperature, dissolved_oxygen, next_test_date
            FROM water_tests
            WHERE pond_id = {$pond_id}
            ORDER BY test_date DESC, id DESC";

    return fetchPondRows($con, $sql);
}

function getPondHealthRecords($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT record_date, symptom, description
            FROM health_records
            WHERE pond_id = {$pond_id}
            ORDER BY record_date DESC, id DESC";

    return fetchPondRows($con, $sql);
}

function getPondTreatments($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $sql = "SELECT t.treatment_date, t.treatment, t.followup_date, h.symptom
            FROM treatments t
            JOIN health_records h ON t.health_record_id = h.id
            WHERE h.pond_id = {$pond_id}
            ORDER BY t.treatment_date DESC, t.id DESC";

    return fetchPondRows($con, $sql);
}
?>