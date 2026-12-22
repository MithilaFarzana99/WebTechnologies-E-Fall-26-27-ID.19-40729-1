<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/settingsModel.php');

header('Content-Type: application/json');

if(!canManage('settings')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$currency = isset($decoded['currency']) ? trim((string)$decoded['currency']) : '';
$weight = isset($decoded['weight']) ? trim((string)$decoded['weight']) : '';

// Only the listed choices are allowed
$currencies = getCurrencyOptions();
$weights = getWeightOptions();

if(!isset($currencies[$currency]) || !isset($weights[$weight])){
    echo json_encode(['success' => false, 'message' => 'Invalid choice!']);
    exit();
}

$cookie_life = time() + (86400 * 365);

// The default choice means "no cookie"
if($currency == 'tk'){
    setcookie(COOKIE_CURRENCY, '', ['expires' => time() - 3600, 'path' => '/']);
} else {
    setcookie(COOKIE_CURRENCY, $currency, ['expires' => $cookie_life, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

if($weight == 'kg'){
    setcookie(COOKIE_WEIGHT, '', ['expires' => time() - 3600, 'path' => '/']);
} else {
    setcookie(COOKIE_WEIGHT, $weight, ['expires' => $cookie_life, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

// The page shows the matching message after it reloads
$saved = ($currency == 'tk' && $weight == 'kg') ? 'defaults' : 'preferences';

echo json_encode(['success' => true, 'saved' => $saved]);
?>