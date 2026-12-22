<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/salesModel.php');
require_once('../model/financeModel.php');

// Ajax controller: returns the 3 cards, the profit result and the category table for the period
if(!canAccess('finance')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$from = isset($decoded['from']) ? trim((string)$decoded['from']) : '';
$to = isset($decoded['to']) ? trim((string)$decoded['to']) : '';

// Date filters must be real dates and the end date cannot be before the start date
if(($from != "" && !isValidDate($from)) || ($to != "" && !isValidDate($to))){
    echo "<div class='alert alert-error'>Please enter valid dates!</div>";
    exit();
}

if($from != "" && $to != "" && $to < $from){
    echo "<div class='alert alert-error'>End date must not be before the start date!</div>";
    exit();
}

// Income = recorded sales (total of the sales), Expense = recorded expenses (all in whole hundredths)
$sales = getSalesTotals(0, '', $from, $to);
$expenseTotals = getExpenseTotals('', '', $from, $to);

$income100 = toHundredths((string)$sales['total_amount']);
$expense100 = toHundredths((string)$expenseTotals['total_amount']);
$net100 = $income100 - $expense100;

$periodText = "all time";
if($from != "" && $to != ""){
    $periodText = $from . " to " . $to;
} elseif($from != ""){
    $periodText = "from " . $from;
} elseif($to != ""){
    $periodText = "up to " . $to;
}

echo "<h3>Financial Summary - " . e($periodText) . "</h3>";

// Cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Income</h3>";
echo "<div class='card-number'>Tk " . number_format($income100 / 100, 2) . "</div>";
echo "<p>" . (int)$sales['total_records'] . " sales | received Tk " . number_format($sales['paid_amount'], 2) . ", dues Tk " . number_format($sales['due_amount'], 2) . "</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Expense</h3>";
echo "<div class='card-number'>Tk " . number_format($expense100 / 100, 2) . "</div>";
echo "<p>" . (int)$expenseTotals['total_records'] . " expense records</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Estimated Net Profit</h3>";
if($net100 < 0){
    echo "<div class='card-number' style='color:#cc0000;'>Tk " . number_format($net100 / 100, 2) . "</div>";
} else {
    echo "<div class='card-number'>Tk " . number_format($net100 / 100, 2) . "</div>";
}
echo "<p>income - expense</p>";
echo "</div>";

echo "</div>";

// Profit result with the formula
if($net100 >= 0){
    $resultClass = "alert-success";
    $resultWord = "profit";
} else {
    $resultClass = "alert-error";
    $resultWord = "loss";
}

echo "<div class='alert " . $resultClass . "'>";
echo "<strong>Net profit = Income - Expense:</strong> Tk " . number_format($income100 / 100, 2) . " - Tk " . number_format($expense100 / 100, 2);
echo " = <strong>Tk " . number_format($net100 / 100, 2) . "</strong> (" . $resultWord . ")";
echo "</div>";

echo "<div class='alert alert-info'>Income is the total of the recorded sales (it includes unpaid dues of Tk " . number_format($sales['due_amount'], 2) . "). Estimated harvest values are never counted as income. Expenses are the records entered on this page. Feed and stocking costs from other pages are not added here automatically, so nothing is counted twice.</div>";

// Category table (all 7 categories, in a fixed order)
$byCategory = [];
foreach(getExpenseCategories() as $category){
    $byCategory[$category] = ['record_count' => 0, 'total_amount' => 0];
}

foreach(getExpenseTotalsByCategory($from, $to) as $row){
    if(isset($byCategory[$row['category']])){
        $byCategory[$row['category']] = $row;
    }
}

echo "<h3>Expense by Category</h3>";
echo "<table>";
echo "<tr><th>Category</th><th>Records</th><th>Amount (Tk)</th><th>Share of Expense</th></tr>";

foreach($byCategory as $category => $row){
    $amount100 = toHundredths((string)$row['total_amount']);

    if($expense100 > 0){
        $shareText = number_format($amount100 * 100 / $expense100, 1) . "%";
    } else {
        $shareText = "-";
    }

    echo "<tr>";
    echo "<td>" . e(ucfirst($category)) . "</td>";
    echo "<td>" . (int)$row['record_count'] . "</td>";
    echo "<td>" . number_format($amount100 / 100, 2) . "</td>";
    echo "<td>" . $shareText . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td><strong>Total</strong></td>";
echo "<td><strong>" . (int)$expenseTotals['total_records'] . "</strong></td>";
echo "<td><strong>" . number_format($expense100 / 100, 2) . "</strong></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";
?>