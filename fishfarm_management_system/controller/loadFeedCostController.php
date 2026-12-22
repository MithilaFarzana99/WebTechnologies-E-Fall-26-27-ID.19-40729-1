<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/reportModel.php');

// Ajax controller: returns the feed cost chips and the pond-wise feed cost table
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

$pond_id = $filters['pond_id'];
$from = $filters['from'];
$to = $filters['to'];

$rows = getFeedCostByPond($pond_id, $from, $to);

$title = "Feed Cost Report";
if($pond_id > 0 && count($rows) > 0){
    $title .= " - " . $rows[0]['pond_name'];
}

echo "<h3>" . e($title) . " - " . e(getReportPeriodText($from, $to)) . "</h3>";

if(count($rows) == 0){
    echo "<div class='alert alert-info'>No feed records found for the selected filters.</div>";
    exit();
}

// Totals of all ponds (in whole hundredths)
$records = 0;
$kg100 = 0;
$cost100 = 0;

foreach($rows as $row){
    $records += (int)$row['record_count'];
    $kg100 += toHundredths((string)$row['total_kg']);
    $cost100 += toHundredths((string)$row['total_cost']);
}

echo "<div class='chips'>";
echo "<span class='chip'>Feed records: <strong>" . $records . "</strong></span>";
echo "<span class='chip'>Feed quantity: <strong>" . number_format($kg100 / 100, 2) . " kg</strong></span>";
echo "<span class='chip'>Total feed cost: <strong>Tk " . number_format($cost100 / 100, 2) . "</strong></span>";
echo "</div>";

echo "<div class='alert alert-info'>Feed cost = quantity x price per kg of the feed entries recorded in Feed Management. It is not added to Expenses automatically.</div>";

echo "<table data-title='Feed Cost by Pond'>";
echo "<tr>";
echo "<th>Pond</th><th>Feed Records</th><th>Feed (kg)</th><th>Feed Cost (Tk)</th><th>Share of Feed Cost (%)</th>";
echo "</tr>";

foreach($rows as $row){
    $pondText = e($row['pond_name']);
    if($row['status'] == 'inactive'){
        $pondText .= " (inactive)";
    }

    $rowCost100 = toHundredths((string)$row['total_cost']);
    $share = ($cost100 > 0) ? $rowCost100 * 100 / $cost100 : 0;

    echo "<tr>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . (int)$row['record_count'] . "</td>";
    echo reportNumberCell($row['total_kg']);
    echo reportNumberCell($row['total_cost']);
    echo "<td data-csv='" . number_format($share, 1, '.', '') . "'>" . number_format($share, 1) . "%</td>";
    echo "</tr>";
}

echo "<tr class='total-row'>";
echo "<td>Total</td>";
echo "<td>" . $records . "</td>";
echo reportNumberCell($kg100 / 100);
echo reportNumberCell($cost100 / 100);
echo "<td data-csv='100.0'>100.0%</td>";
echo "</tr>";
echo "</table>";
?>