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

$pond = getPondById($pond_id);

if($pond){
    echo json_encode(['success' => true, 'pond' => $pond]);
} else {
    echo json_encode(['success' => false, 'message' => 'Pond not found!']);
}
?>