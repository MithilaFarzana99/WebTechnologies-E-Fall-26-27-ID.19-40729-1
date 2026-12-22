<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('inventory');
require_once('../../model/lookupModel.php');
require_once('../../model/inventoryModel.php');

$categories = getInventoryCategories();
$units = getInventoryUnits();
$today = getDbToday();

$pageTitle = 'Inventory';
$activeMenu = 'inventory';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Inventory</h2>

    <div id="inventoryMessage"></div>

    <!-- Low stock banner + summary cards (Ajax) -->
    <div id="inventorySummary"></div>

    <?php if(canManage('inventoryItem')): ?>
        <button class="btn btn-primary" onclick="openAddItem()">+ Add Item</button>
    <?php endif; ?>

    <?php if(canManage('inventory')): ?>
        <button class="btn btn-primary" onclick="openAddPurchase(0)">+ Add Purchase</button>
        <button class="btn btn-secondary" onclick="openUseStock(0)">Use Stock</button>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn active" id="btn_items" onclick="showInventoryTab('items')">Stock Items</button>
        <button class="tab-btn" id="btn_moves" onclick="showInventoryTab('moves')">Movement History</button>
    </div>

    <!-- Stock Items Tab -->
    <div class="tab-content active" id="tab_items">
        <div class="search-box">
            <input type="text" id="invKeyword" placeholder="Search by item name..." onkeyup="searchInventory()">

            <select id="invFilterCategory" onchange="searchInventory()">
                <option value="">All Categories</option>
                <?php foreach($categories as $category): ?>
                    <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                <?php endforeach; ?>
            </select>

            <select id="invFilterStatus" onchange="searchInventory()">
                <option value="">All Stock Levels</option>
                <option value="low">Low stock (at or below reorder level)</option>
                <option value="ok">OK</option>
            </select>

            <button class="btn btn-secondary btn-small" onclick="resetInventoryFilters()">Reset</button>
        </div>

        <div id="inventoryTable"></div>
    </div>

    <!-- Movement History Tab (read-only) -->
    <div class="tab-content" id="tab_moves">
        <div class="search-box">
            <select id="moveFilterItem" onchange="searchMovements()">
                <option value="0">All Items</option>
            </select>

            <select id="moveFilterType" onchange="searchMovements()">
                <option value="">Received and Used</option>
                <option value="in">Received only</option>
                <option value="out">Used only</option>
            </select>

            <span>From:</span>
            <input type="date" id="moveFilterFrom" max="<?=e($today)?>" style="width: auto;" onchange="searchMovements()">

            <span>To:</span>
            <input type="date" id="moveFilterTo" max="<?=e($today)?>" style="width: auto;" onchange="searchMovements()">

            <button class="btn btn-secondary btn-small" onclick="resetMovementFilters()">Clear</button>
            <p class="error-msg" id="movementFilterError"></p>
        </div>

        <div id="movementTable"></div>
    </div>
</div>

<?php if(canManage('inventoryItem')): ?>
<!-- Add Item Modal -->
<div class="modal" id="itemModal">
    <div class="modal-content">
        <h3>Add Inventory Item</h3>

        <div class="form-group">
            <label>Item Name: <span class="required">*</span></label>
            <input type="text" id="inv_name" onblur="checkInvName()">
            <p class="error-msg" id="invNameError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Category: <span class="required">*</span></label>
                <select id="inv_category" onchange="checkInvCategory()">
                    <option value="">Select Category</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?=e($category)?>"><?=e(ucfirst($category))?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="invCategoryError"></p>
            </div>

            <div class="form-group">
                <label>Unit: <span class="required">*</span></label>
                <select id="inv_unit" onchange="checkInvUnit()">
                    <option value="">Select Unit</option>
                    <?php foreach($units as $unit): ?>
                        <option value="<?=e($unit)?>"><?=e($unit)?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="invUnitError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Opening Quantity: <span class="required">*</span></label>
                <input type="text" id="inv_opening" value="0" onblur="checkInvOpening()">
                <p class="error-msg" id="invOpeningError"></p>
            </div>

            <div class="form-group">
                <label>Reorder Level: <span class="required">*</span></label>
                <input type="text" id="inv_reorder" value="0" onblur="checkInvReorder()">
                <p class="error-msg" id="invReorderError"></p>
            </div>
        </div>

        <small>An item is marked low when its quantity is at or below the reorder level. Feed items with unit <strong>kg</strong> appear in the Feed Management form.</small>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveInventoryItem()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('itemModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if(canManage('inventory')): ?>
<!-- Add Purchase Modal -->
<div class="modal" id="purchaseModal">
    <div class="modal-content">
        <h3>Add Purchase (Stock In)</h3>

        <div class="form-group">
            <label>Item: <span class="required">*</span></label>
            <select id="pur_item" onchange="checkPurItem(); updatePurchaseInfo()">
                <option value="">Select Item</option>
            </select>
            <p class="error-msg" id="purItemError"></p>
            <p class="success-msg" id="purUnitHint"></p>
        </div>

        <div class="form-group">
            <label>Purchase Date: <span class="required">*</span></label>
            <input type="date" id="pur_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkPurDate()">
            <p class="error-msg" id="purDateError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Quantity: <span class="required">*</span></label>
                <input type="text" id="pur_quantity" oninput="calculatePurchaseTotal()" onblur="checkPurQuantity()">
                <p class="error-msg" id="purQuantityError"></p>
            </div>

            <div class="form-group">
                <label>Unit Cost (Tk): <span class="required">*</span></label>
                <input type="text" id="pur_cost" oninput="calculatePurchaseTotal()" onblur="checkPurCost()">
                <p class="error-msg" id="purCostError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Total Purchase Cost:</label>
            <input type="text" id="purTotal" value="Tk 0.00" readonly>
            <small>Total = quantity x unit cost. Purchases are not added to Expenses automatically.</small>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="savePurchase()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('purchaseModal')">Cancel</button>
        </div>
    </div>
</div>

<!-- Use Stock Modal -->
<div class="modal" id="useModal">
    <div class="modal-content">
        <h3>Use Stock (Stock Out)</h3>

        <div class="form-group">
            <label>Item: <span class="required">*</span></label>
            <select id="use_item" onchange="checkUseItem(); updateUseStockInfo()">
                <option value="">Select Item</option>
            </select>
            <p class="error-msg" id="useItemError"></p>
        </div>

        <div class="form-group">
            <label>Usage Date: <span class="required">*</span></label>
            <input type="date" id="use_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkUseDate()">
            <p class="error-msg" id="useDateError"></p>
        </div>

        <div class="form-group">
            <label>Quantity: <span class="required">*</span></label>
            <input type="text" id="use_quantity" oninput="updateUseStockHint()" onblur="checkUseQuantity()">
            <p class="success-msg" id="useStockHint"></p>
            <p class="error-msg" id="useStockWarning"></p>
            <p class="error-msg" id="useQuantityError"></p>
        </div>

        <div class="form-group">
            <label>Purpose: <span class="required">*</span></label>
            <input type="text" id="use_purpose" placeholder="e.g. Lime treatment for Pond C" onblur="checkUsePurpose()">
            <p class="error-msg" id="usePurposeError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveUsage()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('useModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Switch between the Stock Items and Movement History tabs
    function showInventoryTab(tabName){
        let tabs = ['items', 'moves'];

        for(let i = 0; i < tabs.length; i++){
            document.getElementById('tab_' + tabs[i]).classList.remove('active');
            document.getElementById('btn_' + tabs[i]).classList.remove('active');
        }

        document.getElementById('tab_' + tabName).classList.add('active');
        document.getElementById('btn_' + tabName).classList.add('active');
    }

    // Load the summary, the item table and the movement history when the page opens
    refreshInventoryPage();
</script>

<?php require_once('../include/footer.php'); ?>