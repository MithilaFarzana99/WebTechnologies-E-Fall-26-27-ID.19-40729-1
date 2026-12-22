<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/settingsModel.php');

header('Content-Type: application/json');

// Only the admin can reset the sample data
if(!canManage('resetData')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$confirm_text = isset($decoded['confirm_text']) ? trim((string)$decoded['confirm_text']) : '';

// The admin must type RESET (checked here again, not only in the browser)
if($confirm_text !== 'RESET'){
    echo json_encode(['success' => false, 'errors' => ['confirm_text' => 'Type RESET (capital letters) to confirm!']]);
    exit();
}

$result = resetSampleData();

if($result['success']){
    $message = "Sample data restored! All farm records (ponds, fish stock, feed, water and health, harvest, inventory, sales, expenses and employees) are back to the original sample data. User accounts were not changed.";

    if($result['photos_deleted'] > 0){
        $message .= " " . $result['photos_deleted'] . " uploaded photo(s) were removed.";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} elseif($result['error'] == 'missing_file'){
    echo json_encode(['success' => false, 'message' => 'The file model/sample_data.sql was not found! Nothing was changed.']);
} else {
    echo json_encode(['success' => false, 'message' => 'The reset failed! Nothing was changed.']);
}
?>