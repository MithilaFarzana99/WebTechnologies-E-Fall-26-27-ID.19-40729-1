<?php
require_once('config.php');
startSession();

 
if(isset($_COOKIE[COOKIE_STATUS]) && isset($_SESSION['user_id'])){
    header('location: view/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?=APP_NAME?> - Fish Farm Management System</title>
    <link rel="stylesheet" href="asset/css/style.css">
</head>
<body>
    <div class="container">
        <div class="welcome-box">
            <h1>Welcome to <?=APP_NAME?></h1>
            <p>Manage ponds, fish stock, feed, water health, harvest, sales and expenses in one place</p>

            <div class="button-group">
                <a href="view/login.php" class="btn btn-primary">Login</a>
                <a href="view/registration.php" class="btn btn-secondary">Register</a>
            </div>
        </div>
    </div>
</body>
</html>