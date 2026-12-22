<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('ponds');

$pageTitle = 'Pond Management';
$activeMenu = 'ponds';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Pond Management</h2>

    <div id="pondMessage"></div>

    <?php if(canManage('ponds')): ?>
        <button class="btn btn-primary" onclick="openAddPond()">+ Add Pond</button>
    <?php endif; ?>

    <div class="search-box">
        <input type="text" id="pondKeyword" placeholder="Search by pond name..." onkeyup="searchPonds()">

        <select id="pondStatusFilter" onchange="searchPonds()">
            <option value="">All</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <button class="btn btn-secondary btn-small" onclick="resetPondFilters()">Reset</button>
    </div>

    <div id="pondTable"></div>
</div>

<?php if(canManage('ponds')): ?>
<!-- Add / Edit Pond Modal -->
<div class="modal" id="pondModal">
    <div class="modal-content">
        <h3 id="pondModalTitle">Add Pond</h3>

        <input type="hidden" id="pond_id" value="0">

        <div class="form-group">
            <label>Pond Name: <span class="required">*</span></label>
            <input type="text" id="pond_name" onblur="checkPondName()">
            <p class="error-msg" id="pondNameError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Area (decimal): <span class="required">*</span></label>
                <input type="text" id="area" onblur="checkPondArea()">
                <p class="error-msg" id="areaError"></p>
            </div>

            <div class="form-group">
                <label>Depth (feet): <span class="required">*</span></label>
                <input type="text" id="depth" onblur="checkPondDepth()">
                <p class="error-msg" id="depthError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Capacity (fish): <span class="required">*</span></label>
                <input type="text" id="capacity" onblur="checkPondCapacity()">
                <p class="error-msg" id="capacityError"></p>
            </div>

            <div class="form-group">
                <label>Water Condition: <span class="required">*</span></label>
                <select id="water_condition" onchange="checkPondCondition()">
                    <option value="">Select</option>
                    <option value="good">Good</option>
                    <option value="average">Average</option>
                    <option value="poor">Poor</option>
                </select>
                <p class="error-msg" id="conditionError"></p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="savePond()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('pondModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Load all ponds when the page opens
    searchPonds();
</script>

<?php if(canManage('ponds') && isset($_REQUEST['edit'])): ?>
<script>
    // Coming from the Edit link of the Pond Details page
    openEditPond(<?=(int)$_REQUEST['edit']?>);
</script>
<?php endif; ?>

<?php require_once('../include/footer.php'); ?>