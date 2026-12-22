<?php
require_once(__DIR__ . '/db.php');

function registerUser($data){
    $con = getConnection();

    $allowed_roles = ['manager', 'staff', 'veterinarian'];
    if(!in_array($data['role'], $allowed_roles)){
        return false;
    }

    $password = password_hash($data['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (full_name, username, email, phone, password, role, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $data['full_name'],
        $data['username'],
        $data['email'],
        $data['phone'],
        $password,
        $data['role']
    );

    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
?>
