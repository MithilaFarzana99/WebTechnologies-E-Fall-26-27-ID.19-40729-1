<?php
require_once('../config.php');
startSession();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Registration - <?=APP_NAME?></title>
    <link rel="stylesheet" href="<?=BASE_URL?>asset/css/style.css">
    <script>var BASE_URL = "<?=BASE_URL?>";</script>
    <script src="<?=BASE_URL?>asset/js/validation.js"></script>
    <script src="<?=BASE_URL?>asset/js/ajax.js"></script>
</head>
<body>
    <div class="container">
        <div class="form-container form-wide">
            <h2>Create Your Account</h2>

            <?php
            if(isset($_REQUEST['error'])){
                if($_REQUEST['error'] == "null"){
                    echo "<div class='alert alert-error'>Please fill all required fields!</div>";
                } elseif($_REQUEST['error'] == "invalid_username"){
                    echo "<div class='alert alert-error'>Username must be 3-30 characters (letters, numbers, underscore)!</div>";
                } elseif($_REQUEST['error'] == "invalid_email"){
                    echo "<div class='alert alert-error'>Invalid email format!</div>";
                } elseif($_REQUEST['error'] == "invalid_phone"){
                    echo "<div class='alert alert-error'>Phone must be 11 digits and start with 01!</div>";
                } elseif($_REQUEST['error'] == "invalid_role"){
                    echo "<div class='alert alert-error'>Please select a valid role!</div>";
                } elseif($_REQUEST['error'] == "short_password"){
                    echo "<div class='alert alert-error'>Password must be at least 8 characters!</div>";
                } elseif($_REQUEST['error'] == "password_mismatch"){
                    echo "<div class='alert alert-error'>Passwords do not match!</div>";
                } elseif($_REQUEST['error'] == "terms"){
                    echo "<div class='alert alert-error'>You must accept the terms!</div>";
                } elseif($_REQUEST['error'] == "username_exists"){
                    echo "<div class='alert alert-error'>Username already exists!</div>";
                } elseif($_REQUEST['error'] == "email_exists"){
                    echo "<div class='alert alert-error'>Email already exists!</div>";
                } elseif($_REQUEST['error'] == "failed"){
                    echo "<div class='alert alert-error'>Registration failed! Try again.</div>";
                }
            }
            ?>

            <form method="post" action="../controller/registrationController.php" onsubmit="return validateRegistration()">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name: <span class="required">*</span></label>
                        <input type="text" name="full_name" id="full_name" onblur="checkFullName()">
                        <p class="error-msg" id="fullNameError"></p>
                    </div>

                    <div class="form-group">
                        <label>Role: <span class="required">*</span></label>
                        <select name="role" id="role" onchange="checkRole()">
                            <option value="">Select Role</option>
                            <option value="manager">Manager</option>
                            <option value="staff">Staff</option>
                            <option value="veterinarian">Veterinarian</option>
                        </select>
                        <p class="error-msg" id="roleError"></p>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Username: <span class="required">*</span></label>
                        <input type="text" name="username" id="username" onblur="checkUsernameAvailability()">
                        <p class="error-msg" id="usernameError"></p>
                        <p class="success-msg" id="usernameSuccess"></p>
                    </div>

                    <div class="form-group">
                        <label>Email: <span class="required">*</span></label>
                        <input type="text" name="email" id="email" onblur="checkEmailAvailability()">
                        <p class="error-msg" id="emailError"></p>
                        <p class="success-msg" id="emailSuccess"></p>
                    </div>
                </div>

                <div class="form-group">
                    <label>Phone: <span class="required">*</span></label>
                    <input type="text" name="phone" id="phone" placeholder="01XXXXXXXXX" onblur="checkPhone()">
                    <p class="error-msg" id="phoneError"></p>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password: <span class="required">*</span></label>
                        <input type="password" name="password" id="password" onblur="checkPasswordReg()">
                        <p class="error-msg" id="passwordError"></p>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password: <span class="required">*</span></label>
                        <input type="password" name="confirm_password" id="confirm_password" onblur="checkConfirmPassword()">
                        <p class="error-msg" id="confirmPasswordError"></p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="inline-label">
                        <input type="checkbox" name="terms" id="terms" value="yes" onclick="checkTerms()">
                        I accept the terms and conditions
                    </label>
                    <p class="error-msg" id="termsError"></p>
                </div>

                <div class="alert alert-info">Every new account must be approved by the admin before login.</div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Register</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>

                <div class="form-group">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </form>
        </div>
    </div>
</body>
</html>