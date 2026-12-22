<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/waterModel.php');

header('Content-Type: application/json');

if(!canManage('health')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

// When the upload is bigger than post_max_size, PHP empties $_POST
if(empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0){
    echo json_encode(['success' => false, 'errors' => ['photo' => 'The image is too large! Maximum size is 2 MB.']]);
    exit();
}

// Form data comes as JSON text in "data", the image (optional) comes in "photo"
$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$record_date = isset($decoded['record_date']) ? trim($decoded['record_date']) : '';
$symptom = isset($decoded['symptom']) ? trim($decoded['symptom']) : '';
$description = isset($decoded['description']) ? trim($decoded['description']) : '';

// Validation (error message for each field)
$errors = [];

if($pond_id <= 0 || !pondExists($pond_id)){
    $errors['pond_id'] = "Please select a pond!";
} elseif(!isActivePond($pond_id)){
    $errors['pond_id'] = "Health observations can only be recorded for active ponds!";
}

if($record_date == "" || !isValidDate($record_date)){
    $errors['record_date'] = "Please enter a valid observation date!";
} elseif($record_date > getDbToday()){
    $errors['record_date'] = "Observation date cannot be in the future!";
}

if($symptom == "" || !in_array($symptom, getSymptomOptions())){
    $errors['symptom'] = "Please select a symptom!";
}

if($description == ""){
    $errors['description'] = "Notes are required!";
} elseif(strlen($description) > 1000){
    $errors['description'] = "Notes must be 1000 characters or less!";
}

// Photo (optional): JPG, PNG or WEBP, maximum 2 MB, must really be an image
$hasPhoto = isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE;
$extension = '';

if($hasPhoto){
    $file = $_FILES['photo'];
    $allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    if($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE){
        $errors['photo'] = "The image is too large! Maximum size is 2 MB.";
    } elseif($file['error'] != UPLOAD_ERR_OK){
        $errors['photo'] = "The image could not be uploaded. Please try again.";
    } elseif($file['size'] > 2 * 1024 * 1024){
        $errors['photo'] = "The image is too large! Maximum size is 2 MB.";
    } else {
        // Check the real file content, not only the file name
        $imageInfo = @getimagesize($file['tmp_name']);

        if($imageInfo === false || !isset($allowedTypes[$imageInfo[2]])){
            $errors['photo'] = "Only JPG, PNG or WEBP images are allowed!";
        } else {
            $extension = $allowedTypes[$imageInfo[2]];
        }
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

// Save the image with a safe random name
$photoName = "";

if($hasPhoto){
    $folder = __DIR__ . '/../asset/uploads/health/';

    if(!is_dir($folder)){
        mkdir($folder, 0777, true);
    }

    $photoName = 'health_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

    if(!move_uploaded_file($file['tmp_name'], $folder . $photoName)){
        echo json_encode(['success' => false, 'errors' => ['photo' => 'The image could not be saved. Please try again.']]);
        exit();
    }
}

$healthData = [
    'pond_id' => $pond_id,
    'record_date' => $record_date,
    'symptom' => $symptom,
    'description' => $description,
    'photo' => $photoName,
    'created_by' => $_SESSION['user_id']
];

$newId = addHealthRecord($healthData);

if($newId !== false){
    echo json_encode(['success' => true, 'message' => 'Health observation saved! You can now add a treatment for it.']);
} else {
    // Do not keep an image that has no record
    if($photoName != ""){
        unlink($folder . $photoName);
    }
    echo json_encode(['success' => false, 'message' => 'Failed to save health observation!']);
}
?>