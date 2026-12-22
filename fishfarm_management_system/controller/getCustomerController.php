<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/customerModel.php');

header('Content-Type: application/json');

 
if(!canManage('sales')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$customer_id = isset($decoded['customer_id']) ? (int)$decoded['customer_id'] : 0;

$customer = getCustomerById($customer_id);

if($customer){
    echo json_encode(['success' => true, 'customer' => $customer]);
} else {
    echo json_encode(['success' => false, 'message' => 'Customer not found!']);
}
?>