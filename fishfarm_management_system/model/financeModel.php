<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchFinanceRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Allowed expense categories (dropdown lists + server check)
function getExpenseCategories(){
    return ['fingerlings', 'feed', 'medicine', 'labor', 'electricity', 'transport', 'other'];
}

// Shared WHERE part of the filters (dates are checked in the controller)
// category '' = all categories
// pond '' = all, 'general' = no pond, 'assigned' = any pond, a number = that pond
// empty date = no limit
function buildExpenseWhere($con, $category, $pond, $from, $to){
    $where = "WHERE 1 = 1";

    if(in_array($category, getExpenseCategories(), true)){
        $where .= " AND e.category = '{$category}'";
    }

    if($pond === 'general'){
        $where .= " AND e.pond_id IS NULL";
    } elseif($pond === 'assigned'){
        $where .= " AND e.pond_id IS NOT NULL";
    } elseif(ctype_digit((string)$pond) && (int)$pond > 0){
        $pond_id = (int)$pond;
        $where .= " AND e.pond_id = {$pond_id}";
    }

    if($from != ""){
        $from = mysqli_real_escape_string($con, $from);
        $where .= " AND e.expense_date >= '{$from}'";
    }

    if($to != ""){
        $to = mysqli_real_escape_string($con, $to);
        $where .= " AND e.expense_date <= '{$to}'";
    }

    return $where;
}

// Expense list
function searchExpenses($category, $pond, $from, $to, $limit){
    $con = getConnection();
    $where = buildExpenseWhere($con, $category, $pond, $from, $to);
    $limit = (int)$limit;

    $sql = "SELECT e.id, e.expense_date, e.category, p.pond_name, e.amount, e.description, u.full_name
            FROM expenses e
            LEFT JOIN ponds p ON e.pond_id = p.id
            LEFT JOIN users u ON e.created_by = u.id
            {$where}
            ORDER BY e.expense_date DESC, e.id DESC
            LIMIT {$limit}";

    return fetchFinanceRows($con, $sql);
}

// Number of records and total amount of ALL expenses that match the filters (not only the rows shown)
function getExpenseTotals($category, $pond, $from, $to){
    $con = getConnection();
    $where = buildExpenseWhere($con, $category, $pond, $from, $to);

    $sql = "SELECT COUNT(*) AS total_records, IFNULL(SUM(e.amount), 0) AS total_amount
            FROM expenses e
            {$where}";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_records' => 0, 'total_amount' => 0];
}

// Expense totals of a period, category by category
function getExpenseTotalsByCategory($from, $to){
    $con = getConnection();
    $where = buildExpenseWhere($con, '', '', $from, $to);

    $sql = "SELECT e.category, COUNT(*) AS record_count, SUM(e.amount) AS total_amount
            FROM expenses e
            {$where}
            GROUP BY e.category";

    return fetchFinanceRows($con, $sql);
}

// Expense totals of a period, pond by pond (general expenses are NOT in these rows)
function getExpenseTotalsByPond($from, $to){
    $con = getConnection();
    $where = buildExpenseWhere($con, '', 'assigned', $from, $to);

    $sql = "SELECT p.id, p.pond_name, p.status, COUNT(*) AS record_count, SUM(e.amount) AS total_amount
            FROM expenses e
            JOIN ponds p ON e.pond_id = p.id
            {$where}
            GROUP BY p.id, p.pond_name, p.status
            ORDER BY total_amount DESC, p.pond_name";

    return fetchFinanceRows($con, $sql);
}

// Adds an expense. pond_id "" = general expense (no pond)
// Returns the saved amount (like "1250.50") or false
function addExpense($data){
    $con = getConnection();

    if(!in_array($data['category'], getExpenseCategories(), true)){
        return false;
    }

    $expense_date = mysqli_real_escape_string($con, $data['expense_date']);
    $category = $data['category'];
    $description = mysqli_real_escape_string($con, $data['description']);
    $created_by = (int)$data['created_by'];

    $amount = number_format(toHundredths($data['amount']) / 100, 2, '.', '');

    if($data['pond_id'] == ""){
        $pond_id = "NULL";
    } else {
        $pond_id = (int)$data['pond_id'];
    }

    $sql = "INSERT INTO expenses (expense_date, category, pond_id, amount, description, created_by)
            VALUES ('{$expense_date}', '{$category}', {$pond_id}, {$amount}, '{$description}', {$created_by})";

    if(mysqli_query($con, $sql)){
        return $amount;
    }
    return false;
}
?>