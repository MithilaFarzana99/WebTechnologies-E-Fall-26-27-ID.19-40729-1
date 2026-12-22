<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/harvestModel.php');

// Ajax controller: returns the KPI cards + species-wise and pond-wise summary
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

$totals = getHarvestTotals($pond_id, $species_id, $from, $to);

echo "<h3>Harvest Summary</h3>";

// KPI cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Harvest Records</h3>";
echo "<div class='card-number'>" . (int)$totals['total_records'] . "</div>";
echo "<p>matching the filters</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Total Harvest</h3>";
echo "<div class='card-number'>" . number_format($totals['total_kg'], 2) . " kg</div>";
echo "<p>gross weight</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Rejected / Dead</h3>";
echo "<div class='card-number'>" . number_format($totals['rejected_kg'], 2) . " kg</div>";
echo "<p>not saleable</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Saleable Weight</h3>";
echo "<div class='card-number'>" . number_format($totals['saleable_kg'], 2) . " kg</div>";
echo "<p>total - rejected / dead</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Estimated Value</h3>";
echo "<div class='card-number'>Tk " . number_format($totals['estimated_value'], 2) . "</div>";
echo "<p>estimate, not sales income</p>";
echo "</div>";

echo "</div>";

echo "<div class='alert alert-info'>Estimated value = saleable weight x expected price per kg. It is an <strong>estimate</strong> and is not counted as paid sales. Real income is recorded in Sales &amp; Customers.</div>";

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No harvest records found for the selected filters.</div>";
    exit();
}

// Species-wise summary
$bySpecies = getHarvestSummaryBySpecies($pond_id, $species_id, $from, $to);

echo "<h3>By Species</h3>";
echo "<table>";
echo "<tr><th>Species</th><th>Harvests</th><th>Total (kg)</th><th>Rejected / Dead (kg)</th><th>Saleable (kg)</th><th>Estimated Value (Tk)</th></tr>";

foreach($bySpecies as $row){
    echo "<tr>";
    echo "<td>" . e($row['species_name']) . "</td>";
    echo "<td>" . (int)$row['harvest_count'] . "</td>";
    echo "<td>" . number_format($row['total_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['rejected_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['saleable_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['estimated_value'], 2) . "</td>";
    echo "</tr>";
}

echo "</table>";

// Pond-wise summary
$byPond = getHarvestSummaryByPond($pond_id, $species_id, $from, $to);

echo "<h3>By Pond</h3>";
echo "<table>";
echo "<tr><th>Pond</th><th>Harvests</th><th>Total (kg)</th><th>Rejected / Dead (kg)</th><th>Saleable (kg)</th><th>Estimated Value (Tk)</th></tr>";

foreach($byPond as $row){
    echo "<tr>";
    echo "<td>" . e($row['pond_name']) . "</td>";
    echo "<td>" . (int)$row['harvest_count'] . "</td>";
    echo "<td>" . number_format($row['total_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['rejected_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['saleable_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['estimated_value'], 2) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>