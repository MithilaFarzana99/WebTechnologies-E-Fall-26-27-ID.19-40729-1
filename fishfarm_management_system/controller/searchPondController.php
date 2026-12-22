<?php
require_once('../config.php');
startSession();
require_once('authCheck.php');
require_once('../model/pondModel.php');

// Ajax controller: returns chips + HTML table
if(!canAccess('ponds')){
    echo "<div class='alert alert-error'>Unauthorized!</div>";
    exit();
}

$data = isset($_POST['data']) ? $_POST['data'] : '';
$decoded = json_decode($data, true);

$keyword = isset($decoded['keyword']) ? trim($decoded['keyword']) : '';
$status = isset($decoded['status']) ? trim($decoded['status']) : '';

$stats = getPondStats();
$ponds = searchPonds($keyword, $status);

// Metric chips
echo "<div class='chips'>";
echo "<span class='chip'>Total Ponds: <strong>" . (int)$stats['total_ponds'] . "</strong></span>";
echo "<span class='chip'>Active: <strong>" . (int)$stats['active_ponds'] . "</strong></span>";
echo "<span class='chip'>Inactive: <strong>" . (int)$stats['inactive_ponds'] . "</strong></span>";
echo "<span class='chip'>Active Capacity: <strong>" . number_format($stats['active_capacity']) . " fish</strong></span>";
echo "</div>";

if(count($ponds) == 0){
    echo "<div class='alert alert-info'>No ponds found.</div>";
    exit();
}

echo "<table>";
echo "<tr>";
echo "<th>Name</th><th>Area (decimal)</th><th>Depth (ft)</th><th>Capacity (fish)</th><th>Water Condition</th><th>Status</th><th>Actions</th>";
echo "</tr>";

foreach($ponds as $pond){
    $id = (int)$pond['id'];

    echo "<tr>";
    echo "<td>" . e($pond['pond_name']) . "</td>";
    echo "<td>" . number_format($pond['area'], 2) . "</td>";
    echo "<td>" . number_format($pond['depth'], 2) . "</td>";
    echo "<td>" . number_format($pond['capacity']) . "</td>";
    echo "<td><span class='status condition-" . e($pond['water_condition']) . "'>" . e(ucfirst($pond['water_condition'])) . "</span></td>";
    echo "<td><span class='status status-" . e($pond['status']) . "'>" . e(ucfirst($pond['status'])) . "</span></td>";

    echo "<td>";
    echo "<a href='" . BASE_URL . "view/pond/pondDetails.php?id={$id}' class='btn btn-secondary btn-small'>View</a>";

    if(canManage('ponds')){
        echo "<button class='btn btn-primary btn-small' onclick='openEditPond({$id})'>Edit</button>";

        if($pond['status'] == 'active'){
            echo "<button class='btn btn-danger btn-small' onclick=\"changePondStatus({$id}, 'inactive')\">Deactivate</button>";
        } else {
            echo "<button class='btn btn-success btn-small' onclick=\"changePondStatus({$id}, 'active')\">Activate</button>";
        }
    }
    echo "</td>";

    echo "</tr>";
}

echo "</table>";
?>