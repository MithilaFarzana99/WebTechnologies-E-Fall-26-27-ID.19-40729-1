<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/employeeModel.php');

 
$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$mode = isset($decoded['mode']) ? trim((string)$decoded['mode']) : 'duty';

if($mode == 'filter'){
    if(!canAccess('employees')){
        echo "<option value='0'>Unauthorized</option>";
        exit();
    }

    echo "<option value='0'>All Employees</option>";

    foreach(getAllEmployees() as $employee){
        $label = $employee['full_name'];
        if($employee['status'] == 'inactive'){
            $label .= " (inactive)";
        }

        echo "<option value='" . (int)$employee['id'] . "'>" . e($label) . "</option>";
    }
} else {
    if(!canManage('employees')){
        echo "<option value=''>Unauthorized</option>";
        exit();
    }

    echo "<option value=''>Select Employee</option>";

    foreach(getActiveEmployees() as $employee){
        $label = $employee['full_name'] . " (" . $employee['job_role'] . ")";

        echo "<option value='" . (int)$employee['id'] . "' data-joined='" . e($employee['joining_date']) . "'>" . e($label) . "</option>";
    }
}
?>