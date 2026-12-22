<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/inventoryModel.php');

header('Content-Type: application/json');

if(!canManage('inventory')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$item_id = isset($decoded['item_id']) ? (int)$decoded['item_id'] : 0;
$movement_date = isset($decoded['movement_date']) ? trim($decoded['movement_date']) : '';
$quantity = isset($decoded['quantity']) ? trim($decoded['quantity']) : '';
$unit_cost = isset($decoded['unit_cost']) ? trim($decoded['unit_cost']) : '';

// Validation (error message for each field)
$errors = [];

$item = false;
if($item_id <= 0){
    $errors['item_id'] = "Please select an item!";
} else {
    $item = getInventoryItem($item_id);
    if(!$item){
        $errors['item_id'] = "Item not found!";
    }
}

if($movement_date == "" || !isValidDate($movement_date)){
    $errors['movement_date'] = "Please enter a valid purchase date!";
} elseif($movement_date > getDbToday()){
    $errors['movement_date'] = "Purchase date cannot be in the future!";
}

if(!isPositiveNumber($quantity)){
    $errors['quantity'] = "Quantity must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($quantity)){
    $errors['quantity'] = "Quantity can have at most 2 decimal places!";
} elseif((float)$quantity > 1000000){
    $errors['quantity'] = "Quantity is too large (maximum 1,000,000)!";
}

if($unit_cost == ""){
    $errors['unit_cost'] = "Unit cost is required (enter 0 if none)!";
} elseif(!isNonNegativeNumber($unit_cost)){
    $errors['unit_cost'] = "Unit cost must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($unit_cost)){
    $errors['unit_cost'] = "Unit cost can have at most 2 decimal places!";
} elseif((float)$unit_cost > 100000){
    $errors['unit_cost'] = "Unit cost is too large!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$purchaseData = [
    'item_id' => $item_id,
    'movement_date' => $movement_date,
    'quantity' => $quantity,
    'unit_cost' => $unit_cost,
    'created_by' => $_SESSION['user_id']
];

$result = addInventoryPurchase($purchaseData);

if($result['success']){
    // Show the new balance
    $item = getInventoryItem($item_id);
    $message = "Purchase recorded! Added " . number_format((float)$quantity, 2) . " " . $item['unit'] . " to " . $item['item_name'] . ". New balance: " . number_format($item['quantity'], 2) . " " . $item['unit'] . ".";
    echo json_encode(['success' => true, 'message' => $message]);
} elseif($result['error'] == 'too_large'){
    $errors['quantity'] = "The stock would become too large!";
    echo json_encode(['success' => false, 'errors' => $errors]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save purchase!']);
}
?>