<?php
require_once(__DIR__ . '/db.php');

function loginUser($data){
    $con = getConnection();
    $login = $data['login'];

    $sql = "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $login, $login);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $user = false;
    if($result && mysqli_num_rows($result) == 1){
        $row = mysqli_fetch_assoc($result);
        if(password_verify($data['password'], $row['password'])){
            $user = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $user;
}

function checkUsernameExists($username){
    $con = getConnection();

    $sql = "SELECT id FROM users WHERE username = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $exists = ($result && mysqli_num_rows($result) > 0);
    mysqli_stmt_close($stmt);
    return $exists;
}

function checkEmailExists($email){
    $con = getConnection();

    $sql = "SELECT id FROM users WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $exists = ($result && mysqli_num_rows($result) > 0);
    mysqli_stmt_close($stmt);
    return $exists;
}
?>
