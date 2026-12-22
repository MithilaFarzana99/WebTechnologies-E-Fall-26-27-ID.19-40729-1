<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/stockModel.php');

// Ajax controller: returns the summary cards + stock estimate table
if(!canAccess('stock')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$stats = getStockingStats();
$estimates = getStockEstimates(0, 0);

$estimateTotal = 0;
$hasUnknownHarvest = false;

foreach($estimates as $row){
    $estimateTotal += $row['estimate'];
    if($row['unknown_harvests'] > 0){
        $hasUnknownHarvest = true;
    }
}

$netAdjustments = (int)$stats['net_adjustments'];
$netText = number_format($netAdjustments);
if($netAdjustments > 0){
    $netText = "+" . $netText;
}

// Summary cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Fingerlings Stocked</h3>";
echo "<div class='card-number'>" . number_format($stats['total_fingerlings']) . "</div>";
echo "<p>" . (int)$stats['total_stockings'] . " stocking records</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Total Purchase Cost</h3>";
echo "<div class='card-number'>Tk " . number_format($stats['total_cost'], 2) . "</div>";
echo "<p>all stocking records</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Adjustments</h3>";
echo "<div class='card-number'>" . $netText . "</div>";
echo "<p>net correction (fish)</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Estimated Current Stock</h3>";
echo "<div class='card-number'>" . number_format($estimateTotal) . "</div>";
echo "<p>estimate, not a physical count</p>";
echo "</div>";

echo "</div>";

// Estimate table
echo "<h3>Estimated Stock by Pond and Species</h3>";
echo "<div class='alert alert-info'>This is an <strong>estimate</strong>: fingerlings stocked + adjustments - harvested fish count. Harvest weight (kg) is never subtracted from the fish count.</div>";

if(count($estimates) == 0){
    echo "<div class='alert alert-info'>No stocking records yet.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Pond</th><th>Species</th><th>Stocked</th><th>Adjustments</th><th>Harvested (fish count)</th><th>Estimated Stock</th>";
echo "</tr>";

foreach($estimates as $row){
    $adjusted = (int)$row['adjusted'];
    $adjustedText = number_format($adjusted);
    if($adjusted > 0){
        $adjustedText = "+" . $adjustedText;
    }

    $pondText = e($row['pond_name']);
    if($row['pond_status'] == 'inactive'){
        $pondText .= " (inactive)";
    }

    $estimateText = number_format($row['estimate']);
    if($row['unknown_harvests'] > 0){
        $estimateText .= " *";
    }

    echo "<tr>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . e($row['species_name']) . "</td>";
    echo "<td>" . number_format($row['stocked']) . "</td>";
    echo "<td>" . $adjustedText . "</td>";
    echo "<td>" . number_format($row['harvested']) . "</td>";
    echo "<td><strong>" . $estimateText . "</strong></td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='5'><strong>Total (estimate)</strong></td>";
echo "<td><strong>" . number_format($estimateTotal) . "</strong></td>";
echo "</tr>";
echo "</table>";

if($hasUnknownHarvest){
    echo "<p>* A harvest was recorded without a fish count for this pond and species, so the real stock may be lower than this estimate.</p>";
}
?>