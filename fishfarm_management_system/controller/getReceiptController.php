<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/salesModel.php');

 
if(!canAccess('sales')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$sale_id = isset($decoded['sale_id']) ? (int)$decoded['sale_id'] : 0;

$sale = getSaleById($sale_id);

if(!$sale){
    echo "<div class='alert alert-error'>Sale not found!</div>";
    exit();
}

if($sale['payment_status'] == 'paid'){
    $statusText = "Paid in full";
} elseif($sale['payment_status'] == 'partial'){
    $statusText = "Partially paid";
} else {
    $statusText = "Not paid (due)";
}

echo "<div class='receipt'>";
echo "<h2 class='receipt-title'>" . e(APP_NAME) . "</h2>";
echo "<p class='receipt-sub'>Fish Sales Receipt</p>";

echo "<div class='receipt-meta'>";
echo "<span><strong>Receipt No:</strong> " . e(getReceiptNumber($sale['id'])) . "</span>";
echo "<span><strong>Date:</strong> " . e($sale['sale_date']) . "</span>";
echo "</div>";

echo "<p><strong>Customer:</strong> " . e($sale['customer_name']) . "</p>";
echo "<p><strong>Phone:</strong> " . e($sale['phone']) . "</p>";
if($sale['address']){
    echo "<p><strong>Address:</strong> " . e($sale['address']) . "</p>";
}

echo "<table>";
echo "<tr><th>Item</th><th>Weight (kg)</th><th>Price per kg (Tk)</th><th>Amount (Tk)</th></tr>";
echo "<tr>";
echo "<td>" . e($sale['species_name']) . "</td>";
echo "<td>" . number_format($sale['weight_kg'], 2) . "</td>";
echo "<td>" . number_format($sale['price_per_kg'], 2) . "</td>";
echo "<td>" . number_format($sale['total_amount'], 2) . "</td>";
echo "</tr>";
echo "<tr><td colspan='3'><strong>Total</strong></td><td><strong>" . number_format($sale['total_amount'], 2) . "</strong></td></tr>";
echo "<tr><td colspan='3'>Paid</td><td>" . number_format($sale['paid_amount'], 2) . "</td></tr>";
echo "<tr><td colspan='3'><strong>Due</strong></td><td><strong>" . number_format($sale['due_amount'], 2) . "</strong></td></tr>";
echo "</table>";

echo "<p><strong>Payment status:</strong> " . e($statusText) . "</p>";
if($sale['full_name']){
    echo "<p><strong>Recorded by:</strong> " . e($sale['full_name']) . "</p>";
}
echo "<p class='receipt-note'>Thank you for your purchase!</p>";
echo "</div>";
?>