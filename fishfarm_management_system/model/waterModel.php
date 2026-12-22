<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/../config.php');

function fetchWaterRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// " AND column = id" when a pond is selected, empty text for all ponds
function pondFilterSql($column, $pond_id){
    $pond_id = (int)$pond_id;

    if($pond_id > 0){
        return " AND {$column} = {$pond_id}";
    }
    return "";
}

// Symptom categories for the health observation form
function getSymptomOptions(){
    return ['Fin rot', 'White spots', 'Gasping at surface', 'Loss of appetite', 'Skin ulcers', 'Abnormal swimming', 'Bloated belly', 'Fish deaths', 'Other'];
}

// Warning messages for one reading (empty array = normal)
// The limits are demonstration values from config.php
function getWaterWarnings($ph, $temperature, $oxygen){
    $warnings = [];
    $ph = (float)$ph;
    $temperature = (float)$temperature;
    $oxygen = (float)$oxygen;

    if($ph < WATER_PH_MIN){
        array_push($warnings, 'pH ' . number_format($ph, 2) . ' is below the demo minimum of ' . WATER_PH_MIN);
    } elseif($ph > WATER_PH_MAX){
        array_push($warnings, 'pH ' . number_format($ph, 2) . ' is above the demo maximum of ' . WATER_PH_MAX);
    }

    if($temperature < WATER_TEMP_MIN){
        array_push($warnings, 'Temperature ' . number_format($temperature, 2) . ' C is below the demo minimum of ' . WATER_TEMP_MIN . ' C');
    } elseif($temperature > WATER_TEMP_MAX){
        array_push($warnings, 'Temperature ' . number_format($temperature, 2) . ' C is above the demo maximum of ' . WATER_TEMP_MAX . ' C');
    }

    if($oxygen < WATER_OXYGEN_MIN){
        array_push($warnings, 'Dissolved oxygen ' . number_format($oxygen, 2) . ' mg/L is below the demo minimum of ' . WATER_OXYGEN_MIN . ' mg/L');
    }

    return $warnings;
}

// ---------- Water tests ----------

function searchWaterTests($pond_id, $limit){
    $con = getConnection();
    $limit = (int)$limit;

    $sql = "SELECT w.test_date, p.pond_name, w.ph, w.temperature, w.dissolved_oxygen, w.next_test_date, u.full_name
            FROM water_tests w
            JOIN ponds p ON w.pond_id = p.id
            LEFT JOIN users u ON w.created_by = u.id
            WHERE 1 = 1" . pondFilterSql('w.pond_id', $pond_id) . "
            ORDER BY w.test_date DESC, w.id DESC
            LIMIT {$limit}";

    return fetchWaterRows($con, $sql);
}

// Number of tests and number of tests that have a warning
function getWaterStats($pond_id){
    $con = getConnection();

    $sql = "SELECT COUNT(*) AS total_tests,
            IFNULL(SUM(ph < " . WATER_PH_MIN . " OR ph > " . WATER_PH_MAX .
            " OR temperature < " . WATER_TEMP_MIN . " OR temperature > " . WATER_TEMP_MAX .
            " OR dissolved_oxygen < " . WATER_OXYGEN_MIN . "), 0) AS flagged_tests
            FROM water_tests
            WHERE 1 = 1" . pondFilterSql('pond_id', $pond_id);
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_assoc($result);
        if($row){
            return $row;
        }
    }
    return ['total_tests' => 0, 'flagged_tests' => 0];
}

// Reminder for every active pond: its latest test and the next test date
// state = none (never tested) / unscheduled / overdue / today / scheduled
function getTestReminders($pond_id){
    $con = getConnection();

    $sql = "SELECT p.id AS pond_id, p.pond_name, w.test_date AS last_test_date, w.next_test_date,
            DATEDIFF(w.next_test_date, CURDATE()) AS days_left
            FROM ponds p
            LEFT JOIN water_tests w ON w.id = (SELECT w2.id FROM water_tests w2
                WHERE w2.pond_id = p.id ORDER BY w2.test_date DESC, w2.id DESC LIMIT 1)
            WHERE p.status = 'active'" . pondFilterSql('p.id', $pond_id) . "
            ORDER BY w.next_test_date IS NULL, w.next_test_date, p.pond_name";

    $rows = fetchWaterRows($con, $sql);

    for($i = 0; $i < count($rows); $i++){
        if($rows[$i]['last_test_date'] === null){
            $rows[$i]['state'] = 'none';
        } elseif($rows[$i]['next_test_date'] === null){
            $rows[$i]['state'] = 'unscheduled';
        } elseif((int)$rows[$i]['days_left'] < 0){
            $rows[$i]['state'] = 'overdue';
        } elseif((int)$rows[$i]['days_left'] == 0){
            $rows[$i]['state'] = 'today';
        } else {
            $rows[$i]['state'] = 'scheduled';
        }
    }

    return $rows;
}

function addWaterTest($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $test_date = mysqli_real_escape_string($con, $data['test_date']);
    $ph = number_format((float)$data['ph'], 2, '.', '');
    $temperature = number_format((float)$data['temperature'], 2, '.', '');
    $oxygen = number_format((float)$data['dissolved_oxygen'], 2, '.', '');
    $created_by = (int)$data['created_by'];

    if($data['next_test_date'] == ""){
        $next_test_date = "NULL";
    } else {
        $next_test_date = "'" . mysqli_real_escape_string($con, $data['next_test_date']) . "'";
    }

    $sql = "INSERT INTO water_tests (pond_id, test_date, ph, temperature, dissolved_oxygen, next_test_date, created_by)
            VALUES ({$pond_id}, '{$test_date}', {$ph}, {$temperature}, {$oxygen}, {$next_test_date}, {$created_by})";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}

// ---------- Health observations ----------

function searchHealthRecords($pond_id, $limit){
    $con = getConnection();
    $limit = (int)$limit;

    $sql = "SELECT h.id, h.record_date, p.pond_name, h.symptom, h.description, h.photo, u.full_name,
            (SELECT COUNT(*) FROM treatments t WHERE t.health_record_id = h.id) AS treatment_count
            FROM health_records h
            JOIN ponds p ON h.pond_id = p.id
            LEFT JOIN users u ON h.created_by = u.id
            WHERE 1 = 1" . pondFilterSql('h.pond_id', $pond_id) . "
            ORDER BY h.record_date DESC, h.id DESC
            LIMIT {$limit}";

    return fetchWaterRows($con, $sql);
}

// Observations for the Add Treatment dropdown (latest 200, all ponds)
function getObservationOptions(){
    $con = getConnection();

    $sql = "SELECT h.id, h.record_date, p.pond_name, h.symptom
            FROM health_records h
            JOIN ponds p ON h.pond_id = p.id
            ORDER BY h.record_date DESC, h.id DESC
            LIMIT 200";

    return fetchWaterRows($con, $sql);
}

function getHealthRecordById($record_id){
    $con = getConnection();
    $record_id = (int)$record_id;

    $sql = "SELECT id, pond_id, record_date FROM health_records WHERE id = {$record_id}";
    $result = mysqli_query($con, $sql);

    if($result && mysqli_num_rows($result) == 1){
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Returns the new record id, or false
function addHealthRecord($data){
    $con = getConnection();

    $pond_id = (int)$data['pond_id'];
    $record_date = mysqli_real_escape_string($con, $data['record_date']);
    $symptom = mysqli_real_escape_string($con, $data['symptom']);
    $description = mysqli_real_escape_string($con, $data['description']);
    $created_by = (int)$data['created_by'];

    if($data['photo'] == ""){
        $photo = "NULL";
    } else {
        $photo = "'" . mysqli_real_escape_string($con, $data['photo']) . "'";
    }

    $sql = "INSERT INTO health_records (pond_id, record_date, symptom, description, photo, created_by)
            VALUES ({$pond_id}, '{$record_date}', '{$symptom}', '{$description}', {$photo}, {$created_by})";

    if(mysqli_query($con, $sql)){
        return mysqli_insert_id($con);
    }
    return false;
}

// ---------- Treatments ----------

function searchTreatments($pond_id, $limit){
    $con = getConnection();
    $limit = (int)$limit;

    $sql = "SELECT t.treatment_date, p.pond_name, h.symptom, h.record_date, t.treatment, t.followup_date, u.full_name
            FROM treatments t
            JOIN health_records h ON t.health_record_id = h.id
            JOIN ponds p ON h.pond_id = p.id
            LEFT JOIN users u ON t.created_by = u.id
            WHERE 1 = 1" . pondFilterSql('h.pond_id', $pond_id) . "
            ORDER BY t.treatment_date DESC, t.id DESC
            LIMIT {$limit}";

    return fetchWaterRows($con, $sql);
}

function addTreatment($data){
    $con = getConnection();

    $health_record_id = (int)$data['health_record_id'];
    $treatment = mysqli_real_escape_string($con, $data['treatment']);
    $treatment_date = mysqli_real_escape_string($con, $data['treatment_date']);
    $created_by = (int)$data['created_by'];

    if($data['followup_date'] == ""){
        $followup_date = "NULL";
    } else {
        $followup_date = "'" . mysqli_real_escape_string($con, $data['followup_date']) . "'";
    }

    $sql = "INSERT INTO treatments (health_record_id, treatment, treatment_date, followup_date, created_by)
            VALUES ({$health_record_id}, '{$treatment}', '{$treatment_date}', {$followup_date}, {$created_by})";

    if(mysqli_query($con, $sql)){
        return true;
    }
    return false;
}
?>