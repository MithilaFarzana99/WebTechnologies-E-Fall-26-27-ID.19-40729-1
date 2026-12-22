<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../model/userModel.php');

// Who can OPEN a page (module => allowed roles)
$viewAccess = [
    'dashboard' => ['admin', 'manager', 'staff', 'veterinarian'],
    'users'     => ['admin'],
    'ponds'     => ['admin', 'manager', 'staff', 'veterinarian'],
    'stock'     => ['admin', 'manager', 'staff', 'veterinarian'],
    'feed'      => ['admin', 'manager', 'staff', 'veterinarian'],
    'water'     => ['admin', 'manager', 'staff', 'veterinarian'],
    'harvest'   => ['admin', 'manager', 'staff'],
    'sales'     => ['admin', 'manager'],
    'finance'   => ['admin', 'manager'],
    'inventory' => ['admin', 'manager', 'staff', 'veterinarian'],
    'employees' => ['admin', 'manager'],
    'reports'   => ['admin', 'manager'],
    'settings'  => ['admin', 'manager', 'staff', 'veterinarian']
];

// Who can ADD / EDIT / DELETE (module => allowed roles)
$manageAccess = [
    'users'         => ['admin'],
    'ponds'         => ['admin', 'manager'],
    'stock'         => ['admin', 'manager'],
    'feed'          => ['admin', 'manager', 'staff'],
    'water'         => ['admin', 'manager', 'staff', 'veterinarian'],
    'health'        => ['admin', 'manager', 'veterinarian'],
    'harvest'       => ['admin', 'manager', 'staff'],
    'sales'         => ['admin', 'manager'],
    'finance'       => ['admin', 'manager'],
    'inventory'     => ['admin', 'manager', 'staff', 'veterinarian'],
    'inventoryItem' => ['admin', 'manager'],
    'employees'     => ['admin', 'manager'],
    'settings'      => ['admin', 'manager', 'staff', 'veterinarian'],
    'resetData'     => ['admin']
];

// Sidebar menu (module => [label, page path inside view/])
$menuItems = [
    'dashboard' => ['Dashboard', 'dashboard.php'],
    'users'     => ['User Management', 'user/viewUserList.php'],
    'ponds'     => ['Ponds', 'pond/viewPondList.php'],
    'stock'     => ['Fish Stock', 'stock/viewStocking.php'],
    'feed'      => ['Feed', 'feed/viewFeedList.php'],
    'water'     => ['Water & Health', 'water/waterHealth.php'],
    'harvest'   => ['Harvest', 'harvest/viewHarvestList.php'],
    'sales'     => ['Sales & Customers', 'sales/viewSales.php'],
    'finance'   => ['Expense & Profit', 'finance/viewFinance.php'],
    'inventory' => ['Inventory', 'inventory/viewInventory.php'],
    'employees' => ['Employees', 'employee/viewEmployeeList.php'],
    'reports'   => ['Reports', 'report/viewReports.php'],
    'settings'  => ['Settings', 'setting/settings.php']
];
 function isLoggedIn(){
    static $checked = null;

    if($checked !== null){
        return $checked;
    }

    if(!isset($_COOKIE[COOKIE_STATUS]) || !isset($_SESSION['user_id'])){
        $checked = false;
        return false;
    }

    $user = getUserById($_SESSION['user_id']);

    if(!$user || $user['status'] != 'approved'){
         
        session_unset();
        $checked = false;
        return false;
    }

     
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    $checked = true;
    return true;
}

 
function canAccess($module){
    global $viewAccess;
    if(!isLoggedIn() || !isset($viewAccess[$module])){
        return false;
    }
    return in_array($_SESSION['role'], $viewAccess[$module]);
}

 
function canManage($module){
    global $manageAccess;
    if(!isLoggedIn() || !isset($manageAccess[$module])){
        return false;
    }
    return in_array($_SESSION['role'], $manageAccess[$module]);
}

// Call at the top of every view page
function checkAccess($module){
    if(!isLoggedIn()){
        header('location: ' . BASE_URL . 'view/login.php?error=badrequest');
        exit();
    }
    if(!canAccess($module)){
        header('location: ' . BASE_URL . 'view/dashboard.php?error=forbidden');
        exit();
    }
}

// Call at the top of every controller that changes data
function checkManage($module){
    if(!isLoggedIn()){
        header('location: ' . BASE_URL . 'view/login.php?error=badrequest');
        exit();
    }
    if(!canManage($module)){
        header('location: ' . BASE_URL . 'view/dashboard.php?error=forbidden');
        exit();
    }
}
?>