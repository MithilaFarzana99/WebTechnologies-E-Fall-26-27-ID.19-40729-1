<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/feedModel.php');

// Ajax controller: returns the feed history table
if(!canAccess('feed')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;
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
$feedRecords = searchFeedRecords($pond_id, $from, $to, $limit);
$totals = getFeedTotals($pond_id, $from, $to);

if((int)$totals['total_records'] == 0){
    echo "<div class='alert alert-info'>No feed records found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>Feed Type</th><th>Quantity (kg)</th><th>Price/kg (Tk)</th><th>Cost (Tk)</th><th>Recorded By</th>";
echo "</tr>";

foreach($feedRecords as $record){
    echo "<tr>";
    echo "<td>" . e($record['feed_date']) . "</td>";
    echo "<td>" . e($record['pond_name']) . "</td>";
    echo "<td>" . e($record['feed_type']) . "</td>";
    echo "<td>" . number_format($record['quantity_kg'], 2) . "</td>";
    echo "<td>" . number_format($record['price_per_kg'], 2) . "</td>";
    echo "<td>" . number_format($record['total_cost'], 2) . "</td>";
    echo "<td>" . e($record['full_name'] ? $record['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totals['total_kg'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td><strong>" . number_format($totals['total_cost'], 2) . "</strong></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";

if((int)$totals['total_records'] > $limit){
    echo "<p>Showing the latest " . $limit . " of " . (int)$totals['total_records'] . " records. Totals include all matching records. Use the filters to narrow the list.</p>";
}
?>