<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

header('Content-Type: application/json');

// One controller for Add (employee_id = 0) and Edit (employee_id > 0)
if(!canManage('employees')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$employee_id = isset($decoded['employee_id']) ? (int)$decoded['employee_id'] : 0;
$full_name = isset($decoded['full_name']) ? trim((string)$decoded['full_name']) : '';
$phone = isset($decoded['phone']) ? trim((string)$decoded['phone']) : '';
$job_role = isset($decoded['job_role']) ? trim((string)$decoded['job_role']) : '';
$joining_date = isset($decoded['joining_date']) ? trim((string)$decoded['joining_date']) : '';
$salary = isset($decoded['salary']) ? trim((string)$decoded['salary']) : '';

// When editing, the employee must exist
if($employee_id > 0 && !getEmployeeById($employee_id)){
    echo json_encode(['success' => false, 'message' => 'Employee not found!']);
    exit();
}

// Validation (error message for each field)
$errors = [];

if($full_name == ""){
    $errors['full_name'] = "Employee name is required!";
} elseif(strlen($full_name) > 150){
    $errors['full_name'] = "Employee name must be 150 characters or less!";
}

if($phone == ""){
    $errors['phone'] = "Phone is required!";
} elseif(strlen($phone) != 11 || !ctype_digit($phone) || substr($phone, 0, 2) != '01'){
    $errors['phone'] = "Phone must be 11 digits and start with 01!";
}

if(!in_array($job_role, getEmployeeRoles(), true)){
    $errors['job_role'] = "Please select a job role!";
}

if($joining_date == "" || !isValidDate($joining_date)){
    $errors['joining_date'] = "Please enter a valid joining date!";
} elseif($joining_date > getDbToday()){
    $errors['joining_date'] = "Joining date cannot be in the future!";
}

// When editing, the joining date cannot be after an existing attendance or duty record
if($employee_id > 0 && !isset($errors['joining_date'])){
    $earliest = getEmployeeEarliestRecordDate($employee_id);

    if($earliest !== false && $joining_date > $earliest){
        $errors['joining_date'] = "Joining date cannot be after the earliest attendance or duty record of this employee (" . $earliest . ")!";
    }
}

if($salary == ""){
    $errors['salary'] = "Salary is required (enter 0 if none)!";
} elseif(!isNonNegativeNumber($salary)){
    $errors['salary'] = "Salary must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($salary)){
    $errors['salary'] = "Salary can have at most 2 decimal places!";
} elseif((float)$salary > 10000000){
    $errors['salary'] = "Salary is too large (maximum 10,000,000)!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$employeeData = [
    'full_name' => $full_name,
    'phone' => $phone,
    'job_role' => $job_role,
    'joining_date' => $joining_date,
    'salary' => $salary
];

if($employee_id > 0){
    $status = updateEmployee($employee_id, $employeeData);
    $message = "Employee updated successfully!";
} else {
    $status = addEmployee($employeeData);
    $message = "Employee added successfully!";
}

if($status){
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save employee!']);
}
?>