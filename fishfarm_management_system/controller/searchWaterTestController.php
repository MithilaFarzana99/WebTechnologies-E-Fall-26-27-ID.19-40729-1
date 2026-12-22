<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/waterModel.php');

// Ajax controller: returns the water test history table
if(!canAccess('water')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;

$limit = 500;
$tests = searchWaterTests($pond_id, $limit + 1);

$hasMore = count($tests) > $limit;
if($hasMore){
    $tests = array_slice($tests, 0, $limit);
}

if(count($tests) == 0){
    echo "<div class='alert alert-info'>No water tests found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>pH</th><th>Temperature (C)</th><th>Dissolved Oxygen (mg/L)</th><th>Condition</th><th>Next Test</th><th>Recorded By</th>";
echo "</tr>";

foreach($tests as $test){
    $warnings = getWaterWarnings($test['ph'], $test['temperature'], $test['dissolved_oxygen']);

    if(count($warnings) == 0){
        $conditionText = "<span class='status condition-good'>Normal</span>";
    } else {
        $conditionText = "<span class='status condition-poor'>Warning</span>";
        foreach($warnings as $warning){
            $conditionText .= "<br><small>" . e($warning) . "</small>";
        }
    }

    echo "<tr>";
    echo "<td>" . e($test['test_date']) . "</td>";
    echo "<td>" . e($test['pond_name']) . "</td>";
    echo "<td>" . number_format($test['ph'], 2) . "</td>";
    echo "<td>" . number_format($test['temperature'], 2) . "</td>";
    echo "<td>" . number_format($test['dissolved_oxygen'], 2) . "</td>";
    echo "<td>" . $conditionText . "</td>";
    echo "<td>" . e($test['next_test_date'] ? $test['next_test_date'] : '-') . "</td>";
    echo "<td>" . e($test['full_name'] ? $test['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "</table>";

if($hasMore){
    echo "<p>Showing the latest " . $limit . " tests. Choose a pond to narrow the list.</p>";
}
?>