<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/inventoryModel.php');

header('Content-Type: application/json');

if(!canManage('inventoryItem')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$item_name = isset($decoded['item_name']) ? trim($decoded['item_name']) : '';
$category = isset($decoded['category']) ? trim($decoded['category']) : '';
$unit = isset($decoded['unit']) ? trim($decoded['unit']) : '';
$opening_quantity = isset($decoded['opening_quantity']) ? trim($decoded['opening_quantity']) : '';
$reorder_level = isset($decoded['reorder_level']) ? trim($decoded['reorder_level']) : '';

// Validation (error message for each field)
$errors = [];

if($item_name == ""){
    $errors['item_name'] = "Item name is required!";
} elseif(strlen($item_name) > 150){
    $errors['item_name'] = "Item name must be 150 characters or less!";
} elseif(checkInventoryNameExists($item_name)){
    $errors['item_name'] = "An item with this name already exists!";
}

if(!in_array($category, getInventoryCategories())){
    $errors['category'] = "Please select a category!";
}

if(!in_array($unit, getInventoryUnits())){
    $errors['unit'] = "Please select a unit!";
}

if($opening_quantity == ""){
    $errors['opening_quantity'] = "Opening quantity is required (enter 0 if none)!";
} elseif(!isNonNegativeNumber($opening_quantity)){
    $errors['opening_quantity'] = "Opening quantity must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($opening_quantity)){
    $errors['opening_quantity'] = "Opening quantity can have at most 2 decimal places!";
} elseif((float)$opening_quantity > 1000000){
    $errors['opening_quantity'] = "Opening quantity is too large (maximum 1,000,000)!";
}

if($reorder_level == ""){
    $errors['reorder_level'] = "Reorder level is required (enter 0 if none)!";
} elseif(!isNonNegativeNumber($reorder_level)){
    $errors['reorder_level'] = "Reorder level must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($reorder_level)){
    $errors['reorder_level'] = "Reorder level can have at most 2 decimal places!";
} elseif((float)$reorder_level > 1000000){
    $errors['reorder_level'] = "Reorder level is too large (maximum 1,000,000)!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$itemData = [
    'item_name' => $item_name,
    'category' => $category,
    'unit' => $unit,
    'opening_quantity' => $opening_quantity,
    'reorder_level' => $reorder_level,
    'created_by' => $_SESSION['user_id']
];

if(addInventoryItem($itemData)){
    $message = "Item added!";
    if((float)$opening_quantity > 0){
        $message .= " The opening stock was written to the movement history.";
    }
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save item!']);
}
?>