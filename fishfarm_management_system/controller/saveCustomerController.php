<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/customerModel.php');

header('Content-Type: application/json');

// One controller for Add (customer_id = 0) and Edit (customer_id > 0)
if(!canManage('sales')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$customer_id = isset($decoded['customer_id']) ? (int)$decoded['customer_id'] : 0;
$customer_name = isset($decoded['customer_name']) ? trim($decoded['customer_name']) : '';
$phone = isset($decoded['phone']) ? trim($decoded['phone']) : '';
$email = isset($decoded['email']) ? trim($decoded['email']) : '';
$category = isset($decoded['category']) ? trim($decoded['category']) : '';
$address = isset($decoded['address']) ? trim($decoded['address']) : '';

// When editing, the customer must exist
if($customer_id > 0 && !getCustomerById($customer_id)){
    echo json_encode(['success' => false, 'message' => 'Customer not found!']);
    exit();
}

// Validation (error message for each field)
$errors = [];

if($customer_name == ""){
    $errors['customer_name'] = "Customer name is required!";
} elseif(strlen($customer_name) > 150){
    $errors['customer_name'] = "Customer name must be 150 characters or less!";
}

if($phone == ""){
    $errors['phone'] = "Phone is required!";
} elseif(strlen($phone) != 11 || !ctype_digit($phone) || substr($phone, 0, 2) != '01'){
    $errors['phone'] = "Phone must be 11 digits and start with 01!";
} elseif(checkCustomerPhoneExists($phone, $customer_id)){
    $errors['phone'] = "A customer with this phone number already exists!";
}

// Email is optional, but it must be valid when it is filled in
if($email != ""){
    if(strlen($email) > 150){
        $errors['email'] = "Email must be 150 characters or less!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = "Invalid email format!";
    }
}

if(!in_array($category, getCustomerCategories(), true)){
    $errors['category'] = "Please select a category!";
}

if(strlen($address) > 255){
    $errors['address'] = "Address must be 255 characters or less!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$customerData = [
    'customer_name' => $customer_name,
    'phone' => $phone,
    'email' => $email,
    'category' => $category,
    'address' => $address
];

if($customer_id > 0){
    $status = updateCustomer($customer_id, $customerData);
    $message = "Customer updated successfully!";
} else {
    $status = addCustomer($customerData);
    $message = "Customer added successfully!";
}

if($status){
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save customer!']);
}
?>