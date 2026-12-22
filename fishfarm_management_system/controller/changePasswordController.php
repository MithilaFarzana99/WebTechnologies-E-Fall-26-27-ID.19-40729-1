<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/settingsModel.php');

header('Content-Type: application/json');

if(!canManage('settings')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

// Passwords are never trimmed
$current_password = isset($decoded['current_password']) ? (string)$decoded['current_password'] : '';
$new_password = isset($decoded['new_password']) ? (string)$decoded['new_password'] : '';
$confirm_password = isset($decoded['confirm_password']) ? (string)$decoded['confirm_password'] : '';

 
$errors = [];

$hash = getPasswordHash($_SESSION['user_id']);

if($current_password == ""){
    $errors['current_password'] = "Current password is required!";
} elseif($hash === false || !password_verify($current_password, $hash)){
    $errors['current_password'] = "Current password is incorrect!";
}

if($new_password == ""){
    $errors['new_password'] = "New password is required!";
} elseif(strlen($new_password) < 8){
    $errors['new_password'] = "New password must be at least 8 characters!";
} elseif(strlen($new_password) > 72){
    $errors['new_password'] = "New password must be 72 characters or less!";
} elseif($new_password == $current_password){
    $errors['new_password'] = "New password must be different from the current password!";
}

if($confirm_password == ""){
    $errors['confirm_password'] = "Please confirm the new password!";
} elseif($new_password != $confirm_password){
    $errors['confirm_password'] = "Passwords do not match!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

if(updatePassword($_SESSION['user_id'], $new_password)){
    
    session_regenerate_id(true);

    echo json_encode(['success' => true, 'message' => 'Password changed successfully! Use the new password the next time you log in.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to change password!']);
}
?>