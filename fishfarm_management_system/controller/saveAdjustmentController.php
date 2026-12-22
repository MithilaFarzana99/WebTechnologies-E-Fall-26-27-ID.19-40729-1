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
$adjustment_type = isset($decoded['adjustment_type']) ? trim($decoded['adjustment_type']) : '';
$adjustment_count = isset($decoded['adjustment_count']) ? trim($decoded['adjustment_count']) : '';
$adjustment_date = isset($decoded['adjustment_date']) ? trim($decoded['adjustment_date']) : '';
$reason = isset($decoded['reason']) ? trim($decoded['reason']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
}

if($species_id <= 0 || !speciesExists($species_id)){
    $errors['species_id'] = "Please select a species!";
}

if($adjustment_type != 'decrease' && $adjustment_type != 'increase'){
    $errors['adjustment_type'] = "Please select the adjustment type!";
}

if($adjustment_count == "" || !ctype_digit($adjustment_count) || (int)$adjustment_count <= 0){
    $errors['adjustment_count'] = "Count must be a whole number greater than 0!";
} elseif((int)$adjustment_count > 10000000){
    $errors['adjustment_count'] = "Count is too large!";
}

if($adjustment_date == "" || !isValidDate($adjustment_date)){
    $errors['adjustment_date'] = "Please enter a valid date!";
} elseif($adjustment_date > getDbToday()){
    $errors['adjustment_date'] = "Adjustment date cannot be in the future!";
}

if($reason == ""){
    $errors['reason'] = "Reason is required!";
} elseif(strlen($reason) > 255){
    $errors['reason'] = "Reason must be 255 characters or less!";
}

// The pond + species must already have stocking records,
// and a decrease cannot be more than the current estimate
if(!isset($errors['pond_id']) && !isset($errors['species_id'])){
    $estimates = getStockEstimates($pond_id, $species_id);

    if(count($estimates) == 0){
        $errors['species_id'] = "No stocking record found for this pond and species!";
    } elseif($adjustment_type == 'decrease' && !isset($errors['adjustment_count'])){
        if((int)$adjustment_count > $estimates[0]['estimate']){
            $errors['adjustment_count'] = "Cannot reduce more than the current estimate (" . number_format($estimates[0]['estimate']) . " fish)!";
        }
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$adjustmentData = [
    'pond_id' => $pond_id,
    'species_id' => $species_id,
    'adjustment_type' => $adjustment_type,
    'adjustment_count' => $adjustment_count,
    'adjustment_date' => $adjustment_date,
    'reason' => $reason,
    'created_by' => $_SESSION['user_id']
];

if(addStockAdjustment($adjustmentData)){
    echo json_encode(['success' => true, 'message' => 'Stock adjustment saved!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save adjustment!']);
}
?>