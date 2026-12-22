<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/inventoryModel.php');

// Ajax controller: returns the stock item table
if(!canAccess('inventory')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$keyword = isset($decoded['keyword']) ? trim($decoded['keyword']) : '';
$category = isset($decoded['category']) ? trim($decoded['category']) : '';
$status = isset($decoded['status']) ? trim($decoded['status']) : '';

$items = searchInventoryItems($keyword, $category, $status);

if(count($items) == 0){
    echo "<div class='alert alert-info'>No items found.</div>";
    exit();
}

$canMove = canManage('inventory');

echo "<table>";
echo "<tr>";
echo "<th>Item</th><th>Category</th><th>Unit</th><th>Quantity</th><th>Reorder Level</th><th>Status</th>";
if($canMove){
    echo "<th>Actions</th>";
}
echo "</tr>";

foreach($items as $item){
    $id = (int)$item['id'];
    $state = getItemStockStatus($item['quantity'], $item['reorder_level']);

    if($state == 'out'){
        $statusText = "<span class='status status-blocked'>Out of stock</span>";
    } elseif($state == 'low'){
        $statusText = "<span class='status condition-average'>Low stock</span>";
    } else {
        $statusText = "<span class='status status-approved'>OK</span>";
    }

    echo "<tr>";
    echo "<td>" . e($item['item_name']) . "</td>";
    echo "<td>" . e(ucfirst($item['category'])) . "</td>";
    echo "<td>" . e($item['unit']) . "</td>";
    echo "<td>" . number_format($item['quantity'], 2) . "</td>";
    echo "<td>" . number_format($item['reorder_level'], 2) . "</td>";
    echo "<td>" . $statusText . "</td>";

    if($canMove){
        echo "<td>";
        echo "<button class='btn btn-primary btn-small' onclick='openAddPurchase({$id})'>Purchase</button>";
        echo "<button class='btn btn-secondary btn-small' onclick='openUseStock({$id})'>Use</button>";
        echo "</td>";
    }

    echo "</tr>";
}

echo "</table>";
?>