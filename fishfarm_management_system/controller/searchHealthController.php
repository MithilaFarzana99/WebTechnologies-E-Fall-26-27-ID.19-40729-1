<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/waterModel.php');

// Ajax controller: returns the health observation table
if(!canAccess('water')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;

$limit = 200;
$records = searchHealthRecords($pond_id, $limit + 1);

$hasMore = count($records) > $limit;
if($hasMore){
    $records = array_slice($records, 0, $limit);
}

if(count($records) == 0){
    echo "<div class='alert alert-info'>No health observations found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Pond</th><th>Symptom</th><th>Notes</th><th>Photo</th><th>Treatments</th><th>Recorded By</th>";
if(canManage('health')){
    echo "<th>Actions</th>";
}
echo "</tr>";

foreach($records as $record){
    $id = (int)$record['id'];

    if($record['photo']){
        $photoUrl = BASE_URL . "asset/uploads/health/" . e($record['photo']);
        $photoText = "<a href='" . $photoUrl . "' target='_blank'><img src='" . $photoUrl . "' alt='Health photo' style='max-width: 70px; max-height: 70px;'></a>";
    } else {
        $photoText = "-";
    }

    echo "<tr>";
    echo "<td>" . e($record['record_date']) . "</td>";
    echo "<td>" . e($record['pond_name']) . "</td>";
    echo "<td>" . e($record['symptom']) . "</td>";
    echo "<td>" . nl2br(e($record['description'])) . "</td>";
    echo "<td>" . $photoText . "</td>";
    echo "<td>" . (int)$record['treatment_count'] . "</td>";
    echo "<td>" . e($record['full_name'] ? $record['full_name'] : '-') . "</td>";

    if(canManage('health')){
        echo "<td><button class='btn btn-primary btn-small' onclick='openAddTreatment({$id})'>Add Treatment</button></td>";
    }

    echo "</tr>";
}

echo "</table>";

if($hasMore){
    echo "<p>Showing the latest " . $limit . " observations. Choose a pond to narrow the list.</p>";
}
?>