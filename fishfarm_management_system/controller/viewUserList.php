<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('users');

$pageTitle = 'User Management';
$activeMenu = 'users';
require_once('../include/header.php');
?>

<div class="container">
    <h2>User Management</h2>

    <div id="userMessage"></div>

    <div class="search-box">
        <input type="text" id="keyword" placeholder="Search by name, username, email or phone..." onkeyup="searchUsers()">

        <select id="roleFilter" onchange="searchUsers()">
            <option value="">All Roles</option>
            <option value="admin">Admin</option>
            <option value="manager">Manager</option>
            <option value="staff">Staff</option>
            <option value="veterinarian">Veterinarian</option>
        </select>

        <select id="statusFilter" onchange="searchUsers()">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="blocked">Blocked</option>
        </select>

        <button class="btn btn-secondary btn-small" onclick="resetUserFilters()">Reset</button>
    </div>

    <div id="userTable"></div>
</div>

<script>
    // Load all users when the page opens
    searchUsers();
</script>

<?php require_once('../include/footer.php'); ?>