<?php
require_once(__DIR__ . '/db.php');

 

function fetchLookupRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

 
function getActivePonds(){
    $con = getConnection();
    return fetchLookupRows($con, "SELECT id, pond_name FROM ponds WHERE status = 'active' ORDER BY pond_name");
}

 
function getAllPonds(){
    $con = getConnection();
    return fetchLookupRows($con, "SELECT id, pond_name, status FROM ponds ORDER BY pond_name");
}

 
function getAllSpecies(){
    $con = getConnection();
    return fetchLookupRows($con, "SELECT id, species_name FROM species ORDER BY id");
}

 
function getDbToday(){
    $con = getConnection();
    $result = mysqli_query($con, "SELECT CURDATE()");

    if($result){
        $row = mysqli_fetch_row($result);
        if($row){
            return $row[0];
        }
    }
    return date('Y-m-d');
}

function pondExists($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $result = mysqli_query($con, "SELECT id FROM ponds WHERE id = {$pond_id}");

    if($result && mysqli_num_rows($result) == 1){
        return true;
    }
    return false;
}

function isActivePond($pond_id){
    $con = getConnection();
    $pond_id = (int)$pond_id;

    $result = mysqli_query($con, "SELECT id FROM ponds WHERE id = {$pond_id} AND status = 'active'");

    if($result && mysqli_num_rows($result) == 1){
        return true;
    }
    return false;
}

function speciesExists($species_id){
    $con = getConnection();
    $species_id = (int)$species_id;

    $result = mysqli_query($con, "SELECT id FROM species WHERE id = {$species_id}");

    if($result && mysqli_num_rows($result) == 1){
        return true;
    }
    return false;
}
?>