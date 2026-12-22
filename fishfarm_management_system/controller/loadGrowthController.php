<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/reportModel.php');

// Ajax controller: returns the DEMO growth chart and table of one species
if(!canAccess('reports')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$species_id = isset($decoded['species_id']) ? (int)$decoded['species_id'] : 0;

if($species_id <= 0 || !speciesExists($species_id)){
    echo "<div class='alert alert-error'>Please select a species!</div>";
    exit();
}

$speciesName = getSpeciesNameById($species_id);
$weights = getGrowthDemoWeights($speciesName);

echo "<h3>Average Weight Growth - " . e($speciesName) . " <span class='demo-badge'>DEMO DATA</span></h3>";

echo "<div class='alert alert-warning'><strong>Demo data:</strong> these average weights are built-in sample observations. They are <strong>not measured</strong> from your ponds, because the system does not record fish weight samples. The chart only shows what a growth chart would look like.</div>";

echo "<div class='growth-chart'>" . getGrowthChartSvg($weights) . "</div>";

echo "<table data-title='Fish Growth (DEMO DATA) - " . e($speciesName) . "'>";
echo "<tr><th>Month</th><th>Average Weight (g)</th><th>Gain from Previous Month (g)</th></tr>";

for($i = 0; $i < count($weights); $i++){
    echo "<tr>";
    echo "<td>Month " . ($i + 1) . "</td>";
    echo reportNumberCell($weights[$i], 0);

    if($i == 0){
        echo "<td data-csv=''>-</td>";
    } else {
        echo reportNumberCell($weights[$i] - $weights[$i - 1], 0);
    }

    echo "</tr>";
}

echo "</table>";
?>