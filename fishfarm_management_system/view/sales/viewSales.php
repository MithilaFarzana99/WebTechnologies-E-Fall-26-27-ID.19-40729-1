<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('sales');
require_once('../../model/lookupModel.php');
require_once('../../model/customerModel.php');

$speciesList = getAllSpecies();
$categories = getCustomerCategories();
$today = getDbToday();

$pageTitle = 'Sales & Customers';
$activeMenu = 'sales';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Sales &amp; Customers</h2>

    <div id="salesMessage"></div>

    <!-- Cards: today, total, dues, customers (Ajax) -->
    <div id="salesSummary"></div>

    <div class="tabs">
        <button class="tab-btn active" id="btn_sales" onclick="showSalesTab('sales')">Sales</button>
        <button class="tab-btn" id="btn_customers" onclick="showSalesTab('customers')">Customers</button>
    </div>

    <!-- Sales Tab -->
    <div class="tab-content active" id="tab_sales">
        <?php if(canManage('sales')): ?>
            <button class="btn btn-primary" onclick="openCreateSale()">+ Create Sale</button>
        <?php endif; ?>

        <!-- These filters control the totals AND the table below -->
        <div class="search-box">
            <select id="salesFilterCustomer" onchange="searchSales()">
                <option value="0">All Customers</option>
            </select>

            <select id="salesFilterStatus" onchange="searchSales()">
                <option value="">All Payment Status</option>
                <option value="paid">Paid</option>
                <option value="partial">Partial</option>
                <option value="due">Not paid (due)</option>
                <option value="outstanding">Outstanding (partial + not paid)</option>
            </select>

            <span>From:</span>
            <input type="date" id="salesFilterFrom" max="<?=e($today)?>" style="width: auto;" onchange="searchSales()">

            <span>To:</span>
            <input type="date" id="salesFilterTo" max="<?=e($today)?>" style="width: auto;" onchange="searchSales()">

            <button class="btn btn-secondary btn-small" onclick="setSalesToday()">Today</button>
            <button class="btn btn-secondary btn-small" onclick="resetSalesFilters()">Clear</button>
            <p class="error-msg" id="salesFilterError"></p>
        </div>

        <div id="salesTable"></div>
    </div>

    <!-- Customers Tab -->
    <div class="tab-content" id="tab_customers">
        <?php if(canManage('sales')): ?>
            <button class="btn btn-primary" onclick="openAddCustomer()">+ Add Customer</button>
        <?php endif; ?>

        <div class="search-box">
            <input type="text" id="custKeyword" placeholder="Search by name or phone..." onkeyup="searchCustomers()">

            <select id="custFilterCategory" onchange="searchCustomers()">
                <option value="">All Categories</option>
                <?php foreach($categories as $category): ?>
                    <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn-secondary btn-small" onclick="resetCustomerFilters()">Reset</button>
        </div>

        <div id="customerTable"></div>
    </div>
</div>

<?php if(canManage('sales')): ?>
<!-- Add / Edit Customer Modal -->
<div class="modal" id="customerModal">
    <div class="modal-content">
        <h3 id="custModalTitle">Add Customer</h3>

        <input type="hidden" id="cust_id" value="0">

        <div class="form-group">
            <label>Customer Name: <span class="required">*</span></label>
            <input type="text" id="cust_name" onblur="checkCustName()">
            <p class="error-msg" id="custNameError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Phone: <span class="required">*</span></label>
                <input type="text" id="cust_phone" placeholder="01XXXXXXXXX" onblur="checkCustPhone()">
                <p class="error-msg" id="custPhoneError"></p>
            </div>

            <div class="form-group">
                <label>Category: <span class="required">*</span></label>
                <select id="cust_category" onchange="checkCustCategory()">
                    <option value="">Select Category</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="custCategoryError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Email (optional):</label>
            <input type="text" id="cust_email" onblur="checkCustEmail()">
            <p class="error-msg" id="custEmailError"></p>
        </div>

        <div class="form-group">
            <label>Address (optional):</label>
            <input type="text" id="cust_address" onblur="checkCustAddress()">
            <p class="error-msg" id="custAddressError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveCustomer()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('customerModal')">Cancel</button>
        </div>
    </div>
</div>

<!-- Create Sale Modal -->
<div class="modal" id="saleModal">
    <div class="modal-content">
        <h3>Create Sale</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Customer: <span class="required">*</span></label>
                <select id="sale_customer" onchange="checkSaleCustomer()">
                    <option value="">Select Customer</option>
                </select>
                <p class="error-msg" id="saleCustomerError"></p>
            </div>

            <div class="form-group">
                <label>Species: <span class="required">*</span></label>
                <select id="sale_species" onchange="checkSaleSpecies()">
                    <option value="">Select Species</option>
                    <?php foreach($speciesList as $species): ?>
                        <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="saleSpeciesError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Sale Date: <span class="required">*</span></label>
            <input type="date" id="sale_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkSaleDate()">
            <p class="error-msg" id="saleDateError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Weight (kg): <span class="required">*</span></label>
                <input type="text" id="sale_weight" oninput="calculateSaleAmounts()" onblur="checkSaleWeight(); checkSalePaid()">
                <p class="error-msg" id="saleWeightError"></p>
            </div>

            <div class="form-group">
                <label>Price per kg (Tk): <span class="required">*</span></label>
                <input type="text" id="sale_price" oninput="calculateSaleAmounts()" onblur="checkSalePrice(); checkSalePaid()">
                <p class="error-msg" id="salePriceError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Total Amount:</label>
            <input type="text" id="saleTotal" value="Tk 0.00" readonly>
            <small>Total = weight x price per kg, rounded to 2 decimals</small>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Payment: <span class="required">*</span></label>
                <select id="sale_state" onchange="onSaleStateChange()">
                    <option value="paid">Paid in full</option>
                    <option value="partial">Partial payment</option>
                    <option value="due">Not paid (due)</option>
                </select>
                <p class="error-msg" id="saleStateError"></p>
            </div>

            <div class="form-group">
                <label>Paid Amount (Tk):</label>
                <input type="text" id="sale_paid" value="0.00" readonly oninput="calculateSaleAmounts()" onblur="checkSalePaid()">
                <p class="error-msg" id="salePaidError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Due Amount:</label>
            <input type="text" id="saleDue" value="Tk 0.00" readonly>
            <small>Due = total - paid</small>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveSale()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('saleModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Customer Details Modal -->
<div class="modal" id="customerViewModal">
    <div class="modal-content modal-wide">
        <div id="customerDetails"></div>

        <div class="form-actions">
            <button class="btn btn-secondary" onclick="closeModal('customerViewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Receipt Modal (printable) -->
<div class="modal" id="receiptModal">
    <div class="modal-content modal-wide">
        <div id="receiptContent"></div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="printReceipt()">Print</button>
            <button class="btn btn-secondary" onclick="closeModal('receiptModal')">Close</button>
        </div>
    </div>
</div>

<script>
    // Switch between the Sales and Customers tabs
    function showSalesTab(tabName){
        let tabs = ['sales', 'customers'];

        for(let i = 0; i < tabs.length; i++){
            document.getElementById('tab_' + tabs[i]).classList.remove('active');
            document.getElementById('btn_' + tabs[i]).classList.remove('active');
        }

        document.getElementById('tab_' + tabName).classList.add('active');
        document.getElementById('btn_' + tabName).classList.add('active');
    }

    // Load the cards, the sales and the customers when the page opens
    refreshSalesPage();
</script>

<?php require_once('../include/footer.php'); ?>