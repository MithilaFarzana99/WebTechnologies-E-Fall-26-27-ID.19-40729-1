<?php
require_once(__DIR__ . '/db.php');
require_once(__DIR__ . '/lookupModel.php');
require_once(__DIR__ . '/salesModel.php');
require_once(__DIR__ . '/financeModel.php');
require_once(__DIR__ . '/feedModel.php');
require_once(__DIR__ . '/harvestModel.php');
require_once(__DIR__ . '/../config.php');

function fetchReportRows($con, $sql){
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

// Reads and checks the report filters (pond, from, to)
// Returns ['error' => '' or a message, 'pond_id' => 0 (all ponds) or an id, 'from' => '', 'to' => '']
function readReportFilters($decoded){
    $result = ['error' => '', 'pond_id' => 0, 'from' => '', 'to' => ''];

    $pond_id = isset($decoded['pond_id']) ? trim((string)$decoded['pond_id']) : '0';
    $from = isset($decoded['from']) ? trim((string)$decoded['from']) : '';
    $to = isset($decoded['to']) ? trim((string)$decoded['to']) : '';

    // Dates must be real dates and the end date cannot be before the start date
    if(($from != "" && !isValidDate($from)) || ($to != "" && !isValidDate($to))){
        $result['error'] = "Please enter valid dates!";
        return $result;
    }

    if($from != "" && $to != "" && $to < $from){
        $result['error'] = "End date must not be before the start date!";
        return $result;
    }

    // Pond: 0 or empty = all ponds, otherwise the pond must exist
    if($pond_id != "" && $pond_id != "0"){
        if(!ctype_digit($pond_id) || !pondExists((int)$pond_id)){
            $result['error'] = "Pond not found!";
            return $result;
        }
        $result['pond_id'] = (int)$pond_id;
    }

    $result['from'] = $from;
    $result['to'] = $to;
    return $result;
}

// Period as text (for the report headings)
function getReportPeriodText($from, $to){
    if($from != "" && $to != ""){
        return $from . " to " . $to;
    } elseif($from != ""){
        return "from " . $from;
    } elseif($to != ""){
        return "up to " . $to;
    }
    return "all time";
}

// Table cell with a number: it shows 1,500.00 and keeps the plain value 1500.00 for the CSV export
function reportNumberCell($value, $decimals = 2, $redIfNegative = false){
    $shown = number_format((float)$value, $decimals);
    $plain = number_format((float)$value, $decimals, '.', '');

    $style = "";
    if($redIfNegative && (float)$value < 0){
        $style = " style='color:#cc0000;'";
    }

    return "<td data-csv='" . $plain . "'" . $style . ">" . $shown . "</td>";
}

// ---------- Profit and loss ----------

// One row per month that has sales or expenses (oldest month first). All money is in whole hundredths.
// Sales are not recorded per pond, so there is no pond filter here
function getMonthlyProfitLoss($from, $to){
    $con = getConnection();
    $months = [];

    // Revenue = recorded sales of the month
    $where = buildSalesWhere($con, 0, '', $from, $to);

    $sql = "SELECT DATE_FORMAT(s.sale_date, '%Y-%m') AS sale_month, COUNT(*) AS record_count, SUM(s.total_amount) AS total_amount
            FROM sales s
            {$where}
            GROUP BY DATE_FORMAT(s.sale_date, '%Y-%m')";

    foreach(fetchReportRows($con, $sql) as $row){
        $key = $row['sale_month'];

        if(!isset($months[$key])){
            $months[$key] = ['month' => $key, 'sale_count' => 0, 'revenue100' => 0, 'expense_count' => 0, 'expense100' => 0];
        }

        $months[$key]['sale_count'] = (int)$row['record_count'];
        $months[$key]['revenue100'] = toHundredths((string)$row['total_amount']);
    }

    // Expense = recorded expenses of the month
    $where = buildExpenseWhere($con, '', '', $from, $to);

    $sql = "SELECT DATE_FORMAT(e.expense_date, '%Y-%m') AS expense_month, COUNT(*) AS record_count, SUM(e.amount) AS total_amount
            FROM expenses e
            {$where}
            GROUP BY DATE_FORMAT(e.expense_date, '%Y-%m')";

    foreach(fetchReportRows($con, $sql) as $row){
        $key = $row['expense_month'];

        if(!isset($months[$key])){
            $months[$key] = ['month' => $key, 'sale_count' => 0, 'revenue100' => 0, 'expense_count' => 0, 'expense100' => 0];
        }

        $months[$key]['expense_count'] = (int)$row['record_count'];
        $months[$key]['expense100'] = toHundredths((string)$row['total_amount']);
    }

    ksort($months);

    $list = [];
    foreach($months as $row){
        $row['net100'] = $row['revenue100'] - $row['expense100'];
        array_push($list, $row);
    }
    return $list;
}

// ---------- Production ----------

// Harvest totals pond by pond (pond_id 0 = all ponds)
function getProductionByPond($pond_id, $from, $to){
    $con = getConnection();
    $where = buildHarvestWhere($con, $pond_id, 0, $from, $to);

    $sql = "SELECT p.id, p.pond_name, p.status, COUNT(*) AS harvest_count,
            SUM(h.total_kg) AS total_kg, SUM(h.rejected_kg) AS rejected_kg,
            SUM(h.saleable_kg) AS saleable_kg, SUM(h.estimated_value) AS estimated_value
            FROM harvests h
            JOIN ponds p ON h.pond_id = p.id
            {$where}
            GROUP BY p.id, p.pond_name, p.status
            ORDER BY SUM(h.total_kg) DESC, p.pond_name";

    return fetchReportRows($con, $sql);
}

// ---------- Feed cost ----------

// Feed records, quantity and cost pond by pond (pond_id 0 = all ponds)
function getFeedCostByPond($pond_id, $from, $to){
    $con = getConnection();
    $where = buildFeedWhere($con, $pond_id, $from, $to);

    $sql = "SELECT p.id, p.pond_name, p.status, COUNT(*) AS record_count,
            SUM(f.quantity_kg) AS total_kg, SUM(f.total_cost) AS total_cost
            FROM feed_records f
            JOIN ponds p ON f.pond_id = p.id
            {$where}
            GROUP BY p.id, p.pond_name, p.status
            ORDER BY SUM(f.total_cost) DESC, p.pond_name";

    return fetchReportRows($con, $sql);
}

// ---------- Fish growth (DEMO DATA) ----------

function getSpeciesNameById($species_id){
    $con = getConnection();
    $species_id = (int)$species_id;

    $result = mysqli_query($con, "SELECT species_name FROM species WHERE id = {$species_id}");

    if($result && mysqli_num_rows($result) == 1){
        $row = mysqli_fetch_assoc($result);
        return $row['species_name'];
    }
    return "";
}

// DEMO DATA: sample average weights (grams) for month 1 to 8 of each species.
// These are NOT measured values. The system does not record fish weight samples.
function getGrowthDemoWeights($species_name){
    $demo = [
        'Rui'         => [25, 120, 260, 420, 600, 780, 950, 1100],
        'Katla'       => [30, 150, 330, 540, 760, 990, 1200, 1400],
        'Mrigel'      => [20, 100, 210, 350, 500, 650, 800, 920],
        'Silver Carp' => [35, 180, 400, 650, 900, 1150, 1400, 1600],
        'Tilapia'     => [15, 80, 180, 290, 400, 500, 590, 670],
        'Pangas'      => [20, 120, 300, 520, 760, 1000, 1250, 1450],
        'Black Carp'  => [40, 200, 450, 750, 1100, 1450, 1800, 2100],
        'Pabda'       => [5, 20, 45, 75, 110, 150, 190, 230]
    ];

    if(isset($demo[$species_name])){
        return $demo[$species_name];
    }

    // A species that is not in the demo list gets a general sample curve
    return [20, 100, 230, 380, 540, 700, 860, 1000];
}

// Line chart (SVG) of the demo weights, built here so it needs no chart library
function getGrowthChartSvg($weights){
    $width = 640;
    $height = 320;
    $left = 65;
    $right = 20;
    $top = 20;
    $bottom = 50;
    $plotWidth = $width - $left - $right;
    $plotHeight = $height - $top - $bottom;
    $baseY = $top + $plotHeight;
    $count = count($weights);

    // Y axis: 5 equal steps, the top is a round number above the biggest weight
    $steps = [10, 20, 50, 100, 150, 200, 250, 400, 500, 1000];
    $step = 1000;
    $biggest = max($weights);

    foreach($steps as $candidate){
        if($candidate * 5 >= $biggest * 1.05){
            $step = $candidate;
            break;
        }
    }
    $yMax = $step * 5;

    $svg = "<svg viewBox='0 0 " . $width . " " . $height . "' xmlns='http://www.w3.org/2000/svg' role='img'>";
    $svg .= "<title>Demo fish growth chart (sample data)</title>";

    // Grid lines and Y axis labels
    for($i = 0; $i <= 5; $i++){
        $value = $step * $i;
        $y = $baseY - ($value / $yMax) * $plotHeight;

        $svg .= "<line x1='" . $left . "' y1='" . number_format($y, 1, '.', '') . "' x2='" . ($left + $plotWidth) . "' y2='" . number_format($y, 1, '.', '') . "' stroke='#dddddd' stroke-width='1' />";
        $svg .= "<text x='" . ($left - 8) . "' y='" . number_format($y + 4, 1, '.', '') . "' text-anchor='end' font-size='12' fill='#333333'>" . number_format($value) . "</text>";
    }

    // X axis line
    $svg .= "<line x1='" . $left . "' y1='" . $baseY . "' x2='" . ($left + $plotWidth) . "' y2='" . $baseY . "' stroke='#333333' stroke-width='1.5' />";

    // Points, X axis labels and the line
    $innerLeft = $left + 25;
    $innerWidth = $plotWidth - 50;
    $pointList = "";
    $dots = "";

    for($i = 0; $i < $count; $i++){
        if($count > 1){
            $x = $innerLeft + $i * $innerWidth / ($count - 1);
        } else {
            $x = $innerLeft + $innerWidth / 2;
        }
        $y = $baseY - ($weights[$i] / $yMax) * $plotHeight;

        $xText = number_format($x, 1, '.', '');
        $yText = number_format($y, 1, '.', '');

        $pointList .= $xText . "," . $yText . " ";
        $dots .= "<circle cx='" . $xText . "' cy='" . $yText . "' r='5' fill='#0077b6'><title>Month " . ($i + 1) . ": " . number_format($weights[$i]) . " g</title></circle>";
        $svg .= "<text x='" . $xText . "' y='" . ($baseY + 18) . "' text-anchor='middle' font-size='12' fill='#333333'>M" . ($i + 1) . "</text>";
    }

    $svg .= "<polyline points='" . trim($pointList) . "' fill='none' stroke='#0077b6' stroke-width='3' />";
    $svg .= $dots;

    // Axis titles
    $svg .= "<text x='" . ($left + $plotWidth / 2) . "' y='" . ($height - 8) . "' text-anchor='middle' font-size='12' fill='#333333'>Month (sample observations)</text>";
    $svg .= "<text x='16' y='" . ($top + $plotHeight / 2) . "' text-anchor='middle' font-size='12' fill='#333333' transform='rotate(-90 16 " . ($top + $plotHeight / 2) . ")'>Average weight (g)</text>";

    $svg .= "</svg>";
    return $svg;
}
?>