<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/feedModel.php');

header('Content-Type: application/json');

 
if(!canManage('feed')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$item_id = isset($decoded['item_id']) ? (int)$decoded['item_id'] : 0;

$item = getFeedInventoryItem($item_id);

if($item){
    echo json_encode(['success' => true, 'quantity' => $item['quantity']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Feed item not found!']);
}
?>