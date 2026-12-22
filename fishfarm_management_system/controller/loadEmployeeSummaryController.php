<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

// Ajax controller: returns the 4 cards at the top of the page
if(!canAccess('employees')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$stats = getEmployeeStats();
$attendance = getAttendanceList(getDbToday());

// Today's attendance of the active employees
$expected = 0;
$present = 0;
$absent = 0;
$leave = 0;
$notMarked = 0;

foreach($attendance as $row){
    if($row['employee_status'] != 'active'){
        continue;
    }

    $expected++;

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

echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Total Employees</h3>";
echo "<div class='card-number'>" . (int)$stats['total_employees'] . "</div>";
echo "<p>" . (int)$stats['active_employees'] . " active, " . (int)$stats['inactive_employees'] . " inactive</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Active Employees</h3>";
echo "<div class='card-number'>" . (int)$stats['active_employees'] . "</div>";
echo "<p>can get duties and attendance</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Monthly Payroll</h3>";
echo "<div class='card-number'>Tk " . number_format($stats['monthly_payroll'], 2) . "</div>";
echo "<p>base salaries of active employees</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Present Today</h3>";
echo "<div class='card-number'>" . $present . " of " . $expected . "</div>";
echo "<p>" . $absent . " absent, " . $leave . " on leave, " . $notMarked . " not marked</p>";
echo "</div>";

echo "</div>";
?>