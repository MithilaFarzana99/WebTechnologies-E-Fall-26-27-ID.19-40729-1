<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/stockModel.php');
require_once('../model/harvestModel.php');

header('Content-Type: application/json');

if(!canManage('harvest')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;
$harvest_date = isset($decoded['harvest_date']) ? trim($decoded['harvest_date']) : '';
$total_kg = isset($decoded['total_kg']) ? trim($decoded['total_kg']) : '';
$rejected_kg = isset($decoded['rejected_kg']) ? trim($decoded['rejected_kg']) : '';
$price_per_kg = isset($decoded['price_per_kg']) ? trim($decoded['price_per_kg']) : '';
$harvested_count = isset($decoded['harvested_count']) ? trim($decoded['harvested_count']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
} elseif(!isActivePond($pond_id)){
    $errors['pond_id'] = "Harvest can only be recorded for active ponds!";
}

if($species_id <= 0 || !speciesExists($species_id)){
    $errors['species_id'] = "Please select a species!";
}

if($harvest_date == "" || !isValidDate($harvest_date)){
    $errors['harvest_date'] = "Please enter a valid harvest date!";
} elseif($harvest_date > getDbToday()){
    $errors['harvest_date'] = "Harvest date cannot be in the future!";
}

if(!isPositiveNumber($total_kg)){
    $errors['total_kg'] = "Total weight must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($total_kg)){
    $errors['total_kg'] = "Total weight can have at most 2 decimal places!";
} elseif((float)$total_kg > 100000){
    $errors['total_kg'] = "Total weight is too large!";
}

if($rejected_kg == ""){
    $errors['rejected_kg'] = "Rejected / dead weight is required (enter 0 if none)!";
} elseif(!isNonNegativeNumber($rejected_kg)){
    $errors['rejected_kg'] = "Rejected / dead weight must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($rejected_kg)){
    $errors['rejected_kg'] = "Rejected / dead weight can have at most 2 decimal places!";
} elseif((float)$rejected_kg > 100000){
    $errors['rejected_kg'] = "Rejected / dead weight is too large!";
} elseif(!isset($errors['total_kg']) && toHundredths($rejected_kg) > toHundredths($total_kg)){
    $errors['rejected_kg'] = "Rejected / dead weight cannot be more than the total weight!";
}

if($price_per_kg == ""){
    $errors['price_per_kg'] = "Expected price per kg is required!";
} elseif(!isNonNegativeNumber($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg can have at most 2 decimal places!";
} elseif((float)$price_per_kg > 10000){
    $errors['price_per_kg'] = "Price per kg is too large!";
}

// Fish count is optional
if($harvested_count != ""){
    if(!ctype_digit($harvested_count) || (int)$harvested_count <= 0){
        $errors['harvested_count'] = "Fish count must be a whole number greater than 0!";
    } elseif((int)$harvested_count > 10000000){
        $errors['harvested_count'] = "Fish count is too large!";
    }
}

// The pond + species must have a stocking record,
// and the fish count cannot be more than the estimated stock
if(!isset($errors['pond_id']) && !isset($errors['species_id'])){
    $estimates = getStockEstimates($pond_id, $species_id);

    if(count($estimates) == 0){
        $errors['species_id'] = "No stocking record found for this pond and species!";
    } elseif($harvested_count != "" && !isset($errors['harvested_count'])){
        if((int)$harvested_count > $estimates[0]['estimate']){
            $errors['harvested_count'] = "Fish count cannot be more than the estimated stock (" . number_format($estimates[0]['estimate']) . " fish)!";
        }
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$harvestData = [
    'pond_id' => $pond_id,
    'species_id' => $species_id,
    'harvest_date' => $harvest_date,
    'total_kg' => $total_kg,
    'rejected_kg' => $rejected_kg,
    'price_per_kg' => $price_per_kg,
    'harvested_count' => $harvested_count,
    'created_by' => $_SESSION['user_id']
];

$result = addHarvest($harvestData);

if($result !== false){
    $message = "Harvest recorded! Saleable weight: " . number_format((float)$result['saleable_kg'], 2) . " kg. Estimated value: Tk " . number_format((float)$result['estimated_value'], 2) . " (estimate only, not counted as sales income).";

    if($harvested_count != ""){
        $message .= " Fish count recorded, so the stock estimate was updated.";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save harvest record!']);
}
?>