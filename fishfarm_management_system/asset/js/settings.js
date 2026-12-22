// ---------- Settings page ----------

// ----- My Profile -----

function checkProfileName(){
    let name = document.getElementById('profile_name').value.trim();
    let nameError = document.getElementById('profileNameError');

    if(name == ""){
        nameError.innerHTML = "Display name is required!";
        return false;
    } else if(name.length > 150){
        nameError.innerHTML = "Display name must be 150 characters or less!";
        return false;
    } else {
        nameError.innerHTML = "";
        return true;
    }
}

// The phone is optional, but it must be valid when it is filled in
function checkProfilePhone(){
    let phone = document.getElementById('profile_phone').value.trim();
    let phoneError = document.getElementById('profilePhoneError');

    if(phone == ""){
        phoneError.innerHTML = "";
        return true;
    } else if(phone.length != 11 || !isDigitsOnly(phone) || phone.substr(0, 2) != "01"){
        phoneError.innerHTML = "Phone must be 11 digits and start with 01!";
        return false;
    } else {
        phoneError.innerHTML = "";
        return true;
    }
}

function validateProfileForm(){
    let nameValid = checkProfileName();
    let phoneValid = checkProfilePhone();

    if(nameValid && phoneValid){
        return true;
    }
    return false;
}

function clearProfileErrors(){
    document.getElementById('profileNameError').innerHTML = "";
    document.getElementById('profilePhoneError').innerHTML = "";
}

// Save the profile (Ajax)
function saveProfile(){
    if(!validateProfileForm()){
        return;
    }

    let profileData = {
        'full_name': document.getElementById('profile_name').value.trim(),
        'phone': document.getElementById('profile_phone').value.trim()
    };

    sendAjax('controller/saveProfileController.php', profileData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            clearProfileErrors();
            showMessage('settingsMessage', response.message, true);

            // The new name is shown at once (top bar and form)
            document.getElementById('topbarName').textContent = response.full_name;
            document.getElementById('profile_name').value = response.full_name;
            return;
        }

        // Show the server errors under the fields
        if(response.errors){
            clearProfileErrors();
            showFieldErrors(response.errors, {
                'full_name': 'profileNameError',
                'phone': 'profilePhoneError'
            });
        } else {
            showMessage('settingsMessage', response.message, false);
        }
    });
}

// ----- Change Password -----

function checkCurrentPassword(){
    let current = document.getElementById('pw_current').value;
    let currentError = document.getElementById('pwCurrentError');

    if(current == ""){
        currentError.innerHTML = "Current password is required!";
        return false;
    } else {
        currentError.innerHTML = "";
        return true;
    }
}

function checkNewPassword(){
    let current = document.getElementById('pw_current').value;
    let newPassword = document.getElementById('pw_new').value;
    let newError = document.getElementById('pwNewError');

    if(newPassword == ""){
        newError.innerHTML = "New password is required!";
        return false;
    } else if(newPassword.length < 8){
        newError.innerHTML = "New password must be at least 8 characters!";
        return false;
    } else if(newPassword.length > 72){
        newError.innerHTML = "New password must be 72 characters or less!";
        return false;
    } else if(current != "" && newPassword == current){
        newError.innerHTML = "New password must be different from the current password!";
        return false;
    } else {
        newError.innerHTML = "";
        return true;
    }
}

function checkNewPasswordConfirm(){
    let newPassword = document.getElementById('pw_new').value;
    let confirmPassword = document.getElementById('pw_confirm').value;
    let confirmError = document.getElementById('pwConfirmError');

    if(confirmPassword == ""){
        confirmError.innerHTML = "Please confirm the new password!";
        return false;
    } else if(newPassword != confirmPassword){
        confirmError.innerHTML = "Passwords do not match!";
        return false;
    } else {
        confirmError.innerHTML = "";
        return true;
    }
}

function validatePasswordForm(){
    let currentValid = checkCurrentPassword();
    let newValid = checkNewPassword();
    let confirmValid = checkNewPasswordConfirm();

    if(currentValid && newValid && confirmValid){
        return true;
    }
    return false;
}

function clearPasswordErrors(){
    document.getElementById('pwCurrentError').innerHTML = "";
    document.getElementById('pwNewError').innerHTML = "";
    document.getElementById('pwConfirmError').innerHTML = "";
}

// Show / hide the three password fields together
function toggleSettingsPasswords(){
    let ids = ['pw_current', 'pw_new', 'pw_confirm'];
    let show = document.getElementById('pw_show').checked;

    for(let i = 0; i < ids.length; i++){
        document.getElementById(ids[i]).type = show ? 'text' : 'password';
    }
}

// Change the password (Ajax)
function changePassword(){
    if(!validatePasswordForm()){
        return;
    }

    let passwordData = {
        'current_password': document.getElementById('pw_current').value,
        'new_password': document.getElementById('pw_new').value,
        'confirm_password': document.getElementById('pw_confirm').value
    };

    sendAjax('controller/changePasswordController.php', passwordData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            // Empty the fields and hide the passwords again
            document.getElementById('pw_current').value = "";
            document.getElementById('pw_new').value = "";
            document.getElementById('pw_confirm').value = "";
            document.getElementById('pw_show').checked = false;
            toggleSettingsPasswords();

            clearPasswordErrors();
            showMessage('settingsMessage', response.message, true);
            return;
        }

        // Show the server errors under the fields
        if(response.errors){
            clearPasswordErrors();
            showFieldErrors(response.errors, {
                'current_password': 'pwCurrentError',
                'new_password': 'pwNewError',
                'confirm_password': 'pwConfirmError'
            });
        } else {
            showMessage('settingsMessage', response.message, false);
        }
    });
}

// ----- Display Preferences -----

// The example line under the two dropdowns
function updatePreferencePreview(){
    let currencySelect = document.getElementById('pref_currency');
    let weightSelect = document.getElementById('pref_weight');

    let currencyLabel = currencySelect.options[currencySelect.selectedIndex].getAttribute('data-label');
    let weightLabel = weightSelect.options[weightSelect.selectedIndex].getAttribute('data-label');

    document.getElementById('prefPreview').textContent = currencyLabel + " 1,500.00 for 25.50 " + weightLabel;
}

// Save the choices (Ajax). The page reloads, so every label is written fresh
function savePreferences(){
    let preferenceData = {
        'currency': document.getElementById('pref_currency').value,
        'weight': document.getElementById('pref_weight').value
    };

    sendAjax('controller/savePreferencesController.php', preferenceData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            window.location.href = window.location.pathname + "?saved=" + response.saved;
        } else {
            showMessage('settingsMessage', response.message, false);
        }
    });
}

// Back to the default labels (Tk and kg)
function restorePreferences(){
    document.getElementById('pref_currency').value = "tk";
    document.getElementById('pref_weight').value = "kg";
    savePreferences();
}

// ----- Reset Sample Data (admin) -----

function openResetModal(){
    document.getElementById('reset_text').value = "";
    document.getElementById('resetTextError').innerHTML = "";
    openModal('resetModal');
}

function checkResetText(){
    let text = document.getElementById('reset_text').value.trim();
    let textError = document.getElementById('resetTextError');

    if(text != "RESET"){
        textError.innerHTML = "Type RESET (capital letters) to confirm!";
        return false;
    } else {
        textError.innerHTML = "";
        return true;
    }
}

// Reset all farm records to the sample data (Ajax)
function runSampleReset(){
    if(!checkResetText()){
        return;
    }

    let button = document.getElementById('resetButton');
    button.disabled = true;

    sendAjax('controller/resetDataController.php', {'confirm_text': document.getElementById('reset_text').value.trim()}, function(responseText){
        let response = JSON.parse(responseText);

        button.disabled = false;

        // The server did not accept the confirmation text
        if(response.errors){
            showFieldErrors(response.errors, {'confirm_text': 'resetTextError'});
            return;
        }

        closeModal('resetModal');
        showMessage('settingsMessage', response.message, response.success);
        window.scrollTo(0, 0);
    });
}