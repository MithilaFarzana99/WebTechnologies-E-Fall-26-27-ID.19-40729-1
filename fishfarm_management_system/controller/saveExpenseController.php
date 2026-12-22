<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/pondModel.php');
require_once('../model/financeModel.php');

header('Content-Type: application/json');

if(!canManage('finance')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$expense_date = isset($decoded['expense_date']) ? trim((string)$decoded['expense_date']) : '';
$category = isset($decoded['category']) ? trim((string)$decoded['category']) : '';
$pond_id = isset($decoded['pond_id']) ? trim((string)$decoded['pond_id']) : '';
$amount = isset($decoded['amount']) ? trim((string)$decoded['amount']) : '';
$description = isset($decoded['description']) ? trim((string)$decoded['description']) : '';

// Validation (error message for each field)
$errors = [];

if($expense_date == "" || !isValidDate($expense_date)){
    $errors['expense_date'] = "Please enter a valid expense date!";
} elseif($expense_date > getDbToday()){
    $errors['expense_date'] = "Expense date cannot be in the future!";
}

if(!in_array($category, getExpenseCategories(), true)){
    $errors['category'] = "Please select a category!";
}

// Pond is optional (empty = general expense), but when it is chosen it must be an active pond
if($pond_id === "0"){
    $pond_id = "";
}

if($pond_id != ""){
    if(!ctype_digit($pond_id) || !pondExists((int)$pond_id)){
        $errors['pond_id'] = "Please select a valid pond!";
    } elseif(!isActivePond((int)$pond_id)){
        $errors['pond_id'] = "Expenses can only be assigned to active ponds!";
    } else {
        $pond_id = (string)(int)$pond_id;
    }
}

if(!isPositiveNumber($amount)){
    $errors['amount'] = "Amount must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($amount)){
    $errors['amount'] = "Amount can have at most 2 decimal places!";
} elseif((float)$amount > 100000000){
    $errors['amount'] = "Amount is too large (maximum 100,000,000)!";
}

if($description == ""){
    $errors['description'] = "Description is required!";
} elseif(strlen($description) > 255){
    $errors['description'] = "Description must be 255 characters or less!";
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$expenseData = [
    'expense_date' => $expense_date,
    'category' => $category,
    'pond_id' => $pond_id,
    'amount' => $amount,
    'description' => $description,
    'created_by' => $_SESSION['user_id']
];

$savedAmount = addExpense($expenseData);

if($savedAmount !== false){
    $where = "general expense";
    if($pond_id != ""){
        $pond = getPondById((int)$pond_id);
        if($pond){
            $where = $pond['pond_name'];
        }
    }

    echo json_encode(['success' => true, 'message' => "Expense saved! Tk " . number_format((float)$savedAmount, 2) . " (" . ucfirst($category) . ", " . $where . ")."]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save expense!']);
}
?>