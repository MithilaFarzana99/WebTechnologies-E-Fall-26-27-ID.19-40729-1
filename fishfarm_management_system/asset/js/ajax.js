 
function sendAjax(url, dataObject, callback){
    let data = JSON.stringify(dataObject);

    let xhttp = new XMLHttpRequest(); 
    xhttp.open('POST', BASE_URL + url, true);
    xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

    xhttp.onreadystatechange = function(){
        if(this.readyState == 4 && this.status == 200){
            callback(this.responseText);
        }
    }

    xhttp.send("data=" + encodeURIComponent(data));
}

 
function sendAjaxForm(url, formData, callback){
    let xhttp = new XMLHttpRequest();
    xhttp.open('POST', BASE_URL + url, true);

    
    xhttp.onreadystatechange = function(){
        if(this.readyState == 4 && this.status == 200){
            callback(this.responseText);
        }
    }

    xhttp.send(formData);
}

 
function openModal(modalId){
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId){
    document.getElementById(modalId).style.display = 'none';
}

// ---------- Common message functions ----------

 
function showMessage(boxId, message, success){
    let box = document.getElementById(boxId);
    if(success){
        box.innerHTML = "<div class='alert alert-success'></div>";
    } else {
        box.innerHTML = "<div class='alert alert-error'></div>";
    }
   
    box.firstChild.textContent = message;
}

 
function showFieldErrors(errors, fieldMap){
    for(let key in fieldMap){
        if(errors[key]){
            
            document.getElementById(fieldMap[key]).textContent = errors[key];
        }
    }
}

// ---------- Registration: Username and Email availability ----------

 
function checkUsernameAvailability(){
    let usernameError = document.getElementById('usernameError');
    let usernameSuccess = document.getElementById('usernameSuccess');

    usernameSuccess.innerHTML = "";
    usernameTaken = false;

     
    if(!checkUsernameReg()){
        return;
    }

    let username = document.getElementById('username').value.trim();

    sendAjax('controller/checkUsernameController.php', {'username': username}, function(responseText){
        let response = JSON.parse(responseText);
        if(response.exists){
            usernameTaken = true;
            usernameError.innerHTML = "Username already exists!";
            usernameSuccess.innerHTML = "";
        } else {
            usernameError.innerHTML = "";
            usernameSuccess.innerHTML = "Username available!";
        }
    });
}

// Check Email Availability (Ajax)
function checkEmailAvailability(){
    let emailError = document.getElementById('emailError');
    let emailSuccess = document.getElementById('emailSuccess');

    emailSuccess.innerHTML = "";
    emailTaken = false;

    // Format must be valid first
    if(!checkEmailReg()){
        return;
    }

    let email = document.getElementById('email').value.trim();

    sendAjax('controller/checkEmailController.php', {'email': email}, function(responseText){
        let response = JSON.parse(responseText);
        if(response.exists){
            emailTaken = true;
            emailError.innerHTML = "Email already exists!";
            emailSuccess.innerHTML = "";
        } else {
            emailError.innerHTML = "";
            emailSuccess.innerHTML = "Email available!";
        }
    });
}

// ---------- User Management ----------

 
let userSearchId = 0;

 
function searchUsers(){
    let keyword = document.getElementById('keyword').value.trim();
    let role = document.getElementById('roleFilter').value;
    let status = document.getElementById('statusFilter').value;

    userSearchId++;
    let thisSearch = userSearchId;

    sendAjax('controller/searchUserController.php', {'keyword': keyword, 'role': role, 'status': status}, function(responseText){
        if(thisSearch == userSearchId){
            document.getElementById('userTable').innerHTML = responseText;
        }
    });
}

function resetUserFilters(){
    document.getElementById('keyword').value = "";
    document.getElementById('roleFilter').value = "";
    document.getElementById('statusFilter').value = "";
    searchUsers();
}

function showUserMessage(message, success){
    showMessage('userMessage', message, success);
}

 
function changeUserStatus(userId, status){
    if(status == 'blocked'){
        if(!confirm("Block this user? He will not be able to use the system.")){
            return;
        }
    }

    if(status == 'rejected'){
        if(!confirm("Reject this account?")){
            return;
        }
    }

    sendAjax('controller/updateUserStatusController.php', {'user_id': userId, 'status': status}, function(responseText){
        let response = JSON.parse(responseText);
        showUserMessage(response.message, response.success);
        searchUsers();
    });
}

// Change role (Ajax)
function changeUserRole(userId){
    let role = document.getElementById('role_' + userId).value;

    if(!confirm("Change this user's role to " + role + "?")){
      
        searchUsers();
        return;
    }

    sendAjax('controller/updateUserRoleController.php', {'user_id': userId, 'role': role}, function(responseText){
        let response = JSON.parse(responseText);
        showUserMessage(response.message, response.success);
        searchUsers();
    });
}

// ---------- Pond Management ----------

 
let pondSearchId = 0;
 
function searchPonds(){
    let keyword = document.getElementById('pondKeyword').value.trim();
    let status = document.getElementById('pondStatusFilter').value;

    pondSearchId++;
    let thisSearch = pondSearchId;

    sendAjax('controller/searchPondController.php', {'keyword': keyword, 'status': status}, function(responseText){
        if(thisSearch == pondSearchId){
            document.getElementById('pondTable').innerHTML = responseText;
        }
    });
}

function resetPondFilters(){
    document.getElementById('pondKeyword').value = "";
    document.getElementById('pondStatusFilter').value = "";
    searchPonds();
}

function showPondMessage(message, success){
    showMessage('pondMessage', message, success);
}

 
function clearPondForm(){
    document.getElementById('pond_id').value = "0";
    document.getElementById('pond_name').value = "";
    document.getElementById('area').value = "";
    document.getElementById('depth').value = "";
    document.getElementById('capacity').value = "";
    document.getElementById('water_condition').value = "";
    clearPondErrors();
}

function openAddPond(){
    clearPondForm();
    document.getElementById('pondModalTitle').innerHTML = "Add Pond";
    openModal('pondModal');
}

 
function openEditPond(pondId){
    sendAjax('controller/getPondController.php', {'pond_id': pondId}, function(responseText){
        let response = JSON.parse(responseText);

        if(!response.success){
            showPondMessage(response.message, false);
            return;
        }

        clearPondForm();
        document.getElementById('pond_id').value = response.pond.id;
        document.getElementById('pond_name').value = response.pond.pond_name;
        document.getElementById('area').value = response.pond.area;
        document.getElementById('depth').value = response.pond.depth;
        document.getElementById('capacity').value = response.pond.capacity;
        document.getElementById('water_condition').value = response.pond.water_condition;

        document.getElementById('pondModalTitle').innerHTML = "Edit Pond";
        openModal('pondModal');
    });
}

// Save pond (Add or Edit) (Ajax)
function savePond(){
    if(!validatePondForm()){
        return;
    }

    let pondData = {
        'pond_id': document.getElementById('pond_id').value,
        'pond_name': document.getElementById('pond_name').value.trim(),
        'area': document.getElementById('area').value.trim(),
        'depth': document.getElementById('depth').value.trim(),
        'capacity': document.getElementById('capacity').value.trim(),
        'water_condition': document.getElementById('water_condition').value
    };

    sendAjax('controller/savePondController.php', pondData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('pondModal');
            showPondMessage(response.message, true);
            searchPonds();
            return;
        }

         
        if(response.errors){
            clearPondErrors();
            showFieldErrors(response.errors, {
                'pond_name': 'pondNameError',
                'area': 'areaError',
                'depth': 'depthError',
                'capacity': 'capacityError',
                'water_condition': 'conditionError'
            });
        } else {
            closeModal('pondModal');
            showPondMessage(response.message, false);
        }
    });
}

 
function changePondStatus(pondId, status){
    if(status == 'inactive'){
        if(!confirm("Deactivate this pond? Its records will be kept.")){
            return;
        }
    }

    sendAjax('controller/updatePondStatusController.php', {'pond_id': pondId, 'status': status}, function(responseText){
        let response = JSON.parse(responseText);
        showPondMessage(response.message, response.success);
        searchPonds();
    });
}

// ---------- Fish Stock & Stocking ----------

 
let stockSearchId = 0;

function showStockMessage(message, success){
    showMessage('stockMessage', message, success);
}

 
function loadStockSummary(){
    sendAjax('controller/loadStockSummaryController.php', {}, function(responseText){
        document.getElementById('stockSummary').innerHTML = responseText;
    });
}

 
function searchStockings(){
    let pondId = document.getElementById('stockFilterPond').value;
    let speciesId = document.getElementById('stockFilterSpecies').value;

    stockSearchId++;
    let thisSearch = stockSearchId;

    sendAjax('controller/searchStockingController.php', {'pond_id': pondId, 'species_id': speciesId}, function(responseText){
        if(thisSearch == stockSearchId){
            document.getElementById('stockTable').innerHTML = responseText;
        }
    });
}

// Adjustment history (Ajax)
function loadAdjustments(){
    sendAjax('controller/searchAdjustmentController.php', {}, function(responseText){
        document.getElementById('adjustmentTable').innerHTML = responseText;
    });
}

// Reload all three parts of the page
function refreshStockPage(){
    loadStockSummary();
    searchStockings();
    loadAdjustments();
}

function resetStockFilters(){
    document.getElementById('stockFilterPond').value = "0";
    document.getElementById('stockFilterSpecies').value = "0";
    searchStockings();
}

 
function clearStockForm(){
    let dateField = document.getElementById('stock_date');

    document.getElementById('stock_pond').value = "";
    document.getElementById('stock_species').value = "";
    dateField.value = dateField.max;
    document.getElementById('stock_count').value = "";
    document.getElementById('stock_price').value = "";
    document.getElementById('stockTotal').value = "Tk 0.00";
    clearStockErrors();
}

function openAddStocking(){
    clearStockForm();
    openModal('stockModal');
}
 
function saveStocking(){
    if(!validateStockForm()){
        return;
    }

    let stockData = {
        'pond_id': document.getElementById('stock_pond').value,
        'species_id': document.getElementById('stock_species').value,
        'stocking_date': document.getElementById('stock_date').value,
        'fingerling_count': document.getElementById('stock_count').value.trim(),
        'unit_price': document.getElementById('stock_price').value.trim()
    };

    sendAjax('controller/saveStockingController.php', stockData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('stockModal');
            showStockMessage(response.message, true);
            refreshStockPage();
            return;
        }

         
        if(response.errors){
            clearStockErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'stockPondError',
                'species_id': 'stockSpeciesError',
                'stocking_date': 'stockDateError',
                'fingerling_count': 'stockCountError',
                'unit_price': 'stockPriceError'
            });
        } else {
            closeModal('stockModal');
            showStockMessage(response.message, false);
        }
    });
}

 
function clearAdjustmentForm(){
    let dateField = document.getElementById('adj_date');

    document.getElementById('adj_pond').value = "";
    document.getElementById('adj_species').value = "";
    document.getElementById('adj_type').value = "decrease";
    document.getElementById('adj_count').value = "";
    dateField.value = dateField.max;
    document.getElementById('adj_reason').value = "";
    clearAdjustmentErrors();
}

function openAdjustStock(){
    clearAdjustmentForm();
    openModal('adjustModal');
}

 
function saveAdjustment(){
    if(!validateAdjustmentForm()){
        return;
    }

    let adjustmentData = {
        'pond_id': document.getElementById('adj_pond').value,
        'species_id': document.getElementById('adj_species').value,
        'adjustment_type': document.getElementById('adj_type').value,
        'adjustment_count': document.getElementById('adj_count').value.trim(),
        'adjustment_date': document.getElementById('adj_date').value,
        'reason': document.getElementById('adj_reason').value.trim()
    };

    sendAjax('controller/saveAdjustmentController.php', adjustmentData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('adjustModal');
            showStockMessage(response.message, true);
            refreshStockPage();
            return;
        }

        // Show the server errors under the fields
        if(response.errors){
            clearAdjustmentErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'adjPondError',
                'species_id': 'adjSpeciesError',
                'adjustment_type': 'adjTypeError',
                'adjustment_count': 'adjCountError',
                'adjustment_date': 'adjDateError',
                'reason': 'adjReasonError'
            });
        } else {
            closeModal('adjustModal');
            showStockMessage(response.message, false);
        }
    });
}

// ---------- Feed Management ----------

 
let feedSearchId = 0;
let feedSummaryId = 0;

function showFeedMessage(message, success){
    showMessage('feedMessage', message, success);
}

 
function loadFeedSummary(){
    let date = document.getElementById('feedSummaryDate').value;

    feedSummaryId++;
    let thisLoad = feedSummaryId;

    sendAjax('controller/loadFeedSummaryController.php', {'date': date}, function(responseText){
        if(thisLoad == feedSummaryId){
            document.getElementById('feedSummary').innerHTML = responseText;
        }
    });
}

 
function setSummaryToday(){
    let field = document.getElementById('feedSummaryDate');
    field.value = field.max;
    loadFeedSummary();
}

 
function searchFeed(){
    let pondId = document.getElementById('feedFilterPond').value;
    let from = document.getElementById('feedFilterFrom').value;
    let to = document.getElementById('feedFilterTo').value;
    let filterError = document.getElementById('feedFilterError');

     
    if(from != "" && to != "" && to < from){
        filterError.innerHTML = "End date must not be before the start date!";
        return;
    }
    filterError.innerHTML = "";

    feedSearchId++;
    let thisSearch = feedSearchId;

    sendAjax('controller/searchFeedController.php', {'pond_id': pondId, 'from': from, 'to': to}, function(responseText){
        if(thisSearch == feedSearchId){
            document.getElementById('feedTable').innerHTML = responseText;
        }
    });
}

function resetFeedFilters(){
    document.getElementById('feedFilterPond').value = "0";
    document.getElementById('feedFilterFrom').value = "";
    document.getElementById('feedFilterTo').value = "";
    searchFeed();
}

 
function refreshFeedPage(){
    loadFeedSummary();
    searchFeed();
}

 
function clearFeedForm(){
    let dateField = document.getElementById('feed_date');

    document.getElementById('feed_pond').value = "";
    dateField.value = dateField.max;
    document.getElementById('feed_type').value = "";
    document.getElementById('feed_quantity').value = "";
    document.getElementById('feed_price').value = "";
    document.getElementById('feedCost').value = "Tk 0.00";

    currentFeedStock = null;
    clearFeedErrors();
}

function openAddFeed(){
    clearFeedForm();
    openModal('feedModal');
}

  
function loadFeedStock(){
    let itemId = document.getElementById('feed_type').value;

    currentFeedStock = null;
    updateFeedStockHint();

    if(itemId == ""){
        return;
    }

    sendAjax('controller/getFeedStockController.php', {'item_id': itemId}, function(responseText){
        let response = JSON.parse(responseText);

         
        if(document.getElementById('feed_type').value != itemId){
            return;
        }

        if(response.success){
            currentFeedStock = toHundredths(String(response.quantity));
        }
        updateFeedStockHint();
    });
}

 
function saveFeed(){
    if(!validateFeedForm()){
        return;
    }

    let feedData = {
        'pond_id': document.getElementById('feed_pond').value,
        'feed_date': document.getElementById('feed_date').value,
        'item_id': document.getElementById('feed_type').value,
        'quantity_kg': document.getElementById('feed_quantity').value.trim(),
        'price_per_kg': document.getElementById('feed_price').value.trim()
    };

    sendAjax('controller/saveFeedController.php', feedData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('feedModal');
            showFeedMessage(response.message, true);
            refreshFeedPage();
            return;
        }

         
        if(response.errors){
            clearFeedErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'feedPondError',
                'feed_date': 'feedDateError',
                'item_id': 'feedTypeError',
                'quantity_kg': 'feedQuantityError',
                'price_per_kg': 'feedPriceError'
            });
        } else {
            closeModal('feedModal');
            showFeedMessage(response.message, false);
        }
    });
}

// ---------- Water Quality & Health ----------

 
let waterSummaryId = 0;
let waterSearchId = 0;
let healthSearchId = 0;
let treatmentSearchId = 0;

function showWaterMessage(message, success){
    showMessage('waterMessage', message, success);
}

 
function getWaterPond(){
    return document.getElementById('waterPondFilter').value;
}

 
function loadWaterSummary(){
    waterSummaryId++;
    let thisLoad = waterSummaryId;

    sendAjax('controller/loadWaterSummaryController.php', {'pond_id': getWaterPond()}, function(responseText){
        if(thisLoad == waterSummaryId){
            document.getElementById('waterSummary').innerHTML = responseText;
        }
    });
}

 
function searchWaterTests(){
    waterSearchId++;
    let thisSearch = waterSearchId;

    sendAjax('controller/searchWaterTestController.php', {'pond_id': getWaterPond()}, function(responseText){
        if(thisSearch == waterSearchId){
            document.getElementById('waterTable').innerHTML = responseText;
        }
    });
}

 
function searchHealth(){
    healthSearchId++;
    let thisSearch = healthSearchId;

    sendAjax('controller/searchHealthController.php', {'pond_id': getWaterPond()}, function(responseText){
        if(thisSearch == healthSearchId){
            document.getElementById('healthTable').innerHTML = responseText;
        }
    });
}

 
function searchTreatments(){
    treatmentSearchId++;
    let thisSearch = treatmentSearchId;

    sendAjax('controller/searchTreatmentController.php', {'pond_id': getWaterPond()}, function(responseText){
        if(thisSearch == treatmentSearchId){
            document.getElementById('treatmentTable').innerHTML = responseText;
        }
    });
}

 
function refreshWaterPage(){
    loadWaterSummary();
    searchWaterTests();
    searchHealth();
    searchTreatments();
}

 

function clearWaterForm(){
    let dateField = document.getElementById('water_date');

    document.getElementById('water_pond').value = "";
    dateField.value = dateField.max;
    document.getElementById('water_ph').value = "";
    document.getElementById('water_temp').value = "";
    document.getElementById('water_oxygen').value = "";
    document.getElementById('water_next').value = "";
    clearWaterErrors();
}

function openAddWaterTest(){
    clearWaterForm();
 
    let pondId = getWaterPond();
    if(pondId != "0"){
        document.getElementById('water_pond').value = pondId;
    }

    openModal('waterModal');
}

 
function saveWaterTest(){
    if(!validateWaterForm()){
        return;
    }

    let waterData = {
        'pond_id': document.getElementById('water_pond').value,
        'test_date': document.getElementById('water_date').value,
        'ph': document.getElementById('water_ph').value.trim(),
        'temperature': document.getElementById('water_temp').value.trim(),
        'dissolved_oxygen': document.getElementById('water_oxygen').value.trim(),
        'next_test_date': document.getElementById('water_next').value
    };

    sendAjax('controller/saveWaterTestController.php', waterData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('waterModal');
            showWaterMessage(response.message, true);
            refreshWaterPage();
            return;
        }

         
        if(response.errors){
            clearWaterErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'waterPondError',
                'test_date': 'waterDateError',
                'ph': 'waterPhError',
                'temperature': 'waterTempError',
                'dissolved_oxygen': 'waterOxygenError',
                'next_test_date': 'waterNextError'
            });
        } else {
            closeModal('waterModal');
            showWaterMessage(response.message, false);
        }
    });
}

 

function clearHealthForm(){
    let dateField = document.getElementById('health_date');
    let preview = document.getElementById('healthPhotoPreview');

    document.getElementById('health_pond').value = "";
    dateField.value = dateField.max;
    document.getElementById('health_symptom').value = "";
    document.getElementById('health_notes').value = "";
    document.getElementById('health_photo').value = "";

    preview.style.display = 'none';
    preview.src = "";

    clearHealthErrors();
}

function openAddHealth(){
    clearHealthForm();

    
    let pondId = getWaterPond();
    if(pondId != "0"){
        document.getElementById('health_pond').value = pondId;
    }

    openModal('healthModal');
}

 
function previewHealthPhoto(){
    let input = document.getElementById('health_photo');
    let preview = document.getElementById('healthPhotoPreview');

    preview.style.display = 'none';
    preview.src = "";

    if(checkHealthPhoto() && input.files.length > 0){
        preview.src = URL.createObjectURL(input.files[0]);
        preview.style.display = 'block';
    }
}

 
function saveHealth(){
    if(!validateHealthForm()){
        return;
    }

    let healthData = {
        'pond_id': document.getElementById('health_pond').value,
        'record_date': document.getElementById('health_date').value,
        'symptom': document.getElementById('health_symptom').value,
        'description': document.getElementById('health_notes').value.trim()
    };

    let formData = new FormData();
    formData.append('data', JSON.stringify(healthData));

    let photoInput = document.getElementById('health_photo');
    if(photoInput.files.length > 0){
        formData.append('photo', photoInput.files[0]);
    }

    sendAjaxForm('controller/saveHealthController.php', formData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('healthModal');
            showWaterMessage(response.message, true);
            refreshWaterPage();
            return;
        }

         
        if(response.errors){
            clearHealthErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'healthPondError',
                'record_date': 'healthDateError',
                'symptom': 'healthSymptomError',
                'description': 'healthNotesError',
                'photo': 'healthPhotoError'
            });
        } else {
            closeModal('healthModal');
            showWaterMessage(response.message, false);
        }
    });
}

// ----- Treatment form -----

function clearTreatmentForm(){
    let dateField = document.getElementById('treat_date');

    document.getElementById('treat_observation').value = "";
    document.getElementById('treat_text').value = "";
    dateField.value = dateField.max;
    document.getElementById('treat_followup').value = "";
    clearTreatmentErrors();
}

 
function openAddTreatment(observationId){
    clearTreatmentForm();

  
    sendAjax('controller/loadObservationOptionsController.php', {}, function(responseText){
        let select = document.getElementById('treat_observation');
        select.innerHTML = responseText;

        if(observationId > 0){
            select.value = observationId;
        }

        openModal('treatmentModal');
    });
}

// Save treatment (Ajax)
function saveTreatment(){
    if(!validateTreatmentForm()){
        return;
    }

    let treatmentData = {
        'health_record_id': document.getElementById('treat_observation').value,
        'treatment': document.getElementById('treat_text').value.trim(),
        'treatment_date': document.getElementById('treat_date').value,
        'followup_date': document.getElementById('treat_followup').value
    };

    sendAjax('controller/saveTreatmentController.php', treatmentData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('treatmentModal');
            showWaterMessage(response.message, true);
            refreshWaterPage();
            return;
        }

       
        if(response.errors){
            clearTreatmentErrors();
            showFieldErrors(response.errors, {
                'health_record_id': 'treatObservationError',
                'treatment': 'treatTextError',
                'treatment_date': 'treatDateError',
                'followup_date': 'treatFollowupError'
            });
        } else {
            closeModal('treatmentModal');
            showWaterMessage(response.message, false);
        }
    });
}

// ---------- Harvest Management ----------

 
let harvestSearchId = 0;
let harvestSummaryId = 0;

function showHarvestMessage(message, success){
    showMessage('harvestMessage', message, success);
}

 
function getHarvestFilters(){
    let filters = {
        'pond_id': document.getElementById('harvestFilterPond').value,
        'species_id': document.getElementById('harvestFilterSpecies').value,
        'from': document.getElementById('harvestFilterFrom').value,
        'to': document.getElementById('harvestFilterTo').value
    };
    let filterError = document.getElementById('harvestFilterError');

   
    if(filters.from != "" && filters.to != "" && filters.to < filters.from){
        filterError.innerHTML = "End date must not be before the start date!";
        return false;
    }

    filterError.innerHTML = "";
    return filters;
}

 
function loadHarvestSummary(){
    let filters = getHarvestFilters();
    if(filters === false){
        return;
    }

    harvestSummaryId++;
    let thisLoad = harvestSummaryId;

    sendAjax('controller/loadHarvestSummaryController.php', filters, function(responseText){
        if(thisLoad == harvestSummaryId){
            document.getElementById('harvestSummary').innerHTML = responseText;
        }
    });
}

 
function searchHarvests(){
    let filters = getHarvestFilters();
    if(filters === false){
        return;
    }

    harvestSearchId++;
    let thisSearch = harvestSearchId;

    sendAjax('controller/searchHarvestController.php', filters, function(responseText){
        if(thisSearch == harvestSearchId){
            document.getElementById('harvestTable').innerHTML = responseText;
        }
    });
}

 
function refreshHarvestPage(){
    loadHarvestSummary();
    searchHarvests();
}

function resetHarvestFilters(){
    document.getElementById('harvestFilterPond').value = "0";
    document.getElementById('harvestFilterSpecies').value = "0";
    document.getElementById('harvestFilterFrom').value = "";
    document.getElementById('harvestFilterTo').value = "";
    refreshHarvestPage();
}

 
function clearHarvestForm(){
    let dateField = document.getElementById('harvest_date');

    document.getElementById('harvest_pond').value = "";
    document.getElementById('harvest_species').value = "";
    dateField.value = dateField.max;
    document.getElementById('harvest_total').value = "";
    document.getElementById('harvest_rejected').value = "0";
    document.getElementById('harvestSaleable').value = "0.00 kg";
    document.getElementById('harvest_price').value = "";
    document.getElementById('harvestValue').value = "Tk 0.00";
    document.getElementById('harvest_count').value = "";

    currentHarvestStock = null;
    harvestNoStocking = false;
    clearHarvestErrors();
}

function openAddHarvest(){
    clearHarvestForm();
    openModal('harvestModal');
}

 
function loadHarvestStock(){
    let pondId = document.getElementById('harvest_pond').value;
    let speciesId = document.getElementById('harvest_species').value;

    currentHarvestStock = null;
    harvestNoStocking = false;
    updateHarvestStockHint();

    if(pondId == "" || speciesId == ""){
        return;
    }

    sendAjax('controller/getHarvestStockController.php', {'pond_id': pondId, 'species_id': speciesId}, function(responseText){
        let response = JSON.parse(responseText);

        
        if(document.getElementById('harvest_pond').value != pondId || document.getElementById('harvest_species').value != speciesId){
            return;
        }

        if(response.success){
            if(response.has_stock){
                currentHarvestStock = response.estimate;
            } else {
                harvestNoStocking = true;
            }
        }
        updateHarvestStockHint();
    });
}
 
function saveHarvest(){
    if(!validateHarvestForm()){
        return;
    }

    let harvestData = {
        'pond_id': document.getElementById('harvest_pond').value,
        'species_id': document.getElementById('harvest_species').value,
        'harvest_date': document.getElementById('harvest_date').value,
        'total_kg': document.getElementById('harvest_total').value.trim(),
        'rejected_kg': document.getElementById('harvest_rejected').value.trim(),
        'price_per_kg': document.getElementById('harvest_price').value.trim(),
        'harvested_count': document.getElementById('harvest_count').value.trim()
    };

    sendAjax('controller/saveHarvestController.php', harvestData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('harvestModal');
            showHarvestMessage(response.message, true);
            refreshHarvestPage();
            return;
        }

        
        if(response.errors){
            clearHarvestErrors();
            showFieldErrors(response.errors, {
                'pond_id': 'harvestPondError',
                'species_id': 'harvestSpeciesError',
                'harvest_date': 'harvestDateError',
                'total_kg': 'harvestTotalError',
                'rejected_kg': 'harvestRejectedError',
                'price_per_kg': 'harvestPriceError',
                'harvested_count': 'harvestCountError'
            });
        } else {
            closeModal('harvestModal');
            showHarvestMessage(response.message, false);
        }
    });
}

// ---------- Inventory ----------

 
let inventorySearchId = 0;
let inventorySummaryId = 0;
let movementSearchId = 0;

function showInventoryMessage(message, success){
    showMessage('inventoryMessage', message, success);
}

 
function loadInventorySummary(){
    inventorySummaryId++;
    let thisLoad = inventorySummaryId;

    sendAjax('controller/loadInventorySummaryController.php', {}, function(responseText){
        if(thisLoad == inventorySummaryId){
            document.getElementById('inventorySummary').innerHTML = responseText;
        }
    });
}

 
function searchInventory(){
    let keyword = document.getElementById('invKeyword').value.trim();
    let category = document.getElementById('invFilterCategory').value;
    let status = document.getElementById('invFilterStatus').value;

    inventorySearchId++;
    let thisSearch = inventorySearchId;

    sendAjax('controller/searchInventoryController.php', {'keyword': keyword, 'category': category, 'status': status}, function(responseText){
        if(thisSearch == inventorySearchId){
            document.getElementById('inventoryTable').innerHTML = responseText;
        }
    });
}

function resetInventoryFilters(){
    document.getElementById('invKeyword').value = "";
    document.getElementById('invFilterCategory').value = "";
    document.getElementById('invFilterStatus').value = "";
    searchInventory();
}
 

function searchMovements(){
    let filters = {
        'item_id': document.getElementById('moveFilterItem').value,
        'type': document.getElementById('moveFilterType').value,
        'from': document.getElementById('moveFilterFrom').value,
        'to': document.getElementById('moveFilterTo').value
    };
    let filterError = document.getElementById('movementFilterError');

     
    if(filters.from != "" && filters.to != "" && filters.to < filters.from){
        filterError.innerHTML = "End date must not be before the start date!";
        return;
    }
    filterError.innerHTML = "";

    movementSearchId++;
    let thisSearch = movementSearchId;

    sendAjax('controller/searchMovementController.php', filters, function(responseText){
        if(thisSearch == movementSearchId){
            document.getElementById('movementTable').innerHTML = responseText;
        }
    });
}

function resetMovementFilters(){
    document.getElementById('moveFilterItem').value = "0";
    document.getElementById('moveFilterType').value = "";
    document.getElementById('moveFilterFrom').value = "";
    document.getElementById('moveFilterTo').value = "";
    searchMovements();
}

 
function loadMovementItemFilter(){
    sendAjax('controller/loadInventoryOptionsController.php', {'mode': 'filter'}, function(responseText){
        let select = document.getElementById('moveFilterItem');
        let selected = select.value;

        select.innerHTML = responseText;
        select.value = selected;

         
        if(select.value == ""){
            select.value = "0";
        }
    });
}

 
function refreshInventoryPage(){
    loadInventorySummary();
    searchInventory();
    loadMovementItemFilter();
    searchMovements();
}

 

function clearItemForm(){
    document.getElementById('inv_name').value = "";
    document.getElementById('inv_category').value = "";
    document.getElementById('inv_unit').value = "";
    document.getElementById('inv_opening').value = "0";
    document.getElementById('inv_reorder').value = "0";
    clearItemErrors();
}

function openAddItem(){
    clearItemForm();
    openModal('itemModal');
}

 
function saveInventoryItem(){
    if(!validateItemForm()){
        return;
    }

    let itemData = {
        'item_name': document.getElementById('inv_name').value.trim(),
        'category': document.getElementById('inv_category').value,
        'unit': document.getElementById('inv_unit').value,
        'opening_quantity': document.getElementById('inv_opening').value.trim(),
        'reorder_level': document.getElementById('inv_reorder').value.trim()
    };

    sendAjax('controller/saveInventoryItemController.php', itemData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('itemModal');
            showInventoryMessage(response.message, true);
            refreshInventoryPage();
            return;
        }

         
        if(response.errors){
            clearItemErrors();
            showFieldErrors(response.errors, {
                'item_name': 'invNameError',
                'category': 'invCategoryError',
                'unit': 'invUnitError',
                'opening_quantity': 'invOpeningError',
                'reorder_level': 'invReorderError'
            });
        } else {
            closeModal('itemModal');
            showInventoryMessage(response.message, false);
        }
    });
}

 

function clearPurchaseForm(){
    let dateField = document.getElementById('pur_date');

    document.getElementById('pur_item').value = "";
    dateField.value = dateField.max;
    document.getElementById('pur_quantity').value = "";
    document.getElementById('pur_cost').value = "";
    document.getElementById('purTotal').value = "Tk 0.00";
    document.getElementById('purUnitHint').innerHTML = "";
    clearPurchaseErrors();
}

 
function openAddPurchase(itemId){
    clearPurchaseForm();
 
    sendAjax('controller/loadInventoryOptionsController.php', {'mode': 'form'}, function(responseText){
        let select = document.getElementById('pur_item');
        select.innerHTML = responseText;

        if(itemId > 0){
            select.value = itemId;
        }

        updatePurchaseInfo();
        openModal('purchaseModal');
    });
}

 
function savePurchase(){
    if(!validatePurchaseForm()){
        return;
    }

    let purchaseData = {
        'item_id': document.getElementById('pur_item').value,
        'movement_date': document.getElementById('pur_date').value,
        'quantity': document.getElementById('pur_quantity').value.trim(),
        'unit_cost': document.getElementById('pur_cost').value.trim()
    };

    sendAjax('controller/savePurchaseController.php', purchaseData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('purchaseModal');
            showInventoryMessage(response.message, true);
            refreshInventoryPage();
            return;
        }

         
        if(response.errors){
            clearPurchaseErrors();
            showFieldErrors(response.errors, {
                'item_id': 'purItemError',
                'movement_date': 'purDateError',
                'quantity': 'purQuantityError',
                'unit_cost': 'purCostError'
            });
        } else {
            closeModal('purchaseModal');
            showInventoryMessage(response.message, false);
        }
    });
}

// ----- Use Stock form -----

function clearUseForm(){
    let dateField = document.getElementById('use_date');

    document.getElementById('use_item').value = "";
    dateField.value = dateField.max;
    document.getElementById('use_quantity').value = "";
    document.getElementById('use_purpose').value = "";

    currentUseStock = null;
    currentUseUnit = "";
    updateUseStockHint();
    clearUseErrors();
}

 
function openUseStock(itemId){
    clearUseForm();

     
    sendAjax('controller/loadInventoryOptionsController.php', {'mode': 'form'}, function(responseText){
        let select = document.getElementById('use_item');
        select.innerHTML = responseText;

        if(itemId > 0){
            select.value = itemId;
        }

        updateUseStockInfo();
        openModal('useModal');
    });
}

 
function saveUsage(){
    if(!validateUseForm()){
        return;
    }

    let usageData = {
        'item_id': document.getElementById('use_item').value,
        'movement_date': document.getElementById('use_date').value,
        'quantity': document.getElementById('use_quantity').value.trim(),
        'purpose': document.getElementById('use_purpose').value.trim()
    };

    sendAjax('controller/saveUsageController.php', usageData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('useModal');
            showInventoryMessage(response.message, true);
            refreshInventoryPage();
            return;
        }

      
        if(response.errors){
            clearUseErrors();
            showFieldErrors(response.errors, {
                'item_id': 'useItemError',
                'movement_date': 'useDateError',
                'quantity': 'useQuantityError',
                'purpose': 'usePurposeError'
            });
        } else {
            closeModal('useModal');
            showInventoryMessage(response.message, false);
        }
    });
}

// ---------- Sales & Customers ----------

 
let salesSearchId = 0;
let salesSummaryId = 0;
let customerSearchId = 0;

function showSalesMessage(message, success){
    showMessage('salesMessage', message, success);
}

 
function loadSalesSummary(){
    salesSummaryId++;
    let thisLoad = salesSummaryId;

    sendAjax('controller/loadSalesSummaryController.php', {}, function(responseText){
        if(thisLoad == salesSummaryId){
            document.getElementById('salesSummary').innerHTML = responseText;
        }
    });
}

 
function getSalesFilters(){
    let filters = {
        'customer_id': document.getElementById('salesFilterCustomer').value,
        'status': document.getElementById('salesFilterStatus').value,
        'from': document.getElementById('salesFilterFrom').value,
        'to': document.getElementById('salesFilterTo').value
    };
    let filterError = document.getElementById('salesFilterError');

    
    if(filters.from != "" && filters.to != "" && filters.to < filters.from){
        filterError.innerHTML = "End date must not be before the start date!";
        return false;
    }

    filterError.innerHTML = "";
    return filters;
}

 
function searchSales(){
    let filters = getSalesFilters();
    if(filters === false){
        return;
    }

    salesSearchId++;
    let thisSearch = salesSearchId;

    sendAjax('controller/searchSalesController.php', filters, function(responseText){
        if(thisSearch == salesSearchId){
            document.getElementById('salesTable').innerHTML = responseText;
        }
    });
}


function setSalesToday(){
    let from = document.getElementById('salesFilterFrom');
    let to = document.getElementById('salesFilterTo');

    from.value = from.max;
    to.value = to.max;
    searchSales();
}

function resetSalesFilters(){
    document.getElementById('salesFilterCustomer').value = "0";
    document.getElementById('salesFilterStatus').value = "";
    document.getElementById('salesFilterFrom').value = "";
    document.getElementById('salesFilterTo').value = "";
    searchSales();
}

 
function searchCustomers(){
    let keyword = document.getElementById('custKeyword').value.trim();
    let category = document.getElementById('custFilterCategory').value;

    customerSearchId++;
    let thisSearch = customerSearchId;

    sendAjax('controller/searchCustomerController.php', {'keyword': keyword, 'category': category}, function(responseText){
        if(thisSearch == customerSearchId){
            document.getElementById('customerTable').innerHTML = responseText;
        }
    });
}

function resetCustomerFilters(){
    document.getElementById('custKeyword').value = "";
    document.getElementById('custFilterCategory').value = "";
    searchCustomers();
}

 
function loadSalesCustomerFilter(){
    sendAjax('controller/loadCustomerOptionsController.php', {'mode': 'filter'}, function(responseText){
        let select = document.getElementById('salesFilterCustomer');
        let selected = select.value;

        select.innerHTML = responseText;
        select.value = selected;

         
        if(select.value == ""){
            select.value = "0";
        }
    });
}

 
function refreshSalesPage(){
    loadSalesSummary();
    searchSales();
    loadSalesCustomerFilter();
    searchCustomers();
}

// ----- Customer form -----

function clearCustomerForm(){
    document.getElementById('cust_id').value = "0";
    document.getElementById('cust_name').value = "";
    document.getElementById('cust_phone').value = "";
    document.getElementById('cust_email').value = "";
    document.getElementById('cust_category').value = "retail";
    document.getElementById('cust_address').value = "";
    clearCustomerErrors();
}

function openAddCustomer(){
    clearCustomerForm();
    document.getElementById('custModalTitle').innerHTML = "Add Customer";
    openModal('customerModal');
}

 
function openEditCustomer(customerId){
    sendAjax('controller/getCustomerController.php', {'customer_id': customerId}, function(responseText){
        let response = JSON.parse(responseText);

        if(!response.success){
            showSalesMessage(response.message, false);
            return;
        }

        clearCustomerForm();
        document.getElementById('cust_id').value = response.customer.id;
        document.getElementById('cust_name').value = response.customer.customer_name;
        document.getElementById('cust_phone').value = response.customer.phone;
        document.getElementById('cust_email').value = response.customer.email ? response.customer.email : "";
        document.getElementById('cust_category').value = response.customer.category;
        document.getElementById('cust_address').value = response.customer.address ? response.customer.address : "";

        document.getElementById('custModalTitle').innerHTML = "Edit Customer";
        openModal('customerModal');
    });
}

 
function saveCustomer(){
    if(!validateCustomerForm()){
        return;
    }

    let customerData = {
        'customer_id': document.getElementById('cust_id').value,
        'customer_name': document.getElementById('cust_name').value.trim(),
        'phone': document.getElementById('cust_phone').value.trim(),
        'email': document.getElementById('cust_email').value.trim(),
        'category': document.getElementById('cust_category').value,
        'address': document.getElementById('cust_address').value.trim()
    };

    sendAjax('controller/saveCustomerController.php', customerData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('customerModal');
            showSalesMessage(response.message, true);
            refreshSalesPage();
            return;
        }

        
        if(response.errors){
            clearCustomerErrors();
            showFieldErrors(response.errors, {
                'customer_name': 'custNameError',
                'phone': 'custPhoneError',
                'email': 'custEmailError',
                'category': 'custCategoryError',
                'address': 'custAddressError'
            });
        } else {
            closeModal('customerModal');
            showSalesMessage(response.message, false);
        }
    });
}

 
function viewCustomer(customerId){
    sendAjax('controller/getCustomerDetailsController.php', {'customer_id': customerId}, function(responseText){
        document.getElementById('customerDetails').innerHTML = responseText;
        openModal('customerViewModal');
    });
}

// ----- Create Sale form -----

function clearSaleForm(){
    let dateField = document.getElementById('sale_date');
    let paidField = document.getElementById('sale_paid');

    document.getElementById('sale_customer').value = "";
    document.getElementById('sale_species').value = "";
    dateField.value = dateField.max;
    document.getElementById('sale_weight').value = "";
    document.getElementById('sale_price').value = "";
    document.getElementById('sale_state').value = "paid";

    paidField.readOnly = true;
    paidField.value = "0.00";

    calculateSaleAmounts();
    clearSaleErrors();
}

function openCreateSale(){
    clearSaleForm();

    
    sendAjax('controller/loadCustomerOptionsController.php', {'mode': 'form'}, function(responseText){
        let select = document.getElementById('sale_customer');
        select.innerHTML = responseText;

         
        if(select.options.length <= 1){
            document.getElementById('saleCustomerError').innerHTML = "No customers yet. Add a customer in the Customers tab first.";
        }

        openModal('saleModal');
    });
}

 
function saveSale(){
    if(!validateSaleForm()){
        return;
    }

    let saleData = {
        'customer_id': document.getElementById('sale_customer').value,
        'species_id': document.getElementById('sale_species').value,
        'sale_date': document.getElementById('sale_date').value,
        'weight_kg': document.getElementById('sale_weight').value.trim(),
        'price_per_kg': document.getElementById('sale_price').value.trim(),
        'payment_state': document.getElementById('sale_state').value,
        'paid_amount': document.getElementById('sale_paid').value.trim()
    };

    sendAjax('controller/saveSaleController.php', saleData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('saleModal');
            showSalesMessage(response.message, true);
            refreshSalesPage();
            return;
        }

         
        if(response.errors){
            clearSaleErrors();
            showFieldErrors(response.errors, {
                'customer_id': 'saleCustomerError',
                'species_id': 'saleSpeciesError',
                'sale_date': 'saleDateError',
                'weight_kg': 'saleWeightError',
                'price_per_kg': 'salePriceError',
                'payment_state': 'saleStateError',
                'paid_amount': 'salePaidError'
            });
        } else {
            closeModal('saleModal');
            showSalesMessage(response.message, false);
        }
    });
}

// ----- Receipt -----

 
function openReceipt(saleId){
    sendAjax('controller/getReceiptController.php', {'sale_id': saleId}, function(responseText){
        document.getElementById('receiptContent').innerHTML = responseText;
        openModal('receiptModal');
    });
}

 
function printReceipt(){
    document.body.classList.add('printing-receipt');
    window.print();
    document.body.classList.remove('printing-receipt');
}

// ---------- Expense & Profit ----------
 
let financeSummaryId = 0;
let expenseSearchId = 0;
let pondCostId = 0;

function showFinanceMessage(message, success){
    showMessage('financeMessage', message, success);
}


function getFinancePeriod(){
    let period = {
        'from': document.getElementById('financeFrom').value,
        'to': document.getElementById('financeTo').value
    };
    let periodError = document.getElementById('financePeriodError');

     
    if(period.from != "" && period.to != "" && period.to < period.from){
        periodError.innerHTML = "End date must not be before the start date!";
        return false;
    }

    periodError.innerHTML = "";
    return period;
}

 
function loadFinanceSummary(){
    let period = getFinancePeriod();
    if(period === false){
        return;
    }

    financeSummaryId++;
    let thisLoad = financeSummaryId;

    sendAjax('controller/loadFinanceSummaryController.php', period, function(responseText){
        if(thisLoad == financeSummaryId){
            document.getElementById('financeSummary').innerHTML = responseText;
        }
    });
}


function searchExpenses(){
    let period = getFinancePeriod();
    if(period === false){
        return;
    }

    let filters = {
        'category': document.getElementById('expFilterCategory').value,
        'pond_id': document.getElementById('expFilterPond').value,
        'from': period.from,
        'to': period.to
    };

    expenseSearchId++;
    let thisSearch = expenseSearchId;

    sendAjax('controller/searchExpenseController.php', filters, function(responseText){
        if(thisSearch == expenseSearchId){
            document.getElementById('expenseTable').innerHTML = responseText;
        }
    });
}

 
function loadPondCosts(){
    let period = getFinancePeriod();
    if(period === false){
        return;
    }

    pondCostId++;
    let thisLoad = pondCostId;

    sendAjax('controller/loadPondCostController.php', period, function(responseText){
        if(thisLoad == pondCostId){
            document.getElementById('pondCostTable').innerHTML = responseText;
        }
    });
}

 
function refreshFinancePage(){
    loadFinanceSummary();
    searchExpenses();
    loadPondCosts();
}

 
function setFinanceThisMonth(){
    let from = document.getElementById('financeFrom');
    let to = document.getElementById('financeTo');

     
    from.value = from.max.substr(0, 8) + "01";
    to.value = to.max;
    refreshFinancePage();
}

function resetFinancePeriod(){
    document.getElementById('financeFrom').value = "";
    document.getElementById('financeTo').value = "";
    refreshFinancePage();
}

function resetExpenseFilters(){
    document.getElementById('expFilterCategory').value = "";
    document.getElementById('expFilterPond').value = "0";
    searchExpenses();
}

// ----- Add Expense form -----

function clearExpenseForm(){
    let dateField = document.getElementById('exp_date');

    dateField.value = dateField.max;
    document.getElementById('exp_category').value = "";
    document.getElementById('exp_pond').value = "";
    document.getElementById('exp_amount').value = "";
    document.getElementById('exp_description').value = "";
    clearExpenseErrors();
}

function openAddExpense(){
    clearExpenseForm();
    openModal('expenseModal');
}

 
function saveExpense(){
    if(!validateExpenseForm()){
        return;
    }

    let expenseData = {
        'expense_date': document.getElementById('exp_date').value,
        'category': document.getElementById('exp_category').value,
        'pond_id': document.getElementById('exp_pond').value,
        'amount': document.getElementById('exp_amount').value.trim(),
        'description': document.getElementById('exp_description').value.trim()
    };

    sendAjax('controller/saveExpenseController.php', expenseData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('expenseModal');
            showFinanceMessage(response.message, true);
            refreshFinancePage();
            return;
        }

         
        if(response.errors){
            clearExpenseErrors();
            showFieldErrors(response.errors, {
                'expense_date': 'expDateError',
                'category': 'expCategoryError',
                'pond_id': 'expPondError',
                'amount': 'expAmountError',
                'description': 'expDescError'
            });
        } else {
            closeModal('expenseModal');
            showFinanceMessage(response.message, false);
        }
    });
}

// ---------- Employee Management ----------

 
let employeeSummaryId = 0;
let employeeSearchId = 0;
let dutySearchId = 0;
let attendanceLoadId = 0;
let salaryLoadId = 0;

function showEmployeeMessage(message, success){
    showMessage('employeeMessage', message, success);
}

 
function loadEmployeeSummary(){
    employeeSummaryId++;
    let thisLoad = employeeSummaryId;

    sendAjax('controller/loadEmployeeSummaryController.php', {}, function(responseText){
        if(thisLoad == employeeSummaryId){
            document.getElementById('employeeSummary').innerHTML = responseText;
        }
    });
}

 
function searchEmployees(){
    let keyword = document.getElementById('empKeyword').value.trim();
    let role = document.getElementById('empFilterRole').value;
    let status = document.getElementById('empFilterStatus').value;

    employeeSearchId++;
    let thisSearch = employeeSearchId;

    sendAjax('controller/searchEmployeeController.php', {'keyword': keyword, 'role': role, 'status': status}, function(responseText){
        if(thisSearch == employeeSearchId){
            document.getElementById('employeeTable').innerHTML = responseText;
        }
    });
}

function resetEmployeeFilters(){
    document.getElementById('empKeyword').value = "";
    document.getElementById('empFilterRole').value = "";
    document.getElementById('empFilterStatus').value = "";
    searchEmployees();
}

 
function searchDuties(){
    let employeeId = document.getElementById('dutyFilterEmployee').value;
    let date = document.getElementById('dutyFilterDate').value;

    dutySearchId++;
    let thisSearch = dutySearchId;

    sendAjax('controller/searchDutyController.php', {'employee_id': employeeId, 'date': date}, function(responseText){
        if(thisSearch == dutySearchId){
            document.getElementById('dutyTable').innerHTML = responseText;
        }
    });
}

 
function setDutyToday(){
    let field = document.getElementById('dutyFilterDate');

    field.value = field.getAttribute('data-today');
    searchDuties();
}

function resetDutyFilters(){
    document.getElementById('dutyFilterEmployee').value = "0";
    document.getElementById('dutyFilterDate').value = "";
    searchDuties();
}

 
function loadDutyEmployeeFilter(){
    sendAjax('controller/loadEmployeeOptionsController.php', {'mode': 'filter'}, function(responseText){
        let select = document.getElementById('dutyFilterEmployee');
        let selected = select.value;

        select.innerHTML = responseText;
        select.value = selected;

       
        if(select.value == ""){
            select.value = "0";
        }
    });
}

 
function loadAttendance(){
    let date = document.getElementById('attDate').value;

    attendanceLoadId++;
    let thisLoad = attendanceLoadId;

    sendAjax('controller/loadAttendanceController.php', {'date': date}, function(responseText){
        if(thisLoad == attendanceLoadId){
            document.getElementById('attendanceTable').innerHTML = responseText;
        }
    });
}

function setAttendanceToday(){
    let field = document.getElementById('attDate');

    field.value = field.max;
    loadAttendance();
}

 
function loadSalary(){
    let month = document.getElementById('salaryMonth').value;

    salaryLoadId++;
    let thisLoad = salaryLoadId;

    sendAjax('controller/loadSalaryController.php', {'month': month}, function(responseText){
        if(thisLoad == salaryLoadId){
            document.getElementById('salaryTable').innerHTML = responseText;
        }
    });
}

 
function refreshEmployeePage(){
    loadEmployeeSummary();
    searchEmployees();
    loadDutyEmployeeFilter();
    searchDuties();
    loadAttendance();
    loadSalary();
}

 

function clearEmployeeForm(){
    let joinedField = document.getElementById('emp_joined');

    document.getElementById('emp_id').value = "0";
    document.getElementById('emp_name').value = "";
    document.getElementById('emp_phone').value = "";
    document.getElementById('emp_role').value = "";
    joinedField.value = joinedField.max;
    document.getElementById('emp_salary').value = "";
    clearEmployeeErrors();
}

function openAddEmployee(){
    clearEmployeeForm();
    document.getElementById('empModalTitle').innerHTML = "Add Employee";
    openModal('employeeModal');
}

 
function openEditEmployee(employeeId){
    sendAjax('controller/getEmployeeController.php', {'employee_id': employeeId}, function(responseText){
        let response = JSON.parse(responseText);

        if(!response.success){
            showEmployeeMessage(response.message, false);
            return;
        }

        clearEmployeeForm();
        document.getElementById('emp_id').value = response.employee.id;
        document.getElementById('emp_name').value = response.employee.full_name;
        document.getElementById('emp_phone').value = response.employee.phone;
        document.getElementById('emp_role').value = response.employee.job_role;
        document.getElementById('emp_joined').value = response.employee.joining_date;
        document.getElementById('emp_salary').value = response.employee.salary;

        document.getElementById('empModalTitle').innerHTML = "Edit Employee";
        openModal('employeeModal');
    });
}

 
function saveEmployee(){
    if(!validateEmployeeForm()){
        return;
    }

    let employeeData = {
        'employee_id': document.getElementById('emp_id').value,
        'full_name': document.getElementById('emp_name').value.trim(),
        'phone': document.getElementById('emp_phone').value.trim(),
        'job_role': document.getElementById('emp_role').value,
        'joining_date': document.getElementById('emp_joined').value,
        'salary': document.getElementById('emp_salary').value.trim()
    };

    sendAjax('controller/saveEmployeeController.php', employeeData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('employeeModal');
            showEmployeeMessage(response.message, true);
            refreshEmployeePage();
            return;
        }

         
        if(response.errors){
            clearEmployeeErrors();
            showFieldErrors(response.errors, {
                'full_name': 'empNameError',
                'phone': 'empPhoneError',
                'job_role': 'empRoleError',
                'joining_date': 'empJoinedError',
                'salary': 'empSalaryError'
            });
        } else {
            closeModal('employeeModal');
            showEmployeeMessage(response.message, false);
        }
    });
}

 
function changeEmployeeStatus(employeeId, status){
    if(status == 'inactive'){
        if(!confirm("Deactivate this employee? All records are kept, but the employee will not appear in the duty, attendance and salary lists.")){
            return;
        }
    }

    sendAjax('controller/updateEmployeeStatusController.php', {'employee_id': employeeId, 'status': status}, function(responseText){
        let response = JSON.parse(responseText);
        showEmployeeMessage(response.message, response.success);
        refreshEmployeePage();
    });
}

// ----- Assign Duty form -----

function clearDutyForm(){
    let dateField = document.getElementById('duty_date');

    document.getElementById('duty_employee').value = "";
    dateField.value = dateField.getAttribute('data-today');
    document.getElementById('duty_pond').value = "";
    document.getElementById('duty_text').value = "";
    clearDutyErrors();
}

function openAssignDuty(){
    clearDutyForm();

     
    sendAjax('controller/loadEmployeeOptionsController.php', {'mode': 'duty'}, function(responseText){
        let select = document.getElementById('duty_employee');
        select.innerHTML = responseText;

      
        if(select.options.length <= 1){
            document.getElementById('dutyEmployeeError').innerHTML = "No active employees. Add or activate an employee first.";
        }

        openModal('dutyModal');
    });
}

 
function saveDuty(){
    if(!validateDutyForm()){
        return;
    }

    let dutyData = {
        'employee_id': document.getElementById('duty_employee').value,
        'duty_date': document.getElementById('duty_date').value,
        'pond_id': document.getElementById('duty_pond').value,
        'description': document.getElementById('duty_text').value.trim()
    };

    sendAjax('controller/saveDutyController.php', dutyData, function(responseText){
        let response = JSON.parse(responseText);

        if(response.success){
            closeModal('dutyModal');
            showEmployeeMessage(response.message, true);
            searchDuties();
            return;
        }

        
        if(response.errors){
            clearDutyErrors();
            showFieldErrors(response.errors, {
                'employee_id': 'dutyEmployeeError',
                'duty_date': 'dutyDateError',
                'pond_id': 'dutyPondError',
                'description': 'dutyTextError'
            });
        } else {
            closeModal('dutyModal');
            showEmployeeMessage(response.message, false);
        }
    });
}

// ----- Attendance -----

 
function setAttendance(employeeId){
    let status = document.getElementById('att_' + employeeId).value;
    let date = document.getElementById('attDate').value;

    
    if(status == ""){
        return;
    }

    sendAjax('controller/saveAttendanceController.php', {'employee_id': employeeId, 'date': date, 'status': status}, function(responseText){
        let response = JSON.parse(responseText);

        showEmployeeMessage(response.message, response.success);

         
        loadAttendance();
        loadEmployeeSummary();
        loadSalary();
    });
}

 
function markAllPresent(){
    let date = document.getElementById('attDate').value;

    if(!confirm("Mark all employees without a record as Present for " + date + "? Existing records will not be changed.")){
        return;
    }

    sendAjax('controller/markAllPresentController.php', {'date': date}, function(responseText){
        let response = JSON.parse(responseText);

        showEmployeeMessage(response.message, response.success);
        loadAttendance();
        loadEmployeeSummary();
        loadSalary();
    });
}

// ---------- Reports & Analytics ----------

 
let activeReportTab = 'profit';

 
let lastReportContext = {'period': 'all time', 'pond': 'All Ponds'};

 
let reportProfitId = 0;
let reportProductionId = 0;
let reportFeedId = 0;
let reportGrowthId = 0;

let reportTitles = {
    'profit': 'Monthly Profit and Loss',
    'production': 'Pond-wise Production',
    'feed': 'Feed Cost by Pond',
    'growth': 'Fish Growth (DEMO DATA)'
};

let reportFileNames = {
    'profit': 'profit-loss',
    'production': 'production',
    'feed': 'feed-cost',
    'growth': 'growth-demo'
};

let reportContainers = {
    'profit': 'reportProfit',
    'production': 'reportProduction',
    'feed': 'reportFeed',
    'growth': 'reportGrowth'
};

function showReportMessage(message, success){
    showMessage('reportMessage', message, success);
}

 
function showReportTab(tabName){
    let tabs = ['profit', 'production', 'feed', 'growth'];

    for(let i = 0; i < tabs.length; i++){
        document.getElementById('tab_' + tabs[i]).classList.remove('active');
        document.getElementById('btn_' + tabs[i]).classList.remove('active');
    }

    document.getElementById('tab_' + tabName).classList.add('active');
    document.getElementById('btn_' + tabName).classList.add('active');

    activeReportTab = tabName;
}

 
function getReportFilters(){
    if(!checkReportPeriod()){
        return false;
    }

    return {
        'pond_id': document.getElementById('reportPond').value,
        'from': document.getElementById('reportFrom').value,
        'to': document.getElementById('reportTo').value
    };
}

 
function getReportPeriodText(from, to){
    if(from != "" && to != ""){
        return from + " to " + to;
    } else if(from != ""){
        return "from " + from;
    } else if(to != ""){
        return "up to " + to;
    }
    return "all time";
}

function loadProfitReport(filters){
    reportProfitId++;
    let thisLoad = reportProfitId;

    sendAjax('controller/loadProfitLossController.php', filters, function(responseText){
        if(thisLoad == reportProfitId){
            document.getElementById('reportProfit').innerHTML = responseText;
        }
    });
}

function loadProductionReport(filters){
    reportProductionId++;
    let thisLoad = reportProductionId;

    sendAjax('controller/loadProductionController.php', filters, function(responseText){
        if(thisLoad == reportProductionId){
            document.getElementById('reportProduction').innerHTML = responseText;
        }
    });
}

function loadFeedReport(filters){
    reportFeedId++;
    let thisLoad = reportFeedId;

    sendAjax('controller/loadFeedCostController.php', filters, function(responseText){
        if(thisLoad == reportFeedId){
            document.getElementById('reportFeed').innerHTML = responseText;
        }
    });
}

 
function applyReport(){
    let filters = getReportFilters();
    if(filters === false){
        return;
    }

    let pondSelect = document.getElementById('reportPond');

    lastReportContext = {
        'period': getReportPeriodText(filters.from, filters.to),
        'pond': pondSelect.options[pondSelect.selectedIndex].text
    };

    loadProfitReport(filters);
    loadProductionReport(filters);
    loadFeedReport(filters);
}

 
function resetReport(){
    document.getElementById('reportFrom').value = "";
    document.getElementById('reportTo').value = "";
    document.getElementById('reportPond').value = "0";
    document.getElementById('reportPeriodError').innerHTML = "";
    applyReport();
}

 
function setReportThisMonth(){
    let from = document.getElementById('reportFrom');
    let to = document.getElementById('reportTo');

    
    from.value = to.max.substr(0, 8) + "01";
    to.value = to.max;
    applyReport();
}

 
function setReportLastMonth(){
    let today = document.getElementById('reportTo').max;
    let year = parseInt(today.substr(0, 4));
    let month = parseInt(today.substr(5, 2)) - 1;

    if(month == 0){
        month = 12;
        year = year - 1;
    }

     
    let lastDay = new Date(year, month, 0).getDate();
    let monthText = (month < 10) ? "0" + month : "" + month;

    document.getElementById('reportFrom').value = year + "-" + monthText + "-01";
    document.getElementById('reportTo').value = year + "-" + monthText + "-" + lastDay;
    applyReport();
}

 
function drillDownPond(pondId){
    document.getElementById('reportPond').value = pondId;
    applyReport();
    showReportTab('production');
}

 
function loadGrowth(){
    let speciesId = document.getElementById('growthSpecies').value;

    reportGrowthId++;
    let thisLoad = reportGrowthId;

    sendAjax('controller/loadGrowthController.php', {'species_id': speciesId}, function(responseText){
        if(thisLoad == reportGrowthId){
            document.getElementById('reportGrowth').innerHTML = responseText;
        }
    });
}

 
function getReportContextLines(tab){
    if(tab == 'profit'){
        return ["Period: " + lastReportContext.period, "Scope: whole farm (sales are not recorded per pond)"];
    }

    if(tab == 'production' || tab == 'feed'){
        return ["Period: " + lastReportContext.period, "Pond: " + lastReportContext.pond];
    }

    let select = document.getElementById('growthSpecies');
    return ["DEMO DATA - sample average weights, not measured from the ponds", "Species: " + select.options[select.selectedIndex].text];
}

// ----- Print -----

function printReport(){
    document.getElementById('printTitle').textContent = "AquaFarm - " + reportTitles[activeReportTab];
    document.getElementById('printInfo').textContent = getReportContextLines(activeReportTab).join(" | ");

     
    window.print();
}

// ----- CSV export (built in the browser) -----

 
function csvField(text){
    return '"' + text.split('"').join('""') + '"';
}

// Text of a table cell for the CSV file
function getCellCsvText(cell){
     
    if(cell.hasAttribute('data-csv')){
        return cell.getAttribute('data-csv');
    }

    let text = cell.textContent.split('\r').join(' ').split('\n').join(' ').trim();
    let first = text.charAt(0);

     
    if(first == '=' || first == '+' || first == '@' || (first == '-' && text.length > 1)){
        text = "'" + text;
    }
    return text;
}

// Download the tables of the open tab as a CSV file
function exportReportCsv(){
    let container = document.getElementById(reportContainers[activeReportTab]);
    let tables = container.querySelectorAll('table');

    if(tables.length == 0){
        showReportMessage("There is no table to export in this report. Change the filters and click Apply.", false);
        return;
    }

    let todayText = document.getElementById('reportTo').max;
    let lines = [];

     
    lines.push(csvField("AquaFarm - " + reportTitles[activeReportTab]));

    let contextLines = getReportContextLines(activeReportTab);
    for(let i = 0; i < contextLines.length; i++){
        lines.push(csvField(contextLines[i]));
    }

    lines.push(csvField("Exported on: " + todayText));
    lines.push("");

     
    for(let t = 0; t < tables.length; t++){
        let title = tables[t].getAttribute('data-title');
        if(title != null){
            lines.push(csvField(title));
        }

        let rows = tables[t].querySelectorAll('tr');

        for(let r = 0; r < rows.length; r++){
            let cells = rows[r].children;
            let fields = [];

            for(let c = 0; c < cells.length; c++){
                if(cells[c].classList.contains('no-csv')){
                    continue;
                }
                fields.push(csvField(getCellCsvText(cells[c])));
            }

            lines.push(fields.join(','));
        }

        lines.push("");
    }

   
    let csvText = "\uFEFF" + lines.join("\r\n");
    let blob = new Blob([csvText], {type: 'text/csv;charset=utf-8;'});
    let url = URL.createObjectURL(blob);

    let link = document.createElement('a');
    link.href = url;
    link.download = "aquafarm_" + reportFileNames[activeReportTab] + "_" + todayText + ".csv";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    setTimeout(function(){
        URL.revokeObjectURL(url);
    }, 1000);

    showReportMessage("CSV file created: " + link.download, true);
}