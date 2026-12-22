<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/feedModel.php');

header('Content-Type: application/json');

if(!canManage('feed')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$feed_date = isset($decoded['feed_date']) ? trim($decoded['feed_date']) : '';
$item_id = isset($decoded['item_id']) ? (int)$decoded['item_id'] : 0;
$quantity_kg = isset($decoded['quantity_kg']) ? trim($decoded['quantity_kg']) : '';
$price_per_kg = isset($decoded['price_per_kg']) ? trim($decoded['price_per_kg']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
} elseif(!isActivePond($pond_id)){
    $errors['pond_id'] = "Feed can only be recorded for active ponds!";
}

if($item_id <= 0){
    $errors['item_id'] = "Please select a feed type!";
} elseif(!getFeedInventoryItem($item_id)){
    $errors['item_id'] = "Please select a valid feed type!";
}

if($feed_date == "" || !isValidDate($feed_date)){
    $errors['feed_date'] = "Please enter a valid feed date!";
} elseif($feed_date > getDbToday()){
    $errors['feed_date'] = "Feed date cannot be in the future!";
}

if(!isPositiveNumber($quantity_kg)){
    $errors['quantity_kg'] = "Quantity must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($quantity_kg)){
    $errors['quantity_kg'] = "Quantity can have at most 2 decimal places!";
} elseif((float)$quantity_kg > 100000){
    $errors['quantity_kg'] = "Quantity is too large!";
}

if(!isNonNegativeNumber($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg can have at most 2 decimal places!";
} elseif((float)$price_per_kg > 10000){
    $errors['price_per_kg'] = "Price per kg is too large!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$feedData = [
    'pond_id' => $pond_id,
    'item_id' => $item_id,
    'feed_date' => $feed_date,
    'quantity_kg' => $quantity_kg,
    'price_per_kg' => $price_per_kg,
    'created_by' => $_SESSION['user_id']
];

$result = addFeedRecord($feedData);

if($result['success']){
    // Show the stock that is left after this entry
    $item = getFeedInventoryItem($item_id);
    $message = "Feed record added! Feed cost: Tk " . number_format((float)$result['total_cost'], 2) . ".";
    if($item){
        $message .= " Remaining " . $item['item_name'] . ": " . number_format($item['quantity'], 2) . " kg";
    }
    echo json_encode(['success' => true, 'message' => $message]);
} elseif($result['error'] == 'no_stock'){
    $item = getFeedInventoryItem($item_id);
    $left = $item ? number_format($item['quantity'], 2) : '0.00';
    $name = $item ? $item['item_name'] : 'this feed';

    $errors['quantity_kg'] = "Not enough stock! Only " . $left . " kg of " . $name . " is left. Record a purchase in Inventory first.";
    echo json_encode(['success' => false, 'errors' => $errors]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save feed record!']);
}
?>