<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('water');
require_once('../../model/lookupModel.php');
require_once('../../model/waterModel.php');

$activePonds = getActivePonds();
$allPonds = getAllPonds();
$symptoms = getSymptomOptions();
$today = getDbToday();

$pageTitle = 'Water Quality & Health';
$activeMenu = 'water';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Water Quality &amp; Health</h2>

    <!-- One pond selector controls every summary and table on this page -->
    <div class="search-box">
        <strong>Pond:</strong>
        <select id="waterPondFilter" onchange="refreshWaterPage()">
            <option value="0">All Ponds</option>
            <?php foreach($allPonds as $pond): ?>
                <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?><?=($pond['status'] == 'inactive') ? ' (inactive)' : ''?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="waterMessage"></div>

    <!-- Banners, cards and reminders (Ajax) -->
    <div id="waterSummary"></div>

    <div class="tabs">
        <button class="tab-btn active" id="btn_water" onclick="showWaterTab('water')">Water Quality</button>
        <button class="tab-btn" id="btn_health" onclick="showWaterTab('health')">Health &amp; Treatment</button>
    </div>

    <!-- Water Quality Tab -->
    <div class="tab-content active" id="tab_water">
        <?php if(canManage('water')): ?>
            <button class="btn btn-primary" onclick="openAddWaterTest()">+ Add Water Test</button>
        <?php endif; ?>

        <div class="alert alert-info" style="margin-top: 10px;">
            <strong>Demonstration warning ranges</strong> (not professional aquaculture advice - change them in <code>config.php</code>):
            pH <?=WATER_PH_MIN?> - <?=WATER_PH_MAX?> |
            Temperature <?=WATER_TEMP_MIN?> - <?=WATER_TEMP_MAX?> C |
            Dissolved oxygen at least <?=WATER_OXYGEN_MIN?> mg/L
        </div>

        <h3>Water Test History</h3>
        <div id="waterTable"></div>
    </div>

    <!-- Health & Treatment Tab -->
    <div class="tab-content" id="tab_health">
        <?php if(canManage('health')): ?>
            <button class="btn btn-primary" onclick="openAddHealth()">+ Add Health Observation</button>
            <button class="btn btn-secondary" onclick="openAddTreatment(0)">+ Add Treatment</button>
        <?php endif; ?>

        <h3>Health Observations</h3>
        <div id="healthTable"></div>

        <h3>Treatment Log</h3>
        <div id="treatmentTable"></div>
    </div>
</div>

<?php if(canManage('water')): ?>
<!-- Add Water Test Modal -->
<div class="modal" id="waterModal">
    <div class="modal-content">
        <h3>Add Water Test</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="water_pond" onchange="checkWaterPond()">
                    <option value="">Select Pond</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="waterPondError"></p>
            </div>

            <div class="form-group">
                <label>Test Date: <span class="required">*</span></label>
                <input type="date" id="water_date" max="<?=e($today)?>" value="<?=e($today)?>" onchange="checkWaterDate(); checkWaterNext()">
                <p class="error-msg" id="waterDateError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>pH (0 - 14): <span class="required">*</span></label>
                <input type="text" id="water_ph" onblur="checkWaterPh()">
                <p class="error-msg" id="waterPhError"></p>
            </div>

            <div class="form-group">
                <label>Temperature (C): <span class="required">*</span></label>
                <input type="text" id="water_temp" onblur="checkWaterTemp()">
                <p class="error-msg" id="waterTempError"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Dissolved Oxygen (mg/L): <span class="required">*</span></label>
                <input type="text" id="water_oxygen" onblur="checkWaterOxygen()">
                <p class="error-msg" id="waterOxygenError"></p>
            </div>

            <div class="form-group">
                <label>Next Test Date (optional):</label>
                <input type="date" id="water_next" onchange="checkWaterNext()">
                <p class="error-msg" id="waterNextError"></p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveWaterTest()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('waterModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if(canManage('health')): ?>
<!-- Add Health Observation Modal -->
<div class="modal" id="healthModal">
    <div class="modal-content">
        <h3>Add Health Observation</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Pond: <span class="required">*</span></label>
                <select id="health_pond" onchange="checkHealthPond()">
                    <option value="">Select Pond</option>
                    <?php foreach($activePonds as $pond): ?>
                        <option value="<?=(int)$pond['id']?>"><?=e($pond['pond_name'])?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error-msg" id="healthPondError"></p>
            </div>

            <div class="form-group">
                <label>Date: <span class="required">*</span></label>
                <input type="date" id="health_date" max="<?=e($today)?>" value="<?=e($today)?>" onchange="checkHealthDate()">
                <p class="error-msg" id="healthDateError"></p>
            </div>
        </div>

        <div class="form-group">
            <label>Symptom: <span class="required">*</span></label>
            <select id="health_symptom" onchange="checkHealthSymptom()">
                <option value="">Select Symptom</option>
                <?php foreach($symptoms as $symptom): ?>
                    <option value="<?=e($symptom)?>"><?=e($symptom)?></option>
                <?php endforeach; ?>
            </select>
            <p class="error-msg" id="healthSymptomError"></p>
        </div>

        <div class="form-group">
            <label>Notes: <span class="required">*</span></label>
            <textarea id="health_notes" rows="4" onblur="checkHealthNotes()"></textarea>
            <p class="error-msg" id="healthNotesError"></p>
        </div>

        <div class="form-group">
            <label>Photo (optional, JPG / PNG / WEBP, max 2 MB):</label>
            <input type="file" id="health_photo" accept="image/jpeg,image/png,image/webp" onchange="previewHealthPhoto()">
            <p class="error-msg" id="healthPhotoError"></p>
            <img id="healthPhotoPreview" alt="Photo preview" style="display: none; max-width: 100%; max-height: 200px; margin-top: 10px;">
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveHealth()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('healthModal')">Cancel</button>
        </div>
    </div>
</div>

<!-- Add Treatment Modal -->
<div class="modal" id="treatmentModal">
    <div class="modal-content">
        <h3>Add Treatment</h3>

        <div class="form-group">
            <label>Observation: <span class="required">*</span></label>
            <select id="treat_observation" onchange="checkTreatObservation(); checkTreatDate()">
                <option value="">Select Observation</option>
            </select>
            <p class="error-msg" id="treatObservationError"></p>
        </div>

        <div class="form-group">
            <label>Treatment / Action: <span class="required">*</span></label>
            <input type="text" id="treat_text" onblur="checkTreatText()">
            <p class="error-msg" id="treatTextError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Treatment Date: <span class="required">*</span></label>
                <input type="date" id="treat_date" max="<?=e($today)?>" value="<?=e($today)?>" onchange="checkTreatDate(); checkFollowupDate()">
                <p class="error-msg" id="treatDateError"></p>
            </div>

            <div class="form-group">
                <label>Follow-up Date (optional):</label>
                <input type="date" id="treat_followup" onchange="checkFollowupDate()">
                <p class="error-msg" id="treatFollowupError"></p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" onclick="saveTreatment()">Save</button>
            <button class="btn btn-secondary" onclick="closeModal('treatmentModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Switch between the Water Quality and Health tabs
    function showWaterTab(tabName){
        let tabs = ['water', 'health'];

        for(let i = 0; i < tabs.length; i++){
            document.getElementById('tab_' + tabs[i]).classList.remove('active');
            document.getElementById('btn_' + tabs[i]).classList.remove('active');
        }

        document.getElementById('tab_' + tabName).classList.add('active');
        document.getElementById('btn_' + tabName).classList.add('active');
    }

    // Load the summary and all tables when the page opens
    refreshWaterPage();
</script>

<?php require_once('../include/footer.php'); ?>