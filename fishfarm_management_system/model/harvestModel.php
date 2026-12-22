<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchHarvestRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Shared WHERE part of the filters (dates are checked in the controller)
// pond 0 = all ponds, species 0 = all species, empty date = no limit
function buildHarvestWhere($con, $pond_id, $species_id, $from, $to){
    $pond_id = (int)$pond_id;
    $species_id = (int)$species_id;
    $where = "WHERE 1 = 1";

    if($pond_id > 0){
        $where .= " AND h.pond_id = {$pond_id}";
    }

    if($species_id > 0){
        $where .= " AND h.species_id = {$species_id}";
    }

    if($from != ""){
        $from = mysqli_real_escape_string($con, $from);
        $where .= " AND h.harvest_date >= '{$from}'";
    }

    if($to != ""){
        $to = mysqli_real_escape_string($con, $to);
        $where .= " AND h.harvest_date <= '{$to}'";
    }

    return $where;
}

// Harvest history
function searchHarvests($pond_id, $species_id, $from, $to, $limit){
    $con = getConnection();
    $where = buildHarvestWhere($con, $pond_id, $species_id, $from, $to);
    $limit = (int)$limit;

    $sql = "SELECT h.harvest_date, p.pond_name, sp.species_name, h.total_kg, h.rejected_kg, h.saleable_kg,
            h.price_per_kg, h.estimated_value, h.harvested_count, u.full_name
            FROM harvests h
            JOIN ponds p ON h.pond_id = p.id
            JOIN species sp ON h.species_id = sp.id
            LEFT JOIN users u ON h.created_by = u.id
            {$where}
            ORDER BY h.harvest_date DESC, h.id DESC
            LIMIT {$limit}";

    return fetchHarvestRows($con, $sql);
}

// Totals of ALL records that match the filters (not only the rows shown)
function getHarvestTotals($pond_id, $species_id, $from, $to){
    $con = getConnection();
    $where = buildHarvestWhere($con, $pond_id, $species_id, $from, $to);

    $sql = "SELECT COUNT(*) AS total_records,
            IFNULL(SUM(h.total_kg), 0) AS total_kg,
            IFNULL(SUM(h.rejected_kg), 0) AS rejected_kg,
            IFNULL(SUM(h.saleable_kg), 0) AS saleable_kg,
            IFNULL(SUM(h.estimated_value), 0) AS estimated_value
            FROM harvests h
            {$where}";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_records' => 0, 'total_kg' => 0, 'rejected_kg' => 0, 'saleable_kg' => 0, 'estimated_value' => 0];
}

// Summary of the matching harvests, species by species
function getHarvestSummaryBySpecies($pond_id, $species_id, $from, $to){
    $con = getConnection();
    $where = buildHarvestWhere($con, $pond_id, $species_id, $from, $to);

    $sql = "SELECT sp.species_name, COUNT(*) AS harvest_count,
            SUM(h.total_kg) AS total_kg, SUM(h.rejected_kg) AS rejected_kg,
            SUM(h.saleable_kg) AS saleable_kg, SUM(h.estimated_value) AS estimated_value
            FROM harvests h
            JOIN species sp ON h.species_id = sp.id
            {$where}
            GROUP BY sp.id, sp.species_name
            ORDER BY sp.species_name";

    return fetchHarvestRows($con, $sql);
}

// Summary of the matching harvests, pond by pond
function getHarvestSummaryByPond($pond_id, $species_id, $from, $to){
    $con = getConnection();
    $where = buildHarvestWhere($con, $pond_id, $species_id, $from, $to);

    $sql = "SELECT p.pond_name, COUNT(*) AS harvest_count,
            SUM(h.total_kg) AS total_kg, SUM(h.rejected_kg) AS rejected_kg,
            SUM(h.saleable_kg) AS saleable_kg, SUM(h.estimated_value) AS estimated_value
            FROM harvests h
            JOIN ponds p ON h.pond_id = p.id
            {$where}
            GROUP BY p.id, p.pond_name
            ORDER BY p.pond_name";

    return fetchHarvestRows($con, $sql);
}

// Adds a harvest record.
// saleable = total - rejected, estimated value = saleable x price (both calculated here, in hundredths)
// Returns ['saleable_kg' => '95.00', 'estimated_value' => '20900.00'] or false
function addHarvest($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $species_id = (int)$data['species_id'];
    $harvest_date = mysqli_real_escape_string($con, $data['harvest_date']);
    $created_by = (int)$data['created_by'];

    $total100 = toHundredths($data['total_kg']);
    $rejected100 = toHundredths($data['rejected_kg']);
    $price100 = toHundredths($data['price_per_kg']);

    $saleable100 = $total100 - $rejected100;
    if($saleable100 < 0){
        return false;
    }

    // hundredths x hundredths = ten-thousandths -> divide by 100 (rounded) to get hundredths
    $value100 = intdiv($saleable100 * $price100 + 50, 100);

    $total = number_format($total100 / 100, 2, '.', '');
    $rejected = number_format($rejected100 / 100, 2, '.', '');
    $saleable = number_format($saleable100 / 100, 2, '.', '');
    $price = number_format($price100 / 100, 2, '.', '');
    $value = number_format($value100 / 100, 2, '.', '');

    if($data['harvested_count'] == ""){
        $count = "NULL";
    } else {
        $count = (int)$data['harvested_count'];
    }

    $sql = "INSERT INTO harvests (pond_id, species_id, harvest_date, total_kg, rejected_kg, saleable_kg, price_per_kg, estimated_value, harvested_count, created_by)
            VALUES ({$pond_id}, {$species_id}, '{$harvest_date}', {$total}, {$rejected}, {$saleable}, {$price}, {$value}, {$count}, {$created_by})";

    if(mysqli_query($con, $sql)){
        return ['saleable_kg' => $saleable, 'estimated_value' => $value];
    }
    return false;
}
?>