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
$role = isset($decoded['role']) ? trim($decoded['role']) : '';

$allowed_roles = ['admin', 'manager', 'staff', 'veterinarian'];

if($user_id <= 0 || !in_array($role, $allowed_roles)){
    echo json_encode(['success' => false, 'message' => 'Invalid request!']);
    exit();
}

if($user_id == $_SESSION['user_id']){
    echo json_encode(['success' => false, 'message' => 'You cannot change your own role!']);
    exit();
}

$user = getUserById($user_id);
if(!$user){
    echo json_encode(['success' => false, 'message' => 'User not found!']);
    exit();
}

if(updateUserRole($user_id, $role)){
    echo json_encode(['success' => true, 'message' => $user['full_name'] . ' is now a ' . $role . '.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update role!']);
}
?>