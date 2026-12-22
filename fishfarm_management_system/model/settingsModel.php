<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

// ---------- Display preferences (saved in cookies of this browser) ----------

// Currency labels (code => label shown on the pages)
function getCurrencyOptions(){
    return ['tk' => 'Tk', 'bdt' => 'BDT', 'symbol' => "\u{09F3}"];
}

// Weight labels (code => label shown on the pages)
function getWeightOptions(){
    return ['kg' => 'kg', 'kilo' => 'kilo'];
}

// The saved choices (an unknown or missing cookie means the default)
function getDisplayPreferences(){
    $currencies = getCurrencyOptions();
    $weights = getWeightOptions();

    $currency_code = 'tk';
    if(isset($_COOKIE[COOKIE_CURRENCY]) && is_string($_COOKIE[COOKIE_CURRENCY]) && isset($currencies[$_COOKIE[COOKIE_CURRENCY]])){
        $currency_code = $_COOKIE[COOKIE_CURRENCY];
    }

    $weight_code = 'kg';
    if(isset($_COOKIE[COOKIE_WEIGHT]) && is_string($_COOKIE[COOKIE_WEIGHT]) && isset($weights[$_COOKIE[COOKIE_WEIGHT]])){
        $weight_code = $_COOKIE[COOKIE_WEIGHT];
    }

    return [
        'currency_code' => $currency_code,
        'currency_label' => $currencies[$currency_code],
        'weight_code' => $weight_code,
        'weight_label' => $weights[$weight_code]
    ];
}

// ---------- Profile ----------

function getProfile($user_id){
    $con = getConnection();
    $user_id = (int)$user_id;

    $sql = "SELECT id, full_name, username, email, phone, role, status, created_at FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $profile = false;
    if($result && mysqli_num_rows($result) == 1){
        $profile = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt);
    return $profile;
}

// Phone is optional ("" saves an empty phone)
function updateProfile($user_id, $full_name, $phone){
    $con = getConnection();
    $user_id = (int)$user_id;
    $phone_val = ($phone == "") ? null : $phone;

    $sql = "UPDATE users SET full_name = ?, phone = ? WHERE id = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $full_name, $phone_val, $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

// ---------- Password ----------

function getPasswordHash($user_id){
    $con = getConnection();
    $user_id = (int)$user_id;

    $sql = "SELECT password FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $hash = false;
    if($result && mysqli_num_rows($result) == 1){
        $row = mysqli_fetch_assoc($result);
        $hash = $row['password'];
    }
    mysqli_stmt_close($stmt);
    return $hash;
}

function updatePassword($user_id, $new_password){
    $con = getConnection();
    $user_id = (int)$user_id;
    $hash = password_hash($new_password, PASSWORD_DEFAULT);

    $sql = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "si", $hash, $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

// ---------- Reset sample data ----------

// Restores every farm table to the original sample records (model/sample_data.sql).
// User accounts are not changed. Everything runs in one transaction: if anything fails, nothing changes.
// Returns ['success' => true/false, 'error' => '', 'photos_deleted' => number]
function resetSampleData(){
    $file = __DIR__ . '/sample_data.sql';
    $sql = is_file($file) ? file_get_contents($file) : false;

    if($sql === false || trim($sql) == ""){
        return ['success' => false, 'error' => 'missing_file', 'photos_deleted' => 0];
    }

    $con = getConnection();
    mysqli_begin_transaction($con);

    $ok = mysqli_multi_query($con, $sql);

    if($ok){
        // Go through the result of every statement of the file
        do {
            $result = mysqli_store_result($con);
            if($result){
                mysqli_free_result($result);
            }
        } while(mysqli_more_results($con) && mysqli_next_result($con));

        // A statement that failed stops the loop and leaves an error
        if(mysqli_errno($con) != 0){
            $ok = false;
        }
    }

    if(!$ok){
        mysqli_rollback($con);
        return ['success' => false, 'error' => 'failed', 'photos_deleted' => 0];
    }

    mysqli_commit($con);
    mysqli_query($con, "SET FOREIGN_KEY_CHECKS = 1");

    // Remove the health photos that were uploaded after the sample data was created
    $folder = __DIR__ . '/../asset/uploads/health/';
    $deleted = 0;

    if(is_dir($folder)){
        foreach(scandir($folder) as $name){
            if(strpos($name, 'health_') === 0 && is_file($folder . $name)){
                if(unlink($folder . $name)){
                    $deleted++;
                }
            }
        }
    }

    return ['success' => true, 'error' => '', 'photos_deleted' => $deleted];
}
?>
