<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('stock');
require_once('../../model/lookupModel.php');

$activePonds = getActivePonds();
$allPonds = getAllPonds();
$speciesList = getAllSpecies();
$today = getDbToday();

$pageTitle = 'Fish Stock & Stocking';
$activeMenu = 'stock';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Fish Stock &amp; Stocking</h2>

    <div id="stockMessage"></div>

    <!-- Summary cards + stock estimate (Ajax) -->
    <div id="stockSummary"></div>

    <?php if(canManage('stock')): ?>
        <button class="btn btn-primary" onclick="openAddStocking()">+ Add Stocking</button>
        <button class="btn btn-secondary" onclick="openAdjustStock()">Adjust Stock</button>
    <?php endif; ?>

    <h3>Stocking History</h3>

    <div class="search-box">
        <select id="stockFilterPond" onchange="searchStockings()">
            <option value="0">All Ponds</option>
            <?php foreach($allPonds as $pond): ?>
                <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
            <?php endforeach; ?>
        </select>

        <select id="stockFilterSpecies" onchange="searchStockings()">
            <option value="0">All Species</option>
            <?php foreach($speciesList as $species): ?>
                <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn-secondary btn-small" onclick="resetStockFilters()">Reset</button>
    </div>

    <div id="stockTable"></div>

    <h3>Stock Adjustment History</h3>
    <div id="adjustmentTable"></div>
</div>

<?php if(canManage('stock')): ?>
<!-- Add Stocking Modal -->
<div class="modal" id="stockModal">
    <div class="modal-content">
        <h3>Add Stocking</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="stock_pond" onchange="checkStockPond()">
                    <option value="">Select Pond</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="stockPondError"></p>
            </div>

            <div class="form-group">
                <label>Species: <span class="required">*</span></label>
                <select id="stock_species" onchange="checkStockSpecies()">
                    <option value="">Select Species</option>
                    <?php foreach($speciesList as $species): ?>
                        <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="stockSpeciesError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Stocking Date: <span class="required">*</span></label>
            <input type="date" id="stock_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkStockDate()">
            <p class="error-msg" id="stockDateError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Fingerling Count: <span class="required">*</span></label>
                <input type="text" id="stock_count" oninput="calculateStockTotal()" onblur="checkStockCount()">
                <p class="error-msg" id="stockCountError"></p>
            </div>

            <div class="form-group">
                <label>Unit Price (Tk): <span class="required">*</span></label>
                <input type="text" id="stock_price" oninput="calculateStockTotal()" onblur="checkStockPrice()">
                <p class="error-msg" id="stockPriceError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Total Purchase Cost:</label>
            <input type="text" id="stockTotal" value="Tk 0.00" readonly>
            <small>Total = fingerling count x unit price</small>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveStocking()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('stockModal')">Cancel</button>
        </div>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div class="modal" id="adjustModal">
    <div class="modal-content">
        <h3>Adjust Stock</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="adj_pond" onchange="checkAdjPond()">
                    <option value="">Select Pond</option>
                    <?php foreach($allPonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="adjPondError"></p>
            </div>

            <div class="form-group">
                <label>Species: <span class="required">*</span></label>
                <select id="adj_species" onchange="checkAdjSpecies()">
                    <option value="">Select Species</option>
                    <?php foreach($speciesList as $species): ?>
                        <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="adjSpeciesError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Type: <span class="required">*</span></label>
                <select id="adj_type">
                    <option value="decrease">Decrease (mortality / lower recount)</option>
                    <option value="increase">Increase (higher recount)</option>
                </select>
                <p class="error-msg" id="adjTypeError"></p>
            </div>

            <div class="form-group">
                <label>Fish Count: <span class="required">*</span></label>
                <input type="text" id="adj_count" onblur="checkAdjCount()">
                <p class="error-msg" id="adjCountError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Date: <span class="required">*</span></label>
            <input type="date" id="adj_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkAdjDate()">
            <p class="error-msg" id="adjDateError"></p>
        </div>

        <div class="form-group">
            <label>Reason: <span class="required">*</span></label>
            <textarea id="adj_reason" rows="3" onblur="checkAdjReason()"></textarea>
            <p class="error-msg" id="adjReasonError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveAdjustment()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('adjustModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Load summary, stocking history and adjustment history when the page opens
    refreshStockPage();
</script>

<?php require_once('../include/footer.php'); ?>