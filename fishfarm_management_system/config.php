<?php
// Project configuration

 
define('BASE_URL', '/T/fishfarm/');
define('APP_NAME', 'AquaFarm');

 
define('SESSION_NAME', 'fishfarm_session');
define('COOKIE_STATUS', 'fishfarm_status');
define('COOKIE_REMEMBER', 'fishfarm_remember');

 
define('COOKIE_CURRENCY', 'fishfarm_currency');
define('COOKIE_WEIGHT', 'fishfarm_weight');

 
define('WATER_PH_MIN', 6.5);
define('WATER_PH_MAX', 8.5);
define('WATER_TEMP_MIN', 20);
define('WATER_TEMP_MAX', 32);
define('WATER_OXYGEN_MIN', 5);

 
function startSession(){
    if(session_status() == PHP_SESSION_NONE){
        session_name(SESSION_NAME);
        session_start();
    }
}
 
function e($text){
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

 
function isPlainNumber($value){
    $value = trim((string)$value);

    if($value == "" || substr_count($value, '.') > 1){
        return false;
    }
    if(!ctype_digit(str_replace('.', '', $value))){
        return false;
    }
    return true;
}

 
function isSignedNumber($value){
    $value = trim((string)$value);

    if(substr($value, 0, 1) == '-'){
        $value = substr($value, 1);
    }
    return isPlainNumber($value);
}
 
function isPositiveNumber($value){
    if(!isPlainNumber($value)){
        return false;
    }
    return (float)$value > 0;
}
 
function isNonNegativeNumber($value){
    return isPlainNumber($value);
}
 
function hasMaxTwoDecimals($value){
    $value = trim((string)$value);
    $pos = strpos($value, '.');

    if($pos === false){
        return true;
    }
    return (strlen($value) - $pos - 1) <= 2;
}

 
function toHundredths($value){
    $value = trim((string)$value);
    $parts = explode('.', $value);

    $whole = ($parts[0] == '') ? '0' : $parts[0];
    $fraction = isset($parts[1]) ? $parts[1] : '';
    $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);

    return (int)$whole * 100 + (int)$fraction;
}

 
function isValidDate($date){
    $date = (string)$date;

    if(strlen($date) != 10 || $date[4] != '-' || $date[7] != '-'){
        return false;
    }

    $year = substr($date, 0, 4);
    $month = substr($date, 5, 2);
    $day = substr($date, 8, 2);

    if(!ctype_digit($year) || !ctype_digit($month) || !ctype_digit($day)){
        return false;
    }
    return checkdate((int)$month, (int)$day, (int)$year);
}
?>