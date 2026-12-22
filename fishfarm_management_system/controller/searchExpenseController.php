<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/financeModel.php');

// Ajax controller: returns the totals chips + expense table
if(!canAccess('finance')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$category = isset($decoded['category']) ? trim((string)$decoded['category']) : '';
$pond = isset($decoded['pond_id']) ? trim((string)$decoded['pond_id']) : '';
$from = isset($decoded['from']) ? trim((string)$decoded['from']) : '';
$to = isset($decoded['to']) ? trim((string)$decoded['to']) : '';

// Pond filter: '' = all ponds, 'general' = no pond, a number = that pond (anything else = all)
if($pond != 'general' && !ctype_digit($pond)){
    $pond = '';
}
if($pond === '0'){
    $pond = '';
}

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
$totals = getExpenseTotals($category, $pond, $from, $to);

// Chips: the pond subtotal never includes general expenses, and the general total stays visible
echo "<div class='chips'>";
echo "<span class='chip'>Records: <strong>" . (int)$totals['total_records'] . "</strong></span>";

if($pond == ''){
    $assigned = getExpenseTotals($category, 'assigned', $from, $to);
    $general = getExpenseTotals($category, 'general', $from, $to);

    echo "<span class='chip'>Total: <strong>Tk " . number_format($totals['total_amount'], 2) . "</strong></span>";
    echo "<span class='chip'>Pond expenses: <strong>Tk " . number_format($assigned['total_amount'], 2) . "</strong></span>";
    echo "<span class='chip'>General expenses (no pond): <strong>Tk " . number_format($general['total_amount'], 2) . "</strong></span>";
} elseif($pond == 'general'){
    echo "<span class='chip'>General expenses (no pond): <strong>Tk " . number_format($totals['total_amount'], 2) . "</strong></span>";
} else {
    $general = getExpenseTotals($category, 'general', $from, $to);

    echo "<span class='chip'>Pond subtotal: <strong>Tk " . number_format($totals['total_amount'], 2) . "</strong></span>";
    echo "<span class='chip'>General expenses (not in the pond subtotal): <strong>Tk " . number_format($general['total_amount'], 2) . "</strong></span>";
}

echo "</div>";

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No expenses found.</div>";
    exit();
}

$expenses = searchExpenses($category, $pond, $from, $to, $limit);

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Category</th><th>Pond</th><th>Amount (Tk)</th><th>Description</th><th>Recorded By</th>";
echo "</tr>";

foreach($expenses as $expense){
    $pondText = $expense['pond_name'] ? e($expense['pond_name']) : "<em>General</em>";

    echo "<tr>";
    echo "<td>" . e($expense['expense_date']) . "</td>";
    echo "<td>" . e(ucfirst($expense['category'])) . "</td>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . number_format($expense['amount'], 2) . "</td>";
    echo "<td>" . e($expense['description']) . "</td>";
    echo "<td>" . e($expense['full_name'] ? $expense['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Subtotal</strong></td>";
echo "<td><strong>" . number_format($totals['total_amount'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";

if((int)$totals['total_records'] > $limit){
    echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " expenses. The subtotal includes all matching expenses. Use the filters to narrow the list.</p>";
}
?>