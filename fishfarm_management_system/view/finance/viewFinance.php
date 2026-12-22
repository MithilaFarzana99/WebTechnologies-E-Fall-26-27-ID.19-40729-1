<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('finance');
require_once('../../model/lookupModel.php');
require_once('../../model/financeModel.php');

$activePonds = getActivePonds();
$allPonds = getAllPonds();
$categories = getExpenseCategories();
$today = getDbToday();

$pageTitle = 'Expense & Profit';
$activeMenu = 'finance';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Expense &amp; Profit</h2>

    <div id="financeMessage"></div>

    <!-- The period controls the cards, the category table, the expense list and the pond-wise costs -->
    <div class="search-box">
        <strong>Period:</strong>

        <span>From:</span>
        <input type="date" id="financeFrom" max="<?=e($today)?>" style="width: auto;" onchange="refreshFinancePage()">

        <span>To:</span>
        <input type="date" id="financeTo" max="<?=e($today)?>" style="width: auto;" onchange="refreshFinancePage()">

        <button class="btn btn-secondary btn-small" onclick="setFinanceThisMonth()">This Month</button>
        <button class="btn btn-secondary btn-small" onclick="resetFinancePeriod()">Clear</button>
        <p class="error-msg" id="financePeriodError"></p>
    </div>

    <!-- Income, expense, net profit and the category table (Ajax) -->
    <div id="financeSummary"></div>

    <?php if(canManage('finance')): ?>
        <button class="btn btn-primary" onclick="openAddExpense()">+ Add Expense</button>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn active" id="btn_expenses" onclick="showFinanceTab('expenses')">Expense List</button>
        <button class="tab-btn" id="btn_ponds" onclick="showFinanceTab('ponds')">Pond-wise Costs</button>
    </div>

    <!-- Expense List Tab -->
    <div class="tab-content active" id="tab_expenses">
        <div class="search-box">
            <select id="expFilterCategory" onchange="searchExpenses()">
                <option value="">All Categories</option>
                <?php foreach($categories as $category): ?>
                    <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                <?php endforeach; ?>
            </select>

            <select id="expFilterPond" onchange="searchExpenses()">
                <option value="0">All Ponds</option>
                <option value="general">General expenses (no pond)</option>
                <?php foreach($allPonds as $pond): ?>
                    <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn-secondary btn-small" onclick="resetExpenseFilters()">Reset</button>
        </div>

        <div id="expenseTable"></div>
    </div>

    <!-- Pond-wise Costs Tab -->
    <div class="tab-content" id="tab_ponds">
        <div id="pondCostTable"></div>
    </div>
</div>

<?php if(canManage('finance')): ?>
<!-- Add Expense Modal -->
<div class="modal" id="expenseModal">
    <div class="modal-content">
        <h3>Add Expense</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Expense Date: <span class="required">*</span></label>
                <input type="date" id="exp_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkExpDate()">
                <p class="error-msg" id="expDateError"></p>
            </div>

            <div class="form-group">
                <label>Category: <span class="required">*</span></label>
                <select id="exp_category" onchange="checkExpCategory()">
                    <option value="">Select Category</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="expCategoryError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Pond (optional):</label>
            <select id="exp_pond">
                <option value="">General expense (no pond)</option>
                <?php foreach($activePonds as $pond): ?>
                    <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                <?php endforeach; ?>
            </select>
            <small>Leave it empty for general costs such as wages or electricity.</small>
            <p class="error-msg" id="expPondError"></p>
        </div>

        <div class="form-group">
            <label>Amount (Tk): <span class="required">*</span></label>
            <input type="text" id="exp_amount" onblur="checkExpAmount()">
            <p class="error-msg" id="expAmountError"></p>
        </div>

        <div class="form-group">
            <label>Description: <span class="required">*</span></label>
            <input type="text" id="exp_description" placeholder="e.g. Aerator electricity bill" onblur="checkExpDescription()">
            <p class="error-msg" id="expDescError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveExpense()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('expenseModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Switch between the Expense List and Pond-wise Costs tabs
    function showFinanceTab(tabName){
        let tabs = ['expenses', 'ponds'];

        for(let i = 0; i < tabs.length; i++){
            document.getElementById('tab_' + tabs[i]).classList.remove('active');
            document.getElementById('btn_' + tabs[i]).classList.remove('active');
        }

        document.getElementById('tab_' + tabName).classList.add('active');
        document.getElementById('btn_' + tabName).classList.add('active');
    }

    // Load the summary, the expense list and the pond-wise costs when the page opens
    refreshFinancePage();
</script>

<?php require_once('../include/footer.php'); ?>