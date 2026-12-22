<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/inventoryModel.php');

// Ajax controller: returns the movement history table
if(!canAccess('inventory')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$item_id = isset($decoded['item_id']) ? (int)$decoded['item_id'] : 0;
$type = isset($decoded['type']) ? trim($decoded['type']) : '';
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
$movements = searchInventoryMovements($item_id, $type, $from, $to, $limit);
$totals = getMovementTotals($item_id, $type, $from, $to);

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No stock movements found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Item</th><th>Type</th><th>Quantity</th><th>Unit Cost (Tk)</th><th>Total Cost (Tk)</th><th>Purpose / Note</th><th>Recorded By</th>";
echo "</tr>";

foreach($movements as $movement){
    if($movement['movement_type'] == 'in'){
        $typeText = "<span class='status status-approved'>Received</span>";
        $quantityText = "+" . number_format($movement['quantity'], 2) . " " . e($movement['unit']);
        $unitCostText = number_format($movement['unit_cost'], 2);
        $totalCostText = number_format($movement['total_cost'], 2);
    } else {
        $typeText = "<span class='status status-rejected'>Used</span>";
        $quantityText = "-" . number_format($movement['quantity'], 2) . " " . e($movement['unit']);
        $unitCostText = "-";
        $totalCostText = "-";
    }

    echo "<tr>";
    echo "<td>" . e($movement['movement_date']) . "</td>";
    echo "<td>" . e($movement['item_name']) . "</td>";
    echo "<td>" . $typeText . "</td>";
    echo "<td>" . $quantityText . "</td>";
    echo "<td>" . $unitCostText . "</td>";
    echo "<td>" . $totalCostText . "</td>";
    echo "<td>" . e($movement['purpose'] ? $movement['purpose'] : '-') . "</td>";
    echo "<td>" . e($movement['full_name'] ? $movement['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "</table>";

// Totals are only meaningful for one item (all rows have the same unit)
if($item_id > 0){
    $unit = e($movements[0]['unit']);

    echo "<p><strong>Total received:</strong> " . number_format($totals['total_in'], 2) . " " . $unit;
    echo " | <strong>Total used:</strong> " . number_format($totals['total_out'], 2) . " " . $unit;
    echo " (matching the filters)</p>";
}

if((int)$totals['total_records'] > $limit){
    echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " movements. Use the filters to narrow the list.</p>";
}
?>