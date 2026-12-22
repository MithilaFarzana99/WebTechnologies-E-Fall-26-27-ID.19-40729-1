<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/userModel.php');

header('Content-Type: application/json');

if(!canManage('users')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$user_id = isset($decoded['user_id']) ? (int)$decoded['user_id'] : 0;
$status = isset($decoded['status']) ? trim($decoded['status']) : '';

$allowed_status = ['approved', 'rejected', 'blocked'];

if($user_id <= 0 || !in_array($status, $allowed_status)){
    echo json_encode(['success' => false, 'message' => 'Invalid request!']);
    exit();
}

if($user_id == $_SESSION['user_id']){
    echo json_encode(['success' => false, 'message' => 'You cannot change your own account!']);
    exit();
}

$user = getUserById($user_id);
if(!$user){
    echo json_encode(['success' => false, 'message' => 'User not found!']);
    exit();
}

if(updateUserStatus($user_id, $status)){
    echo json_encode(['success' => true, 'message' => $user['full_name'] . ' is now ' . $status . '.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status!']);
}
?>