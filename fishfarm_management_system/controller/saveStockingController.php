<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/stockModel.php');

header('Content-Type: application/json');

if(!canManage('stock')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;
$stocking_date = isset($decoded['stocking_date']) ? trim($decoded['stocking_date']) : '';
$fingerling_count = isset($decoded['fingerling_count']) ? trim($decoded['fingerling_count']) : '';
$unit_price = isset($decoded['unit_price']) ? trim($decoded['unit_price']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
} elseif(!isActivePond($pond_id)){
    $errors['pond_id'] = "Only active ponds can be stocked!";
}

if($species_id <= 0 || !speciesExists($species_id)){
    $errors['species_id'] = "Please select a species!";
}

if($stocking_date == "" || !isValidDate($stocking_date)){
    $errors['stocking_date'] = "Please enter a valid stocking date!";
} elseif($stocking_date > getDbToday()){
    $errors['stocking_date'] = "Stocking date cannot be in the future!";
}

if($fingerling_count == "" || !ctype_digit($fingerling_count) || (int)$fingerling_count <= 0){
    $errors['fingerling_count'] = "Fingerling count must be a whole number greater than 0!";
} elseif((int)$fingerling_count > 10000000){
    $errors['fingerling_count'] = "Fingerling count is too large!";
}

if(!isNonNegativeNumber($unit_price)){
    $errors['unit_price'] = "Unit price must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($unit_price)){
    $errors['unit_price'] = "Unit price can have at most 2 decimal places!";
} elseif((float)$unit_price > 100000){
    $errors['unit_price'] = "Unit price is too large!";
}

// Total cost must fit in the database column
if(!isset($errors['fingerling_count']) && !isset($errors['unit_price'])){
    if((int)$fingerling_count * (float)$unit_price > 999999999){
        $errors['unit_price'] = "Total cost is too large!";
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$stockingData = [
    'pond_id' => $pond_id,
    'species_id' => $species_id,
    'stocking_date' => $stocking_date,
    'fingerling_count' => $fingerling_count,
    'unit_price' => $unit_price,
    'created_by' => $_SESSION['user_id']
];

$total_cost = addStocking($stockingData);

if($total_cost !== false){
    echo json_encode(['success' => true, 'message' => 'Stocking record added! Total cost: Tk ' . number_format((float)$total_cost, 2)]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save stocking record!']);
}
?>