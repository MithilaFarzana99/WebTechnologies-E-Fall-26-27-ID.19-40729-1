<?php
require_once(__DIR__ . '/db.php');

function fetchCustomerRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Allowed customer categories (dropdown list + server check)
function getCustomerCategories(){
    return ['retail', 'wholesale', 'restaurant'];
}

function getCustomerById($customer_id){
    $con = getConnection();
    $customer_id = (int)$customer_id;

    $sql = "SELECT id, customer_name, phone, email, category, address, created_at FROM customers WHERE id = {$customer_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

function getCustomerCount(){
    $con = getConnection();

    $result = mysqli_query($con, "SELECT COUNT(*) FROM customers");

    if($result){
        $row = mysqli_fetch_row($result);
        if($row){
            return (int)$row[0];
        }
    }
    return 0;
}

// All customers (used for the dropdown lists)
function getAllCustomers(){
    $con = getConnection();

    return fetchCustomerRows($con, "SELECT id, customer_name, phone FROM customers ORDER BY customer_name, id");
}

// Search customers by name or phone + category (with the number of sales and the total due)
function searchCustomers($keyword, $category){
    $con = getConnection();
    $keyword = mysqli_real_escape_string($con, $keyword);

    $sql = "SELECT c.id, c.customer_name, c.phone, c.email, c.category, c.address,
            (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id) AS sale_count,
            (SELECT IFNULL(SUM(s2.due_amount), 0) FROM sales s2 WHERE s2.customer_id = c.id) AS total_due
            FROM customers c
            WHERE 1 = 1";

    if($keyword != ""){
        $sql .= " AND (c.customer_name LIKE '%{$keyword}%' OR c.phone LIKE '%{$keyword}%')";
    }

    if(in_array($category, getCustomerCategories(), true)){
        $sql .= " AND c.category = '{$category}'";
    }

    $sql .= " ORDER BY c.customer_name, c.id";

    return fetchCustomerRows($con, $sql);
}

// Is this phone number already used? (exclude_id = the customer being edited, 0 when adding)
function checkCustomerPhoneExists($phone, $exclude_id){
    $con = getConnection();
    $phone = mysqli_real_escape_string($con, $phone);
    $exclude_id = (int)$exclude_id;

    $result = mysqli_query($con, "SELECT id FROM customers WHERE phone = '{$phone}' AND id != {$exclude_id}");

    if($result && mysqli_num_rows($result) > 0){
        return true;
    }
    return false;
}

function addCustomer($data){
    $con = getConnection();

    if(!in_array($data['category'], getCustomerCategories(), true)){
        return false;
    }

    $customer_name = mysqli_real_escape_string($con, $data['customer_name']);
    $phone = mysqli_real_escape_string($con, $data['phone']);
    $category = $data['category'];

    if($data['email'] == ""){
        $email = "NULL";
    } else {
        $email = "'" . mysqli_real_escape_string($con, $data['email']) . "'";
    }

    if($data['address'] == ""){
        $address = "NULL";
    } else {
        $address = "'" . mysqli_real_escape_string($con, $data['address']) . "'";
    }

    $sql = "INSERT INTO customers (customer_name, phone, email, category, address)
            VALUES ('{$customer_name}', '{$phone}', {$email}, '{$category}', {$address})";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

function updateCustomer($customer_id, $data){
    $con = getConnection();
    $customer_id = (int)$customer_id;

    if(!in_array($data['category'], getCustomerCategories(), true)){
        return false;
    }

    $customer_name = mysqli_real_escape_string($con, $data['customer_name']);
    $phone = mysqli_real_escape_string($con, $data['phone']);
    $category = $data['category'];

    if($data['email'] == ""){
        $email = "NULL";
    } else {
        $email = "'" . mysqli_real_escape_string($con, $data['email']) . "'";
    }

    if($data['address'] == ""){
        $address = "NULL";
    } else {
        $address = "'" . mysqli_real_escape_string($con, $data['address']) . "'";
    }

    $sql = "UPDATE customers SET customer_name = '{$customer_name}', phone = '{$phone}', email = {$email},
            category = '{$category}', address = {$address}
            WHERE id = {$customer_id}";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}
?>