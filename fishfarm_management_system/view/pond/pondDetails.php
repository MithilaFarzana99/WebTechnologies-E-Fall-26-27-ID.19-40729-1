<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('ponds');
require_once('../../model/pondModel.php');

$pond_id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$pond = getPondById($pond_id);

$pageTitle = 'Pond Details';
$activeMenu = 'ponds';
require_once('../include/header.php');
?>

<div class="container">

<?php if(!$pond): ?>

    <h2>Pond Details</h2>
    <div class="alert alert-error">Pond not found! Please choose a pond from the list.</div>
    <a href="viewPondList.php" class="btn btn-primary">Back to Ponds</a>

<?php else: ?>

    <?php
    $stockings = getPondStockings($pond_id);
    $feedRecords = getPondFeedRecords($pond_id);
    $waterTests = getPondWaterTests($pond_id);
    $healthRecords = getPondHealthRecords($pond_id);
    $treatments = getPondTreatments($pond_id);

    // Totals
    $totalFingerlings = 0;
    $totalStockCost = 0;
    foreach($stockings as $stocking){
        $totalFingerlings += $stocking['fingerling_count'];
        $totalStockCost += $stocking['total_cost'];
    }

    $totalFeedKg = 0;
    $totalFeedCost = 0;
    foreach($feedRecords as $feed){
        $totalFeedKg += $feed['quantity_kg'];
        $totalFeedCost += $feed['total_cost'];
    }
    ?>

    <h2>
        <?=e($pond['pond_name'])?>
        <span class="status status-<?=e($pond['status'])?>"><?=e(ucfirst($pond['status']))?></span>
    </h2>

    <a href="viewPondList.php" class="btn btn-secondary">Back to Ponds</a>
    <?php if(canManage('ponds')): ?>
        <a href="viewPondList.php?edit=<?=$pond_id?>" class="btn btn-primary">Edit Pond</a>
    <?php endif; ?>

    <?php if($pond['status'] == 'inactive'): ?>
        <div class="alert alert-warning" style="margin-top: 15px;">This pond is inactive. Its history is kept below.</div>
    <?php endif; ?>

    <!-- Pond Profile -->
    <div class="dashboard-cards">
        <div class="card">
            <h3>Area</h3>
            <div class="card-number"><?=number_format($pond['area'], 2)?></div>
            <p>decimal</p>
        </div>

        <div class="card">
            <h3>Depth</h3>
            <div class="card-number"><?=number_format($pond['depth'], 2)?></div>
            <p>feet</p>
        </div>

        <div class="card">
            <h3>Capacity</h3>
            <div class="card-number"><?=number_format($pond['capacity'])?></div>
            <p>fish</p>
        </div>

        <div class="card">
            <h3>Water Condition</h3>
            <div class="card-number">
                <span class="status condition-<?=e($pond['water_condition'])?>"><?=e(ucfirst($pond['water_condition']))?></span>
            </div>
            <p>pond added on <?=e(substr($pond['created_at'], 0, 10))?></p>
        </div>
    </div>

    <!-- History Tabs -->
    <div class="tabs">
        <button class="tab-btn active" id="btn_stocking" onclick="showTab('stocking')">Stocking</button>
        <button class="tab-btn" id="btn_feeding" onclick="showTab('feeding')">Feeding</button>
        <button class="tab-btn" id="btn_water" onclick="showTab('water')">Water &amp; Health</button>
    </div>

    <!-- Stocking Tab -->
    <div class="tab-content active" id="tab_stocking">
        <?php if(count($stockings) == 0): ?>
            <div class="alert alert-info">No stocking records for this pond yet.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Species</th>
                    <th>Fingerlings</th>
                    <th>Unit Price (Tk)</th>
                    <th>Total Cost (Tk)</th>
                </tr>
                <?php foreach($stockings as $stocking): ?>
                <tr>
                    <td><?=e($stocking['stocking_date'])?></td>
                    <td><?=e($stocking['species_name'])?></td>
                    <td><?=number_format($stocking['fingerling_count'])?></td>
                    <td><?=number_format($stocking['unit_price'], 2)?></td>
                    <td><?=number_format($stocking['total_cost'], 2)?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong><?=number_format($totalFingerlings)?></strong></td>
                    <td></td>
                    <td><strong><?=number_format($totalStockCost, 2)?></strong></td>
                </tr>
            </table>
        <?php endif; ?>
    </div>

    <!-- Feeding Tab -->
    <div class="tab-content" id="tab_feeding">
        <?php if(count($feedRecords) == 0): ?>
            <div class="alert alert-info">No feed records for this pond yet.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Feed Type</th>
                    <th>Quantity (kg)</th>
                    <th>Price/kg (Tk)</th>
                    <th>Cost (Tk)</th>
                </tr>
                <?php foreach($feedRecords as $feed): ?>
                <tr>
                    <td><?=e($feed['feed_date'])?></td>
                    <td><?=e($feed['feed_type'])?></td>
                    <td><?=number_format($feed['quantity_kg'], 2)?></td>
                    <td><?=number_format($feed['price_per_kg'], 2)?></td>
                    <td><?=number_format($feed['total_cost'], 2)?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong><?=number_format($totalFeedKg, 2)?></strong></td>
                    <td></td>
                    <td><strong><?=number_format($totalFeedCost, 2)?></strong></td>
                </tr>
            </table>
        <?php endif; ?>
    </div>

    <!-- Water & Health Tab -->
    <div class="tab-content" id="tab_water">
        <h3>Water Tests</h3>
        <?php if(count($waterTests) == 0): ?>
            <div class="alert alert-info">No water tests for this pond yet.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>pH</th>
                    <th>Temperature (C)</th>
                    <th>Dissolved Oxygen (mg/L)</th>
                    <th>Next Test</th>
                </tr>
                <?php foreach($waterTests as $test): ?>
                <tr>
                    <td><?=e($test['test_date'])?></td>
                    <td><?=number_format($test['ph'], 2)?></td>
                    <td><?=number_format($test['temperature'], 2)?></td>
                    <td><?=number_format($test['dissolved_oxygen'], 2)?></td>
                    <td><?=e($test['next_test_date'] ? $test['next_test_date'] : '-')?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h3>Health Observations</h3>
        <?php if(count($healthRecords) == 0): ?>
            <div class="alert alert-info">No health observations for this pond yet.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Symptom</th>
                    <th>Description</th>
                </tr>
                <?php foreach($healthRecords as $health): ?>
                <tr>
                    <td><?=e($health['record_date'])?></td>
                    <td><?=e($health['symptom'])?></td>
                    <td><?=e($health['description'])?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h3>Treatments</h3>
        <?php if(count($treatments) == 0): ?>
            <div class="alert alert-info">No treatments for this pond yet.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Treatment Date</th>
                    <th>For Symptom</th>
                    <th>Treatment</th>
                    <th>Follow-up Date</th>
                </tr>
                <?php foreach($treatments as $treatment): ?>
                <tr>
                    <td><?=e($treatment['treatment_date'])?></td>
                    <td><?=e($treatment['symptom'])?></td>
                    <td><?=e($treatment['treatment'])?></td>
                    <td><?=e($treatment['followup_date'] ? $treatment['followup_date'] : '-')?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <script>
        // Switch between the history tabs
        function showTab(tabName){
            let tabs = ['stocking', 'feeding', 'water'];

            for(let i = 0; i < tabs.length; i++){
                document.getElementById('tab_' + tabs[i]).classList.remove('active');
                document.getElementById('btn_' + tabs[i]).classList.remove('active');
            }

            document.getElementById('tab_' + tabName).classList.add('active');
            document.getElementById('btn_' + tabName).classList.add('active');
        }
    </script>

<?php endif; ?>

</div>

<?php require_once('../include/footer.php'); ?>