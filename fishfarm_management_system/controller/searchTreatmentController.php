<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/waterModel.php');

// Ajax controller: returns the treatment log table
if(!canAccess('water')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;

$limit = 200;
$treatments = searchTreatments($pond_id, $limit + 1);

$hasMore = count($treatments) > $limit;
if($hasMore){
    $treatments = array_slice($treatments, 0, $limit);
}

if(count($treatments) == 0){
    echo "<div class='alert alert-info'>No treatments found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Treatment Date</th><th>Pond</th><th>Observation</th><th>Treatment</th><th>Follow-up Date</th><th>Recorded By</th>";
echo "</tr>";

foreach($treatments as $treatment){
    echo "<tr>";
    echo "<td>" . e($treatment['treatment_date']) . "</td>";
    echo "<td>" . e($treatment['pond_name']) . "</td>";
    echo "<td>" . e($treatment['symptom']) . " (" . e($treatment['record_date']) . ")</td>";
    echo "<td>" . e($treatment['treatment']) . "</td>";
    echo "<td>" . e($treatment['followup_date'] ? $treatment['followup_date'] : '-') . "</td>";
    echo "<td>" . e($treatment['full_name'] ? $treatment['full_name'] : '-') . "</td>";
    echo "</tr>";
}

echo "</table>";

if($hasMore){
    echo "<p>Showing the latest " . $limit . " treatments. Choose a pond to narrow the list.</p>";
}
?>