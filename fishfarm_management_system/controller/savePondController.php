<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/pondModel.php');

header('Content-Type: application/json');

// One controller for Add (pond_id = 0) and Edit (pond_id > 0)
if(!canManage('ponds')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$pond_name = isset($decoded['pond_name']) ? trim($decoded['pond_name']) : '';
$area = isset($decoded['area']) ? trim($decoded['area']) : '';
$depth = isset($decoded['depth']) ? trim($decoded['depth']) : '';
$capacity = isset($decoded['capacity']) ? trim($decoded['capacity']) : '';
$water_condition = isset($decoded['water_condition']) ? trim($decoded['water_condition']) : '';

// When editing, the pond must exist
if($pond_id > 0 && !getPondById($pond_id)){
    echo json_encode(['success' => false, 'message' => 'Pond not found!']);
    exit();
}

// Validation (error message for each field)
$errors = [];

if($pond_name == ""){
    $errors['pond_name'] = "Pond name is required!";
} elseif(strlen($pond_name) > 100){
    $errors['pond_name'] = "Pond name must be 100 characters or less!";
} elseif(checkPondNameExists($pond_name, $pond_id)){
    $errors['pond_name'] = "Pond name already exists!";
}

if(!isPositiveNumber($area)){
    $errors['area'] = "Area must be a number greater than 0!";
} elseif((float)$area > 100000){
    $errors['area'] = "Area is too large!";
}

if(!isPositiveNumber($depth)){
    $errors['depth'] = "Depth must be a number greater than 0!";
} elseif((float)$depth > 100){
    $errors['depth'] = "Depth cannot be more than 100 feet!";
}

if($capacity == "" || !ctype_digit($capacity) || (int)$capacity <= 0){
    $errors['capacity'] = "Capacity must be a whole number greater than 0!";
} elseif((int)$capacity > 10000000){
    $errors['capacity'] = "Capacity is too large!";
}

$allowed_conditions = ['good', 'average', 'poor'];
if(!in_array($water_condition, $allowed_conditions)){
    $errors['water_condition'] = "Please select a water condition!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$pondData = [
    'pond_name' => $pond_name,
    'area' => $area,
    'depth' => $depth,
    'capacity' => $capacity,
    'water_condition' => $water_condition
];

if($pond_id > 0){
    $status = updatePond($pond_id, $pondData);
    $message = "Pond updated successfully!";
} else {
    $status = addPond($pondData);
    $message = "Pond added successfully!";
}

if($status){
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save pond!']);
}
?>