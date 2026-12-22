<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

// Ajax controller: returns the duty table
if(!canAccess('employees')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$employee_id = isset($decoded['employee_id']) ? (int)$decoded['employee_id'] : 0;
$date = isset($decoded['date']) ? trim((string)$decoded['date']) : '';

// The date filter must be a real date (empty = all dates)
if($date != "" && !isValidDate($date)){
    echo "<div class='alert alert-error'>Please enter a valid date!</div>";
    exit();
}

$limit = 500;
$count = getDutyCount($employee_id, $date);

if($count == 0){
    echo "<div class='alert alert-info'>No duties found.</div>";
    exit();
}

$duties = searchDuties($employee_id, $date, $limit);

echo "<div class='chips'>";
echo "<span class='chip'>Duties: <strong>" . $count . "</strong></span>";
echo "</div>";

echo "<table>";
echo "<tr>";
echo "<th>Date</th><th>Employee</th><th>Job Role</th><th>Pond</th><th>Duty</th>";
echo "</tr>";

foreach($duties as $duty){
    $employeeText = e($duty['full_name']);
    if($duty['employee_status'] == 'inactive'){
        $employeeText .= " (inactive)";
    }

    $pondText = $duty['pond_name'] ? e($duty['pond_name']) : "<em>General</em>";

    echo "<tr>";
    echo "<td>" . e($duty['duty_date']) . "</td>";
    echo "<td>" . $employeeText . "</td>";
    echo "<td>" . e($duty['job_role']) . "</td>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . e($duty['description']) . "</td>";
    echo "</tr>";
}

echo "</table>";

if($count > $limit){
    echo "<p>Showing the latest " . $limit . " of " . $count . " duties. Use the filters to narrow the list.</p>";
}
?>