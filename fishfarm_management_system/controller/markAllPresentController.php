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

$date = isset($decoded['date']) ? trim((string)$decoded['date']) : '';

if($date == "" || !isValidDate($date)){
    echo json_encode(['success' => false, 'message' => 'Please select a valid date!']);
    exit();
}

if($date > getDbToday()){
    echo json_encode(['success' => false, 'message' => 'Attendance date cannot be in the future!']);
    exit();
}

// Only employees without a record are marked, existing records are never changed
$count = markAllPresent($date);

if($count === false){
    echo json_encode(['success' => false, 'message' => 'Failed to save attendance!']);
} elseif($count == 0){
    echo json_encode(['success' => true, 'message' => 'Everyone already has an attendance record for ' . $date . '. Nothing was changed.']);
} else {
    echo json_encode(['success' => true, 'message' => $count . ' employee(s) without a record were marked Present for ' . $date . '.']);
}
?>