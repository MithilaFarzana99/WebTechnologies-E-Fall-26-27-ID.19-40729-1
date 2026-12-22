<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/waterModel.php');

header('Content-Type: application/json');

if(!canManage('water')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$test_date = isset($decoded['test_date']) ? trim($decoded['test_date']) : '';
$ph = isset($decoded['ph']) ? trim($decoded['ph']) : '';
$temperature = isset($decoded['temperature']) ? trim($decoded['temperature']) : '';
$oxygen = isset($decoded['dissolved_oxygen']) ? trim($decoded['dissolved_oxygen']) : '';
$next_test_date = isset($decoded['next_test_date']) ? trim($decoded['next_test_date']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
} elseif(!isActivePond($pond_id)){
    $errors['pond_id'] = "Water tests can only be recorded for active ponds!";
}

if($test_date == "" || !isValidDate($test_date)){
    $errors['test_date'] = "Please enter a valid test date!";
} elseif($test_date > getDbToday()){
    $errors['test_date'] = "Test date cannot be in the future!";
}

if($ph == ""){
    $errors['ph'] = "pH is required!";
} elseif(!isPlainNumber($ph) || (float)$ph > 14){
    $errors['ph'] = "pH must be a number between 0 and 14!";
} elseif(!hasMaxTwoDecimals($ph)){
    $errors['ph'] = "pH can have at most 2 decimal places!";
}

if($temperature == ""){
    $errors['temperature'] = "Temperature is required!";
} elseif(!isSignedNumber($temperature) || (float)$temperature < -10 || (float)$temperature > 60){
    $errors['temperature'] = "Temperature must be a number between -10 and 60 C!";
} elseif(!hasMaxTwoDecimals($temperature)){
    $errors['temperature'] = "Temperature can have at most 2 decimal places!";
}

if($oxygen == ""){
    $errors['dissolved_oxygen'] = "Dissolved oxygen is required!";
} elseif(!isNonNegativeNumber($oxygen)){
    $errors['dissolved_oxygen'] = "Dissolved oxygen must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($oxygen)){
    $errors['dissolved_oxygen'] = "Dissolved oxygen can have at most 2 decimal places!";
} elseif((float)$oxygen > 50){
    $errors['dissolved_oxygen'] = "Dissolved oxygen is too large!";
}

// Next test date is optional, but it cannot be before the test date
if($next_test_date != ""){
    if(!isValidDate($next_test_date)){
        $errors['next_test_date'] = "Please enter a valid next test date!";
    } elseif(!isset($errors['test_date']) && $next_test_date < $test_date){
        $errors['next_test_date'] = "Next test date cannot be before the test date!";
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$waterData = [
    'pond_id' => $pond_id,
    'test_date' => $test_date,
    'ph' => $ph,
    'temperature' => $temperature,
    'dissolved_oxygen' => $oxygen,
    'next_test_date' => $next_test_date,
    'created_by' => $_SESSION['user_id']
];

if(addWaterTest($waterData)){
    $message = "Water test saved!";

    // Tell the user when a reading is outside the demo ranges
    $warnings = getWaterWarnings($ph, $temperature, $oxygen);
    if(count($warnings) > 0){
        $message .= " Flagged (demo ranges): " . implode("; ", $warnings) . ".";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save water test!']);
}
?>