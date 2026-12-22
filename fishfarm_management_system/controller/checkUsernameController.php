<?php
require_once('../model/loginModel.php');

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$username = isset($decoded['username']) ? trim($decoded['username']) : '';

$exists = checkUsernameExists($username);

$response = ['exists' => $exists];

header('Content-Type: application/json');
echo json_encode($response);
?>