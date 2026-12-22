<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/settingsModel.php');

header('Content-Type: application/json');

// Every logged in user can change his own profile
if(!canManage('settings')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$full_name = isset($decoded['full_name']) ? trim((string)$decoded['full_name']) : '';
$phone = isset($decoded['phone']) ? trim((string)$decoded['phone']) : '';

// Validation (error message for each field)
$errors = [];

if($full_name == ""){
    $errors['full_name'] = "Display name is required!";
} elseif(strlen($full_name) > 150){
    $errors['full_name'] = "Display name must be 150 characters or less!";
}

// Phone is optional, but it must be valid when it is filled in
if($phone != ""){
    if(strlen($phone) != 11 || !ctype_digit($phone) || substr($phone, 0, 2) != '01'){
        $errors['phone'] = "Phone must be 11 digits and start with 01!";
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

if(updateProfile($_SESSION['user_id'], $full_name, $phone)){
    // The new name is used by the next pages at once
    $_SESSION['full_name'] = $full_name;

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!', 'full_name' => $full_name]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile!']);
}
?>