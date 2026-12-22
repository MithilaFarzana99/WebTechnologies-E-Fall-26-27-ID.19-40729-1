<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

 
if(!canAccess('employees')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$date = isset($decoded['date']) ? trim((string)$decoded['date']) : '';

if($date == "" || !isValidDate($date)){
    echo "<div class='alert alert-error'>Please select a valid date!</div>";
    exit();
}

if($date > getDbToday()){
    echo "<div class='alert alert-error'>Attendance date cannot be in the future!</div>";
    exit();
}

$rows = getAttendanceList($date);

if(count($rows) == 0){
    echo "<div class='alert alert-info'>No employees to show for this date (no active employee had joined yet).</div>";
    exit();
}

$present = 0;
$absent = 0;
$leave = 0;
$notMarked = 0;

foreach($rows as $row){
    if($row['attendance_status'] == 'present'){
        $present++;
    } elseif($row['attendance_status'] == 'absent'){
        $absent++;
    } elseif($row['attendance_status'] == 'leave'){
        $leave++;
    } else {
        $notMarked++;
    }
}

echo "<h3>Attendance - " . e($date) . "</h3>";

echo "<div class='chips'>";
echo "<span class='chip'>Present: <strong>" . $present . "</strong></span>";
echo "<span class='chip'>Absent: <strong>" . $absent . "</strong></span>";
echo "<span class='chip'>Leave: <strong>" . $leave . "</strong></span>";
echo "<span class='chip'>Not marked: <strong>" . $notMarked . "</strong></span>";
echo "</div>";

echo "<table>";
echo "<tr><th>Employee</th><th>Job Role</th><th>Attendance</th></tr>";

$statusOptions = getAttendanceStatuses();

foreach($rows as $row){
    $id = (int)$row['id'];

    $nameText = e($row['full_name']);
    $disabled = "";
    if($row['employee_status'] != 'active'){
        $nameText .= " (inactive)";
        $disabled = "disabled";
    }

    echo "<tr>";
    echo "<td>" . $nameText . "</td>";
    echo "<td>" . e($row['job_role']) . "</td>";

 
    echo "<td><select id='att_{$id}' onchange='setAttendance({$id})' {$disabled}>";

    if($row['attendance_status'] === null){
        echo "<option value='' selected>Not marked</option>";
    }

    foreach($statusOptions as $state){
        $selected = ($row['attendance_status'] === $state) ? "selected" : "";
        echo "<option value='" . $state . "' " . $selected . ">" . ucfirst($state) . "</option>";
    }

    echo "</select></td>";
    echo "</tr>";
}

echo "</table>";
?>