<?php
require_once('../config.php');
startSession();

 
if(isset($_COOKIE[COOKIE_STATUS]) && isset($_SESSION['user_id'])){
    header('location: dashboard.php');
    exit();
}

 
$remember_user = isset($_COOKIE[COOKIE_REMEMBER]) ? $_COOKIE[COOKIE_REMEMBER] : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - <?=APP_NAME?></title>
    <link rel="stylesheet" href="<?=BASE_URL?>asset/css/style.css">
    <script src="<?=BASE_URL?>asset/js/validation.js"></script>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2><?=APP_NAME?> Login</h2>

            <?php
            if(isset($_REQUEST['error'])){
                if($_REQUEST['error'] == "null"){
                    echo "<div class='alert alert-error'>Please fill all fields!</div>";
                } elseif($_REQUEST['error'] == "invalid"){
                    echo "<div class='alert alert-error'>Invalid username/email or password!</div>";
                } elseif($_REQUEST['error'] == "blocked"){
                    echo "<div class='alert alert-error'>Your account has been blocked!</div>";
                } elseif($_REQUEST['error'] == "pending"){
                    echo "<div class='alert alert-error'>Your account is pending admin approval!</div>";
                } elseif($_REQUEST['error'] == "rejected"){
                    echo "<div class='alert alert-error'>Your account has been rejected!</div>";
                } elseif($_REQUEST['error'] == "badrequest"){
                    echo "<div class='alert alert-error'>Please login first!</div>";
                }
            }

            if(isset($_REQUEST['success'])){
                if($_REQUEST['success'] == "pending_approval"){
                    echo "<div class='alert alert-info'>Registration successful! Wait for admin approval.</div>";
                } elseif($_REQUEST['success'] == "logout"){
                    echo "<div class='alert alert-success'>Logged out successfully!</div>";
                }
            }
            ?>

            <form method="post" action="../controller/loginController.php" onsubmit="return validateLogin()">
                <div class="form-group">
                    <label>Username or Email:</label>
                    <input type="text" name="username" id="username" value="<?=e($remember_user)?>" onblur="checkUsername()">
                    <p class="error-msg" id="usernameError"></p>
                </div>

                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" id="password" onblur="checkPassword()">
                    <p class="error-msg" id="passwordError"></p>
                    <label class="inline-label">
                        <input type="checkbox" onclick="togglePassword('password')"> Show password
                    </label>
                </div>

                <div class="form-group">
                    <label class="inline-label">
                        <input type="checkbox" name="remember" value="yes" <?php if($remember_user != ""){ echo "checked"; } ?>>
                        Remember Me
                    </label>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Login</button>
                </div>

                <div class="form-group">
                    <p>Don't have an account? <a href="registration.php">Register here</a></p>
                </div>
            </form>

            <div class="demo-box">
                <strong>Demo Accounts</strong> (password: <code>password</code>)<br>
                admin &nbsp;|&nbsp; manager &nbsp;|&nbsp; staff &nbsp;|&nbsp; vet
            </div>
        </div>
    </div>
</body>
</html>