<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/waterModel.php');

// Ajax controller: returns <option> tags for the Add Treatment form
if(!canManage('health')){
    echo "<option value=''>Unauthorized</option>";
    exit();
}

$options = getObservationOptions();

echo "<option value=''>Select Observation</option>";

foreach($options as $option){
    $label = $option['record_date'] . " - " . $option['pond_name'] . " - " . $option['symptom'];

    echo "<option value='" . (int)$option['id'] . "' data-date='" . e($option['record_date']) . "'>" . e($label) . "</option>";
}
?>