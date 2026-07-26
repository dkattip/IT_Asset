<?php
require_once 'config/db.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get total counts for each module
$modules = ['laptops', 'printers', 'networks', 'av_systems'];
$module_counts = [];

foreach ($modules as $module) {
    $query = "SELECT COUNT(*) as total FROM $module";
    $stmt = $db->query($query);
    $module_counts[$module] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Get status counts for Laptops
$laptop_status = [];
$query = "SELECT status, COUNT(*) as count FROM laptops GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $laptop_status[$row['status']] = $row['count'];
}

// Get status counts for Printers
$printer_status = [];
$query = "SELECT status, COUNT(*) as count FROM printers GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $printer_status[$row['status']] = $row['count'];
}

// Get status counts for Network Devices
$network_status = [];
$query = "SELECT status, COUNT(*) as count FROM networks GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $network_status[$row['status']] = $row['count'];
}

// Get status counts for AV Systems
$av_status = [];
$query = "SELECT status, COUNT(*) as count FROM av_systems GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $av_status[$row['status']] = $row['count'];
}

// Get recent activities
$recentQuery = "SELECT * FROM (
    SELECT 'laptop' as type, asset_tag, brand, model, status, updated_at FROM laptops
    UNION ALL
    SELECT 'printer', asset_tag, brand, model, status, updated_at FROM printers
    UNION ALL
    SELECT 'network', asset_tag, brand, model, status, updated_at FROM networks
    UNION ALL
    SELECT 'av', asset_tag, brand, model, status, updated_at FROM av_systems
) as all_assets ORDER BY updated_at DESC LIMIT 10";
$recentStmt = $db->query($recentQuery);

// Get expiring warranties (next 30 days)
$warranty_query = "SELECT asset_tag, brand, model, warranty_expiry, 
                   DATEDIFF(warranty_expiry, CURDATE()) as days_left 
                   FROM laptops 
                   WHERE warranty_expiry IS NOT NULL 
                   AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                   ORDER BY days_left ASC LIMIT 5";
$warranty_stmt = $db->query($warranty_query);
?>

<style>
    .stat-card {
        border-radius: 10px;
        transition: transform 0.3s;
        cursor: pointer;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .stat-icon {
        font-size: 2.5rem;
        opacity: 0.7;
    }
    .module-card {
        border-left: 4px solid;
        margin-bottom: 20px;
    }
    .status-box {
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        margin-bottom: 10px;
    }
    .status-instock { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
    .status-assigned { background: linear-gradient(135deg, #007bff, #00bcd4); color: white; }
    .status-maintenance { background: linear-gradient(135deg, #ffc107, #ff9800); color: white; }
    .status-scrap { background: linear-gradient(135deg, #dc3545, #f44336); color: white; }
    .counter {
        font-size: 2rem;
        font-weight: bold;
    }
    .badge-custom {
        padding: 8px 12px;
        font-size: 14px;
    }
</style>

<!-- Welcome Section -->
<div class="welcome-section mb-4">
    <h2>Dashboard</h2>
    <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Here's your asset management overview.</p>
</div>

<!-- Main Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Laptops</h6>
                        <h2 class="mb-0"><?php echo $module_counts['laptops']; ?></h2>
                    </div>
                    <i class="bi bi-laptop stat-icon"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Printers</h6>
                        <h2 class="mb-0"><?php echo $module_counts['printers']; ?></h2>
                    </div>
                    <i class="bi bi-printer stat-icon"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Network Devices</h6>
                        <h2 class="mb-0"><?php echo $module_counts['networks']; ?></h2>
                    </div>
                    <i class="bi bi-hdd-network stat-icon"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">AV Systems</h6>
                        <h2 class="mb-0"><?php echo $module_counts['av_systems']; ?></h2>
                    </div>
                    <i class="bi bi-tv stat-icon"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Laptop Statistics Section -->
<div class="card module-card mb-4" style="border-left-color: #007bff;">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-laptop me-2 text-primary"></i> 
            Laptop Management Statistics
            <a href="laptops/list.php" class="btn btn-sm btn-primary float-end">View All Laptops</a>
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="status-box status-instock">
                    <i class="bi bi-box-seam fs-1"></i>
                    <h3 class="counter"><?php echo $laptop_status['In Stock'] ?? 0; ?></h3>
                    <p class="mb-0">In Stock</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-assigned">
                    <i class="bi bi-person-check fs-1"></i>
                    <h3 class="counter"><?php echo $laptop_status['Assigned'] ?? 0; ?></h3>
                    <p class="mb-0">Assigned</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-maintenance">
                    <i class="bi bi-tools fs-1"></i>
                    <h3 class="counter"><?php echo $laptop_status['Maintenance'] ?? 0; ?></h3>
                    <p class="mb-0">Maintenance</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-scrap">
                    <i class="bi bi-trash fs-1"></i>
                    <h3 class="counter"><?php echo $laptop_status['Scrap'] ?? 0; ?></h3>
                    <p class="mb-0">Scrap</p>
                </div>
            </div>
        </div>
        <!-- Progress Bar -->
        <div class="mt-3">
            <div class="progress" style="height: 30px;">
                <div class="progress-bar bg-success" style="width: <?php echo ($laptop_status['In Stock'] ?? 0) / max(1, $module_counts['laptops']) * 100; ?>%">
                    In Stock: <?php echo $laptop_status['In Stock'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-primary" style="width: <?php echo ($laptop_status['Assigned'] ?? 0) / max(1, $module_counts['laptops']) * 100; ?>%">
                    Assigned: <?php echo $laptop_status['Assigned'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-warning" style="width: <?php echo ($laptop_status['Maintenance'] ?? 0) / max(1, $module_counts['laptops']) * 100; ?>%">
                    Maintenance: <?php echo $laptop_status['Maintenance'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-danger" style="width: <?php echo ($laptop_status['Scrap'] ?? 0) / max(1, $module_counts['laptops']) * 100; ?>%">
                    Scrap: <?php echo $laptop_status['Scrap'] ?? 0; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Printer Statistics Section -->
<div class="card module-card mb-4" style="border-left-color: #28a745;">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-printer me-2 text-success"></i> 
            Printer Management Statistics
            <a href="printers/list.php" class="btn btn-sm btn-success float-end">View All Printers</a>
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="status-box status-instock">
                    <i class="bi bi-box-seam fs-1"></i>
                    <h3 class="counter"><?php echo $printer_status['In Stock'] ?? 0; ?></h3>
                    <p class="mb-0">In Stock</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-assigned">
                    <i class="bi bi-building fs-1"></i>
                    <h3 class="counter"><?php echo $printer_status['Assigned'] ?? 0; ?></h3>
                    <p class="mb-0">Assigned</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-maintenance">
                    <i class="bi bi-tools fs-1"></i>
                    <h3 class="counter"><?php echo $printer_status['Maintenance'] ?? 0; ?></h3>
                    <p class="mb-0">Maintenance</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-scrap">
                    <i class="bi bi-trash fs-1"></i>
                    <h3 class="counter"><?php echo $printer_status['Scrap'] ?? 0; ?></h3>
                    <p class="mb-0">Scrap</p>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <div class="progress" style="height: 30px;">
                <div class="progress-bar bg-success" style="width: <?php echo ($printer_status['In Stock'] ?? 0) / max(1, $module_counts['printers']) * 100; ?>%">
                    In Stock: <?php echo $printer_status['In Stock'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-primary" style="width: <?php echo ($printer_status['Assigned'] ?? 0) / max(1, $module_counts['printers']) * 100; ?>%">
                    Assigned: <?php echo $printer_status['Assigned'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-warning" style="width: <?php echo ($printer_status['Maintenance'] ?? 0) / max(1, $module_counts['printers']) * 100; ?>%">
                    Maintenance: <?php echo $printer_status['Maintenance'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-danger" style="width: <?php echo ($printer_status['Scrap'] ?? 0) / max(1, $module_counts['printers']) * 100; ?>%">
                    Scrap: <?php echo $printer_status['Scrap'] ?? 0; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Network Devices Statistics Section -->
<div class="card module-card mb-4" style="border-left-color: #17a2b8;">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-hdd-network me-2 text-info"></i> 
            Network Devices Statistics
            <a href="networks/list.php" class="btn btn-sm btn-info float-end">View All Network Devices</a>
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="status-box status-instock">
                    <i class="bi bi-box-seam fs-1"></i>
                    <h3 class="counter"><?php echo $network_status['In Stock'] ?? 0; ?></h3>
                    <p class="mb-0">In Stock</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-assigned">
                    <i class="bi bi-hdd-stack fs-1"></i>
                    <h3 class="counter"><?php echo $network_status['Assigned'] ?? 0; ?></h3>
                    <p class="mb-0">Assigned</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-maintenance">
                    <i class="bi bi-tools fs-1"></i>
                    <h3 class="counter"><?php echo $network_status['Maintenance'] ?? 0; ?></h3>
                    <p class="mb-0">Maintenance</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-scrap">
                    <i class="bi bi-trash fs-1"></i>
                    <h3 class="counter"><?php echo $network_status['Scrap'] ?? 0; ?></h3>
                    <p class="mb-0">Scrap</p>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <div class="progress" style="height: 30px;">
                <div class="progress-bar bg-success" style="width: <?php echo ($network_status['In Stock'] ?? 0) / max(1, $module_counts['networks']) * 100; ?>%">
                    In Stock: <?php echo $network_status['In Stock'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-primary" style="width: <?php echo ($network_status['Assigned'] ?? 0) / max(1, $module_counts['networks']) * 100; ?>%">
                    Assigned: <?php echo $network_status['Assigned'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-warning" style="width: <?php echo ($network_status['Maintenance'] ?? 0) / max(1, $module_counts['networks']) * 100; ?>%">
                    Maintenance: <?php echo $network_status['Maintenance'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-danger" style="width: <?php echo ($network_status['Scrap'] ?? 0) / max(1, $module_counts['networks']) * 100; ?>%">
                    Scrap: <?php echo $network_status['Scrap'] ?? 0; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AV Systems Statistics Section -->
<div class="card module-card mb-4" style="border-left-color: #ffc107;">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-tv me-2 text-warning"></i> 
            AV Systems Statistics
            <a href="av/list.php" class="btn btn-sm btn-warning float-end">View All AV Systems</a>
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="status-box status-instock">
                    <i class="bi bi-box-seam fs-1"></i>
                    <h3 class="counter"><?php echo $av_status['In Stock'] ?? 0; ?></h3>
                    <p class="mb-0">In Stock</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-assigned">
                    <i class="bi bi-easel fs-1"></i>
                    <h3 class="counter"><?php echo $av_status['Assigned'] ?? 0; ?></h3>
                    <p class="mb-0">Assigned</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-maintenance">
                    <i class="bi bi-tools fs-1"></i>
                    <h3 class="counter"><?php echo $av_status['Maintenance'] ?? 0; ?></h3>
                    <p class="mb-0">Maintenance</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="status-box status-scrap">
                    <i class="bi bi-trash fs-1"></i>
                    <h3 class="counter"><?php echo $av_status['Scrap'] ?? 0; ?></h3>
                    <p class="mb-0">Scrap</p>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <div class="progress" style="height: 30px;">
                <div class="progress-bar bg-success" style="width: <?php echo ($av_status['In Stock'] ?? 0) / max(1, $module_counts['av_systems']) * 100; ?>%">
                    In Stock: <?php echo $av_status['In Stock'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-primary" style="width: <?php echo ($av_status['Assigned'] ?? 0) / max(1, $module_counts['av_systems']) * 100; ?>%">
                    Assigned: <?php echo $av_status['Assigned'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-warning" style="width: <?php echo ($av_status['Maintenance'] ?? 0) / max(1, $module_counts['av_systems']) * 100; ?>%">
                    Maintenance: <?php echo $av_status['Maintenance'] ?? 0; ?>
                </div>
                <div class="progress-bar bg-danger" style="width: <?php echo ($av_status['Scrap'] ?? 0) / max(1, $module_counts['av_systems']) * 100; ?>%">
                    Scrap: <?php echo $av_status['Scrap'] ?? 0; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Recent Activity Row -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i> Overall Asset Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="overallChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i> Recent Activities</h5>
            </div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                <div class="list-group">
                    <?php while($activity = $recentStmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <div class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-<?php 
                                    echo $activity['type'] == 'laptop' ? 'primary' : 
                                        ($activity['type'] == 'printer' ? 'success' : 
                                        ($activity['type'] == 'network' ? 'info' : 'warning')); 
                                ?> me-2">
                                    <?php echo strtoupper($activity['type']); ?>
                                </span>
                                <strong><?php echo htmlspecialchars($activity['asset_tag']); ?></strong>
                                <br>
                                <small><?php echo htmlspecialchars($activity['brand'] . ' ' . $activity['model']); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="status-badge status-<?php echo htmlspecialchars(str_replace(' ', '-', $activity['status']), ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($activity['status']); ?>
                                </span>
                                <br>
                                <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($activity['updated_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Warranty Expiry Alert -->
<?php if($warranty_stmt->rowCount() > 0): ?>
<div class="card mt-4 border-warning">
    <div class="card-header bg-warning text-white">
        <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i> Warranty Expiring Soon</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Asset Tag</th>
                        <th>Brand/Model</th>
                        <th>Warranty Expiry</th>
                        <th>Days Left</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($warranty = $warranty_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr class="<?php echo $warranty['days_left'] <= 7 ? 'table-danger' : 'table-warning'; ?>">
                        <td><?php echo htmlspecialchars($warranty['asset_tag']); ?></td>
                        <td><?php echo htmlspecialchars($warranty['brand'] . ' ' . $warranty['model']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($warranty['warranty_expiry'])); ?></td>
                        <td>
                            <strong><?php echo $warranty['days_left']; ?> days</strong>
                            <?php if($warranty['days_left'] <= 7): ?>
                                <span class="badge bg-danger">Urgent</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Overall Asset Distribution Chart
const ctx = document.getElementById('overallChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Laptops', 'Printers', 'Network Devices', 'AV Systems'],
        datasets: [{
            data: [
                <?php echo $module_counts['laptops']; ?>, 
                <?php echo $module_counts['printers']; ?>, 
                <?php echo $module_counts['networks']; ?>, 
                <?php echo $module_counts['av_systems']; ?>
            ],
            backgroundColor: ['#007bff', '#28a745', '#17a2b8', '#ffc107'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Auto-refresh data every 30 seconds (optional)
setTimeout(function() {
    location.reload();
}, 30000);
</script>

<?php include 'includes/footer.php'; ?>