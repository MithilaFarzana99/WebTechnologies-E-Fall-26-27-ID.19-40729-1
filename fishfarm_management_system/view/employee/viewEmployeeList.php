<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('employees');
require_once('../../model/lookupModel.php');
require_once('../../model/employeeModel.php');

$roles = getEmployeeRoles();
$activePonds = getActivePonds();
$today = getDbToday();
$dutyMaxDate = getDutyMaxDate();

// Months of the salary list: this month and the 23 months before it
$months = [];
$monthDate = new DateTime(substr($today, 0, 7) . '-01');
for($i = 0; $i < 24; $i++){
    array_push($months, ['value' => $monthDate->format('Y-m'), 'label' => $monthDate->format('F Y')]);
    $monthDate->modify('-1 month');
}

$pageTitle = 'Employee Management';
$activeMenu = 'employees';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Employee Management</h2>

    <div id="employeeMessage"></div>

    <!-- 4 cards: total, active, payroll, present today (Ajax) -->
    <div id="employeeSummary"></div>

    <div class="tabs">
        <button class="tab-btn active" id="btn_employees" onclick="showEmployeeTab('employees')">Employees</button>
        <button class="tab-btn" id="btn_duties" onclick="showEmployeeTab('duties')">Duties</button>
        <button class="tab-btn" id="btn_attendance" onclick="showEmployeeTab('attendance')">Attendance</button>
        <button class="tab-btn" id="btn_salary" onclick="showEmployeeTab('salary')">Salary</button>
    </div>

    <!-- Employees Tab -->
    <div class="tab-content active" id="tab_employees">
        <?php if(canManage('employees')): ?>
            <button class="btn btn-primary" onclick="openAddEmployee()">+ Add Employee</button>
        <?php endif; ?>

        <div class="search-box">
            <input type="text" id="empKeyword" placeholder="Search by name or phone..." onkeyup="searchEmployees()">

            <select id="empFilterRole" onchange="searchEmployees()">
                <option value="">All Roles</option>
                <?php foreach($roles as $role): ?>
                    <option value="<?=e($role)?>"><?=e($role)?></option>
                <?php endforeach; ?>
            </select>

            <select id="empFilterStatus" onchange="searchEmployees()">
                <option value="">All</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>

            <button class="btn btn-secondary btn-small" onclick="resetEmployeeFilters()">Clear</button>
        </div>

        <div id="employeeTable"></div>
    </div>

    <!-- Duties Tab -->
    <div class="tab-content" id="tab_duties">
        <?php if(canManage('employees')): ?>
            <button class="btn btn-primary" onclick="openAssignDuty()">+ Assign Duty</button>
        <?php endif; ?>

        <div class="search-box">
            <select id="dutyFilterEmployee" onchange="searchDuties()">
                <option value="0">All Employees</option>
            </select>

            <span>Date:</span>
            <input type="date" id="dutyFilterDate" data-today="<?=e($today)?>" style="width: auto;" onchange="searchDuties()">

            <button class="btn btn-secondary btn-small" onclick="setDutyToday()">Today</button>
            <button class="btn btn-secondary btn-small" onclick="resetDutyFilters()">Clear</button>
        </div>

        <div id="dutyTable"></div>
    </div>

    <!-- Attendance Tab -->
    <div class="tab-content" id="tab_attendance">
        <div class="search-box">
            <span>Date:</span>
            <input type="date" id="attDate" max="<?=e($today)?>" value="<?=e($today)?>" style="width: auto;" onchange="loadAttendance()">

            <button class="btn btn-secondary btn-small" onclick="setAttendanceToday()">Today</button>

            <?php if(canManage('employees')): ?>
                <button class="btn btn-primary btn-small" onclick="markAllPresent()">Mark All Present</button>
            <?php endif; ?>
        </div>

        <div class="alert alert-info">Choose a status in the list to save it at once. Each employee has one status per day. "Mark All Present" only fills employees that have no record yet.</div>

        <div id="attendanceTable"></div>
    </div>

    <!-- Salary Tab -->
    <div class="tab-content" id="tab_salary">
        <div class="search-box">
            <span>Month:</span>
            <select id="salaryMonth" onchange="loadSalary()">
                <?php foreach($months as $month): ?>
                    <option value="<?=e($month['value'])?>"><?=e($month['label'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="salaryTable"></div>
    </div>
</div>

<?php if(canManage('employees')): ?>
<!-- Add / Edit Employee Modal -->
<div class="modal" id="employeeModal">
    <div class="modal-content">
        <h3 id="empModalTitle">Add Employee</h3>

        <input type="hidden" id="emp_id" value="0">

        <div class="form-group">
            <label>Full Name: <span class="required">*</span></label>
            <input type="text" id="emp_name" onblur="checkEmpName()">
            <p class="error-msg" id="empNameError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Phone: <span class="required">*</span></label>
                <input type="text" id="emp_phone" placeholder="01XXXXXXXXX" onblur="checkEmpPhone()">
                <p class="error-msg" id="empPhoneError"></p>
            </div>

            <div class="form-group">
                <label>Job Role: <span class="required">*</span></label>
                <select id="emp_role" onchange="checkEmpRole()">
                    <option value="">Select Job Role</option>
                    <?php foreach($roles as $role): ?>
                        <option value="<?=e($role)?>"><?=e($role)?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="empRoleError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Joining Date: <span class="required">*</span></label>
                <input type="date" id="emp_joined" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkEmpJoined()">
                <p class="error-msg" id="empJoinedError"></p>
            </div>

            <div class="form-group">
                <label>Monthly Salary (Tk): <span class="required">*</span></label>
                <input type="text" id="emp_salary" onblur="checkEmpSalary()">
                <p class="error-msg" id="empSalaryError"></p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveEmployee()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('employeeModal')">Cancel</button>
        </div>
    </div>
</div>

<!-- Assign Duty Modal -->
<div class="modal" id="dutyModal">
    <div class="modal-content">
        <h3>Assign Duty</h3>

        <div class="form-group">
            <label>Employee: <span class="required">*</span></label>
            <select id="duty_employee" onchange="checkDutyEmployee(); checkDutyDate()">
                <option value="">Select Employee</option>
            </select>
            <p class="error-msg" id="dutyEmployeeError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Duty Date: <span class="required">*</span></label>
                <input type="date" id="duty_date" max="<?=e($dutyMaxDate)?>" data-today="<?=e($today)?>" value="<?=e($today)?>" onblur="checkDutyDate()">
                <small>Up to 30 days ahead</small>
                <p class="error-msg" id="dutyDateError"></p>
            </div>

            <div class="form-group">
                <label>Pond (optional):</label>
                <select id="duty_pond">
                    <option value="">General duty (no pond)</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="dutyPondError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Duty Description: <span class="required">*</span></label>
            <input type="text" id="duty_text" placeholder="e.g. Clean the pond bank and check the aerator" onblur="checkDutyText()">
            <p class="error-msg" id="dutyTextError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveDuty()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('dutyModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Switch between the Employees, Duties, Attendance and Salary tabs
    function showEmployeeTab(tabName){
        let tabs = ['employees', 'duties', 'attendance', 'salary'];

        for(let i = 0; i < tabs.length; i++){
            document.getElementById('tab_' + tabs[i]).classList.remove('active');
            document.getElementById('btn_' + tabs[i]).classList.remove('active');
        }

        document.getElementById('tab_' + tabName).classList.add('active');
        document.getElementById('btn_' + tabName).classList.add('active');
    }

    // Load the cards, the employees, the duties, the attendance and the salary list when the page opens
    refreshEmployeePage();
</script>

<?php require_once('../include/footer.php'); ?>