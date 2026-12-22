<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/waterModel.php');

header('Content-Type: application/json');

if(!canManage('health')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$health_record_id = isset($decoded['health_record_id']) ? (int)$decoded['health_record_id'] : 0;
$treatment = isset($decoded['treatment']) ? trim($decoded['treatment']) : '';
$treatment_date = isset($decoded['treatment_date']) ? trim($decoded['treatment_date']) : '';
$followup_date = isset($decoded['followup_date']) ? trim($decoded['followup_date']) : '';

// Validation (error message for each field)
$errors = [];

$record = false;
if($health_record_id <= 0){
    $errors['health_record_id'] = "Please select an observation!";
} else {
    $record = getHealthRecordById($health_record_id);
    if(!$record){
        $errors['health_record_id'] = "Observation not found!";
    }
}

if($treatment == ""){
    $errors['treatment'] = "Treatment / action is required!";
} elseif(strlen($treatment) > 255){
    $errors['treatment'] = "Treatment must be 255 characters or less!";
}

if($treatment_date == "" || !isValidDate($treatment_date)){
    $errors['treatment_date'] = "Please enter a valid treatment date!";
} elseif($treatment_date > getDbToday()){
    $errors['treatment_date'] = "Treatment date cannot be in the future!";
} elseif($record && $treatment_date < $record['record_date']){
    $errors['treatment_date'] = "Treatment date cannot be before the observation date (" . $record['record_date'] . ")!";
}

// Follow-up date is optional, but it cannot be before the treatment date
if($followup_date != ""){
    if(!isValidDate($followup_date)){
        $errors['followup_date'] = "Please enter a valid follow-up date!";
    } elseif(!isset($errors['treatment_date']) && $followup_date < $treatment_date){
        $errors['followup_date'] = "Follow-up date cannot be before the treatment date!";
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$treatmentData = [
    'health_record_id' => $health_record_id,
    'treatment' => $treatment,
    'treatment_date' => $treatment_date,
    'followup_date' => $followup_date,
    'created_by' => $_SESSION['user_id']
];

if(addTreatment($treatmentData)){
    echo json_encode(['success' => true, 'message' => 'Treatment saved!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save treatment!']);
}
?>