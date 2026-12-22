<?php
require_once('../config.php');
startSession();
require_once('../model/loginModel.php');

$login = isset($_REQUEST['username']) ? trim($_REQUEST['username']) : '';
$password = isset($_REQUEST['password']) ? $_REQUEST['password'] : '';
$remember = isset($_REQUEST['remember']) ? $_REQUEST['remember'] : '';

if($login == "" || $password == ""){
    header('location: ../view/login.php?error=null');
    exit();
}

$data = ['login' => $login, 'password' => $password];
$user = loginUser($data);

if($user){
     
    if($user['status'] == 'blocked'){
        header('location: ../view/login.php?error=blocked');
        exit();
    }

    if($user['status'] == 'pending'){
        header('location: ../view/login.php?error=pending');
        exit();
    }

    if($user['status'] == 'rejected'){
        header('location: ../view/login.php?error=rejected');
        exit();
    }

     
    session_regenerate_id(true);

     
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    
    setcookie(COOKIE_STATUS, 'true', ['expires' => time() + 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);

     
    if($remember == 'yes'){
        setcookie(COOKIE_REMEMBER, $user['username'], ['expires' => time() + (86400 * 30), 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    } else {
        setcookie(COOKIE_REMEMBER, '', ['expires' => time() - 3600, 'path' => '/']);
    }

    
    header('location: ../view/dashboard.php');
} else {
    header('location: ../view/login.php?error=invalid');
}
?>