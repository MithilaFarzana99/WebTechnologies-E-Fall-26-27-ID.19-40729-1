<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/stockModel.php');

// Ajax controller: returns the stock adjustment history table
if(!canAccess('stock')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$adjustments = searchStockAdjustments();

if(count($adjustments) == 0){
    echo "<div class='alert alert-info'>No stock adjustments yet.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>Species</th><th>Change</th><th>Reason</th><th>Recorded By</th>";
echo "</tr>";

foreach($adjustments as $adjustment){
    $change = (int)$adjustment['adjustment_count'];

    if($change > 0){
        $changeText = "<span class='status status-approved'>+" . number_format($change) . "</span>";
    } else {
        $changeText = "<span class='status status-rejected'>" . number_format($change) . "</span>";
    }

    echo "<tr>";
    echo "<td>" . e($adjustment['adjustment_date']) . "</td>";
    echo "<td>" . e($adjustment['pond_name']) . "</td>";
    echo "<td>" . e($adjustment['species_name']) . "</td>";
    echo "<td>" . $changeText . "</td>";
    echo "<td>" . e($adjustment['reason']) . "</td>";
    echo "<td>" . e($adjustment['full_name'] ? $adjustment['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "</table>";
?>