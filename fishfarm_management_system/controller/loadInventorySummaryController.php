<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/inventoryModel.php');

// Ajax controller: returns the low stock banner + summary cards
if(!canAccess('inventory')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$stats = getInventoryStats();
$lowItems = getLowStockItems();

if((int)$stats['total_items'] == 0){
    echo "<div class='alert alert-info'>No inventory items registered yet.</div>";
} elseif(count($lowItems) > 0){
    $names = [];
    foreach($lowItems as $item){
        array_push($names, e($item['item_name']) . " (" . number_format($item['quantity'], 2) . " " . e($item['unit']) . " left, reorder level " . number_format($item['reorder_level'], 2) . ")");
    }
    echo "<div class='alert alert-warning'><strong>Low stock:</strong> " . implode("; ", $names) . "</div>";
} else {
    echo "<div class='alert alert-success'>All items are above their reorder levels.</div>";
}

// Summary cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Total Items</h3>";
echo "<div class='card-number'>" . (int)$stats['total_items'] . "</div>";
echo "<p>registered items</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Low Stock</h3>";
echo "<div class='card-number'>" . (int)$stats['low_items'] . "</div>";
echo "<p>at or below the reorder level</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Out of Stock</h3>";
echo "<div class='card-number'>" . (int)$stats['out_items'] . "</div>";
echo "<p>nothing left</p>";
echo "</div>";

echo "</div>";
?>