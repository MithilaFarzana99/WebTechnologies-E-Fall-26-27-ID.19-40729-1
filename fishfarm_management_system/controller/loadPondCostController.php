<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/financeModel.php');

// Ajax controller: returns the pond-wise expense table for the period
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

$allTotals = getExpenseTotals('', '', $from, $to);

echo "<h3>Pond-wise Costs</h3>";

if((int)$allTotals['total_records'] == 0){
    echo "<div class='alert alert-info'>No expenses found for the selected period.</div>";
    exit();
}

$pondRows = getExpenseTotalsByPond($from, $to);
$generalTotals = getExpenseTotals('', 'general', $from, $to);
$total100 = toHundredths((string)$allTotals['total_amount']);

echo "<div class='alert alert-info'>Pond subtotals only include expenses assigned to that pond. General expenses (wages, electricity and other costs without a pond) are shown in their own row, so the total matches the Expense card.</div>";

echo "<table>";
echo "<tr><th>Pond</th><th>Records</th><th>Total Cost (Tk)</th><th>Share of Expense</th></tr>";

foreach($pondRows as $row){
    $amount100 = toHundredths((string)$row['total_amount']);
    $pondText = e($row['pond_name']);
    if($row['status'] == 'inactive'){
        $pondText .= " (inactive)";
    }

    echo "<tr>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . (int)$row['record_count'] . "</td>";
    echo "<td>" . number_format($amount100 / 100, 2) . "</td>";
    echo "<td>" . number_format($amount100 * 100 / $total100, 1) . "%</td>";
    echo "</tr>";
}

// General expenses (no pond)
$general100 = toHundredths((string)$generalTotals['total_amount']);

echo "<tr>";
echo "<td><em>General (no pond)</em></td>";
echo "<td>" . (int)$generalTotals['total_records'] . "</td>";
echo "<td>" . number_format($general100 / 100, 2) . "</td>";
echo "<td>" . number_format($general100 * 100 / $total100, 1) . "%</td>";
echo "</tr>";

echo "<tr>";
echo "<td><strong>Total</strong></td>";
echo "<td><strong>" . (int)$allTotals['total_records'] . "</strong></td>";
echo "<td><strong>" . number_format($total100 / 100, 2) . "</strong></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";
?>