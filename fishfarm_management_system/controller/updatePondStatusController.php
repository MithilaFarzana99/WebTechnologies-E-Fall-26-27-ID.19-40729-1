<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/pondModel.php');

header('Content-Type: application/json');

if(!canManage('ponds')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$status = isset($decoded['status']) ? trim($decoded['status']) : '';

if($pond_id <= 0 || ($status != 'active' && $status != 'inactive')){
    echo json_encode(['success' => false, 'message' => 'Invalid request!']);
    exit();
}

$pond = getPondById($pond_id);
if(!$pond){
    echo json_encode(['success' => false, 'message' => 'Pond not found!']);
    exit();
}

if(updatePondStatus($pond_id, $status)){
    if($status == 'inactive'){
        echo json_encode(['success' => true, 'message' => $pond['pond_name'] . ' is deactivated. Its records are kept.']);
    } else {
        echo json_encode(['success' => true, 'message' => $pond['pond_name'] . ' is active again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update pond status!']);
}
?>