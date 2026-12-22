<?php
// Shared layout (top part). Set $pageTitle and $activeMenu before including this file.
require_once(__DIR__ . '/../../model/settingsModel.php');

$pageTitle = isset($pageTitle) ? $pageTitle : APP_NAME;
$activeMenu = isset($activeMenu) ? $activeMenu : '';
$displayPrefs = getDisplayPreferences();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?=e($pageTitle)?> - <?=APP_NAME?></title>
    <link rel="stylesheet" href="<?=BASE_URL?>asset/css/style.css">
    <script>var BASE_URL = "<?=BASE_URL?>";</script>
    <script>var DISPLAY_PREFS = <?=json_encode(['currency' => $displayPrefs['currency_label'], 'weight' => $displayPrefs['weight_label']])?>;</script>
    <script src="<?=BASE_URL?>asset/js/validation.js"></script>
    <script src="<?=BASE_URL?>asset/js/ajax.js"></script>
    <script src="<?=BASE_URL?>asset/js/preferences.js"></script>
</head>
<body>
    <div class="topbar">
        <h2><?=APP_NAME?> - Fish Farm Management</h2>
        <div class="user-info">
            <span id="topbarName"><?=e($_SESSION['full_name'])?></span>
            <span class="role-badge"><?=e($_SESSION['role'])?></span>
            <a href="<?=BASE_URL?>controller/logoutController.php">Logout</a>
        </div>
    </div>

    <div class="layout">
        <?php require_once(__DIR__ . '/sidebar.php'); ?>

        <div class="content">