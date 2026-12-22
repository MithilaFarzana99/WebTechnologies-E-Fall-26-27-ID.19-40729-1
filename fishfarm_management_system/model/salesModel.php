<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchSalesRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Payment states of a sale (the saved status always follows the amounts)
function getPaymentStates(){
    return ['paid', 'partial', 'due'];
}

// Receipt number shown on the receipt (sale 12 -> R-00012)
function getReceiptNumber($sale_id){
    return 'R-' . str_pad((string)(int)$sale_id, 5, '0', STR_PAD_LEFT);
}

// Shared WHERE part of the filters (dates are checked in the controller)
// customer 0 = all, status '' = all, 'outstanding' = partial + due, empty date = no limit
function buildSalesWhere($con, $customer_id, $status, $from, $to){
    $customer_id = (int)$customer_id;
    $where = "WHERE 1 = 1";

    if($customer_id > 0){
        $where .= " AND s.customer_id = {$customer_id}";
    }

    if(in_array($status, getPaymentStates(), true)){
        $where .= " AND s.payment_status = '{$status}'";
    } elseif($status == 'outstanding'){
        $where .= " AND s.due_amount > 0";
    }

    if($from != ""){
        $from = mysqli_real_escape_string($con, $from);
        $where .= " AND s.sale_date >= '{$from}'";
    }

    if($to != ""){
        $to = mysqli_real_escape_string($con, $to);
        $where .= " AND s.sale_date <= '{$to}'";
    }

    return $where;
}

// Sales history
function searchSales($customer_id, $status, $from, $to, $limit){
    $con = getConnection();
    $where = buildSalesWhere($con, $customer_id, $status, $from, $to);
    $limit = (int)$limit;

    $sql = "SELECT s.id, s.sale_date, c.customer_name, sp.species_name, s.weight_kg, s.price_per_kg,
            s.total_amount, s.paid_amount, s.due_amount, s.payment_status
            FROM sales s
            JOIN customers c ON s.customer_id = c.id
            JOIN species sp ON s.species_id = sp.id
            {$where}
            ORDER BY s.sale_date DESC, s.id DESC
            LIMIT {$limit}";

    return fetchSalesRows($con, $sql);
}

// Totals of ALL sales that match the filters (not only the rows shown)
function getSalesTotals($customer_id, $status, $from, $to){
    $con = getConnection();
    $where = buildSalesWhere($con, $customer_id, $status, $from, $to);

    $sql = "SELECT COUNT(*) AS total_records,
            IFNULL(SUM(s.weight_kg), 0) AS total_kg,
            IFNULL(SUM(s.total_amount), 0) AS total_amount,
            IFNULL(SUM(s.paid_amount), 0) AS paid_amount,
            IFNULL(SUM(s.due_amount), 0) AS due_amount
            FROM sales s
            {$where}";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_records' => 0, 'total_kg' => 0, 'total_amount' => 0, 'paid_amount' => 0, 'due_amount' => 0];
}

// Numbers for the cards at the top of the page (all sales, no filters)
function getSalesOverview(){
    $con = getConnection();

    $sql = "SELECT COUNT(*) AS all_count,
            IFNULL(SUM(total_amount), 0) AS all_total,
            IFNULL(SUM(due_amount), 0) AS all_due,
            IFNULL(SUM(CASE WHEN sale_date = CURDATE() THEN total_amount ELSE 0 END), 0) AS today_total,
            IFNULL(SUM(sale_date = CURDATE()), 0) AS today_count
            FROM sales";
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['all_count' => 0, 'all_total' => 0, 'all_due' => 0, 'today_total' => 0, 'today_count' => 0];
}

// One sale with its customer, species and the user who recorded it (used by the receipt)
function getSaleById($sale_id){
    $con = getConnection();
    $sale_id = (int)$sale_id;

    $sql = "SELECT s.id, s.sale_date, s.weight_kg, s.price_per_kg, s.total_amount, s.paid_amount, s.due_amount,
            s.payment_status, c.customer_name, c.phone, c.email, c.address, sp.species_name, u.full_name
            FROM sales s
            JOIN customers c ON s.customer_id = c.id
            JOIN species sp ON s.species_id = sp.id
            LEFT JOIN users u ON s.created_by = u.id
            WHERE s.id = {$sale_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Adds a sale. Everything is calculated here in whole hundredths:
// total = weight x price, due = total - paid
// payment_state paid -> paid = total, due -> paid = 0, partial -> the typed paid amount (0 < paid < total)
// Returns ['id', 'total_amount', 'paid_amount', 'due_amount'] or false
function addSale($data){
    $con = getConnection();

    $customer_id = (int)$data['customer_id'];
    $species_id = (int)$data['species_id'];
    $created_by = (int)$data['created_by'];
    $sale_date = mysqli_real_escape_string($con, $data['sale_date']);

    $weight100 = toHundredths($data['weight_kg']);
    $price100 = toHundredths($data['price_per_kg']);

    // hundredths x hundredths = ten-thousandths -> divide by 100 (rounded) to get hundredths
    $total100 = intdiv($weight100 * $price100 + 50, 100);

    if($data['payment_state'] == 'paid'){
        $paid100 = $total100;
    } elseif($data['payment_state'] == 'due'){
        $paid100 = 0;
    } elseif($data['payment_state'] == 'partial'){
        $paid100 = toHundredths($data['paid_amount']);
    } else {
        return false;
    }

    // Safety check (the controller already checks this)
    if($paid100 > $total100){
        return false;
    }

    $due100 = $total100 - $paid100;

    if($due100 == 0){
        $payment_status = 'paid';
    } elseif($paid100 == 0){
        $payment_status = 'due';
    } else {
        $payment_status = 'partial';
    }

    $weight = number_format($weight100 / 100, 2, '.', '');
    $price = number_format($price100 / 100, 2, '.', '');
    $total = number_format($total100 / 100, 2, '.', '');
    $paid = number_format($paid100 / 100, 2, '.', '');
    $due = number_format($due100 / 100, 2, '.', '');

    $sql = "INSERT INTO sales (customer_id, species_id, sale_date, weight_kg, price_per_kg, total_amount, paid_amount, due_amount, payment_status, created_by)
            VALUES ({$customer_id}, {$species_id}, '{$sale_date}', {$weight}, {$price}, {$total}, {$paid}, {$due}, '{$payment_status}', {$created_by})";

    if(mysqli_query($con, $sql)){
        return [
            'id' => mysqli_insert_id($con),
            'total_amount' => $total,
            'paid_amount' => $paid,
            'due_amount' => $due
        ];
    }
    return false;
}
?>