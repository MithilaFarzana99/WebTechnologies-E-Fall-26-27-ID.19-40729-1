<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('reports');
require_once('../../model/lookupModel.php');

$allPonds = getAllPonds();
$speciesList = getAllSpecies();
$today = getDbToday();

$pageTitle = 'Reports & Analytics';
$activeMenu = 'reports';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Reports &amp; Analytics</h2>

    <!-- Export CSV and Print (top right) -->
    <div class="report-actions no-print">
        <button class="btn btn-primary" onclick="exportReportCsv()">Export CSV</button>
        <button class="btn btn-secondary" onclick="printReport()">Print</button>
    </div>

    <!-- Only shown when printing -->
    <div class="print-only">
        <h2 id="printTitle">AquaFarm - Report</h2>
        <p id="printInfo"></p>
    </div>

    <!-- Report filters -->
    <div class="filter-panel">
        <div class="search-box">
            <strong>Filters:</strong>

            <span>From:</span>
            <input type="date" id="reportFrom" max="<?=e($today)?>" style="width: auto;" onchange="checkReportPeriod()">

            <span>To:</span>
            <input type="date" id="reportTo" max="<?=e($today)?>" style="width: auto;" onchange="checkReportPeriod()">

            <select id="reportPond">
                <option value="0">All Ponds</option>
                <?php foreach($allPonds as $pond): ?>
                    <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn-primary btn-small" onclick="applyReport()">Apply</button>
            <button class="btn btn-secondary btn-small" onclick="resetReport()">Reset</button>
            <button class="btn btn-secondary btn-small" onclick="setReportThisMonth()">This Month</button>
            <button class="btn btn-secondary btn-small" onclick="setReportLastMonth()">Last Month</button>
            <p class="error-msg" id="reportPeriodError"></p>
        </div>
        <small>Empty dates mean all time. The pond filter applies to Pond-wise Production and Feed Cost. Sales are not recorded per pond, so Profit and Loss always covers the whole farm.</small>
    </div>

    <div id="reportMessage"></div>

    <div class="tabs">
        <button class="tab-btn active" id="btn_profit" onclick="showReportTab('profit')">Profit &amp; Loss</button>
        <button class="tab-btn" id="btn_production" onclick="showReportTab('production')">Pond-wise Production</button>
        <button class="tab-btn" id="btn_feed" onclick="showReportTab('feed')">Feed Cost</button>
        <button class="tab-btn" id="btn_growth" onclick="showReportTab('growth')">Fish Growth (Demo)</button>
    </div>

    <!-- Profit & Loss Tab -->
    <div class="tab-content active" id="tab_profit">
        <div id="reportProfit"></div>
    </div>

    <!-- Pond-wise Production Tab -->
    <div class="tab-content" id="tab_production">
        <div id="reportProduction"></div>
    </div>

    <!-- Feed Cost Tab -->
    <div class="tab-content" id="tab_feed">
        <div id="reportFeed"></div>
    </div>

    <!-- Fish Growth Tab (demo data) -->
    <div class="tab-content" id="tab_growth">
        <div class="search-box no-print">
            <span>Species:</span>
            <select id="growthSpecies" onchange="loadGrowth()">
                <?php foreach($speciesList as $species): ?>
                    <option value="<?=(int)$species['id']?>"><?=e($species['species_name'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="reportGrowth"></div>
    </div>
</div>

<script>
    // Load the three filtered reports (all time, all ponds) and the demo growth chart when the page opens
    applyReport();
    loadGrowth();
</script>

<?php require_once('../include/footer.php'); ?>