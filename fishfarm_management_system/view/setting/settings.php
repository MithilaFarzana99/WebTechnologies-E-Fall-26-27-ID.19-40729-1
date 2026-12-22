<?php
require_once('../../config.php');
startSession();
require_once('../../controller/authCheck.php');
checkAccess('settings');
require_once('../../model/settingsModel.php');

$profile = getProfile($_SESSION['user_id']);

if(!$profile){
    header('location: ' . BASE_URL . 'view/login.php?error=badrequest');
    exit();
}

$prefs = getDisplayPreferences();
$currencies = getCurrencyOptions();
$weights = getWeightOptions();
$currencyNotes = ['tk' => ' (default)', 'bdt' => ' (Bangladeshi taka)', 'symbol' => ' (taka sign)'];
$weightNotes = ['kg' => ' (default)', 'kilo' => ' (short form)'];
$saved = isset($_REQUEST['saved']) ? $_REQUEST['saved'] : '';

$pageTitle = 'Settings';
$activeMenu = 'settings';
require_once('../include/header.php');
?>

<div class="container">
    <h2>Settings</h2>

    <div id="settingsMessage" data-no-rewrite>
        <?php
        if($saved == 'preferences'){
            echo "<div class='alert alert-success'>Display preferences saved! The labels are updated on the pages of this browser.</div>";
        } elseif($saved == 'defaults'){
            echo "<div class='alert alert-success'>Default display labels restored.</div>";
        }
        ?>
    </div>

    <!-- My Profile -->
    <div class="profile-section">
        <h3 style="margin-top: 0;">My Profile</h3>

        <div class="form-row">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" value="<?=e($profile['username'])?>" readonly>
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input type="text" value="<?=e($profile['email'])?>" readonly>
                <small>Username and email cannot be changed here.</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Role:</label>
                <input type="text" value="<?=e(ucfirst($profile['role']))?>" readonly>
            </div>

            <div class="form-group">
                <label>Member since:</label>
                <input type="text" value="<?=e(substr($profile['created_at'], 0, 10))?>" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Display Name: <span class="required">*</span></label>
                <input type="text" id="profile_name" value="<?=e($profile['full_name'])?>" onblur="checkProfileName()">
                <p class="error-msg" id="profileNameError"></p>
            </div>

            <div class="form-group">
                <label>Phone (optional):</label>
                <input type="text" id="profile_phone" value="<?=e($profile['phone'])?>" placeholder="01XXXXXXXXX" onblur="checkProfilePhone()">
                <p class="error-msg" id="profilePhoneError"></p>
            </div>
        </div>

        <button class="btn btn-primary" onclick="saveProfile()">Save Profile</button>
    </div>

    <!-- Change Password -->
    <div class="profile-section">
        <h3 style="margin-top: 0;">Change Password</h3>

        <div class="form-group">
            <label>Current Password: <span class="required">*</span></label>
            <input type="password" id="pw_current" autocomplete="current-password" onblur="checkCurrentPassword()">
            <p class="error-msg" id="pwCurrentError"></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>New Password: <span class="required">*</span></label>
                <input type="password" id="pw_new" autocomplete="new-password" onblur="checkNewPassword()">
                <small>At least 8 characters, different from the current password.</small>
                <p class="error-msg" id="pwNewError"></p>
            </div>

            <div class="form-group">
                <label>Confirm New Password: <span class="required">*</span></label>
                <input type="password" id="pw_confirm" autocomplete="new-password" onblur="checkNewPasswordConfirm()">
                <p class="error-msg" id="pwConfirmError"></p>
            </div>
        </div>

        <div class="form-group">
            <label class="inline-label">
                <input type="checkbox" id="pw_show" onclick="toggleSettingsPasswords()"> Show passwords
            </label>
        </div>

        <button class="btn btn-primary" onclick="changePassword()">Change Password</button>
    </div>

    <!-- Display Preferences (data-no-rewrite: the labels in this card are never changed by the preference script) -->
    <div class="profile-section" data-no-rewrite>
        <h3 style="margin-top: 0;">Display Preferences</h3>

        <p>Choose how money and weight are written on the pages. Only the labels change, the numbers stay the same (nothing is converted). The choice is saved in this browser.</p>

        <div class="form-row">
            <div class="form-group">
                <label>Currency label:</label>
                <select id="pref_currency" onchange="updatePreferencePreview()">
                    <?php foreach($currencies as $code => $label): ?>
                        <option value="<?=e($code)?>" data-label="<?=e($label)?>" <?=($prefs['currency_code'] == $code) ? 'selected' : ''?>><?=e($label)?><?=e($currencyNotes[$code])?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Weight label:</label>
                <select id="pref_weight" onchange="updatePreferencePreview()">
                    <?php foreach($weights as $code => $label): ?>
                        <option value="<?=e($code)?>" data-label="<?=e($label)?>" <?=($prefs['weight_code'] == $code) ? 'selected' : ''?>><?=e($label)?><?=e($weightNotes[$code])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <p>Example: <strong id="prefPreview"></strong></p>

        <small>The labels change in the cards, tables, summaries and messages of the pages. The read-only calculation boxes inside forms (for example the total while you type) keep the default label.</small>

        <div style="margin-top: 15px;">
            <button class="btn btn-primary" onclick="savePreferences()">Save Preferences</button>
            <button class="btn btn-secondary" onclick="restorePreferences()">Restore Defaults</button>
        </div>
    </div>

    <?php if(canManage('resetData')): ?>
    <!-- Danger Zone (admin only) -->
    <div class="profile-section" style="border-color: #cc0000;">
        <h3 style="margin-top: 0; color: #cc0000;">Danger Zone</h3>

        <p><strong>Reset Sample Data</strong> puts every farm record (ponds, fish stock, feed, water and health, harvest, inventory, sales, expenses, employees) back to the original sample data. Everything you added or changed in those pages is deleted, and the uploaded health photos are removed. User accounts are not changed.</p>

        <button class="btn btn-danger" onclick="openResetModal()">Reset Sample Data</button>
    </div>
    <?php endif; ?>
</div>

<?php if(canManage('resetData')): ?>
<!-- Reset Sample Data Modal -->
<div class="modal" id="resetModal">
    <div class="modal-content">
        <h3 style="color: #cc0000;">Reset Sample Data</h3>

        <div class="alert alert-error"><strong>This cannot be undone.</strong> All farm records will be replaced by the original sample data.</div>

        <p>Deleted and restored: ponds, stocking and stock adjustments, feed records, water tests, health observations and treatments, harvests, customers and sales, expenses, inventory items and movements, employees, duties and attendance.</p>
        <p>Not changed: user accounts (including yours) and the passwords.</p>

        <div class="form-group">
            <label>Type <strong>RESET</strong> to confirm:</label>
            <input type="text" id="reset_text" autocomplete="off" onblur="checkResetText()">
            <p class="error-msg" id="resetTextError"></p>
        </div>

        <div class="form-actions">
            <button class="btn btn-danger" id="resetButton" onclick="runSampleReset()">Reset Everything</button>
            <button class="btn btn-secondary" onclick="closeModal('resetModal')">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="<?=BASE_URL?>asset/js/settings.js"></script>
<script>
    // Show the example line of the display preferences
    updatePreferencePreview();
</script>

<?php require_once('../include/footer.php'); ?>