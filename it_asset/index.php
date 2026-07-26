<?php
require_once 'config/db.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get total counts for each module
$modules = ['laptops', 'printers', 'networks', 'av_systems', 'desktops'];
$module_counts = [];

foreach ($modules as $module) {
    $query = "SELECT COUNT(*) as total FROM $module";
    $stmt = $db->query($query);
    $module_counts[$module] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Get status counts for all modules
$laptop_status = [];
$query = "SELECT status, COUNT(*) as count FROM laptops GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $laptop_status[$row['status']] = $row['count'];
}

$printer_status = [];
$query = "SELECT status, COUNT(*) as count FROM printers GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $printer_status[$row['status']] = $row['count'];
}

$network_status = [];
$query = "SELECT status, COUNT(*) as count FROM networks GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $network_status[$row['status']] = $row['count'];
}

$av_status = [];
$query = "SELECT status, COUNT(*) as count FROM av_systems GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $av_status[$row['status']] = $row['count'];
}

// Get desktop status counts
$desktop_status = [];
$query = "SELECT status, COUNT(*) as count FROM desktops GROUP BY status";
$stmt = $db->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $desktop_status[$row['status']] = $row['count'];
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
    UNION ALL
    SELECT 'desktop', asset_tag, brand, model, status, updated_at FROM desktops
) as all_assets ORDER BY updated_at DESC LIMIT 10";
$recentStmt = $db->query($recentQuery);

// Get asset distribution by department
$dept_query = "SELECT department, COUNT(*) as count FROM laptops WHERE department IS NOT NULL GROUP BY department ORDER BY count DESC LIMIT 6";
$dept_stmt = $db->query($dept_query);

// Get warranty expiring soon
$warranty_query = "SELECT asset_tag, brand, model, warranty_expiry, 
                   DATEDIFF(warranty_expiry, CURDATE()) as days_left 
                   FROM laptops 
                   WHERE warranty_expiry IS NOT NULL 
                   AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                   ORDER BY days_left ASC LIMIT 5";
$warranty_stmt = $db->query($warranty_query);

// Calculate total assets
$total_assets = array_sum($module_counts);
$total_in_stock = ($laptop_status['In Stock'] ?? 0) + ($printer_status['In Stock'] ?? 0) + 
                  ($network_status['In Stock'] ?? 0) + ($av_status['In Stock'] ?? 0) + ($desktop_status['In Stock'] ?? 0);
$total_assigned = ($laptop_status['Assigned'] ?? 0) + ($printer_status['Assigned'] ?? 0) + 
                  ($network_status['Assigned'] ?? 0) + ($av_status['Assigned'] ?? 0) + ($desktop_status['Assigned'] ?? 0);
$total_maintenance = ($laptop_status['Maintenance'] ?? 0) + ($printer_status['Maintenance'] ?? 0) + 
                     ($network_status['Maintenance'] ?? 0) + ($av_status['Maintenance'] ?? 0) + ($desktop_status['Maintenance'] ?? 0);
$total_scrap = ($laptop_status['Scrap'] ?? 0) + ($printer_status['Scrap'] ?? 0) + 
               ($network_status['Scrap'] ?? 0) + ($av_status['Scrap'] ?? 0) + ($desktop_status['Scrap'] ?? 0);
?>

<style>
    :root {
        --primary: #667eea;
        --secondary: #764ba2;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
    }
    
    body {
        background: #f3f4f6;
    }
    
    /* Dashboard Header */
    .dashboard-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .dashboard-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
        transform: rotate(45deg);
    }
    
    /* Logo Styles */
    .logo-container {
        position: relative;
        z-index: 2;
    }
    
    .it-logo {
        font-size: 3rem;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    .company-name {
        font-weight: bold;
        letter-spacing: 2px;
    }
    
    .tagline {
        font-size: 0.8rem;
        opacity: 0.9;
    }
    
    /* Stat Cards */
    .stat-card-modern {
        background: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border-left: 4px solid;
        position: relative;
        overflow: hidden;
    }
    
    .stat-card-modern:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .stat-card-modern .stat-icon {
        position: absolute;
        right: 20px;
        top: 20px;
        font-size: 3rem;
        opacity: 0.2;
    }
    
    .stat-card-modern .stat-value {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .stat-card-modern .stat-label {
        color: #6b7280;
        font-size: 0.875rem;
    }
    
    .stat-change {
        font-size: 0.75rem;
        margin-top: 10px;
    }
    
    /* Overview Cards */
    .overview-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        text-align: center;
        transition: all 0.3s;
        cursor: pointer;
    }
    
    .overview-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .overview-card .number {
        font-size: 2.5rem;
        font-weight: bold;
        margin: 10px 0;
    }
    
    /* Status Badges */
    .status-badge-lg {
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: bold;
        display: inline-block;
    }
    
    /* Progress Bar */
    .progress-custom {
        height: 35px;
        border-radius: 10px;
        overflow: hidden;
        background: #e5e7eb;
    }
    
    .progress-custom .progress-bar {
        font-size: 12px;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Candidates/Items List */
    .items-list {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .list-item {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .list-item:hover {
        background: #f9fafb;
    }
    
    .item-name {
        font-weight: 500;
    }
    
    .item-count {
        background: #e5e7eb;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: bold;
    }
    
    /* Section Titles */
    .section-title {
        font-size: 1.25rem;
        font-weight: bold;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .section-title i {
        margin-right: 10px;
        color: var(--primary);
    }
    
    /* Gender Distribution */
    .gender-bar {
        height: 8px;
        border-radius: 4px;
        overflow: hidden;
        display: flex;
        margin: 15px 0;
    }
    
    .gender-male {
        background: #3b82f6;
    }
    
    .gender-female {
        background: #ec4898;
    }
    
    /* Status Boxes */
    .status-box {
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        margin-bottom: 10px;
        transition: transform 0.3s;
    }
    .status-box:hover {
        transform: translateY(-5px);
    }
    .status-instock { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
    .status-assigned { background: linear-gradient(135deg, #007bff, #00bcd4); color: white; }
    .status-maintenance { background: linear-gradient(135deg, #ffc107, #ff9800); color: white; }
    .status-scrap { background: linear-gradient(135deg, #dc3545, #f44336); color: white; }
    .counter {
        font-size: 2rem;
        font-weight: bold;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .dashboard-header {
            padding: 20px;
        }
        
        .stat-value {
            font-size: 1.5rem;
        }
    }
</style>

<!-- Dashboard Header with Innovations IT Management System -->
<div class="dashboard-header">
    <div class="row align-items-center">
        <div class="col-md-1 text-center">
            <div class="logo-container">
                <i class="bi bi-cpu it-logo"></i>
            </div>
        </div>
        <div class="col-md-7">
            <h1 class="mb-2" style="font-size: 2rem;">
                <i class="bi bi-building"></i> INNOVATIONS IT MANAGEMENT SYSTEM
            </h1>
            <p class="mb-0 opacity-75">
                <i class="bi bi-shield-check"></i> Complete Asset Tracking & Management Dashboard | Enterprise Edition
            </p>
        </div>
        <div class="col-md-4 text-end">
            <div class="rounded p-3 d-inline-block" style="background: rgba(0,0,0,0.15);">
                <small class="text-white-50"><i class="bi bi-clock"></i> Last Updated</small>
                <div class="text-white"><strong><i class="bi bi-calendar3"></i> <?php echo date('M d, Y H:i:s'); ?></strong></div>
            </div>
        </div>
    </div>
</div>

<!-- Overview Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card-modern" style="border-left-color: var(--primary);">
            <i class="bi bi-diagram-3 stat-icon"></i>
            <div class="stat-value"><?php echo number_format($total_assets); ?></div>
            <div class="stat-label"><i class="bi bi-database"></i> TOTAL ASSETS</div>
            <div class="stat-change text-muted">
                <i class="bi bi-grid-3x3-gap-fill"></i> All Categories
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-modern" style="border-left-color: var(--success);">
            <i class="bi bi-box-seam stat-icon"></i>
            <div class="stat-value"><?php echo number_format($total_in_stock); ?></div>
            <div class="stat-label"><i class="bi bi-check-circle"></i> IN STOCK</div>
            <div class="stat-change text-success">
                <i class="bi bi-arrow-up"></i> Available for use
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-modern" style="border-left-color: var(--info);">
            <i class="bi bi-person-check stat-icon"></i>
            <div class="stat-value"><?php echo number_format($total_assigned); ?></div>
            <div class="stat-label"><i class="bi bi-people"></i> ASSIGNED</div>
            <div class="stat-change text-info">
                <i class="bi bi-people"></i> In use
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-modern" style="border-left-color: var(--warning);">
            <i class="bi bi-tools stat-icon"></i>
            <div class="stat-value"><?php echo number_format($total_maintenance); ?></div>
            <div class="stat-label"><i class="bi bi-gear"></i> MAINTENANCE</div>
            <div class="stat-change text-warning">
                <i class="bi bi-gear"></i> Under repair
            </div>
        </div>
    </div>
</div>

<!-- Main Dashboard Grid -->
<div class="row">
    <!-- Left Column -->
    <div class="col-lg-8">
        <!-- Asset Distribution by Status -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="section-title">
                    <i class="bi bi-pie-chart"></i> ASSET STATUS OVERVIEW
                </h5>
                
                <div class="progress-custom mb-4">
                    <div class="progress-bar bg-success" style="width: <?php echo ($total_in_stock / max(1, $total_assets)) * 100; ?>%">
                        In Stock: <?php echo $total_in_stock; ?>
                    </div>
                    <div class="progress-bar bg-primary" style="width: <?php echo ($total_assigned / max(1, $total_assets)) * 100; ?>%">
                        Assigned: <?php echo $total_assigned; ?>
                    </div>
                    <div class="progress-bar bg-warning" style="width: <?php echo ($total_maintenance / max(1, $total_assets)) * 100; ?>%">
                        Maintenance: <?php echo $total_maintenance; ?>
                    </div>
                    <div class="progress-bar bg-danger" style="width: <?php echo ($total_scrap / max(1, $total_assets)) * 100; ?>%">
                        Decommissioned: <?php echo $total_scrap; ?>
                    </div>
                </div>
                
                <div class="row text-center mt-4">
                    <div class="col-3">
                        <div class="p-2 bg-success bg-opacity-10 rounded">
                            <div class="fw-bold text-success"><?php echo round(($total_in_stock / max(1, $total_assets)) * 100, 1); ?>%</div>
                            <small class="text-muted">In Stock</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 bg-primary bg-opacity-10 rounded">
                            <div class="fw-bold text-primary"><?php echo round(($total_assigned / max(1, $total_assets)) * 100, 1); ?>%</div>
                            <small class="text-muted">Assigned</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 bg-warning bg-opacity-10 rounded">
                            <div class="fw-bold text-warning"><?php echo round(($total_maintenance / max(1, $total_assets)) * 100, 1); ?>%</div>
                            <small class="text-muted">Maintenance</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 bg-danger bg-opacity-10 rounded">
                            <div class="fw-bold text-danger"><?php echo round(($total_scrap / max(1, $total_assets)) * 100, 1); ?>%</div>
                            <small class="text-muted">Decommissioned</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Asset Categories Overview -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="section-title">
                            <i class="bi bi-laptop"></i> LAPTOP STATUS
                        </h5>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>In Stock</small>
                                <small class="fw-bold"><?php echo $laptop_status['In Stock'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo (($laptop_status['In Stock'] ?? 0) / max(1, $module_counts['laptops'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Assigned</small>
                                <small class="fw-bold"><?php echo $laptop_status['Assigned'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo (($laptop_status['Assigned'] ?? 0) / max(1, $module_counts['laptops'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Maintenance</small>
                                <small class="fw-bold"><?php echo $laptop_status['Maintenance'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo (($laptop_status['Maintenance'] ?? 0) / max(1, $module_counts['laptops'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Decommissioned</small>
                                <small class="fw-bold"><?php echo $laptop_status['Scrap'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo (($laptop_status['Scrap'] ?? 0) / max(1, $module_counts['laptops'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <a href="laptops/list.php" class="btn btn-sm btn-outline-primary mt-2 w-100">View All Laptops</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="section-title">
                            <i class="bi bi-printer"></i> PRINTER STATUS
                        </h5>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>In Stock</small>
                                <small class="fw-bold"><?php echo $printer_status['In Stock'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo (($printer_status['In Stock'] ?? 0) / max(1, $module_counts['printers'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Assigned</small>
                                <small class="fw-bold"><?php echo $printer_status['Assigned'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo (($printer_status['Assigned'] ?? 0) / max(1, $module_counts['printers'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Maintenance</small>
                                <small class="fw-bold"><?php echo $printer_status['Maintenance'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo (($printer_status['Maintenance'] ?? 0) / max(1, $module_counts['printers'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Decommissioned</small>
                                <small class="fw-bold"><?php echo $printer_status['Scrap'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo (($printer_status['Scrap'] ?? 0) / max(1, $module_counts['printers'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <a href="printers/list.php" class="btn btn-sm btn-outline-success mt-2 w-100">View All Printers</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="section-title">
                            <i class="bi bi-hdd-network"></i> NETWORK DEVICES
                        </h5>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>In Stock</small>
                                <small class="fw-bold"><?php echo $network_status['In Stock'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo (($network_status['In Stock'] ?? 0) / max(1, $module_counts['networks'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Assigned</small>
                                <small class="fw-bold"><?php echo $network_status['Assigned'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo (($network_status['Assigned'] ?? 0) / max(1, $module_counts['networks'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Maintenance</small>
                                <small class="fw-bold"><?php echo $network_status['Maintenance'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo (($network_status['Maintenance'] ?? 0) / max(1, $module_counts['networks'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Decommissioned</small>
                                <small class="fw-bold"><?php echo $network_status['Scrap'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo (($network_status['Scrap'] ?? 0) / max(1, $module_counts['networks'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <a href="networks/list.php" class="btn btn-sm btn-outline-info mt-2 w-100">View All Network Devices</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="section-title">
                            <i class="bi bi-tv"></i> AV SYSTEMS
                        </h5>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>In Stock</small>
                                <small class="fw-bold"><?php echo $av_status['In Stock'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo (($av_status['In Stock'] ?? 0) / max(1, $module_counts['av_systems'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Assigned</small>
                                <small class="fw-bold"><?php echo $av_status['Assigned'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo (($av_status['Assigned'] ?? 0) / max(1, $module_counts['av_systems'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Maintenance</small>
                                <small class="fw-bold"><?php echo $av_status['Maintenance'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo (($av_status['Maintenance'] ?? 0) / max(1, $module_counts['av_systems'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Decommissioned</small>
                                <small class="fw-bold"><?php echo $av_status['Scrap'] ?? 0; ?></small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo (($av_status['Scrap'] ?? 0) / max(1, $module_counts['av_systems'])) * 100; ?>%"></div>
                            </div>
                        </div>
                        <a href="av/list.php" class="btn btn-sm btn-outline-warning mt-2 w-100">View All AV Systems</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Desktop Statistics Section -->
        <div class="card module-card mb-4" style="border-left-color: #6f42c1; margin-top: 20px;">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-pc-display me-2" style="color: #6f42c1;"></i> 
                    DESKTOP STATISTICS
                    <a href="desktops/list.php" class="btn btn-sm float-end" style="background: #6f42c1; color: white;">View All Desktops</a>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="status-box status-instock">
                            <i class="bi bi-box-seam fs-1"></i>
                            <h3 class="counter"><?php echo $desktop_status['In Stock'] ?? 0; ?></h3>
                            <p class="mb-0">In Stock</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-box status-assigned">
                            <i class="bi bi-person-check fs-1"></i>
                            <h3 class="counter"><?php echo $desktop_status['Assigned'] ?? 0; ?></h3>
                            <p class="mb-0">Assigned</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-box status-maintenance">
                            <i class="bi bi-tools fs-1"></i>
                            <h3 class="counter"><?php echo $desktop_status['Maintenance'] ?? 0; ?></h3>
                            <p class="mb-0">Maintenance</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-box status-scrap">
                            <i class="bi bi-trash fs-1"></i>
                            <h3 class="counter"><?php echo $desktop_status['Scrap'] ?? 0; ?></h3>
                            <p class="mb-0">Decommissioned</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
$pendingQuery = "SELECT aa.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name 
    FROM asset_assignments aa 
    LEFT JOIN users u1 ON aa.assigned_to = u1.id 
    LEFT JOIN users u2 ON aa.assigned_by = u2.id 
    WHERE aa.status = 'pending' 
    ORDER BY aa.assigned_at DESC LIMIT 10";
$pendingStmt = $db->query($pendingQuery);
?>

<!-- Pending Asset Acceptances -->
<div class="card mb-4">
    <div class="card-body">
        <h5 class="section-title d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history"></i> PENDING ASSET ACCEPTANCES</span>
            <a href="assignments.php" class="btn btn-sm btn-outline-warning">View All</a>
        </h5>
        <?php if($pendingStmt->rowCount() > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 0.85rem;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th>Asset Tag</th>
                        <th>Type</th>
                        <th>Assigned To</th>
                        <th>Assigned By</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($pending = $pendingStmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr>
                        <td><strong><i class="bi bi-tag"></i> <?php echo htmlspecialchars($pending['asset_tag']); ?></strong></td>
                        <td><span class="badge bg-secondary"><?php echo ucfirst(htmlspecialchars($pending['asset_type'])); ?></span></td>
                        <td><i class="bi bi-person"></i> <?php echo htmlspecialchars($pending['assigned_to_name'] ?? $pending['assigned_to']); ?></td>
                        <td><i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($pending['assigned_by_name'] ?? $pending['assigned_by']); ?></td>
                        <td><small class="text-muted"><i class="bi bi-calendar"></i> <?php echo date('M d, Y', strtotime($pending['assigned_at'])); ?></small></td>
                        <td><span class="badge bg-warning text-dark" style="border-radius: 10px;"><i class="bi bi-hourglass-split"></i> Pending Acceptance</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
            <p class="text-muted mt-2 mb-0">No pending acceptances</p>
        </div>
        <?php endif; ?>
    </div>
</div>
    </div>

    <!-- Right Column -->
    <div class="col-lg-4">
        <!-- Asset Distribution Chart -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="section-title">
                    <i class="bi bi-pie-chart"></i> ASSET SHARE
                </h5>
                <canvas id="assetChart" height="200"></canvas>
                <div class="mt-3">
                    <div class="items-list">
                        <div class="list-item">
                            <span><i class="bi bi-laptop text-primary"></i> Laptops</span>
                            <span class="item-count"><?php echo $module_counts['laptops']; ?></span>
                        </div>
                        <div class="list-item">
                            <span><i class="bi bi-printer text-success"></i> Printers</span>
                            <span class="item-count"><?php echo $module_counts['printers']; ?></span>
                        </div>
                        <div class="list-item">
                            <span><i class="bi bi-hdd-network text-info"></i> Network Devices</span>
                            <span class="item-count"><?php echo $module_counts['networks']; ?></span>
                        </div>
                        <div class="list-item">
                            <span><i class="bi bi-tv text-warning"></i> AV Systems</span>
                            <span class="item-count"><?php echo $module_counts['av_systems']; ?></span>
                        </div>
                        <div class="list-item">
                            <span><i class="bi bi-pc-display" style="color: #6f42c1;"></i> Desktops</span>
                            <span class="item-count"><?php echo $module_counts['desktops']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Department Distribution -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="section-title">
                    <i class="bi bi-building"></i> ASSETS BY DEPARTMENT
                </h5>
                <div class="items-list">
                    <?php while($dept = $dept_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <div class="list-item">
                        <span><i class="bi bi-people"></i> <?php echo htmlspecialchars($dept['department']); ?></span>
                        <span class="item-count"><?php echo $dept['count']; ?></span>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="section-title">
                    <i class="bi bi-clock-history"></i> RECENT ACTIVITIES
                </h5>
                <div class="items-list" style="max-height: 350px; overflow-y: auto;">
                    <?php while($activity = $recentStmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <div class="list-item">
                        <div>
                            <span class="badge bg-<?php 
                                echo $activity['type'] == 'laptop' ? 'primary' : 
                                    ($activity['type'] == 'printer' ? 'success' : 
                                    ($activity['type'] == 'network' ? 'info' : 
                                    ($activity['type'] == 'av' ? 'warning' : 'purple'))); 
                            ?> me-1"><?php echo strtoupper(substr($activity['type'], 0, 3)); ?></span>
                            <strong><?php echo htmlspecialchars($activity['asset_tag']); ?></strong>
                            <br>
                            <small class="text-muted"><?php echo htmlspecialchars($activity['brand']); ?></small>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo htmlspecialchars(str_replace(' ', '-', $activity['status']), ENT_QUOTES); ?>">
                                <?php echo htmlspecialchars($activity['status']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        
        <!-- Warranty Alerts -->
        <?php if($warranty_stmt->rowCount() > 0): ?>
        <div class="card border-warning">
            <div class="card-body">
                <h5 class="section-title text-warning">
                    <i class="bi bi-exclamation-triangle"></i> WARRANTY EXPIRING
                </h5>
                <div class="items-list">
                    <?php while($warranty = $warranty_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <div class="list-item">
                        <div>
                            <strong><?php echo htmlspecialchars($warranty['asset_tag']); ?></strong>
                            <br>
                            <small><?php echo htmlspecialchars($warranty['brand'] . ' ' . $warranty['model']); ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-danger"><?php echo $warranty['days_left']; ?> days left</span>
                            <br>
                            <small><?php echo date('M d, Y', strtotime($warranty['warranty_expiry'])); ?></small>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Innovations IT Support Card -->
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <i class="bi bi-headset fs-1"></i>
                <h6 class="mt-2">Innovations IT Support</h6>
                <small>24/7 Enterprise Support Available</small>
                <div class="mt-2">
                    <small><i class="bi bi-envelope"></i> support@innovationsit.com</small><br>
                    <small><i class="bi bi-telephone"></i> +91 8746878787 </small><br>
                    <small><i class="bi bi-chat-dots"></i> Live Chat Available</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Asset Distribution Chart
const ctx = document.getElementById('assetChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Laptops', 'Printers', 'Network Devices', 'AV Systems', 'Desktops'],
        datasets: [{
            data: [
                <?php echo $module_counts['laptops']; ?>,
                <?php echo $module_counts['printers']; ?>,
                <?php echo $module_counts['networks']; ?>,
                <?php echo $module_counts['av_systems']; ?>,
                <?php echo $module_counts['desktops']; ?>
            ],
            backgroundColor: ['#667eea', '#10b981', '#3b82f6', '#f59e0b', '#6f42c1'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    font: { size: 11 }
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>