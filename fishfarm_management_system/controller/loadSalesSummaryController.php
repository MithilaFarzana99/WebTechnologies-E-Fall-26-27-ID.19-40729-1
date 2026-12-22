<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/salesModel.php');
require_once('../model/customerModel.php');

// Ajax controller: returns the 4 cards at the top of the page (all sales, no filters)
if(!canAccess('sales')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$overview = getSalesOverview();
$customerCount = getCustomerCount();

echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Today's Sales</h3>";
echo "<div class='card-number'>Tk " . number_format($overview['today_total'], 2) . "</div>";
echo "<p>" . (int)$overview['today_count'] . " sales today</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Total Sales</h3>";
echo "<div class='card-number'>Tk " . number_format($overview['all_total'], 2) . "</div>";
echo "<p>" . (int)$overview['all_count'] . " sales, all time</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Outstanding Dues</h3>";
echo "<div class='card-number'>Tk " . number_format($overview['all_due'], 2) . "</div>";
echo "<p>unpaid balance of all sales</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Customers</h3>";
echo "<div class='card-number'>" . $customerCount . "</div>";
echo "<p>registered customers</p>";
echo "</div>";

echo "</div>";
?>