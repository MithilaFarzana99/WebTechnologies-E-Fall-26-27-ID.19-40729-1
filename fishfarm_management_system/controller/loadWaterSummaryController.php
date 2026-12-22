<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/pondModel.php');
require_once('../model/waterModel.php');

// Ajax controller: returns banners + cards + reminder list for the selected pond
if(!canAccess('water')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$pond_id = isset($decoded['pond_id']) ? (int)$decoded['pond_id'] : 0;

$pondName = "All Ponds";
if($pond_id > 0){
    $pond = getPondById($pond_id);
    if(!$pond){
        echo "<div class='alert alert-error'>Pond not found!</div>";
        exit();
    }
    $pondName = $pond['pond_name'];
}

$stats = getWaterStats($pond_id);
$reminders = getTestReminders($pond_id);

$overdue = [];
$dueToday = [];
$upcoming = [];

foreach($reminders as $reminder){
    if($reminder['state'] == 'overdue'){
        array_push($overdue, $reminder);
    } elseif($reminder['state'] == 'today'){
        array_push($dueToday, $reminder);
    } elseif($reminder['state'] == 'scheduled'){
        array_push($upcoming, $reminder);
    }
}

echo "<h3>Overview - " . e($pondName) . "</h3>";

// Banner 1: overdue tests
if(count($overdue) > 0){
    $names = [];
    foreach($overdue as $reminder){
        array_push($names, e($reminder['pond_name']) . " (was due " . e($reminder['next_test_date']) . ")");
    }
    echo "<div class='alert alert-error'><strong>Water test overdue:</strong> " . implode(", ", $names) . "</div>";
}

// Banner 2: Next Water Test (the nearest date that is today or later)
$nextList = array_merge($dueToday, $upcoming);

if(count($nextList) > 0){
    $next = $nextList[0];
    $daysLeft = (int)$next['days_left'];

    if($daysLeft == 0){
        $when = "today";
    } elseif($daysLeft == 1){
        $when = "tomorrow";
    } else {
        $when = "in " . $daysLeft . " days";
    }

    echo "<div class='alert alert-info'><strong>Next Water Test:</strong> " . e($next['pond_name']) . " on " . e($next['next_test_date']) . " (" . $when . ")</div>";
} else {
    echo "<div class='alert alert-info'><strong>Next Water Test:</strong> no upcoming water test is scheduled.</div>";
}

// Cards
echo "<div class='dashboard-cards'>";

echo "<div class='card'>";
echo "<h3>Tests Recorded</h3>";
echo "<div class='card-number'>" . (int)$stats['total_tests'] . "</div>";
echo "<p>" . e($pondName) . "</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Flagged Readings</h3>";
echo "<div class='card-number'>" . (int)$stats['flagged_tests'] . "</div>";
echo "<p>outside the demo ranges</p>";
echo "</div>";

echo "<div class='card'>";
echo "<h3>Overdue Water Tests</h3>";
echo "<div class='card-number'>" . count($overdue) . "</div>";
echo "<p>active ponds</p>";
echo "</div>";

echo "</div>";

// Reminder list
echo "<h3>Water Test Reminders</h3>";

if(count($reminders) == 0){
    echo "<div class='alert alert-info'>No reminders for the selected pond (reminders cover active ponds only).</div>";
    exit();
}

echo "<table>";
echo "<tr><th>Pond</th><th>Last Test</th><th>Next Test</th><th>Status</th></tr>";

foreach($reminders as $reminder){
    $lastTest = $reminder['last_test_date'] ? e($reminder['last_test_date']) : "-";
    $nextTest = $reminder['next_test_date'] ? e($reminder['next_test_date']) : "-";

    if($reminder['state'] == 'overdue'){
        $statusText = "<span class='status condition-poor'>Overdue</span>";
    } elseif($reminder['state'] == 'today'){
        $statusText = "<span class='status condition-average'>Due today</span>";
    } elseif($reminder['state'] == 'scheduled'){
        $statusText = "<span class='status condition-good'>Scheduled</span>";
    } elseif($reminder['state'] == 'unscheduled'){
        $statusText = "<span class='status status-pending'>No next test date set</span>";
    } else {
        $statusText = "<span class='status status-pending'>No test recorded yet</span>";
    }

    echo "<tr>";
    echo "<td>" . e($reminder['pond_name']) . "</td>";
    echo "<td>" . $lastTest . "</td>";
    echo "<td>" . $nextTest . "</td>";
    echo "<td>" . $statusText . "</td>";
    echo "</tr>";
}

echo "</table>";
?>