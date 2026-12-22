<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/userModel.php');

 
if(!canAccess('users')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$keyword = isset($decoded['keyword']) ? trim($decoded['keyword']) : '';
$role = isset($decoded['role']) ? trim($decoded['role']) : '';
$status = isset($decoded['status']) ? trim($decoded['status']) : '';

$users = searchUsers($keyword, $role, $status);

if(count($users) == 0){
    echo "<div class='alert alert-info'>No users found.</div>";
    exit();
}

$roles = ['admin', 'manager', 'staff', 'veterinarian'];

echo "<table>";
echo "<tr>";
echo "<th>#</th><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Registered</th><th>Actions</th>";
echo "</tr>";

foreach($users as $user){
    $id = (int)$user['id'];
    $isMe = ($id == $_SESSION['user_id']);

    echo "<tr>";
    echo "<td>{$id}</td>";
    echo "<td>" . e($user['full_name']) . "</td>";
    echo "<td>" . e($user['username']) . "</td>";
    echo "<td>" . e($user['email']) . "</td>";
    echo "<td>" . e($user['phone']) . "</td>";

     
    if($isMe){
        echo "<td>" . e(ucfirst($user['role'])) . "</td>";
    } else {
        echo "<td><select id='role_{$id}' onchange='changeUserRole({$id})'>";
        foreach($roles as $r){
            $selected = ($user['role'] == $r) ? 'selected' : '';
            echo "<option value='{$r}' {$selected}>" . ucfirst($r) . "</option>";
        }
        echo "</select></td>";
    }

    echo "<td><span class='status status-" . e($user['status']) . "'>" . e(ucfirst($user['status'])) . "</span></td>";
    echo "<td>" . e(substr($user['created_at'], 0, 10)) . "</td>";

   
    echo "<td>";
    if($isMe){
        echo "You";
    } elseif($user['status'] == 'pending'){
        echo "<button class='btn btn-success btn-small' onclick=\"changeUserStatus({$id}, 'approved')\">Approve</button>";
        echo "<button class='btn btn-danger btn-small' onclick=\"changeUserStatus({$id}, 'rejected')\">Reject</button>";
    } elseif($user['status'] == 'approved'){
        echo "<button class='btn btn-danger btn-small' onclick=\"changeUserStatus({$id}, 'blocked')\">Block</button>";
    } elseif($user['status'] == 'rejected'){
        echo "<button class='btn btn-success btn-small' onclick=\"changeUserStatus({$id}, 'approved')\">Approve</button>";
    } elseif($user['status'] == 'blocked'){
        echo "<button class='btn btn-success btn-small' onclick=\"changeUserStatus({$id}, 'approved')\">Unblock</button>";
    }
    echo "</td>";

    echo "</tr>";
}

echo "</table>";
?>