<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/customerModel.php');
require_once('../model/salesModel.php');

 
if(!canAccess('sales')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$customer_id = isset($decoded['customer_id']) ? (int)$decoded['customer_id'] : 0;

$customer = getCustomerById($customer_id);

if(!$customer){
    echo "<div class='alert alert-error'>Customer not found!</div>";
    exit();
}

$totals = getSalesTotals($customer_id, '', '', '');
$limit = 100;
$sales = searchSales($customer_id, '', '', '', $limit);

echo "<div class='details-box'>";
echo "<h3>" . e($customer['customer_name']) . "</h3>";
echo "<p><strong>Phone:</strong> " . e($customer['phone']) . "</p>";
echo "<p><strong>Email:</strong> " . e($customer['email'] ? $customer['email'] : '-') . "</p>";
echo "<p><strong>Category:</strong> " . e(ucfirst($customer['category'])) . "</p>";
echo "<p><strong>Address:</strong> " . e($customer['address'] ? $customer['address'] : '-') . "</p>";
echo "<p><strong>Customer since:</strong> " . e(substr($customer['created_at'], 0, 10)) . "</p>";

echo "<div class='chips'>";
echo "<span class='chip'>Sales: <strong>" . (int)$totals['total_records'] . "</strong></span>";
echo "<span class='chip'>Total purchases: <strong>Tk " . number_format($totals['total_amount'], 2) . "</strong></span>";
echo "<span class='chip'>Paid: <strong>Tk " . number_format($totals['paid_amount'], 2) . "</strong></span>";
echo "<span class='chip'>Outstanding due: <strong>Tk " . number_format($totals['due_amount'], 2) . "</strong></span>";
echo "</div>";

echo "<h3>Sales</h3>";

if(count($sales) == 0){
    echo "<div class='alert alert-info'>This customer has no sales yet.</div>";
} else {
    echo "<table>";
    echo "<tr><th>Date</th><th>Species</th><th>Weight (kg)</th><th>Total (Tk)</th><th>Paid (Tk)</th><th>Due (Tk)</th><th>Status</th></tr>";

    foreach($sales as $sale){
        if($sale['payment_status'] == 'paid'){
            $statusText = "<span class='status status-approved'>Paid</span>";
        } elseif($sale['payment_status'] == 'partial'){
            $statusText = "<span class='status condition-average'>Partial</span>";
        } else {
            $statusText = "<span class='status status-rejected'>Due</span>";
        }

        echo "<tr>";
        echo "<td>" . e($sale['sale_date']) . "</td>";
        echo "<td>" . e($sale['species_name']) . "</td>";
        echo "<td>" . number_format($sale['weight_kg'], 2) . "</td>";
        echo "<td>" . number_format($sale['total_amount'], 2) . "</td>";
        echo "<td>" . number_format($sale['paid_amount'], 2) . "</td>";
        echo "<td>" . number_format($sale['due_amount'], 2) . "</td>";
        echo "<td>" . $statusText . "</td>";
        echo "</tr>";
    }

    echo "</table>";

    if((int)$totals['total_records'] > $limit){
        echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " sales.</p>";
    }
}

echo "</div>";
?>