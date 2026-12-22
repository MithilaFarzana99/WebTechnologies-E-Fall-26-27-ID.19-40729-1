<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/feedModel.php');

// Ajax controller: returns the daily summary (2 cards + pond table)
if(!canAccess('feed')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$date = isset($decoded['date']) ? trim($decoded['date']) : '';

// Empty or wrong date -> today
if($date == "" || !isValidDate($date)){
    $date = getDbToday();
}

$rows = getFeedSummaryByDate($date);

$totalKg = 0;
$totalCost = 0;
foreach($rows as $row){
    $totalKg += $row['total_kg'];
    $totalCost += $row['total_cost'];
}

echo "<h3>Daily Feed Summary - " . e($date) . "</h3>";

echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Total Feed</h3>";
echo "<div class='card-number'>" . number_format($totalKg, 2) . " kg</div>";
echo "<p>fed on this day</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Feed Cost</h3>";
echo "<div class='card-number'>Tk " . number_format($totalCost, 2) . "</div>";
echo "<p>cost of this day's feed</p>";
echo "</div>";

echo "</div>";

if(count($rows) == 0){
    echo "<div class='alert alert-info'>No feed recorded for this date.</div>";
    exit();
}

echo "<table>";
echo "<tr><th>Pond</th><th>Feed (kg)</th><th>Cost (Tk)</th></tr>";

foreach($rows as $row){
    echo "<tr>";
    echo "<td>" . e($row['pond_name']) . "</td>";
    echo "<td>" . number_format($row['total_kg'], 2) . "</td>";
    echo "<td>" . number_format($row['total_cost'], 2) . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totalKg, 2) . "</strong></td>";
echo "<td><strong>" . number_format($totalCost, 2) . "</strong></td>";
echo "</tr>";
echo "</table>";
?>