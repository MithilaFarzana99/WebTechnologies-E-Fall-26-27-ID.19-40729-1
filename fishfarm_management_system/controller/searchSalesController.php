<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/salesModel.php');

// Ajax controller: returns the totals chips + sales table
if(!canAccess('sales')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$customer_id = isset($decoded['customer_id']) ? (int)$decoded['customer_id'] : 0;
$status = isset($decoded['status']) ? trim($decoded['status']) : '';
$from = isset($decoded['from']) ? trim($decoded['from']) : '';
$to = isset($decoded['to']) ? trim($decoded['to']) : '';

// Date filters must be real dates and the end date cannot be before the start date
if(($from != "" && !isValidDate($from)) || ($to != "" && !isValidDate($to))){
    echo "<div class='alert alert-error'>Please enter valid dates!</div>";
    exit();
}

if($from != "" && $to != "" && $to < $from){
    echo "<div class='alert alert-error'>End date must not be before the start date!</div>";
    exit();
}

$limit = 500;
$sales = searchSales($customer_id, $status, $from, $to, $limit);
$totals = getSalesTotals($customer_id, $status, $from, $to);

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No sales found.</div>";
    exit();
}

// Totals of the sales that match the filters
echo "<div class='chips'>";
echo "<span class='chip'>Sales: <strong>" . (int)$totals['total_records'] . "</strong></span>";
echo "<span class='chip'>Weight: <strong>" . number_format($totals['total_kg'], 2) . " kg</strong></span>";
echo "<span class='chip'>Total: <strong>Tk " . number_format($totals['total_amount'], 2) . "</strong></span>";
echo "<span class='chip'>Paid: <strong>Tk " . number_format($totals['paid_amount'], 2) . "</strong></span>";
echo "<span class='chip'>Outstanding dues: <strong>Tk " . number_format($totals['due_amount'], 2) . "</strong></span>";
echo "</div>";

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Customer</th><th>Species</th><th>Weight (kg)</th><th>Price/kg (Tk)</th><th>Total (Tk)</th><th>Paid (Tk)</th><th>Due (Tk)</th><th>Status</th><th>Receipt</th>";
echo "</tr>";

foreach($sales as $sale){
    $id = (int)$sale['id'];

    if($sale['payment_status'] == 'paid'){
        $statusText = "<span class='status status-approved'>Paid</span>";
    } elseif($sale['payment_status'] == 'partial'){
        $statusText = "<span class='status condition-average'>Partial</span>";
    } else {
        $statusText = "<span class='status status-rejected'>Due</span>";
    }

    echo "<tr>";
    echo "<td>" . e($sale['sale_date']) . "</td>";
    echo "<td>" . e($sale['customer_name']) . "</td>";
    echo "<td>" . e($sale['species_name']) . "</td>";
    echo "<td>" . number_format($sale['weight_kg'], 2) . "</td>";
    echo "<td>" . number_format($sale['price_per_kg'], 2) . "</td>";
    echo "<td>" . number_format($sale['total_amount'], 2) . "</td>";
    echo "<td>" . number_format($sale['paid_amount'], 2) . "</td>";
    echo "<td>" . number_format($sale['due_amount'], 2) . "</td>";
    echo "<td>" . $statusText . "</td>";
    echo "<td><button class='btn btn-secondary btn-small' onclick='openReceipt({$id})'>Receipt</button></td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totals['total_kg'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td><strong>" . number_format($totals['total_amount'], 2) . "</strong></td>";
echo "<td><strong>" . number_format($totals['paid_amount'], 2) . "</strong></td>";
echo "<td><strong>" . number_format($totals['due_amount'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";

if((int)$totals['total_records'] > $limit){
    echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " sales. Totals include all matching sales. Use the filters to narrow the list.</p>";
}
?>