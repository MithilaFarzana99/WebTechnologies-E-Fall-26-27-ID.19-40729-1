<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/employeeModel.php');

header('Content-Type: application/json');

if(!canManage('employees')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$employee_id = isset($decoded['employee_id']) ? (int)$decoded['employee_id'] : 0;
$duty_date = isset($decoded['duty_date']) ? trim((string)$decoded['duty_date']) : '';
$pond_id = isset($decoded['pond_id']) ? trim((string)$decoded['pond_id']) : '';
$description = isset($decoded['description']) ? trim((string)$decoded['description']) : '';

// Validation (error message for each field)
$errors = [];

$employee = false;
if($employee_id <= 0){
    $errors['employee_id'] = "Please select an employee!";
} else {
    $employee = getEmployeeById($employee_id);

    if(!$employee){
        $errors['employee_id'] = "Employee not found!";
    } elseif($employee['status'] != 'active'){
        $errors['employee_id'] = "Duties can only be assigned to active employees!";
    }
}

if($duty_date == "" || !isValidDate($duty_date)){
    $errors['duty_date'] = "Please enter a valid duty date!";
} elseif($duty_date > getDutyMaxDate()){
    $errors['duty_date'] = "Duty date cannot be more than 30 days ahead!";
} elseif($employee && $duty_date < $employee['joining_date']){
    $errors['duty_date'] = "Duty date cannot be before the employee joined (" . $employee['joining_date'] . ")!";
}

// Pond is optional (empty = general duty), but when it is chosen it must be an active pond
if($pond_id === "0"){
    $pond_id = "";
}

if($pond_id != ""){
    if(!ctype_digit($pond_id) || !pondExists((int)$pond_id)){
        $errors['pond_id'] = "Please select a valid pond!";
    } elseif(!isActivePond((int)$pond_id)){
        $errors['pond_id'] = "Duties can only be assigned to active ponds!";
    } else {
        $pond_id = (string)(int)$pond_id;
    }
}

if($description == ""){
    $errors['description'] = "Duty description is required!";
} elseif(strlen($description) > 255){
    $errors['description'] = "Duty description must be 255 characters or less!";
}

// The same duty cannot be assigned twice
if(count($errors) == 0 && dutyExists($employee_id, $duty_date, $pond_id, $description)){
    $errors['description'] = "This duty is already assigned to this employee for this date and pond!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$dutyData = [
    'employee_id' => $employee_id,
    'duty_date' => $duty_date,
    'pond_id' => $pond_id,
    'description' => $description
];

if(addDuty($dutyData)){
    echo json_encode(['success' => true, 'message' => "Duty assigned to " . $employee['full_name'] . " for " . $duty_date . "."]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save duty!']);
}
?>