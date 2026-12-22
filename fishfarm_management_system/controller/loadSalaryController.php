<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

// Ajax controller: returns the salary list of one month
if(!canAccess('employees')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$month = isset($decoded['month']) ? trim((string)$decoded['month']) : '';

if(!isValidMonth($month)){
    echo "<div class='alert alert-error'>Please select a valid month!</div>";
    exit();
}

if($month > substr(getDbToday(), 0, 7)){
    echo "<div class='alert alert-error'>Please select a month up to the current month!</div>";
    exit();
}

$monthText = date('F Y', strtotime($month . '-01'));
$totals = getSalaryTotals($month);

echo "<h3>Salary List - " . e($monthText) . "</h3>";

if((int)$totals['total_employees'] == 0){
    echo "<div class='alert alert-info'>No active employee had joined by the end of this month.</div>";
    exit();
}

$rows = getSalaryList($month);

echo "<div class='chips'>";
echo "<span class='chip'>Employees: <strong>" . (int)$totals['total_employees'] . "</strong></span>";
echo "<span class='chip'>Total base salary: <strong>Tk " . number_format($totals['total_salary'], 2) . "</strong></span>";
echo "</div>";

echo "<table>";
echo "<tr>";
echo "<th>Employee</th><th>Job Role</th><th>Joined</th><th>Base Salary (Tk)</th><th>Present Days</th><th>Absent Days</th><th>Leave Days</th>";
echo "</tr>";

foreach($rows as $row){
    echo "<tr>";
    echo "<td>" . e($row['full_name']) . "</td>";
    echo "<td>" . e($row['job_role']) . "</td>";
    echo "<td>" . e($row['joining_date']) . "</td>";
    echo "<td>" . number_format($row['salary'], 2) . "</td>";
    echo "<td>" . (int)$row['present_days'] . "</td>";
    echo "<td>" . (int)$row['absent_days'] . "</td>";
    echo "<td>" . (int)$row['leave_days'] . "</td>";
    echo "</tr>";
}

echo "<tr>";
echo "<td colspan='3'><strong>Total</strong></td>";
echo "<td><strong>" . number_format($totals['total_salary'], 2) . "</strong></td>";
echo "<td></td>";
echo "<td></td>";
echo "<td></td>";
echo "</tr>";
echo "</table>";

echo "<div class='alert alert-info'>This is the monthly base salary only. No deductions or bonuses are applied. Present, absent and leave days are shown for information. Only active employees that had joined by the end of the month are listed.</div>";
?>