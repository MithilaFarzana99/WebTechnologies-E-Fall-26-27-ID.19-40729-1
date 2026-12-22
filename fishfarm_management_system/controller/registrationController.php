<?php
require_once('../config.php');
startSession();
require_once('../model/registrationModel.php');
require_once('../model/loginModel.php');

$full_name = isset($_REQUEST['full_name']) ? trim($_REQUEST['full_name']) : '';
$username = isset($_REQUEST['username']) ? trim($_REQUEST['username']) : '';
$email = isset($_REQUEST['email']) ? trim($_REQUEST['email']) : '';
$phone = isset($_REQUEST['phone']) ? trim($_REQUEST['phone']) : '';
$role = isset($_REQUEST['role']) ? trim($_REQUEST['role']) : '';
$password = isset($_REQUEST['password']) ? $_REQUEST['password'] : '';
$confirm_password = isset($_REQUEST['confirm_password']) ? $_REQUEST['confirm_password'] : '';
$terms = isset($_REQUEST['terms']) ? $_REQUEST['terms'] : '';

 
if($full_name == "" || $username == "" || $email == "" || $phone == "" || $role == "" || $password == "" || $confirm_password == ""){
    header('location: ../view/registration.php?error=null');
    exit();
}

 
if(strlen($username) < 3 || strlen($username) > 30 || !ctype_alnum(str_replace('_', '', $username))){
    header('location: ../view/registration.php?error=invalid_username');
    exit();
}

 
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    header('location: ../view/registration.php?error=invalid_email');
    exit();
}

 
if(strlen($phone) != 11 || !ctype_digit($phone) || substr($phone, 0, 2) != '01'){
    header('location: ../view/registration.php?error=invalid_phone');
    exit();
}

 
$allowed_roles = ['manager', 'staff', 'veterinarian'];
if(!in_array($role, $allowed_roles)){
    header('location: ../view/registration.php?error=invalid_role');
    exit();
}

if(strlen($password) < 8){
    header('location: ../view/registration.php?error=short_password');
    exit();
}

if($password != $confirm_password){
    header('location: ../view/registration.php?error=password_mismatch');
    exit();
}

if($terms != 'yes'){
    header('location: ../view/registration.php?error=terms');
    exit();
}

 
if(checkUsernameExists($username)){
    header('location: ../view/registration.php?error=username_exists');
    exit();
}

 
if(checkEmailExists($email)){
    header('location: ../view/registration.php?error=email_exists');
    exit();
}

$data = [
    'full_name' => $full_name,
    'username' => $username,
    'email' => $email,
    'phone' => $phone,
    'role' => $role,
    'password' => $password
];

 
$status = registerUser($data);

if($status){
    header('location: ../view/login.php?success=pending_approval');
} else {
    header('location: ../view/registration.php?error=failed');
}
?>