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
$date = isset($decoded['date']) ? trim((string)$decoded['date']) : '';
$status = isset($decoded['status']) ? trim((string)$decoded['status']) : '';

if($date == "" || !isValidDate($date)){
    echo json_encode(['success' => false, 'message' => 'Please select a valid date!']);
    exit();
}

if($date > getDbToday()){
    echo json_encode(['success' => false, 'message' => 'Attendance date cannot be in the future!']);
    exit();
}

if(!in_array($status, getAttendanceStatuses(), true)){
    echo json_encode(['success' => false, 'message' => 'Please select an attendance status!']);
    exit();
}

$employee = getEmployeeById($employee_id);
if(!$employee){
    echo json_encode(['success' => false, 'message' => 'Employee not found!']);
    exit();
}

if($employee['status'] != 'active'){
    echo json_encode(['success' => false, 'message' => 'Attendance can only be changed for active employees!']);
    exit();
}

if($date < $employee['joining_date']){
    echo json_encode(['success' => false, 'message' => $employee['full_name'] . ' joined on ' . $employee['joining_date'] . ', so attendance cannot be saved before that date!']);
    exit();
}

if(setAttendance($employee_id, $date, $status)){
    echo json_encode(['success' => true, 'message' => $employee['full_name'] . ' is marked ' . ucfirst($status) . ' for ' . $date . '.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save attendance!']);
}
?>