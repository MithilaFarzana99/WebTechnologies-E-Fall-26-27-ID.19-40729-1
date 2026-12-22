<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('harvest');
require_once('../../model/lookupModel.php');

$activePonds = getActivePonds();
$allPonds = getAllPonds();
$speciesList = getAllSpecies();
$today = getDbToday();

$pageTitle = 'Harvest Management';
$activeMenu = 'harvest';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Harvest Management</h2>

    <div id="harvestMessage"></div>

    <?php if(canManage('harvest')): ?>
        <button class="btn btn-primary" onclick="openAddHarvest()">+ Add Harvest</button>
    <?php endif; ?>

    <!-- These filters control the summary AND the history below -->
    <div class="search-box">
        <select id="harvestFilterPond" onchange="refreshHarvestPage()">
            <option value="0">All Ponds</option>
            <?php foreach($allPonds as $pond): ?>
                <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
            <?php endforeach; ?>
        </select>

        <select id="harvestFilterSpecies" onchange="refreshHarvestPage()">
            <option value="0">All Species</option>
            <?php foreach($speciesList as $species): ?>
                <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
            <?php endforeach; ?>
        </select>

        <span>From:</span>
        <input type="date" id="harvestFilterFrom" max="<?=e($today)?>" style="width: auto;" onchange="refreshHarvestPage()">

        <span>To:</span>
        <input type="date" id="harvestFilterTo" max="<?=e($today)?>" style="width: auto;" onchange="refreshHarvestPage()">

        <button class="btn btn-secondary btn-small" onclick="resetHarvestFilters()">Clear</button>
        <p class="error-msg" id="harvestFilterError"></p>
    </div>

    <!-- KPI cards + species-wise and pond-wise summary (Ajax) -->
    <div id="harvestSummary"></div>

    <!-- Harvest history (Ajax) -->
    <div id="harvestTable"></div>
</div>

<?php if(canManage('harvest')): ?>
<!-- Add Harvest Modal -->
<div class="modal" id="harvestModal">
    <div class="modal-content">
        <h3>Add Harvest</h3>

        <?php if(count($activePonds) == 0): ?>
            <div class="alert alert-warning">There are no active ponds. Add or activate a pond first.</div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="harvest_pond" onchange="checkHarvestPond(); loadHarvestStock()">
                    <option value="">Select Pond</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="harvestPondError"></p>
            </div>

            <div class="form-group">
                <label>Species: <span class="required">*</span></label>
                <select id="harvest_species" onchange="checkHarvestSpecies(); loadHarvestStock()">
                    <option value="">Select Species</option>
                    <?php foreach($speciesList as $species): ?>
                        <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="harvestSpeciesError"></p>
            </div>
        </div>

        <p class="success-msg" id="harvestStockHint"></p>
        <p class="error-msg" id="harvestStockWarning"></p>

        <div class="form-group">
            <label>Harvest Date: <span class="required">*</span></label>
            <input type="date" id="harvest_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkHarvestDate()">
            <p class="error-msg" id="harvestDateError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Total Weight (kg): <span class="required">*</span></label>
                <input type="text" id="harvest_total" oninput="calculateHarvestValues()" onblur="checkHarvestTotal(); checkHarvestRejected()">
                <p class="error-msg" id="harvestTotalError"></p>
            </div>

            <div class="form-group">
                <label>Rejected / Dead (kg): <span class="required">*</span></label>
                <input type="text" id="harvest_rejected" value="0" oninput="calculateHarvestValues()" onblur="checkHarvestRejected()">
                <p class="error-msg" id="harvestRejectedError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Saleable Weight:</label>
            <input type="text" id="harvestSaleable" value="0.00 kg" readonly>
            <small>Saleable weight = total weight - rejected / dead weight</small>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Expected Price per kg (Tk): <span class="required">*</span></label>
                <input type="text" id="harvest_price" oninput="calculateHarvestValues()" onblur="checkHarvestPrice()">
                <p class="error-msg" id="harvestPriceError"></p>
            </div>

            <div class="form-group">
                <label>Estimated Value (estimate):</label>
                <input type="text" id="harvestValue" value="Tk 0.00" readonly>
                <small>Saleable weight x price. Not counted as sales income.</small>
            </div>
        </div>

        <div class="form-group">
            <label>Harvested Fish Count (optional):</label>
            <input type="text" id="harvest_count" oninput="updateHarvestStockHint()" onblur="checkHarvestCount()">
            <small>Fill this in to keep the fish stock estimate accurate. Harvest weight (kg) is never subtracted from the fish count.</small>
            <p class="error-msg" id="harvestCountError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveHarvest()" <?php if(count($activePonds) == 0){ echo "disabled"; } ?>>Save</button>
            <button class="btn btn-secondary" onclick="closeModal('harvestModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Load the summary and the history when the page opens
    refreshHarvestPage();
</script>

<?php require_once('../include/footer.php'); ?>