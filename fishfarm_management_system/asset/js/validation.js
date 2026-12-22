 
let usernameTaken = false;
let emailTaken = false;
let currentFeedStock = null;
let currentHarvestStock = null;
let harvestNoStocking = false;
let currentUseStock = null;
let currentUseUnit = "";

 
function isDigitsOnly(text){
    if(text == ""){
        return false;
    }
    for(let i = 0; i < text.length; i++){
        if(text[i] < '0' || text[i] > '9'){
            return false;
        }
    }
    return true;
}

 
function isPlainNumber(text){
    if(text == ""){
        return false;
    }

    let dots = 0;
    for(let i = 0; i < text.length; i++){
        let c = text[i];
        if(c == '.'){
            dots++;
        } else if(c < '0' || c > '9'){
            return false;
        }
    }

    if(dots > 1 || text == "."){
        return false;
    }
    return true;
}

 
function isSignedNumber(text){
    if(text.charAt(0) == '-'){
        text = text.substr(1);
    }
    return isPlainNumber(text);
}

 
function isPositiveNumber(text){
    return isPlainNumber(text) && parseFloat(text) > 0;
}

 
function isNonNegativeNumber(text){
    return isPlainNumber(text);
}

 
function hasMaxTwoDecimals(text){
    let dot = text.indexOf('.');
    if(dot == -1){
        return true;
    }
    return text.length - dot - 1 <= 2;
}

 
function toHundredths(text){
    let parts = text.split('.');
    let whole = (parts[0] == "") ? "0" : parts[0];
    let fraction = (parts.length > 1) ? parts[1] : "";

    while(fraction.length < 2){
        fraction += "0";
    }
    return parseInt(whole) * 100 + parseInt(fraction.substr(0, 2));
}

// Number display with 2 decimals: 1500 -> 1,500.00 (money and kg)
function formatMoney(amount){
    return amount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function isUsernameChars(text){
    for(let i = 0; i < text.length; i++){
        let c = text[i];
        let ok = (c >= 'a' && c <= 'z') || (c >= 'A' && c <= 'Z') || (c >= '0' && c <= '9') || c == '_';
        if(!ok){
            return false;
        }
    }
    return true;
}

function isValidEmail(email){
    let at = email.indexOf('@');
    let dot = email.lastIndexOf('.');

    if(email.indexOf(' ') != -1 || at < 1 || dot < at + 2 || dot == email.length - 1){
        return false;
    }
    return true;
}

// Show / hide password
function togglePassword(fieldId){
    let field = document.getElementById(fieldId);
    if(field.type == 'password'){
        field.type = 'text';
    } else {
        field.type = 'password';
    }
}

// Reusable checks for dropdowns and dates (used by many forms)
function checkSelectField(fieldId, errorId, message){
    let value = document.getElementById(fieldId).value;
    let error = document.getElementById(errorId);

    if(value == "" || value == "0"){
        error.innerHTML = message;
        return false;
    } else {
        error.innerHTML = "";
        return true;
    }
}

// The max attribute of the date field holds today's date, so future dates are rejected
function checkDateField(fieldId, errorId, label){
    let field = document.getElementById(fieldId);
    let error = document.getElementById(errorId);

    if(field.value == ""){
        error.innerHTML = label + " is required!";
        return false;
    } else if(field.max != "" && field.value > field.max){
        error.innerHTML = label + " cannot be in the future!";
        return false;
    } else {
        error.innerHTML = "";
        return true;
    }
}

// ---------- Login Form Validation ----------
function checkUsername(){
    let username = document.getElementById('username').value.trim();
    let usernameError = document.getElementById('usernameError');

    if(username == ""){
        usernameError.innerHTML = "Username or email is required!";
        return false;
    } else {
        usernameError.innerHTML = "";
        return true;
    }
}

function checkPassword(){
    let password = document.getElementById('password').value;
    let passwordError = document.getElementById('passwordError');

    if(password == ""){
        passwordError.innerHTML = "Password is required!";
        return false;
    } else {
        passwordError.innerHTML = "";
        return true;
    }
}

function validateLogin(){
    let usernameValid = checkUsername();
    let passwordValid = checkPassword();

    if(usernameValid && passwordValid){
        return true;
    }
    return false;
}

// ---------- Registration Form Validation ----------
function checkFullName(){
    let fullName = document.getElementById('full_name').value.trim();
    let fullNameError = document.getElementById('fullNameError');

    if(fullName == ""){
        fullNameError.innerHTML = "Full name is required!";
        return false;
    } else {
        fullNameError.innerHTML = "";
        return true;
    }
}

function checkUsernameReg(){
    let username = document.getElementById('username').value.trim();
    let usernameError = document.getElementById('usernameError');

    if(username == ""){
        usernameError.innerHTML = "Username is required!";
        return false;
    } else if(username.length < 3 || username.length > 30){
        usernameError.innerHTML = "Username must be 3-30 characters!";
        return false;
    } else if(!isUsernameChars(username)){
        usernameError.innerHTML = "Only letters, numbers and underscore allowed!";
        return false;
    } else {
        usernameError.innerHTML = "";
        return true;
    }
}

function checkEmailReg(){
    let email = document.getElementById('email').value.trim();
    let emailError = document.getElementById('emailError');

    if(email == ""){
        emailError.innerHTML = "Email is required!";
        return false;
    } else if(!isValidEmail(email)){
        emailError.innerHTML = "Invalid email format!";
        return false;
    } else {
        emailError.innerHTML = "";
        return true;
    }
}

function checkPhone(){
    let phone = document.getElementById('phone').value.trim();
    let phoneError = document.getElementById('phoneError');

    if(phone == ""){
        phoneError.innerHTML = "Phone is required!";
        return false;
    } else if(phone.length != 11 || !isDigitsOnly(phone) || phone.substr(0, 2) != "01"){
        phoneError.innerHTML = "Phone must be 11 digits and start with 01!";
        return false;
    } else {
        phoneError.innerHTML = "";
        return true;
    }
}

function checkRole(){
    let role = document.getElementById('role').value;
    let roleError = document.getElementById('roleError');

    if(role == ""){
        roleError.innerHTML = "Please select a role!";
        return false;
    } else {
        roleError.innerHTML = "";
        return true;
    }
}

function checkPasswordReg(){
    let password = document.getElementById('password').value;
    let passwordError = document.getElementById('passwordError');

    if(password == ""){
        passwordError.innerHTML = "Password is required!";
        return false;
    } else if(password.length < 8){
        passwordError.innerHTML = "Password must be at least 8 characters!";
        return false;
    } else {
        passwordError.innerHTML = "";
        return true;
    }
}

function checkConfirmPassword(){
    let password = document.getElementById('password').value;
    let confirmPassword = document.getElementById('confirm_password').value;
    let confirmPasswordError = document.getElementById('confirmPasswordError');

    if(confirmPassword == ""){
        confirmPasswordError.innerHTML = "Please confirm password!";
        return false;
    } else if(password != confirmPassword){
        confirmPasswordError.innerHTML = "Passwords do not match!";
        return false;
    } else {
        confirmPasswordError.innerHTML = "";
        return true;
    }
}

function checkTerms(){
    let terms = document.getElementById('terms').checked;
    let termsError = document.getElementById('termsError');

    if(!terms){
        termsError.innerHTML = "You must accept the terms!";
        return false;
    } else {
        termsError.innerHTML = "";
        return true;
    }
}

function validateRegistration(){
    let fullNameValid = checkFullName();
    let roleValid = checkRole();
    let phoneValid = checkPhone();
    let passwordValid = checkPasswordReg();
    let confirmValid = checkConfirmPassword();
    let termsValid = checkTerms();

    let usernameValid = checkUsernameReg();
    if(usernameValid && usernameTaken){
        document.getElementById('usernameError').innerHTML = "Username already exists!";
        usernameValid = false;
    }

    let emailValid = checkEmailReg();
    if(emailValid && emailTaken){
        document.getElementById('emailError').innerHTML = "Email already exists!";
        emailValid = false;
    }

    if(fullNameValid && roleValid && phoneValid && passwordValid && confirmValid && termsValid && usernameValid && emailValid){
        return true;
    }
    return false;
}

// ---------- Pond Form Validation ----------
function checkPondName(){
    let pondName = document.getElementById('pond_name').value.trim();
    let pondNameError = document.getElementById('pondNameError');

    if(pondName == ""){
        pondNameError.innerHTML = "Pond name is required!";
        return false;
    } else if(pondName.length > 100){
        pondNameError.innerHTML = "Pond name must be 100 characters or less!";
        return false;
    } else {
        pondNameError.innerHTML = "";
        return true;
    }
}

function checkPondArea(){
    let area = document.getElementById('area').value.trim();
    let areaError = document.getElementById('areaError');

    if(!isPositiveNumber(area)){
        areaError.innerHTML = "Area must be a number greater than 0!";
        return false;
    } else if(parseFloat(area) > 100000){
        areaError.innerHTML = "Area is too large!";
        return false;
    } else {
        areaError.innerHTML = "";
        return true;
    }
}

function checkPondDepth(){
    let depth = document.getElementById('depth').value.trim();
    let depthError = document.getElementById('depthError');

    if(!isPositiveNumber(depth)){
        depthError.innerHTML = "Depth must be a number greater than 0!";
        return false;
    } else if(parseFloat(depth) > 100){
        depthError.innerHTML = "Depth cannot be more than 100 feet!";
        return false;
    } else {
        depthError.innerHTML = "";
        return true;
    }
}

function checkPondCapacity(){
    let capacity = document.getElementById('capacity').value.trim();
    let capacityError = document.getElementById('capacityError');

    if(!isDigitsOnly(capacity) || parseInt(capacity) <= 0){
        capacityError.innerHTML = "Capacity must be a whole number greater than 0!";
        return false;
    } else if(parseInt(capacity) > 10000000){
        capacityError.innerHTML = "Capacity is too large!";
        return false;
    } else {
        capacityError.innerHTML = "";
        return true;
    }
}

function checkPondCondition(){
    let condition = document.getElementById('water_condition').value;
    let conditionError = document.getElementById('conditionError');

    if(condition == ""){
        conditionError.innerHTML = "Please select a water condition!";
        return false;
    } else {
        conditionError.innerHTML = "";
        return true;
    }
}

function validatePondForm(){
    let nameValid = checkPondName();
    let areaValid = checkPondArea();
    let depthValid = checkPondDepth();
    let capacityValid = checkPondCapacity();
    let conditionValid = checkPondCondition();

    if(nameValid && areaValid && depthValid && capacityValid && conditionValid){
        return true;
    }
    return false;
}

function clearPondErrors(){
    document.getElementById('pondNameError').innerHTML = "";
    document.getElementById('areaError').innerHTML = "";
    document.getElementById('depthError').innerHTML = "";
    document.getElementById('capacityError').innerHTML = "";
    document.getElementById('conditionError').innerHTML = "";
}

// ---------- Stocking Form Validation ----------
function checkStockPond(){
    return checkSelectField('stock_pond', 'stockPondError', "Please select a pond!");
}

function checkStockSpecies(){
    return checkSelectField('stock_species', 'stockSpeciesError', "Please select a species!");
}

function checkStockDate(){
    return checkDateField('stock_date', 'stockDateError', "Stocking date");
}

function checkStockCount(){
    let count = document.getElementById('stock_count').value.trim();
    let countError = document.getElementById('stockCountError');

    if(!isDigitsOnly(count) || parseInt(count) <= 0){
        countError.innerHTML = "Fingerling count must be a whole number greater than 0!";
        return false;
    } else if(parseInt(count) > 10000000){
        countError.innerHTML = "Fingerling count is too large!";
        return false;
    } else {
        countError.innerHTML = "";
        return true;
    }
}

function checkStockPrice(){
    let price = document.getElementById('stock_price').value.trim();
    let priceError = document.getElementById('stockPriceError');

    if(!isNonNegativeNumber(price)){
        priceError.innerHTML = "Unit price must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(price)){
        priceError.innerHTML = "Unit price can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(price) > 100000){
        priceError.innerHTML = "Unit price is too large!";
        return false;
    } else {
        priceError.innerHTML = "";
        return true;
    }
}

// Total = count x price (updates while typing)
function calculateStockTotal(){
    let count = document.getElementById('stock_count').value.trim();
    let price = document.getElementById('stock_price').value.trim();
    let total = 0;

    if(isDigitsOnly(count) && isNonNegativeNumber(price) && hasMaxTwoDecimals(price)){
        total = Math.round(parseInt(count) * parseFloat(price) * 100) / 100;
    }

    document.getElementById('stockTotal').value = "Tk " + formatMoney(total);
}

function validateStockForm(){
    let pondValid = checkStockPond();
    let speciesValid = checkStockSpecies();
    let dateValid = checkStockDate();
    let countValid = checkStockCount();
    let priceValid = checkStockPrice();

    if(pondValid && speciesValid && dateValid && countValid && priceValid){
        return true;
    }
    return false;
}

function clearStockErrors(){
    document.getElementById('stockPondError').innerHTML = "";
    document.getElementById('stockSpeciesError').innerHTML = "";
    document.getElementById('stockDateError').innerHTML = "";
    document.getElementById('stockCountError').innerHTML = "";
    document.getElementById('stockPriceError').innerHTML = "";
}

// ---------- Stock Adjustment Form Validation ----------
function checkAdjPond(){
    return checkSelectField('adj_pond', 'adjPondError', "Please select a pond!");
}

function checkAdjSpecies(){
    return checkSelectField('adj_species', 'adjSpeciesError', "Please select a species!");
}

function checkAdjCount(){
    let count = document.getElementById('adj_count').value.trim();
    let countError = document.getElementById('adjCountError');

    if(!isDigitsOnly(count) || parseInt(count) <= 0){
        countError.innerHTML = "Count must be a whole number greater than 0!";
        return false;
    } else if(parseInt(count) > 10000000){
        countError.innerHTML = "Count is too large!";
        return false;
    } else {
        countError.innerHTML = "";
        return true;
    }
}

function checkAdjDate(){
    return checkDateField('adj_date', 'adjDateError', "Adjustment date");
}

function checkAdjReason(){
    let reason = document.getElementById('adj_reason').value.trim();
    let reasonError = document.getElementById('adjReasonError');

    if(reason == ""){
        reasonError.innerHTML = "Reason is required!";
        return false;
    } else if(reason.length > 255){
        reasonError.innerHTML = "Reason must be 255 characters or less!";
        return false;
    } else {
        reasonError.innerHTML = "";
        return true;
    }
}

function validateAdjustmentForm(){
    let pondValid = checkAdjPond();
    let speciesValid = checkAdjSpecies();
    let countValid = checkAdjCount();
    let dateValid = checkAdjDate();
    let reasonValid = checkAdjReason();

    if(pondValid && speciesValid && countValid && dateValid && reasonValid){
        return true;
    }
    return false;
}

function clearAdjustmentErrors(){
    document.getElementById('adjPondError').innerHTML = "";
    document.getElementById('adjSpeciesError').innerHTML = "";
    document.getElementById('adjTypeError').innerHTML = "";
    document.getElementById('adjCountError').innerHTML = "";
    document.getElementById('adjDateError').innerHTML = "";
    document.getElementById('adjReasonError').innerHTML = "";
}

// ---------- Feed Form Validation ----------
function checkFeedPond(){
    return checkSelectField('feed_pond', 'feedPondError', "Please select a pond!");
}

function checkFeedDate(){
    return checkDateField('feed_date', 'feedDateError', "Feed date");
}

function checkFeedType(){
    return checkSelectField('feed_type', 'feedTypeError', "Please select a feed type!");
}

function checkFeedQuantity(){
    let quantity = document.getElementById('feed_quantity').value.trim();
    let quantityError = document.getElementById('feedQuantityError');

    if(!isPositiveNumber(quantity)){
        quantityError.innerHTML = "Quantity must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(quantity)){
        quantityError.innerHTML = "Quantity can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(quantity) > 100000){
        quantityError.innerHTML = "Quantity is too large!";
        return false;
    } else {
        quantityError.innerHTML = "";
        return true;
    }
}

function checkFeedPrice(){
    let price = document.getElementById('feed_price').value.trim();
    let priceError = document.getElementById('feedPriceError');

    if(!isNonNegativeNumber(price)){
        priceError.innerHTML = "Price per kg must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(price)){
        priceError.innerHTML = "Price per kg can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(price) > 10000){
        priceError.innerHTML = "Price per kg is too large!";
        return false;
    } else {
        priceError.innerHTML = "";
        return true;
    }
}

// Is the typed quantity more than the remaining stock?
function isFeedStockExceeded(){
    if(currentFeedStock === null){
        return false;
    }

    let quantity = document.getElementById('feed_quantity').value.trim();

    if(isPositiveNumber(quantity) && hasMaxTwoDecimals(quantity) && toHundredths(quantity) > currentFeedStock){
        return true;
    }
    return false;
}

// Show the remaining stock (green) or a warning when the quantity is too high (red)
function updateFeedStockHint(){
    let hint = document.getElementById('feedStockHint');
    let warning = document.getElementById('feedStockWarning');

    hint.innerHTML = "";
    warning.innerHTML = "";

    if(currentFeedStock === null){
        return;
    }

    let remaining = formatMoney(currentFeedStock / 100);
    hint.innerHTML = "Remaining stock: " + remaining + " kg";

    if(isFeedStockExceeded()){
        warning.innerHTML = "Not enough stock! Only " + remaining + " kg left. Record a purchase in Inventory first.";
    }
}

// Cost = quantity x price per kg, rounded to 2 decimals (updates while typing)
function calculateFeedCost(){
    let quantity = document.getElementById('feed_quantity').value.trim();
    let price = document.getElementById('feed_price').value.trim();
    let cost = 0;

    if(isPositiveNumber(quantity) && hasMaxTwoDecimals(quantity) && isNonNegativeNumber(price) && hasMaxTwoDecimals(price)){
        // hundredths x hundredths = ten-thousandths -> divide by 100 and round to get hundredths
        let cents = Math.floor((toHundredths(quantity) * toHundredths(price) + 50) / 100);
        cost = cents / 100;
    }

    document.getElementById('feedCost').value = "Tk " + formatMoney(cost);
    updateFeedStockHint();
}

function validateFeedForm(){
    let pondValid = checkFeedPond();
    let dateValid = checkFeedDate();
    let typeValid = checkFeedType();
    let quantityValid = checkFeedQuantity();
    let priceValid = checkFeedPrice();
    let stockValid = !isFeedStockExceeded();

    if(pondValid && dateValid && typeValid && quantityValid && priceValid && stockValid){
        return true;
    }
    return false;
}

function clearFeedErrors(){
    document.getElementById('feedPondError').innerHTML = "";
    document.getElementById('feedDateError').innerHTML = "";
    document.getElementById('feedTypeError').innerHTML = "";
    document.getElementById('feedQuantityError').innerHTML = "";
    document.getElementById('feedPriceError').innerHTML = "";
    document.getElementById('feedStockHint').innerHTML = "";
    document.getElementById('feedStockWarning').innerHTML = "";
}

// ---------- Water Test Form Validation ----------
function checkWaterPond(){
    return checkSelectField('water_pond', 'waterPondError', "Please select a pond!");
}

function checkWaterDate(){
    return checkDateField('water_date', 'waterDateError', "Test date");
}

function checkWaterPh(){
    let ph = document.getElementById('water_ph').value.trim();
    let phError = document.getElementById('waterPhError');

    if(ph == ""){
        phError.innerHTML = "pH is required!";
        return false;
    } else if(!isPlainNumber(ph) || parseFloat(ph) > 14){
        phError.innerHTML = "pH must be a number between 0 and 14!";
        return false;
    } else if(!hasMaxTwoDecimals(ph)){
        phError.innerHTML = "pH can have at most 2 decimal places!";
        return false;
    } else {
        phError.innerHTML = "";
        return true;
    }
}

function checkWaterTemp(){
    let temp = document.getElementById('water_temp').value.trim();
    let tempError = document.getElementById('waterTempError');

    if(temp == ""){
        tempError.innerHTML = "Temperature is required!";
        return false;
    } else if(!isSignedNumber(temp) || parseFloat(temp) < -10 || parseFloat(temp) > 60){
        tempError.innerHTML = "Temperature must be a number between -10 and 60 C!";
        return false;
    } else if(!hasMaxTwoDecimals(temp)){
        tempError.innerHTML = "Temperature can have at most 2 decimal places!";
        return false;
    } else {
        tempError.innerHTML = "";
        return true;
    }
}

function checkWaterOxygen(){
    let oxygen = document.getElementById('water_oxygen').value.trim();
    let oxygenError = document.getElementById('waterOxygenError');

    if(oxygen == ""){
        oxygenError.innerHTML = "Dissolved oxygen is required!";
        return false;
    } else if(!isNonNegativeNumber(oxygen)){
        oxygenError.innerHTML = "Dissolved oxygen must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(oxygen)){
        oxygenError.innerHTML = "Dissolved oxygen can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(oxygen) > 50){
        oxygenError.innerHTML = "Dissolved oxygen is too large!";
        return false;
    } else {
        oxygenError.innerHTML = "";
        return true;
    }
}

// Next test date is optional, but it cannot be before the test date
function checkWaterNext(){
    let next = document.getElementById('water_next').value;
    let testDate = document.getElementById('water_date').value;
    let nextError = document.getElementById('waterNextError');

    if(next != "" && testDate != "" && next < testDate){
        nextError.innerHTML = "Next test date cannot be before the test date!";
        return false;
    } else {
        nextError.innerHTML = "";
        return true;
    }
}

function validateWaterForm(){
    let pondValid = checkWaterPond();
    let dateValid = checkWaterDate();
    let phValid = checkWaterPh();
    let tempValid = checkWaterTemp();
    let oxygenValid = checkWaterOxygen();
    let nextValid = checkWaterNext();

    if(pondValid && dateValid && phValid && tempValid && oxygenValid && nextValid){
        return true;
    }
    return false;
}

function clearWaterErrors(){
    document.getElementById('waterPondError').innerHTML = "";
    document.getElementById('waterDateError').innerHTML = "";
    document.getElementById('waterPhError').innerHTML = "";
    document.getElementById('waterTempError').innerHTML = "";
    document.getElementById('waterOxygenError').innerHTML = "";
    document.getElementById('waterNextError').innerHTML = "";
}

// ---------- Health Observation Form Validation ----------
function checkHealthPond(){
    return checkSelectField('health_pond', 'healthPondError', "Please select a pond!");
}

function checkHealthDate(){
    return checkDateField('health_date', 'healthDateError', "Observation date");
}

function checkHealthSymptom(){
    return checkSelectField('health_symptom', 'healthSymptomError', "Please select a symptom!");
}

function checkHealthNotes(){
    let notes = document.getElementById('health_notes').value.trim();
    let notesError = document.getElementById('healthNotesError');

    if(notes == ""){
        notesError.innerHTML = "Notes are required!";
        return false;
    } else if(notes.length > 1000){
        notesError.innerHTML = "Notes must be 1000 characters or less!";
        return false;
    } else {
        notesError.innerHTML = "";
        return true;
    }
}

// Photo is optional: JPG, PNG or WEBP, maximum 2 MB
function checkHealthPhoto(){
    let input = document.getElementById('health_photo');
    let photoError = document.getElementById('healthPhotoError');

    if(input.files.length == 0){
        photoError.innerHTML = "";
        return true;
    }

    let file = input.files[0];
    let allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if(allowedTypes.indexOf(file.type) == -1){
        photoError.innerHTML = "Only JPG, PNG or WEBP images are allowed!";
        return false;
    } else if(file.size > 2 * 1024 * 1024){
        photoError.innerHTML = "The image is too large! Maximum size is 2 MB.";
        return false;
    } else {
        photoError.innerHTML = "";
        return true;
    }
}

function validateHealthForm(){
    let pondValid = checkHealthPond();
    let dateValid = checkHealthDate();
    let symptomValid = checkHealthSymptom();
    let notesValid = checkHealthNotes();
    let photoValid = checkHealthPhoto();

    if(pondValid && dateValid && symptomValid && notesValid && photoValid){
        return true;
    }
    return false;
}

function clearHealthErrors(){
    document.getElementById('healthPondError').innerHTML = "";
    document.getElementById('healthDateError').innerHTML = "";
    document.getElementById('healthSymptomError').innerHTML = "";
    document.getElementById('healthNotesError').innerHTML = "";
    document.getElementById('healthPhotoError').innerHTML = "";
}

// ---------- Treatment Form Validation ----------

// Date of the observation selected in the treatment form ("" when nothing is selected)
function getSelectedObservationDate(){
    let select = document.getElementById('treat_observation');
    let option = select.options[select.selectedIndex];
    let date = option.getAttribute('data-date');

    if(date == null){
        return "";
    }
    return date;
}

function checkTreatObservation(){
    return checkSelectField('treat_observation', 'treatObservationError', "Please select an observation!");
}

function checkTreatText(){
    let text = document.getElementById('treat_text').value.trim();
    let textError = document.getElementById('treatTextError');

    if(text == ""){
        textError.innerHTML = "Treatment / action is required!";
        return false;
    } else if(text.length > 255){
        textError.innerHTML = "Treatment must be 255 characters or less!";
        return false;
    } else {
        textError.innerHTML = "";
        return true;
    }
}

function checkTreatDate(){
    if(!checkDateField('treat_date', 'treatDateError', "Treatment date")){
        return false;
    }

    let observationDate = getSelectedObservationDate();
    let treatDate = document.getElementById('treat_date').value;

    if(observationDate != "" && treatDate < observationDate){
        document.getElementById('treatDateError').innerHTML = "Treatment date cannot be before the observation date (" + observationDate + ")!";
        return false;
    }
    return true;
}

// Follow-up date is optional, but it cannot be before the treatment date
function checkFollowupDate(){
    let followup = document.getElementById('treat_followup').value;
    let treatDate = document.getElementById('treat_date').value;
    let followupError = document.getElementById('treatFollowupError');

    if(followup != "" && treatDate != "" && followup < treatDate){
        followupError.innerHTML = "Follow-up date cannot be before the treatment date!";
        return false;
    } else {
        followupError.innerHTML = "";
        return true;
    }
}

function validateTreatmentForm(){
    let observationValid = checkTreatObservation();
    let textValid = checkTreatText();
    let dateValid = checkTreatDate();
    let followupValid = checkFollowupDate();

    if(observationValid && textValid && dateValid && followupValid){
        return true;
    }
    return false;
}

function clearTreatmentErrors(){
    document.getElementById('treatObservationError').innerHTML = "";
    document.getElementById('treatTextError').innerHTML = "";
    document.getElementById('treatDateError').innerHTML = "";
    document.getElementById('treatFollowupError').innerHTML = "";
}

// ---------- Harvest Form Validation ----------
function checkHarvestPond(){
    return checkSelectField('harvest_pond', 'harvestPondError', "Please select a pond!");
}

function checkHarvestSpecies(){
    return checkSelectField('harvest_species', 'harvestSpeciesError', "Please select a species!");
}

function checkHarvestDate(){
    return checkDateField('harvest_date', 'harvestDateError', "Harvest date");
}

function checkHarvestTotal(){
    let total = document.getElementById('harvest_total').value.trim();
    let totalError = document.getElementById('harvestTotalError');

    if(!isPositiveNumber(total)){
        totalError.innerHTML = "Total weight must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(total)){
        totalError.innerHTML = "Total weight can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(total) > 100000){
        totalError.innerHTML = "Total weight is too large!";
        return false;
    } else {
        totalError.innerHTML = "";
        return true;
    }
}

// Rejected / dead weight: 0 or more, and never more than the total weight
function checkHarvestRejected(){
    let rejected = document.getElementById('harvest_rejected').value.trim();
    let total = document.getElementById('harvest_total').value.trim();
    let rejectedError = document.getElementById('harvestRejectedError');

    if(rejected == ""){
        rejectedError.innerHTML = "Rejected / dead weight is required (enter 0 if none)!";
        return false;
    } else if(!isNonNegativeNumber(rejected)){
        rejectedError.innerHTML = "Rejected / dead weight must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(rejected)){
        rejectedError.innerHTML = "Rejected / dead weight can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(rejected) > 100000){
        rejectedError.innerHTML = "Rejected / dead weight is too large!";
        return false;
    } else if(isPositiveNumber(total) && hasMaxTwoDecimals(total) && toHundredths(rejected) > toHundredths(total)){
        rejectedError.innerHTML = "Rejected / dead weight cannot be more than the total weight!";
        return false;
    } else {
        rejectedError.innerHTML = "";
        return true;
    }
}

function checkHarvestPrice(){
    let price = document.getElementById('harvest_price').value.trim();
    let priceError = document.getElementById('harvestPriceError');

    if(price == ""){
        priceError.innerHTML = "Expected price per kg is required!";
        return false;
    } else if(!isNonNegativeNumber(price)){
        priceError.innerHTML = "Price per kg must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(price)){
        priceError.innerHTML = "Price per kg can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(price) > 10000){
        priceError.innerHTML = "Price per kg is too large!";
        return false;
    } else {
        priceError.innerHTML = "";
        return true;
    }
}

// Fish count is optional (whole number greater than 0)
function checkHarvestCount(){
    let count = document.getElementById('harvest_count').value.trim();
    let countError = document.getElementById('harvestCountError');

    if(count == ""){
        countError.innerHTML = "";
        return true;
    } else if(!isDigitsOnly(count) || parseInt(count) <= 0){
        countError.innerHTML = "Fish count must be a whole number greater than 0!";
        return false;
    } else if(parseInt(count) > 10000000){
        countError.innerHTML = "Fish count is too large!";
        return false;
    } else {
        countError.innerHTML = "";
        return true;
    }
}

// Is the typed fish count more than the estimated stock?
function isHarvestCountExceeded(){
    if(currentHarvestStock === null){
        return false;
    }

    let count = document.getElementById('harvest_count').value.trim();

    if(isDigitsOnly(count) && parseInt(count) > currentHarvestStock){
        return true;
    }
    return false;
}

// Show the estimated stock (green) or a warning (red)
function updateHarvestStockHint(){
    let hint = document.getElementById('harvestStockHint');
    let warning = document.getElementById('harvestStockWarning');

    hint.innerHTML = "";
    warning.innerHTML = "";

    if(harvestNoStocking){
        warning.innerHTML = "No stocking record found for this pond and species!";
        return;
    }

    if(currentHarvestStock === null){
        return;
    }

    let stockText = currentHarvestStock.toLocaleString('en-US');
    hint.innerHTML = "Estimated stock of this species in this pond: " + stockText + " fish";

    if(isHarvestCountExceeded()){
        warning.innerHTML = "The fish count is more than the estimated stock (" + stockText + " fish)!";
    }
}

// Saleable weight = total - rejected, estimated value = saleable x price (updates while typing)
function calculateHarvestValues(){
    let total = document.getElementById('harvest_total').value.trim();
    let rejected = document.getElementById('harvest_rejected').value.trim();
    let price = document.getElementById('harvest_price').value.trim();
    let saleable = 0;
    let value = 0;

    if(isPositiveNumber(total) && hasMaxTwoDecimals(total) && isNonNegativeNumber(rejected) && hasMaxTwoDecimals(rejected)){
        let saleable100 = toHundredths(total) - toHundredths(rejected);

        // A negative saleable weight is not allowed, so it stays 0
        if(saleable100 >= 0){
            saleable = saleable100 / 100;

            if(isNonNegativeNumber(price) && hasMaxTwoDecimals(price)){
                // hundredths x hundredths = ten-thousandths -> divide by 100 and round to get hundredths
                value = Math.floor((saleable100 * toHundredths(price) + 50) / 100) / 100;
            }
        }
    }

    document.getElementById('harvestSaleable').value = formatMoney(saleable) + " kg";
    document.getElementById('harvestValue').value = "Tk " + formatMoney(value);
}

function validateHarvestForm(){
    let pondValid = checkHarvestPond();
    let speciesValid = checkHarvestSpecies();
    let dateValid = checkHarvestDate();
    let totalValid = checkHarvestTotal();
    let rejectedValid = checkHarvestRejected();
    let priceValid = checkHarvestPrice();
    let countValid = checkHarvestCount();
    let stockValid = !harvestNoStocking && !isHarvestCountExceeded();

    if(pondValid && speciesValid && dateValid && totalValid && rejectedValid && priceValid && countValid && stockValid){
        return true;
    }
    return false;
}

function clearHarvestErrors(){
    document.getElementById('harvestPondError').innerHTML = "";
    document.getElementById('harvestSpeciesError').innerHTML = "";
    document.getElementById('harvestDateError').innerHTML = "";
    document.getElementById('harvestTotalError').innerHTML = "";
    document.getElementById('harvestRejectedError').innerHTML = "";
    document.getElementById('harvestPriceError').innerHTML = "";
    document.getElementById('harvestCountError').innerHTML = "";
    document.getElementById('harvestStockHint').innerHTML = "";
    document.getElementById('harvestStockWarning').innerHTML = "";
}

// ---------- Inventory Form Validation ----------

// Quantity field: number with at most 2 decimals, maximum 1,000,000
// allowZero = true for opening quantity and reorder level (0 is allowed)
function checkQuantityField(fieldId, errorId, label, allowZero){
    let value = document.getElementById(fieldId).value.trim();
    let error = document.getElementById(errorId);

    if(value == ""){
        error.innerHTML = label + " is required" + (allowZero ? " (enter 0 if none)!" : "!");
        return false;
    } else if(!isPlainNumber(value)){
        error.innerHTML = label + " must be a number" + (allowZero ? " (0 or more)!" : " greater than 0!");
        return false;
    } else if(!allowZero && parseFloat(value) <= 0){
        error.innerHTML = label + " must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(value)){
        error.innerHTML = label + " can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(value) > 1000000){
        error.innerHTML = label + " is too large (maximum 1,000,000)!";
        return false;
    } else {
        error.innerHTML = "";
        return true;
    }
}

// ----- Add Item form -----
function checkInvName(){
    let name = document.getElementById('inv_name').value.trim();
    let nameError = document.getElementById('invNameError');

    if(name == ""){
        nameError.innerHTML = "Item name is required!";
        return false;
    } else if(name.length > 150){
        nameError.innerHTML = "Item name must be 150 characters or less!";
        return false;
    } else {
        nameError.innerHTML = "";
        return true;
    }
}

function checkInvCategory(){
    return checkSelectField('inv_category', 'invCategoryError', "Please select a category!");
}

function checkInvUnit(){
    return checkSelectField('inv_unit', 'invUnitError', "Please select a unit!");
}

function checkInvOpening(){
    return checkQuantityField('inv_opening', 'invOpeningError', "Opening quantity", true);
}

function checkInvReorder(){
    return checkQuantityField('inv_reorder', 'invReorderError', "Reorder level", true);
}

function validateItemForm(){
    let nameValid = checkInvName();
    let categoryValid = checkInvCategory();
    let unitValid = checkInvUnit();
    let openingValid = checkInvOpening();
    let reorderValid = checkInvReorder();

    if(nameValid && categoryValid && unitValid && openingValid && reorderValid){
        return true;
    }
    return false;
}

function clearItemErrors(){
    document.getElementById('invNameError').innerHTML = "";
    document.getElementById('invCategoryError').innerHTML = "";
    document.getElementById('invUnitError').innerHTML = "";
    document.getElementById('invOpeningError').innerHTML = "";
    document.getElementById('invReorderError').innerHTML = "";
}

// ----- Add Purchase form -----
function checkPurItem(){
    return checkSelectField('pur_item', 'purItemError', "Please select an item!");
}

function checkPurDate(){
    return checkDateField('pur_date', 'purDateError', "Purchase date");
}

function checkPurQuantity(){
    return checkQuantityField('pur_quantity', 'purQuantityError', "Quantity", false);
}

function checkPurCost(){
    let cost = document.getElementById('pur_cost').value.trim();
    let costError = document.getElementById('purCostError');

    if(cost == ""){
        costError.innerHTML = "Unit cost is required (enter 0 if none)!";
        return false;
    } else if(!isNonNegativeNumber(cost)){
        costError.innerHTML = "Unit cost must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(cost)){
        costError.innerHTML = "Unit cost can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(cost) > 100000){
        costError.innerHTML = "Unit cost is too large!";
        return false;
    } else {
        costError.innerHTML = "";
        return true;
    }
}

// Show the unit and the current stock of the selected item
function updatePurchaseInfo(){
    let select = document.getElementById('pur_item');
    let option = select.options[select.selectedIndex];
    let hint = document.getElementById('purUnitHint');
    let unit = option.getAttribute('data-unit');
    let quantity = option.getAttribute('data-quantity');

    if(select.value == "" || unit == null || quantity == null){
        hint.innerHTML = "";
    } else {
        hint.innerHTML = "Unit: " + unit + " | Current stock: " + formatMoney(toHundredths(quantity) / 100) + " " + unit;
    }
}

// Total = quantity x unit cost, rounded to 2 decimals (updates while typing)
function calculatePurchaseTotal(){
    let quantity = document.getElementById('pur_quantity').value.trim();
    let cost = document.getElementById('pur_cost').value.trim();
    let total = 0;

    if(isPositiveNumber(quantity) && hasMaxTwoDecimals(quantity) && isNonNegativeNumber(cost) && hasMaxTwoDecimals(cost)){
        // hundredths x hundredths = ten-thousandths -> divide by 100 and round to get hundredths
        total = Math.floor((toHundredths(quantity) * toHundredths(cost) + 50) / 100) / 100;
    }

    document.getElementById('purTotal').value = "Tk " + formatMoney(total);
}

function validatePurchaseForm(){
    let itemValid = checkPurItem();
    let dateValid = checkPurDate();
    let quantityValid = checkPurQuantity();
    let costValid = checkPurCost();

    if(itemValid && dateValid && quantityValid && costValid){
        return true;
    }
    return false;
}

function clearPurchaseErrors(){
    document.getElementById('purItemError').innerHTML = "";
    document.getElementById('purDateError').innerHTML = "";
    document.getElementById('purQuantityError').innerHTML = "";
    document.getElementById('purCostError').innerHTML = "";
}

// ----- Use Stock form -----
function checkUseItem(){
    return checkSelectField('use_item', 'useItemError', "Please select an item!");
}

function checkUseDate(){
    return checkDateField('use_date', 'useDateError', "Usage date");
}

function checkUseQuantity(){
    return checkQuantityField('use_quantity', 'useQuantityError', "Quantity", false);
}

function checkUsePurpose(){
    let purpose = document.getElementById('use_purpose').value.trim();
    let purposeError = document.getElementById('usePurposeError');

    if(purpose == ""){
        purposeError.innerHTML = "Purpose is required!";
        return false;
    } else if(purpose.length > 255){
        purposeError.innerHTML = "Purpose must be 255 characters or less!";
        return false;
    } else {
        purposeError.innerHTML = "";
        return true;
    }
}

// Is the typed quantity more than the stock that is left?
function isUseStockExceeded(){
    if(currentUseStock === null){
        return false;
    }

    let quantity = document.getElementById('use_quantity').value.trim();

    if(isPositiveNumber(quantity) && hasMaxTwoDecimals(quantity) && toHundredths(quantity) > currentUseStock){
        return true;
    }
    return false;
}

// Show the available stock (green) or a warning when the quantity is too high (red)
function updateUseStockHint(){
    let hint = document.getElementById('useStockHint');
    let warning = document.getElementById('useStockWarning');

    hint.innerHTML = "";
    warning.innerHTML = "";

    if(currentUseStock === null){
        return;
    }

    let available = formatMoney(currentUseStock / 100) + " " + currentUseUnit;
    hint.innerHTML = "Available stock: " + available;

    if(isUseStockExceeded()){
        warning.innerHTML = "Not enough stock! Only " + available + " available.";
    }
}

// Read the stock and the unit of the selected item (from the dropdown option)
function updateUseStockInfo(){
    let select = document.getElementById('use_item');
    let option = select.options[select.selectedIndex];
    let quantity = option.getAttribute('data-quantity');
    let unit = option.getAttribute('data-unit');

    if(select.value == "" || quantity == null || unit == null){
        currentUseStock = null;
        currentUseUnit = "";
    } else {
        currentUseStock = toHundredths(quantity);
        currentUseUnit = unit;
    }

    updateUseStockHint();
}

function validateUseForm(){
    let itemValid = checkUseItem();
    let dateValid = checkUseDate();
    let quantityValid = checkUseQuantity();
    let purposeValid = checkUsePurpose();
    let stockValid = !isUseStockExceeded();

    if(itemValid && dateValid && quantityValid && purposeValid && stockValid){
        return true;
    }
    return false;
}

function clearUseErrors(){
    document.getElementById('useItemError').innerHTML = "";
    document.getElementById('useDateError').innerHTML = "";
    document.getElementById('useQuantityError').innerHTML = "";
    document.getElementById('usePurposeError').innerHTML = "";
}

// ---------- Customer Form Validation ----------
function checkCustName(){
    let name = document.getElementById('cust_name').value.trim();
    let nameError = document.getElementById('custNameError');

    if(name == ""){
        nameError.innerHTML = "Customer name is required!";
        return false;
    } else if(name.length > 150){
        nameError.innerHTML = "Customer name must be 150 characters or less!";
        return false;
    } else {
        nameError.innerHTML = "";
        return true;
    }
}

function checkCustPhone(){
    let phone = document.getElementById('cust_phone').value.trim();
    let phoneError = document.getElementById('custPhoneError');

    if(phone == ""){
        phoneError.innerHTML = "Phone is required!";
        return false;
    } else if(phone.length != 11 || !isDigitsOnly(phone) || phone.substr(0, 2) != "01"){
        phoneError.innerHTML = "Phone must be 11 digits and start with 01!";
        return false;
    } else {
        phoneError.innerHTML = "";
        return true;
    }
}

// Email is optional, but it must be valid when it is filled in
function checkCustEmail(){
    let email = document.getElementById('cust_email').value.trim();
    let emailError = document.getElementById('custEmailError');

    if(email == ""){
        emailError.innerHTML = "";
        return true;
    } else if(email.length > 150){
        emailError.innerHTML = "Email must be 150 characters or less!";
        return false;
    } else if(!isValidEmail(email)){
        emailError.innerHTML = "Invalid email format!";
        return false;
    } else {
        emailError.innerHTML = "";
        return true;
    }
}

function checkCustCategory(){
    return checkSelectField('cust_category', 'custCategoryError', "Please select a category!");
}

function checkCustAddress(){
    let address = document.getElementById('cust_address').value.trim();
    let addressError = document.getElementById('custAddressError');

    if(address.length > 255){
        addressError.innerHTML = "Address must be 255 characters or less!";
        return false;
    } else {
        addressError.innerHTML = "";
        return true;
    }
}

function validateCustomerForm(){
    let nameValid = checkCustName();
    let phoneValid = checkCustPhone();
    let emailValid = checkCustEmail();
    let categoryValid = checkCustCategory();
    let addressValid = checkCustAddress();

    if(nameValid && phoneValid && emailValid && categoryValid && addressValid){
        return true;
    }
    return false;
}

function clearCustomerErrors(){
    document.getElementById('custNameError').innerHTML = "";
    document.getElementById('custPhoneError').innerHTML = "";
    document.getElementById('custEmailError').innerHTML = "";
    document.getElementById('custCategoryError').innerHTML = "";
    document.getElementById('custAddressError').innerHTML = "";
}

// ---------- Sale Form Validation ----------

// Total of the sale in hundredths (null when weight or price is not valid yet)
function getSaleTotal100(){
    let weight = document.getElementById('sale_weight').value.trim();
    let price = document.getElementById('sale_price').value.trim();

    if(isPositiveNumber(weight) && hasMaxTwoDecimals(weight) && isNonNegativeNumber(price) && hasMaxTwoDecimals(price)){
        // hundredths x hundredths = ten-thousandths -> divide by 100 and round to get hundredths
        return Math.floor((toHundredths(weight) * toHundredths(price) + 50) / 100);
    }
    return null;
}

function checkSaleCustomer(){
    return checkSelectField('sale_customer', 'saleCustomerError', "Please select a customer!");
}

function checkSaleSpecies(){
    return checkSelectField('sale_species', 'saleSpeciesError', "Please select a species!");
}

function checkSaleDate(){
    return checkDateField('sale_date', 'saleDateError', "Sale date");
}

function checkSaleWeight(){
    let weight = document.getElementById('sale_weight').value.trim();
    let weightError = document.getElementById('saleWeightError');

    if(!isPositiveNumber(weight)){
        weightError.innerHTML = "Weight must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(weight)){
        weightError.innerHTML = "Weight can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(weight) > 100000){
        weightError.innerHTML = "Weight is too large!";
        return false;
    } else {
        weightError.innerHTML = "";
        return true;
    }
}

function checkSalePrice(){
    let price = document.getElementById('sale_price').value.trim();
    let priceError = document.getElementById('salePriceError');

    if(price == ""){
        priceError.innerHTML = "Price per kg is required!";
        return false;
    } else if(!isNonNegativeNumber(price)){
        priceError.innerHTML = "Price per kg must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(price)){
        priceError.innerHTML = "Price per kg can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(price) > 10000){
        priceError.innerHTML = "Price per kg is too large!";
        return false;
    } else {
        priceError.innerHTML = "";
        return true;
    }
}

// Paid amount is only checked for a partial payment: more than 0 and less than the total
function checkSalePaid(){
    let state = document.getElementById('sale_state').value;
    let paid = document.getElementById('sale_paid').value.trim();
    let paidError = document.getElementById('salePaidError');

    if(state != 'partial'){
        paidError.innerHTML = "";
        return true;
    }

    if(paid == ""){
        paidError.innerHTML = "Paid amount is required for a partial payment!";
        return false;
    } else if(!isPositiveNumber(paid)){
        paidError.innerHTML = "Paid amount must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(paid)){
        paidError.innerHTML = "Paid amount can have at most 2 decimal places!";
        return false;
    }

    // Compare with the total (only when weight and price are valid)
    let total100 = getSaleTotal100();

    if(total100 !== null){
        if(total100 <= 0){
            paidError.innerHTML = "A partial payment needs a total greater than Tk 0.00!";
            return false;
        } else if(toHundredths(paid) >= total100){
            paidError.innerHTML = "A partial payment must be less than the total (Tk " + formatMoney(total100 / 100) + "). Choose Paid in full instead.";
            return false;
        }
    }

    paidError.innerHTML = "";
    return true;
}

// Total = weight x price, paid depends on the payment status, due = total - paid (updates while typing)
function calculateSaleAmounts(){
    let state = document.getElementById('sale_state').value;
    let paidField = document.getElementById('sale_paid');
    let total100 = getSaleTotal100();
    let totalValue = (total100 === null) ? 0 : total100;
    let paid100 = 0;

    if(state == 'paid'){
        paid100 = totalValue;
        paidField.value = (paid100 / 100).toFixed(2);
    } else if(state == 'due'){
        paid100 = 0;
        paidField.value = "0.00";
    } else {
        // Partial payment: the user types the paid amount
        let paid = paidField.value.trim();
        if(isPositiveNumber(paid) && hasMaxTwoDecimals(paid)){
            paid100 = toHundredths(paid);
        }
    }

    let due100 = 0;
    if(paid100 <= totalValue){
        due100 = totalValue - paid100;
    }

    document.getElementById('saleTotal').value = "Tk " + formatMoney(totalValue / 100);
    document.getElementById('saleDue').value = "Tk " + formatMoney(due100 / 100);
}

// The payment status changed: lock the paid amount or let the user type it
function onSaleStateChange(){
    let state = document.getElementById('sale_state').value;
    let paidField = document.getElementById('sale_paid');

    document.getElementById('salePaidError').innerHTML = "";
    document.getElementById('saleStateError').innerHTML = "";

    if(state == 'partial'){
        paidField.readOnly = false;
        paidField.value = "";
    } else {
        paidField.readOnly = true;
    }

    calculateSaleAmounts();
}

function validateSaleForm(){
    let customerValid = checkSaleCustomer();
    let speciesValid = checkSaleSpecies();
    let dateValid = checkSaleDate();
    let weightValid = checkSaleWeight();
    let priceValid = checkSalePrice();
    let paidValid = checkSalePaid();

    if(customerValid && speciesValid && dateValid && weightValid && priceValid && paidValid){
        return true;
    }
    return false;
}

function clearSaleErrors(){
    document.getElementById('saleCustomerError').innerHTML = "";
    document.getElementById('saleSpeciesError').innerHTML = "";
    document.getElementById('saleDateError').innerHTML = "";
    document.getElementById('saleWeightError').innerHTML = "";
    document.getElementById('salePriceError').innerHTML = "";
    document.getElementById('saleStateError').innerHTML = "";
    document.getElementById('salePaidError').innerHTML = "";
}

// ---------- Expense Form Validation ----------
function checkExpDate(){
    return checkDateField('exp_date', 'expDateError', "Expense date");
}

function checkExpCategory(){
    return checkSelectField('exp_category', 'expCategoryError', "Please select a category!");
}

// Amount: more than 0, at most 2 decimals, maximum 100,000,000
function checkExpAmount(){
    let amount = document.getElementById('exp_amount').value.trim();
    let amountError = document.getElementById('expAmountError');

    if(!isPositiveNumber(amount)){
        amountError.innerHTML = "Amount must be a number greater than 0!";
        return false;
    } else if(!hasMaxTwoDecimals(amount)){
        amountError.innerHTML = "Amount can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(amount) > 100000000){
        amountError.innerHTML = "Amount is too large (maximum 100,000,000)!";
        return false;
    } else {
        amountError.innerHTML = "";
        return true;
    }
}

function checkExpDescription(){
    let description = document.getElementById('exp_description').value.trim();
    let descriptionError = document.getElementById('expDescError');

    if(description == ""){
        descriptionError.innerHTML = "Description is required!";
        return false;
    } else if(description.length > 255){
        descriptionError.innerHTML = "Description must be 255 characters or less!";
        return false;
    } else {
        descriptionError.innerHTML = "";
        return true;
    }
}

// The pond is optional, so it has no check
function validateExpenseForm(){
    let dateValid = checkExpDate();
    let categoryValid = checkExpCategory();
    let amountValid = checkExpAmount();
    let descriptionValid = checkExpDescription();

    if(dateValid && categoryValid && amountValid && descriptionValid){
        return true;
    }
    return false;
}

function clearExpenseErrors(){
    document.getElementById('expDateError').innerHTML = "";
    document.getElementById('expCategoryError').innerHTML = "";
    document.getElementById('expPondError').innerHTML = "";
    document.getElementById('expAmountError').innerHTML = "";
    document.getElementById('expDescError').innerHTML = "";
}

// ---------- Employee Form Validation ----------
function checkEmpName(){
    let name = document.getElementById('emp_name').value.trim();
    let nameError = document.getElementById('empNameError');

    if(name == ""){
        nameError.innerHTML = "Employee name is required!";
        return false;
    } else if(name.length > 150){
        nameError.innerHTML = "Employee name must be 150 characters or less!";
        return false;
    } else {
        nameError.innerHTML = "";
        return true;
    }
}

function checkEmpPhone(){
    let phone = document.getElementById('emp_phone').value.trim();
    let phoneError = document.getElementById('empPhoneError');

    if(phone == ""){
        phoneError.innerHTML = "Phone is required!";
        return false;
    } else if(phone.length != 11 || !isDigitsOnly(phone) || phone.substr(0, 2) != "01"){
        phoneError.innerHTML = "Phone must be 11 digits and start with 01!";
        return false;
    } else {
        phoneError.innerHTML = "";
        return true;
    }
}

function checkEmpRole(){
    return checkSelectField('emp_role', 'empRoleError', "Please select a job role!");
}

function checkEmpJoined(){
    return checkDateField('emp_joined', 'empJoinedError', "Joining date");
}

// Salary: 0 or more, at most 2 decimals, maximum 10,000,000
function checkEmpSalary(){
    let salary = document.getElementById('emp_salary').value.trim();
    let salaryError = document.getElementById('empSalaryError');

    if(salary == ""){
        salaryError.innerHTML = "Salary is required (enter 0 if none)!";
        return false;
    } else if(!isNonNegativeNumber(salary)){
        salaryError.innerHTML = "Salary must be a number (0 or more)!";
        return false;
    } else if(!hasMaxTwoDecimals(salary)){
        salaryError.innerHTML = "Salary can have at most 2 decimal places!";
        return false;
    } else if(parseFloat(salary) > 10000000){
        salaryError.innerHTML = "Salary is too large (maximum 10,000,000)!";
        return false;
    } else {
        salaryError.innerHTML = "";
        return true;
    }
}

function validateEmployeeForm(){
    let nameValid = checkEmpName();
    let phoneValid = checkEmpPhone();
    let roleValid = checkEmpRole();
    let joinedValid = checkEmpJoined();
    let salaryValid = checkEmpSalary();

    if(nameValid && phoneValid && roleValid && joinedValid && salaryValid){
        return true;
    }
    return false;
}

function clearEmployeeErrors(){
    document.getElementById('empNameError').innerHTML = "";
    document.getElementById('empPhoneError').innerHTML = "";
    document.getElementById('empRoleError').innerHTML = "";
    document.getElementById('empJoinedError').innerHTML = "";
    document.getElementById('empSalaryError').innerHTML = "";
}

// ---------- Duty Form Validation ----------

// Joining date of the employee selected in the duty form ("" when nothing is selected)
function getSelectedDutyJoinDate(){
    let select = document.getElementById('duty_employee');
    let option = select.options[select.selectedIndex];
    let joined = option.getAttribute('data-joined');

    if(joined == null){
        return "";
    }
    return joined;
}

function checkDutyEmployee(){
    return checkSelectField('duty_employee', 'dutyEmployeeError', "Please select an employee!");
}

// Duty date: required, not more than 30 days ahead (the max attribute), not before the joining date
function checkDutyDate(){
    let field = document.getElementById('duty_date');
    let error = document.getElementById('dutyDateError');

    if(field.value == ""){
        error.innerHTML = "Duty date is required!";
        return false;
    } else if(field.max != "" && field.value > field.max){
        error.innerHTML = "Duty date cannot be more than 30 days ahead!";
        return false;
    }

    let joined = getSelectedDutyJoinDate();

    if(joined != "" && field.value < joined){
        error.innerHTML = "Duty date cannot be before the employee joined (" + joined + ")!";
        return false;
    }

    error.innerHTML = "";
    return true;
}

function checkDutyText(){
    let text = document.getElementById('duty_text').value.trim();
    let textError = document.getElementById('dutyTextError');

    if(text == ""){
        textError.innerHTML = "Duty description is required!";
        return false;
    } else if(text.length > 255){
        textError.innerHTML = "Duty description must be 255 characters or less!";
        return false;
    } else {
        textError.innerHTML = "";
        return true;
    }
}

// The pond is optional, so it has no check
function validateDutyForm(){
    let employeeValid = checkDutyEmployee();
    let dateValid = checkDutyDate();
    let textValid = checkDutyText();

    if(employeeValid && dateValid && textValid){
        return true;
    }
    return false;
}

function clearDutyErrors(){
    document.getElementById('dutyEmployeeError').innerHTML = "";
    document.getElementById('dutyDateError').innerHTML = "";
    document.getElementById('dutyPondError').innerHTML = "";
    document.getElementById('dutyTextError').innerHTML = "";
}

// ---------- Report Filters Validation ----------

// End date must not be before the start date (empty dates mean "all time")
function checkReportPeriod(){
    let from = document.getElementById('reportFrom').value;
    let to = document.getElementById('reportTo').value;
    let periodError = document.getElementById('reportPeriodError');

    if(from != "" && to != "" && to < from){
        periodError.innerHTML = "End date must not be before the start date!";
        return false;
    } else {
        periodError.innerHTML = "";
        return true;
    }
}