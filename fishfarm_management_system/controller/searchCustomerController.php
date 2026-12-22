<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/customerModel.php');

// Ajax controller: returns the customer table
if(!canAccess('sales')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$keyword = isset($decoded['keyword']) ? trim($decoded['keyword']) : '';
$category = isset($decoded['category']) ? trim($decoded['category']) : '';

$customers = searchCustomers($keyword, $category);

if(count($customers) == 0){
    echo "<div class='alert alert-info'>No customers found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Name</th><th>Phone</th><th>Email</th><th>Category</th><th>Address</th><th>Sales</th><th>Total Due (Tk)</th><th>Actions</th>";
echo "</tr>";

foreach($customers as $customer){
    $id = (int)$customer['id'];

    echo "<tr>";
    echo "<td>" . e($customer['customer_name']) . "</td>";
    echo "<td>" . e($customer['phone']) . "</td>";
    echo "<td>" . e($customer['email'] ? $customer['email'] : '-') . "</td>";
    echo "<td>" . e(ucfirst($customer['category'])) . "</td>";
    echo "<td>" . e($customer['address'] ? $customer['address'] : '-') . "</td>";
    echo "<td>" . (int)$customer['sale_count'] . "</td>";
    echo "<td>" . number_format($customer['total_due'], 2) . "</td>";

    echo "<td>";
    echo "<button class='btn btn-secondary btn-small' onclick='viewCustomer({$id})'>View</button>";
    if(canManage('sales')){
        echo "<button class='btn btn-primary btn-small' onclick='openEditCustomer({$id})'>Edit</button>";
    }
    echo "</td>";

    echo "</tr>";
}

echo "</table>";
?>