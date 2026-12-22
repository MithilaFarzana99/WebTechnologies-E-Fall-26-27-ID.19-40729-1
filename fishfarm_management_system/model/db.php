<?php
// Database connection configuration

$host = "127.0.0.1";
$dbuser = "root";
$dbpass = "";
$dbname = "fish_farm_db";

// PHP 8.1+ throws exceptions for database errors by default.
// This line makes mysqli return false instead (the style used in all models).
mysqli_report(MYSQLI_REPORT_OFF);

function getConnection(){
    global $host, $dbname, $dbpass, $dbuser;
    $con = mysqli_connect($host, $dbuser, $dbpass, $dbname);
    if(!$con){
        die("Connection failed: " . mysqli_connect_error());
    }
    mysqli_set_charset($con, "utf8mb4");
    return $con;
}
?>