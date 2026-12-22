<?php
require_once(__DIR__ . '/db.php');

function getUserById($user_id){
    $con = getConnection();
    $user_id = (int)$user_id;

    $sql = "SELECT id, full_name, username, email, phone, role, status FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $user = false;
    if($result && mysqli_num_rows($result) == 1){
        $user = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt);
    return $user;
}

function searchUsers($keyword, $role, $status){
    $con = getConnection();

    $allowed_roles = ['admin', 'manager', 'staff', 'veterinarian'];
    $allowed_status = ['pending', 'approved', 'rejected', 'blocked'];

    $sql = "SELECT id, full_name, username, email, phone, role, status, created_at FROM users WHERE 1 = 1";
    $types = "";
    $params = [];

    if($keyword != ""){
        $like = "%" . $keyword . "%";
        $sql .= " AND (full_name LIKE ? OR username LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $types .= "ssss";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if(in_array($role, $allowed_roles)){
        $sql .= " AND role = ?";
        $types .= "s";
        $params[] = $role;
    }

    if(in_array($status, $allowed_status)){
        $sql .= " AND status = ?";
        $types .= "s";
        $params[] = $status;
    }

    $sql .= " ORDER BY FIELD(status, 'pending', 'approved', 'rejected', 'blocked'), created_at DESC";

    $stmt = mysqli_prepare($con, $sql);
    if($types !== ""){
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $users = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($users, $row);
    }
    mysqli_stmt_close($stmt);
    return $users;
}

function updateUserStatus($user_id, $status){
    $con = getConnection();
    $user_id = (int)$user_id;

    $allowed_status = ['pending', 'approved', 'rejected', 'blocked'];
    if(!in_array($status, $allowed_status)){
        return false;
    }

    $sql = "UPDATE users SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status, $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function updateUserRole($user_id, $role){
    $con = getConnection();
    $user_id = (int)$user_id;

    $allowed_roles = ['admin', 'manager', 'staff', 'veterinarian'];
    if(!in_array($role, $allowed_roles)){
        return false;
    }

    $sql = "UPDATE users SET role = ? WHERE id = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "si", $role, $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
?>
