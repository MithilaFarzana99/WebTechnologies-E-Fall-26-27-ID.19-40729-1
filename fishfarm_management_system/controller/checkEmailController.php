<?php
require_once('../model/loginModel.php');

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$email = isset($decoded['email']) ? trim($decoded['email']) : '';

$exists = checkEmailExists($email);

$response = ['exists' => $exists];

header('Content-Type: application/json');
echo json_encode($response);
?>