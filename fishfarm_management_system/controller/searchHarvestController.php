<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/harvestModel.php');

// Ajax controller: returns the harvest history table
if(!canAccess('harvest')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;
$from = isset($decoded['from']) ? trim($decoded['from']) : '';
$to = isset($decoded['to']) ? trim($decoded['to']) : '';

// Date filters must be real dates and the end date cannot be before the start date
if(($from != "" && !isValidDate($from)) || ($to != "" && !isValidDate($to))){
    echo "<div class='alert alert-error'>Please enter valid dates!</div>";
    exit();
}

if($from != "" && $to != "" && $to < $from){
    echo "<div class='alert alert-error'>End date must not be before the start date!</div>";
    exit();
}

$limit = 500;
$harvests = searchHarvests($pond_id, $species_id, $from, $to, $limit);
$totals = getHarvestTotals($pond_id, $species_id, $from, $to);

echo "<h3>Harvest History</h3>";

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No harvest records found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>Species</th><th>Total (kg)</th><th>Rejected / Dead (kg)</th><th>Saleable (kg)</th><th>Price/kg (Tk)</th><th>Estimated Value (Tk)</th><th>Fish Count</th><th>Recorded By</th>";
echo "</tr>";

foreach($harvests as $harvest){
    $countText = ($harvest['harvested_count'] === null) ? "-" : number_format($harvest['harvested_count']);

    echo "<tr>";
    echo "<td>" . e($harvest['harvest_date']) . "</td>";
    echo "<td>" . e($harvest['pond_name']) . "</td>";
    echo "<td>" . e($harvest['species_name']) . "</td>";
    echo "<td>" . number_format($harvest['total_kg'], 2) . "</td>";
    echo "<td>" . number_format($harvest['rejected_kg'], 2) . "</td>";
    echo "<td>" . number_format($harvest['saleable_kg'], 2) . "</td>";
    echo "<td>" . number_format($harvest['price_per_kg'], 2) . "</td>";
    echo "<td>" . number_format($harvest['estimated_value'], 2) . "</td>";
    echo "<td>" . $countText . "</td>";
    echo "<td>" . e($harvest['full_name'] ? $harvest['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totals['total_kg'], 2) . "</strong></td>";
echo "<td><strong>" . number_format($totals['rejected_kg'], 2) . "</strong></td>";
echo "<td><strong>" . number_format($totals['saleable_kg'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td><strong>" . number_format($totals['estimated_value'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";

if((int)$totals['total_records'] > $limit){
    echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " records. Totals include all matching records. Use the filters to narrow the list.</p>";
}
?>