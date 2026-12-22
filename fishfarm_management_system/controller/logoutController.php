<?php
require_once('../config.php');
startSession();

 
session_unset();
session_destroy();

 
setcookie(COOKIE_STATUS, '', time() - 3600, '/');

header('location: ../view/login.php?success=logout');
?>