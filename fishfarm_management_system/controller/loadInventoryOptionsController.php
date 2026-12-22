<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/inventoryModel.php');

// Ajax controller: returns <option> tags
// mode = form (Purchase / Use forms, with unit and stock) or filter (movement history filter)
if(!canAccess('inventory')){
    echo "<option value=''>Unauthorized</option>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$mode = isset($decoded['mode']) ? trim($decoded['mode']) : 'form';

$items = getAllInventoryItems();

if($mode == 'filter'){
    echo "<option value='0'>All Items</option>";

    foreach($items as $item){
        echo "<option value='" . (int)$item['id'] . "'>" . e($item['item_name']) . " (" . e($item['unit']) . ")</option>";
    }
} else {
    echo "<option value=''>Select Item</option>";

    foreach($items as $item){
        $label = $item['item_name'] . " (" . $item['unit'] . ") - " . number_format($item['quantity'], 2) . " in stock";

        echo "<option value='" . (int)$item['id'] . "' data-unit='" . e($item['unit']) . "' data-quantity='" . number_format($item['quantity'], 2, '.', '') . "'>" . e($label) . "</option>";
    }
}
?>