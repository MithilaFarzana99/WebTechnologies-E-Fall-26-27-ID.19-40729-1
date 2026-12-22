<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/lookupModel.php');
require_once('../model/customerModel.php');
require_once('../model/salesModel.php');

header('Content-Type: application/json');

if(!canManage('sales')){
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$customer_id = isset($decoded['customer_id']) ? (int)$decoded['customer_id'] : 0;
$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;
$sale_date = isset($decoded['sale_date']) ? trim($decoded['sale_date']) : '';
$weight_kg = isset($decoded['weight_kg']) ? trim($decoded['weight_kg']) : '';
$price_per_kg = isset($decoded['price_per_kg']) ? trim($decoded['price_per_kg']) : '';
$payment_state = isset($decoded['payment_state']) ? trim($decoded['payment_state']) : '';
$paid_amount = isset($decoded['paid_amount']) ? trim($decoded['paid_amount']) : '';

// Validation (error message for each field)
$errors = [];

if($customer_id <= 0 || !getCustomerById($customer_id)){
    $errors['customer_id'] = "Please select a customer!";
}

if($species_id <= 0 || !speciesExists($species_id)){
    $errors['species_id'] = "Please select a species!";
}

if($sale_date == "" || !isValidDate($sale_date)){
    $errors['sale_date'] = "Please enter a valid sale date!";
} elseif($sale_date > getDbToday()){
    $errors['sale_date'] = "Sale date cannot be in the future!";
}

if(!isPositiveNumber($weight_kg)){
    $errors['weight_kg'] = "Weight must be a number greater than 0!";
} elseif(!hasMaxTwoDecimals($weight_kg)){
    $errors['weight_kg'] = "Weight can have at most 2 decimal places!";
} elseif((float)$weight_kg > 100000){
    $errors['weight_kg'] = "Weight is too large!";
}

if($price_per_kg == ""){
    $errors['price_per_kg'] = "Price per kg is required!";
} elseif(!isNonNegativeNumber($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg must be a number (0 or more)!";
} elseif(!hasMaxTwoDecimals($price_per_kg)){
    $errors['price_per_kg'] = "Price per kg can have at most 2 decimal places!";
} elseif((float)$price_per_kg > 10000){
    $errors['price_per_kg'] = "Price per kg is too large!";
}

// Total of the sale in hundredths (only when weight and price are valid)
$total100 = null;
if(!isset($errors['weight_kg']) && !isset($errors['price_per_kg'])){
    $total100 = intdiv(toHundredths($weight_kg) * toHundredths($price_per_kg) + 50, 100);
}

// Payment: paid = whole total, due = nothing paid, partial = typed amount (0 < paid < total)
if(!in_array($payment_state, getPaymentStates(), true)){
    $errors['payment_state'] = "Please select a payment status!";
} elseif($payment_state == 'partial'){
    if($paid_amount == ""){
        $errors['paid_amount'] = "Paid amount is required for a partial payment!";
    } elseif(!isPositiveNumber($paid_amount)){
        $errors['paid_amount'] = "Paid amount must be a number greater than 0!";
    } elseif(!hasMaxTwoDecimals($paid_amount)){
        $errors['paid_amount'] = "Paid amount can have at most 2 decimal places!";
    } elseif($total100 !== null){
        if($total100 <= 0){
            $errors['paid_amount'] = "A partial payment needs a total greater than Tk 0.00!";
        } elseif(toHundredths($paid_amount) >= $total100){
            $errors['paid_amount'] = "A partial payment must be less than the total (Tk " . number_format($total100 / 100, 2) . "). Choose Paid in full instead.";
        }
    }
}

if(count($errors) > 0){
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$saleData = [
    'customer_id' => $customer_id,
    'species_id' => $species_id,
    'sale_date' => $sale_date,
    'weight_kg' => $weight_kg,
    'price_per_kg' => $price_per_kg,
    'payment_state' => $payment_state,
    'paid_amount' => $paid_amount,
    'created_by' => $_SESSION['user_id']
];

$result = addSale($saleData);

if($result !== false){
    $message = "Sale recorded! Receipt no. " . getReceiptNumber($result['id']);
    $message .= ". Total: Tk " . number_format((float)$result['total_amount'], 2);
    $message .= ", paid: Tk " . number_format((float)$result['paid_amount'], 2);
    $message .= ", due: Tk " . number_format((float)$result['due_amount'], 2) . ".";

    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save sale!']);
}
?>