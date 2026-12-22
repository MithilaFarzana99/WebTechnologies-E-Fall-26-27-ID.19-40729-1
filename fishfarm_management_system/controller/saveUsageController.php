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
$purpose = isset($decoded['purpose']) ? trim($decoded['purpose']) : '';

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
    $errors['movement_date'] = "Please enter a valid usage date!";
} elseif($movement_date > getDbToday()){
    $errors['movement_date'] = "Usage date cannot be in the future!";
}

if(!isPositiveNumber($quantity)){
    $errors['quantity'] = "Quantity must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($quantity)){
    $errors['quantity'] = "Quantity can have at most 2 decimal places!";
} elseif((float)$quantity > 1000000){
    $errors['quantity'] = "Quantity is too large (maximum 1,000,000)!";
}

if($purpose == ""){
    $errors['purpose'] = "Purpose is required!";
} elseif(strlen($purpose) > 255){
    $errors['purpose'] = "Purpose must be 255 characters or less!";
}

// The quantity cannot be more than the stock that is left
if($item && !isset($errors['quantity'])){
    if(toHundredths($quantity) > toHundredths($item['quantity'])){
        $errors['quantity'] = "Not enough stock! Only " . number_format($item['quantity'], 2) . " " . $item['unit'] . " of " . $item['item_name'] . " is left.";
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$usageData = [
    'item_id' => $item_id,
    'movement_date' => $movement_date,
    'quantity' => $quantity,
    'purpose' => $purpose,
    'created_by' => $_SESSION['user_id']
];

$result = addInventoryUsage($usageData);

if($result['success']){
    // Show the stock that is left, and warn when it is low
    $item = getInventoryItem($item_id);
    $message = "Stock usage recorded! Remaining " . $item['item_name'] . ": " . number_format($item['quantity'], 2) . " " . $item['unit'] . ".";

    if((float)$item['quantity'] <= (float)$item['reorder_level']){
        $message .= " Warning: this item is now at or below its reorder level (" . number_format($item['reorder_level'], 2) . " " . $item['unit'] . ").";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} elseif($result['error'] == 'no_stock'){
    // Someone else used the stock a moment ago
    $item = getInventoryItem($item_id);
    $left = $item ? number_format($item['quantity'], 2) . " " . $item['unit'] : "0.00";
    $errors['quantity'] = "Not enough stock! Only " . $left . " is left.";
    echo json_encode(['success' => false, 'errors' => $errors]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save stock usage!']);
}
?>