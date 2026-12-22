<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/reportModel.php');

// Ajax controller: returns the revenue / expense / net profit cards and the month-by-month table
if(!canAccess('reports')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$filters = readReportFilters($decoded);
if($filters['error'] != ""){
    echo "<div class='alert alert-error'>" . e($filters['error']) . "</div>";
    exit();
}

$from = $filters['from'];
$to = $filters['to'];

$months = getMonthlyProfitLoss($from, $to);
$sales = getSalesTotals(0, '', $from, $to);

// Totals of all months (all in whole hundredths)
$revenue100 = 0;
$expense100 = 0;
$saleCount = 0;
$expenseCount = 0;

foreach($months as $month){
    $revenue100 += $month['revenue100'];
    $expense100 += $month['expense100'];
    $saleCount += $month['sale_count'];
    $expenseCount += $month['expense_count'];
}

$net100 = $revenue100 - $expense100;

echo "<h3>Monthly Profit and Loss - " . e(getReportPeriodText($from, $to)) . "</h3>";

// Cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Revenue</h3>";
echo "<div class='card-number'>Tk " . number_format($revenue100 / 100, 2) . "</div>";
echo "<p>" . $saleCount . " sales | received Tk " . number_format($sales['paid_amount'], 2) . ", dues Tk " . number_format($sales['due_amount'], 2) . "</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Expense</h3>";
echo "<div class='card-number'>Tk " . number_format($expense100 / 100, 2) . "</div>";
echo "<p>" . $expenseCount . " expense records</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Net Profit</h3>";
if($net100 < 0){
    echo "<div class='card-number' style='color:#cc0000;'>Tk " . number_format($net100 / 100, 2) . "</div>";
} else {
    echo "<div class='card-number'>Tk " . number_format($net100 / 100, 2) . "</div>";
}
echo "<p>revenue - expense</p>";
echo "</div>";

echo "</div>";

if(count($months) == 0){
    echo "<div class='alert alert-info'>No sales or expenses found for the selected period.</div>";
    exit();
}

// Profit result with the formula
if($net100 >= 0){
    $resultClass = "alert-success";
    $resultWord = "profit";
} else {
    $resultClass = "alert-error";
    $resultWord = "loss";
}

echo "<div class='alert " . $resultClass . "'>";
echo "<strong>Net profit = Revenue - Expense:</strong> Tk " . number_format($revenue100 / 100, 2) . " - Tk " . number_format($expense100 / 100, 2);
echo " = <strong>Tk " . number_format($net100 / 100, 2) . "</strong> (" . $resultWord . ")";
echo "</div>";

echo "<div class='alert alert-info'>Revenue is the total of the recorded sales (it includes unpaid dues of Tk " . number_format($sales['due_amount'], 2) . "). Estimated harvest values are never counted as revenue. Expenses are the records entered in Expense &amp; Profit. Sales are not recorded per pond, so this report always covers the whole farm, whatever pond is chosen in the filters.</div>";

// Month table
echo "<table data-title='Monthly Profit and Loss'>";
echo "<tr>";
echo "<th>Month</th><th>Sales Records</th><th>Revenue (Tk)</th><th>Expense Records</th><th>Expense (Tk)</th><th>Net Profit (Tk)</th>";
echo "</tr>";

foreach($months as $month){
    $label = date('F Y', strtotime($month['month'] . '-01'));

    echo "<tr>";
    echo "<td>" . e($label) . "</td>";
    echo "<td>" . (int)$month['sale_count'] . "</td>";
    echo reportNumberCell($month['revenue100'] / 100);
    echo "<td>" . (int)$month['expense_count'] . "</td>";
    echo reportNumberCell($month['expense100'] / 100);
    echo reportNumberCell($month['net100'] / 100, 2, true);
    echo "</tr>";
}

echo "<tr class='total-row'>";
echo "<td>Total</td>";
echo "<td>" . $saleCount . "</td>";
echo reportNumberCell($revenue100 / 100);
echo "<td>" . $expenseCount . "</td>";
echo reportNumberCell($expense100 / 100);
echo reportNumberCell($net100 / 100, 2, true);
echo "</tr>";
echo "</table>";
?>