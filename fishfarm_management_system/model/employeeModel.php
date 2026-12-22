<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/lookupModel.php');
require_once(__DIR__ . '/../config.php');

function fetchEmployeeRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Allowed job roles (dropdown list + server check)
function getEmployeeRoles(){
    return ['Pond Worker', 'Feed Handler', 'Fish Handler', 'Night Guard', 'Driver', 'Electrician', 'Supervisor', 'Other'];
}

// Allowed attendance states
function getAttendanceStatuses(){
    return ['present', 'absent', 'leave'];
}

// Last date a duty can be assigned (30 days from today)
function getDutyMaxDate(){
    return date('Y-m-d', strtotime(getDbToday() . ' +30 days'));
}

// True when the text is a real month in YYYY-MM format
function isValidMonth($month){
    $month = (string)$month;

    if(strlen($month) != 7 || $month[4] != '-'){
        return false;
    }
    return isValidDate($month . '-01');
}

// ---------- Employees ----------

function getEmployeeById($employee_id){
    $con = getConnection();
    $employee_id = (int)$employee_id;

    $sql = "SELECT id, full_name, phone, job_role, joining_date, salary, status FROM employees WHERE id = {$employee_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Numbers for the cards at the top of the page
function getEmployeeStats(){
    $con = getConnection();

    $sql = "SELECT COUNT(*) AS total_employees,
            IFNULL(SUM(status = 'active'), 0) AS active_employees,
            IFNULL(SUM(status = 'inactive'), 0) AS inactive_employees,
            IFNULL(SUM(CASE WHEN status = 'active' THEN salary ELSE 0 END), 0) AS monthly_payroll
            FROM employees";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_employees' => 0, 'active_employees' => 0, 'inactive_employees' => 0, 'monthly_payroll' => 0];
}

// Search employees by name or phone + job role + status
function searchEmployees($keyword, $role, $status){
    $con = getConnection();
    $keyword = mysqli_real_escape_string($con, $keyword);

    $sql = "SELECT id, full_name, phone, job_role, joining_date, salary, status FROM employees WHERE 1 = 1";

    if($keyword != ""){
        $sql .= " AND (full_name LIKE '%{$keyword}%' OR phone LIKE '%{$keyword}%')";
    }

    if(in_array($role, getEmployeeRoles(), true)){
        $sql .= " AND job_role = '{$role}'";
    }

    if($status == 'active' || $status == 'inactive'){
        $sql .= " AND status = '{$status}'";
    }

    $sql .= " ORDER BY FIELD(status, 'active', 'inactive'), full_name, id";

    return fetchEmployeeRows($con, $sql);
}

// Employees that can still get duties and attendance (dropdown lists)
function getActiveEmployees(){
    $con = getConnection();

    return fetchEmployeeRows($con, "SELECT id, full_name, job_role, joining_date FROM employees WHERE status = 'active' ORDER BY full_name, id");
}

// All employees, active and inactive (history filters)
function getAllEmployees(){
    $con = getConnection();

    return fetchEmployeeRows($con, "SELECT id, full_name, status FROM employees ORDER BY full_name, id");
}

// Earliest attendance or duty date of an employee (false when there is none)
function getEmployeeEarliestRecordDate($employee_id){
    $con = getConnection();
    $employee_id = (int)$employee_id;

    $sql = "SELECT MIN(record_date) FROM (
                SELECT attendance_date AS record_date FROM attendance WHERE employee_id = {$employee_id}
                UNION ALL
                SELECT duty_date AS record_date FROM duties WHERE employee_id = {$employee_id}
            ) AS records";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_row($result);
        if($row && $row[0] !== null){
            return $row[0];
        }
    }
    return false;
}

function addEmployee($data){
    $con = getConnection();

    if(!in_array($data['job_role'], getEmployeeRoles(), true)){
        return false;
    }

    $full_name = mysqli_real_escape_string($con, $data['full_name']);
    $phone = mysqli_real_escape_string($con, $data['phone']);
    $job_role = mysqli_real_escape_string($con, $data['job_role']);
    $joining_date = mysqli_real_escape_string($con, $data['joining_date']);
    $salary = number_format(toHundredths($data['salary']) / 100, 2, '.', '');

    $sql = "INSERT INTO employees (full_name, phone, job_role, joining_date, salary, status)
            VALUES ('{$full_name}', '{$phone}', '{$job_role}', '{$joining_date}', {$salary}, 'active')";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

function updateEmployee($employee_id, $data){
    $con = getConnection();
    $employee_id = (int)$employee_id;

    if(!in_array($data['job_role'], getEmployeeRoles(), true)){
        return false;
    }

    $full_name = mysqli_real_escape_string($con, $data['full_name']);
    $phone = mysqli_real_escape_string($con, $data['phone']);
    $job_role = mysqli_real_escape_string($con, $data['job_role']);
    $joining_date = mysqli_real_escape_string($con, $data['joining_date']);
    $salary = number_format(toHundredths($data['salary']) / 100, 2, '.', '');

    $sql = "UPDATE employees SET full_name = '{$full_name}', phone = '{$phone}', job_role = '{$job_role}',
            joining_date = '{$joining_date}', salary = {$salary}
            WHERE id = {$employee_id}";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// Deactivate / activate (employees are never deleted)
function updateEmployeeStatus($employee_id, $status){
    $con = getConnection();
    $employee_id = (int)$employee_id;

    if($status != 'active' && $status != 'inactive'){
        return false;
    }

    $sql = "UPDATE employees SET status = '{$status}' WHERE id = {$employee_id}";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// ---------- Duties ----------

// Shared WHERE part of the filters (the date is checked in the controller)
// employee 0 = all employees, empty date = all dates
function buildDutyWhere($con, $employee_id, $date){
    $employee_id = (int)$employee_id;
    $where = "WHERE 1 = 1";

    if($employee_id > 0){
        $where .= " AND d.employee_id = {$employee_id}";
    }

    if($date != ""){
        $date = mysqli_real_escape_string($con, $date);
        $where .= " AND d.duty_date = '{$date}'";
    }

    return $where;
}

function searchDuties($employee_id, $date, $limit){
    $con = getConnection();
    $where = buildDutyWhere($con, $employee_id, $date);
    $limit = (int)$limit;

    $sql = "SELECT d.id, d.duty_date, e.full_name, e.job_role, e.status AS employee_status, p.pond_name, d.description
            FROM duties d
            JOIN employees e ON d.employee_id = e.id
            LEFT JOIN ponds p ON d.pond_id = p.id
            {$where}
            ORDER BY d.duty_date DESC, d.id DESC
            LIMIT {$limit}";

    return fetchEmployeeRows($con, $sql);
}

// Number of ALL duties that match the filters (not only the rows shown)
function getDutyCount($employee_id, $date){
    $con = getConnection();
    $where = buildDutyWhere($con, $employee_id, $date);

    $result = mysqli_query($con, "SELECT COUNT(*) FROM duties d {$where}");

    if($result){
        $row = mysqli_fetch_row($result);
        if($row){
            return (int)$row[0];
        }
    }
    return 0;
}

// Is the same duty (employee + date + pond + text) already assigned?
// pond_id "" = general duty (no pond)
function dutyExists($employee_id, $duty_date, $pond_id, $description){
    $con = getConnection();
    $employee_id = (int)$employee_id;
    $duty_date = mysqli_real_escape_string($con, $duty_date);
    $description = mysqli_real_escape_string($con, $description);

    if($pond_id == ""){
        $pond_sql = "d.pond_id IS NULL";
    } else {
        $pond_sql = "d.pond_id = " . (int)$pond_id;
    }

    $sql = "SELECT d.id FROM duties d
            WHERE d.employee_id = {$employee_id} AND d.duty_date = '{$duty_date}'
            AND {$pond_sql} AND d.description = '{$description}'";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) > 0){
        return true;
    }
    return false;
}

function addDuty($data){
    $con = getConnection();

    $employee_id = (int)$data['employee_id'];
    $duty_date = mysqli_real_escape_string($con, $data['duty_date']);
    $description = mysqli_real_escape_string($con, $data['description']);

    if($data['pond_id'] == ""){
        $pond_id = "NULL";
    } else {
        $pond_id = (int)$data['pond_id'];
    }

    $sql = "INSERT INTO duties (employee_id, pond_id, duty_date, description)
            VALUES ({$employee_id}, {$pond_id}, '{$duty_date}', '{$description}')";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// ---------- Attendance ----------

// Employees of one day with their attendance status (attendance_status is null = not marked)
// Active employees that joined on or before the date, plus inactive employees that already have a record
function getAttendanceList($date){
    $con = getConnection();
    $date = mysqli_real_escape_string($con, $date);

    $sql = "SELECT e.id, e.full_name, e.job_role, e.status AS employee_status, a.status AS attendance_status
            FROM employees e
            LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = '{$date}'
            WHERE e.joining_date <= '{$date}' AND (e.status = 'active' OR a.id IS NOT NULL)
            ORDER BY e.full_name, e.id";

    return fetchEmployeeRows($con, $sql);
}

// One status per employee per day: a new row, or the old status is replaced
function setAttendance($employee_id, $date, $status){
    $con = getConnection();
    $employee_id = (int)$employee_id;
    $date = mysqli_real_escape_string($con, $date);

    if(!in_array($status, getAttendanceStatuses(), true)){
        return false;
    }

    $sql = "INSERT INTO attendance (employee_id, attendance_date, status)
            VALUES ({$employee_id}, '{$date}', '{$status}')
            ON DUPLICATE KEY UPDATE status = '{$status}'";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// Marks every active employee that has no record on this date as present
// (records that already exist are never changed). Returns the number of new records, or false
function markAllPresent($date){
    $con = getConnection();
    $date = mysqli_real_escape_string($con, $date);

    $sql = "INSERT IGNORE INTO attendance (employee_id, attendance_date, status)
            SELECT id, '{$date}', 'present' FROM employees
            WHERE status = 'active' AND joining_date <= '{$date}'";

    if(mysqli_query($con, $sql)){
        return mysqli_affected_rows($con);
    }
    return false;
}

// ---------- Salary list ----------

// Active employees that joined on or before the end of the month ($month = YYYY-MM, checked in the controller)
// with the present / absent / leave days of that month
function getSalaryList($month){
    $con = getConnection();
    $month = mysqli_real_escape_string($con, $month);
    $first = "'{$month}-01'";
    $last = "LAST_DAY('{$month}-01')";

    $sql = "SELECT e.id, e.full_name, e.job_role, e.joining_date, e.salary,
            (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id
                AND a.attendance_date BETWEEN {$first} AND {$last} AND a.status = 'present') AS present_days,
            (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id
                AND a.attendance_date BETWEEN {$first} AND {$last} AND a.status = 'absent') AS absent_days,
            (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id
                AND a.attendance_date BETWEEN {$first} AND {$last} AND a.status = 'leave') AS leave_days
            FROM employees e
            WHERE e.status = 'active' AND e.joining_date <= {$last}
            ORDER BY e.full_name, e.id";

    return fetchEmployeeRows($con, $sql);
}

// Number of employees and the total base salary of the same list
function getSalaryTotals($month){
    $con = getConnection();
    $month = mysqli_real_escape_string($con, $month);

    $sql = "SELECT COUNT(*) AS total_employees, IFNULL(SUM(salary), 0) AS total_salary
            FROM employees
            WHERE status = 'active' AND joining_date <= LAST_DAY('{$month}-01')";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_employees' => 0, 'total_salary' => 0];
}
?>