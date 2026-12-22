<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/reportModel.php');

// Ajax controller: returns the pond-wise production chips, bar chart and tables
if(!canAccess('reports')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$filters = readReportFilters($decoded);
if($filters['error'] != ""){
    echo "<div class='alert alert-error'>" . e($filters['error']) . "</div>";
    exit();
}

$pond_id = $filters['pond_id'];
$from = $filters['from'];
$to = $filters['to'];

$rows = getProductionByPond($pond_id, $from, $to);

$title = "Pond-wise Production";
if($pond_id > 0 && count($rows) > 0){
    $title .= " - " . $rows[0]['pond_name'];
}

echo "<h3>" . e($title) . " - " . e(getReportPeriodText($from, $to)) . "</h3>";

if(count($rows) == 0){
    echo "<div class='alert alert-info'>No harvest records found for the selected filters.</div>";
    exit();
}

// Totals of all ponds (weights and values in whole hundredths) and the biggest pond (for the bar chart)
$harvests = 0;
$total100 = 0;
$rejected100 = 0;
$saleable100 = 0;
$value100 = 0;
$maxKg = 0;

foreach($rows as $row){
    $harvests += (int)$row['harvest_count'];
    $total100 += toHundredths((string)$row['total_kg']);
    $rejected100 += toHundredths((string)$row['rejected_kg']);
    $saleable100 += toHundredths((string)$row['saleable_kg']);
    $value100 += toHundredths((string)$row['estimated_value']);

    if((float)$row['total_kg'] > $maxKg){
        $maxKg = (float)$row['total_kg'];
    }
}

echo "<div class='chips'>";
echo "<span class='chip'>Harvests: <strong>" . $harvests . "</strong></span>";
echo "<span class='chip'>Total weight: <strong>" . number_format($total100 / 100, 2) . " kg</strong></span>";
echo "<span class='chip'>Rejected / dead: <strong>" . number_format($rejected100 / 100, 2) . " kg</strong></span>";
echo "<span class='chip'>Saleable: <strong>" . number_format($saleable100 / 100, 2) . " kg</strong></span>";
echo "<span class='chip'>Estimated value: <strong>Tk " . number_format($value100 / 100, 2) . "</strong> (estimate)</span>";
echo "</div>";

echo "<div class='alert alert-info'>Estimated value = saleable weight x expected price per kg when the harvest was recorded. It is an <strong>estimate</strong> and is not sales income.</div>";

// Bar chart: total harvest weight of each pond (saleable part + rejected / dead part)
echo "<h3>Harvest Weight by Pond</h3>";
echo "<div class='bar-chart'>";

foreach($rows as $row){
    $total = (float)$row['total_kg'];
    $saleable = (float)$row['saleable_kg'];
    $rejected = (float)$row['rejected_kg'];

    $saleableWidth = ($maxKg > 0) ? $saleable * 100 / $maxKg : 0;
    $rejectedWidth = ($maxKg > 0) ? $rejected * 100 / $maxKg : 0;

    $pondText = e($row['pond_name']);
    if($row['status'] == 'inactive'){
        $pondText .= " (inactive)";
    }

    echo "<div class='bar-row'>";
    echo "<span class='bar-label'>" . $pondText . "</span>";
    echo "<div class='bar-track'>";
    echo "<div class='bar-saleable' style='width:" . number_format($saleableWidth, 2, '.', '') . "%;' title='Saleable: " . number_format($saleable, 2) . " kg'></div>";
    echo "<div class='bar-rejected' style='width:" . number_format($rejectedWidth, 2, '.', '') . "%;' title='Rejected / dead: " . number_format($rejected, 2) . " kg'></div>";
    echo "</div>";
    echo "<span class='bar-value'>" . number_format($total, 2) . " kg</span>";
    echo "</div>";
}

echo "<div class='legend'>";
echo "<span class='legend-box legend-saleable'></span>Saleable weight";
echo "<span class='legend-box legend-rejected'></span>Rejected / dead weight";
echo "</div>";
echo "</div>";

// Table: one row per pond (the Species button drills down into one pond)
echo "<h3>Production by Pond</h3>";
echo "<table data-title='Production by Pond'>";
echo "<tr>";
echo "<th>Pond</th><th>Harvests</th><th>Total (kg)</th><th>Rejected / Dead (kg)</th><th>Saleable (kg)</th><th>Estimated Value (Tk)</th>";
if($pond_id == 0){
    echo "<th class='no-csv no-print'>Species</th>";
}
echo "</tr>";

foreach($rows as $row){
    $pondText = e($row['pond_name']);
    if($row['status'] == 'inactive'){
        $pondText .= " (inactive)";
    }

    echo "<tr>";
    echo "<td>" . $pondText . "</td>";
    echo "<td>" . (int)$row['harvest_count'] . "</td>";
    echo reportNumberCell($row['total_kg']);
    echo reportNumberCell($row['rejected_kg']);
    echo reportNumberCell($row['saleable_kg']);
    echo reportNumberCell($row['estimated_value']);
    if($pond_id == 0){
        echo "<td class='no-csv no-print'><button class='btn btn-secondary btn-small' onclick='drillDownPond(" . (int)$row['id'] . ")'>Species</button></td>";
    }
    echo "</tr>";
}

echo "<tr class='total-row'>";
echo "<td>Total</td>";
echo "<td>" . $harvests . "</td>";
echo reportNumberCell($total100 / 100);
echo reportNumberCell($rejected100 / 100);
echo reportNumberCell($saleable100 / 100);
echo reportNumberCell($value100 / 100);
if($pond_id == 0){
    echo "<td class='no-csv no-print'></td>";
}
echo "</tr>";
echo "</table>";

// Drill-down: one pond selected -> species table of that pond
if($pond_id > 0){
    $pondName = $rows[0]['pond_name'];
    $species = getHarvestSummaryBySpecies($pond_id, 0, $from, $to);

    echo "<h3>By Species - " . e($pondName) . "</h3>";
    echo "<table data-title='Production by Species - " . e($pondName) . "'>";
    echo "<tr>";
    echo "<th>Species</th><th>Harvests</th><th>Total (kg)</th><th>Rejected / Dead (kg)</th><th>Saleable (kg)</th><th>Estimated Value (Tk)</th>";
    echo "</tr>";

    foreach($species as $row){
        echo "<tr>";
        echo "<td>" . e($row['species_name']) . "</td>";
        echo "<td>" . (int)$row['harvest_count'] . "</td>";
        echo reportNumberCell($row['total_kg']);
        echo reportNumberCell($row['rejected_kg']);
        echo reportNumberCell($row['saleable_kg']);
        echo reportNumberCell($row['estimated_value']);
        echo "</tr>";
    }

    echo "<tr class='total-row'>";
    echo "<td>Total</td>";
    echo "<td>" . $harvests . "</td>";
    echo reportNumberCell($total100 / 100);
    echo reportNumberCell($rejected100 / 100);
    echo reportNumberCell($saleable100 / 100);
    echo reportNumberCell($value100 / 100);
    echo "</tr>";
    echo "</table>";
}
?>