<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('feed');
require_once('../../model/lookupModel.php');
require_once('../../model/feedModel.php');

$activePonds = getActivePonds();
$allPonds = getAllPonds();
$feedItems = getFeedInventoryItems();
$today = getDbToday();

$pageTitle = 'Feed Management';
$activeMenu = 'feed';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Feed Management</h2>

    <div id="feedMessage"></div>

    <!-- Summary date (left) and Add button (right) -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <div class="search-box" style="margin: 0;">
            <span>Summary date:</span>
            <input type="date" id="feedSummaryDate" max="<?=e($today)?>" value="<?=e($today)?>" style="width: auto;" onchange="loadFeedSummary()">
            <button class="btn btn-secondary btn-small" onclick="setSummaryToday()">Today</button>
        </div>

        <?php if(canManage('feed')): ?>
            <button class="btn btn-primary" onclick="openAddFeed()">+ Add Feeding Record</button>
        <?php endif; ?>
    </div>

    <!-- Daily summary (Ajax) -->
    <div id="feedSummary"></div>

    <h3>Feed History</h3>

    <div class="search-box">
        <select id="feedFilterPond" onchange="searchFeed()">
            <option value="0">All Ponds</option>
            <?php foreach($allPonds as $pond): ?>
                <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
            <?php endforeach; ?>
        </select>

        <span>From:</span>
        <input type="date" id="feedFilterFrom" max="<?=e($today)?>" style="width: auto;" onchange="searchFeed()">

        <span>To:</span>
        <input type="date" id="feedFilterTo" max="<?=e($today)?>" style="width: auto;" onchange="searchFeed()">

        <button class="btn btn-secondary btn-small" onclick="resetFeedFilters()">Clear</button>
        <p class="error-msg" id="feedFilterError"></p>
    </div>

    <div id="feedTable"></div>
</div>

<?php if(canManage('feed')): ?>
<!-- Add Feeding Record Modal -->
<div class="modal" id="feedModal">
    <div class="modal-content">
        <h3>Add Feeding Record</h3>

        <?php if(count($activePonds) == 0): ?>
            <div class="alert alert-warning">There are no active ponds. Add or activate a pond first.</div>
        <?php endif; ?>

        <?php if(count($feedItems) == 0): ?>
            <div class="alert alert-warning">There are no feed items (unit kg) in Inventory. A manager must register a feed item first.</div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="feed_pond" onchange="checkFeedPond()">
                    <option value="">Select Pond</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="feedPondError"></p>
            </div>

            <div class="form-group">
                <label>Date: <span class="required">*</span></label>
                <input type="date" id="feed_date" max="<?=e($today)?>" value="<?=e($today)?>" onblur="checkFeedDate()">
                <p class="error-msg" id="feedDateError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Feed Type: <span class="required">*</span></label>
            <select id="feed_type" onchange="checkFeedType(); loadFeedStock()">
                <option value="">Select Feed Type</option>
                <?php foreach($feedItems as $item): ?>
                    <option value="<?=(int)$item['id']?>"><?=e($item['item_name'])?></option>
                <?php endforeach; ?>
            </select>
            <p class="error-msg" id="feedTypeError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Quantity (kg): <span class="required">*</span></label>
                <input type="text" id="feed_quantity" oninput="calculateFeedCost()" onblur="checkFeedQuantity()">
                <p class="success-msg" id="feedStockHint"></p>
                <p class="error-msg" id="feedStockWarning"></p>
                <p class="error-msg" id="feedQuantityError"></p>
            </div>

            <div class="form-group">
                <label>Price per kg (Tk): <span class="required">*</span></label>
                <input type="text" id="feed_price" oninput="calculateFeedCost()" onblur="checkFeedPrice()">
                <p class="error-msg" id="feedPriceError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Feed Cost:</label>
            <input type="text" id="feedCost" value="Tk 0.00" readonly>
            <small>Cost = quantity (kg) x price per kg, rounded to 2 decimals</small>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveFeed()" <?php if(count($activePonds) == 0 || count($feedItems) == 0){ echo "disabled"; } ?>>Save</button>
            <button class="btn btn-secondary" onclick="closeModal('feedModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Load the summary and the history when the page opens
    refreshFeedPage();
</script>

<?php require_once('../include/footer.php'); ?>