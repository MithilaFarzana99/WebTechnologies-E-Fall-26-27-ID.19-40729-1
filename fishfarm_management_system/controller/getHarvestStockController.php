<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/stockModel.php');

header('Content-Type: application/json');

 
if(!canManage('harvest')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;

if($pond_id <= 0 || $species_id <= 0){
    echo json_encode(['success' => false, 'message' => 'Select a pond and a species!']);
    exit();
}

$estimates = getStockEstimates($pond_id, $species_id);

if(count($estimates) == 0){
     
    echo json_encode(['success' => true, 'has_stock' => false]);
} else {
    echo json_encode(['success' => true, 'has_stock' => true, 'estimate' => (int)$estimates[0]['estimate']]);
}
?>