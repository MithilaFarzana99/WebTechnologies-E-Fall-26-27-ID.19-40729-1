<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

header('Content-Type: application/json');

if(!canManage('employees')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$employee_id = isset($decoded['employee_id']) ? (int)$decoded['employee_id'] : 0;
$status = isset($decoded['status']) ? trim((string)$decoded['status']) : '';

if($employee_id <= 0 || ($status != 'active' && $status != 'inactive')){
    echo json_encode(['success' => false, 'message' => 'Invalid request!']);
    exit();
}

$employee = getEmployeeById($employee_id);
if(!$employee){
    echo json_encode(['success' => false, 'message' => 'Employee not found!']);
    exit();
}

if(updateEmployeeStatus($employee_id, $status)){
    if($status == 'inactive'){
        echo json_encode(['success' => true, 'message' => $employee['full_name'] . ' is deactivated. All records are kept.']);
    } else {
        echo json_encode(['success' => true, 'message' => $employee['full_name'] . ' is active again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update employee status!']);
}
?>