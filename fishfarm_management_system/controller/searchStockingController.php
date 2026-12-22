<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/stockModel.php');

// Ajax controller: returns the stocking history table
if(!canAccess('stock')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;

$stockings = searchStockings($pond_id, $species_id);

if(count($stockings) == 0){
    echo "<div class='alert alert-info'>No stocking records found.</div>";
    exit();
}

$totalCount = 0;
$totalCost = 0;

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>Species</th><th>Fingerlings</th><th>Unit Price (Tk)</th><th>Total Cost (Tk)</th>";
echo "</tr>";

foreach($stockings as $stocking){
    $totalCount += $stocking['fingerling_count'];
    $totalCost += $stocking['total_cost'];

    echo "<tr>";
    echo "<td>" . e($stocking['stocking_date']) . "</td>";
    echo "<td>" . e($stocking['pond_name']) . "</td>";
    echo "<td>" . e($stocking['species_name']) . "</td>";
    echo "<td>" . number_format($stocking['fingerling_count']) . "</td>";
    echo "<td>" . number_format($stocking['unit_price'], 2) . "</td>";
    echo "<td>" . number_format($stocking['total_cost'], 2) . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totalCount) . "</strong></td>";
echo "<td></td>";
echo "<td><strong>" . number_format($totalCost, 2) . "</strong></td>";
echo "</tr>";
echo "</table>";
?>