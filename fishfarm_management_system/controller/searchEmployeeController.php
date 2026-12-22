<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

// Ajax controller: returns the employee table
if(!canAccess('employees')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$keyword = isset($decoded['keyword']) ? trim((string)$decoded['keyword']) : '';
$role = isset($decoded['role']) ? trim((string)$decoded['role']) : '';
$status = isset($decoded['status']) ? trim((string)$decoded['status']) : '';

$employees = searchEmployees($keyword, $role, $status);

if(count($employees) == 0){
    echo "<div class='alert alert-info'>No employees found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Name</th><th>Job Role</th><th>Phone</th><th>Joined</th><th>Salary (Tk)</th><th>Status</th><th>Actions</th>";
echo "</tr>";

foreach($employees as $employee){
    $id = (int)$employee['id'];

    echo "<tr>";
    echo "<td>" . e($employee['full_name']) . "</td>";
    echo "<td>" . e($employee['job_role']) . "</td>";
    echo "<td>" . e($employee['phone']) . "</td>";
    echo "<td>" . e($employee['joining_date']) . "</td>";
    echo "<td>" . number_format($employee['salary'], 2) . "</td>";
    echo "<td><span class='status status-" . e($employee['status']) . "'>" . e(ucfirst($employee['status'])) . "</span></td>";

    echo "<td>";
    if(canManage('employees')){
        echo "<button class='btn btn-primary btn-small' onclick='openEditEmployee({$id})'>Edit</button>";

        if($employee['status'] == 'active'){
            echo "<button class='btn btn-danger btn-small' onclick=\"changeEmployeeStatus({$id}, 'inactive')\">Deactivate</button>";
        } else {
            echo "<button class='btn btn-success btn-small' onclick=\"changeEmployeeStatus({$id}, 'active')\">Activate</button>";
        }
    }
    echo "</td>";

    echo "</tr>";
}

echo "</table>";
?>