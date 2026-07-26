<?php
require_once '../config/db.php';
include '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get total laptops
$query = "SELECT COUNT(*) as total FROM laptops";
$stmt = $db->query($query);
$total_laptops = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get status distribution
$status_query = "SELECT status, COUNT(*) as count FROM laptops GROUP BY status";
$status_stmt = $db->query($status_query);
$status_data = [];
while ($row = $status_stmt->fetch(PDO::FETCH_ASSOC)) {
    $status_data[$row['status']] = $row['count'];
}

// Get department distribution
$dept_query = "SELECT department, COUNT(*) as count FROM laptops WHERE department IS NOT NULL GROUP BY department ORDER BY count DESC";
$dept_stmt = $db->query($dept_query);

// Get brand distribution
$brand_query = "SELECT brand, COUNT(*) as count FROM laptops WHERE brand IS NOT NULL GROUP BY brand ORDER BY count DESC LIMIT 10";
$brand_stmt = $db->query($brand_query);

// Get processor distribution
$processor_query = "SELECT processor, COUNT(*) as count FROM laptops WHERE processor IS NOT NULL GROUP BY processor ORDER BY count DESC";
$processor_stmt = $db->query($processor_query);

// Get RAM distribution
$ram_query = "SELECT ram, COUNT(*) as count FROM laptops WHERE ram IS NOT NULL GROUP BY ram ORDER BY count DESC";
$ram_stmt = $db->query($ram_query);

// Get OS distribution
$os_query = "SELECT operating_system, COUNT(*) as count FROM laptops WHERE operating_system IS NOT NULL GROUP BY operating_system ORDER BY count DESC";
$os_stmt = $db->query($os_query);

// Get warranty status
$warranty_query = "SELECT 
    COUNT(CASE WHEN warranty_expiry > CURDATE() THEN 1 END) as active_warranty,
    COUNT(CASE WHEN warranty_expiry <= CURDATE() AND warranty_expiry IS NOT NULL THEN 1 END) as expired_warranty,
    COUNT(CASE WHEN warranty_expiry IS NULL THEN 1 END) as no_warranty
    FROM laptops";
$warranty_stmt = $db->query($warranty_query);
$warranty_data = $warranty_stmt->fetch(PDO::FETCH_ASSOC);

// Get monthly additions
$monthly_query = "SELECT 
    DATE_FORMAT(created_at, '%M') as month,
    COUNT(*) as count 
    FROM laptops 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at) 
    ORDER BY created_at DESC";
$monthly_stmt = $db->query($monthly_query);

// Get recent laptops
$recent_query = "SELECT * FROM laptops ORDER BY created_at DESC LIMIT 5";
$recent_stmt = $db->query($recent_query);

// Get top assigned people
$assigned_query = "SELECT assigned_to, COUNT(*) as count FROM laptops WHERE assigned_to IS NOT NULL AND assigned_to != '' GROUP BY assigned_to ORDER BY count DESC LIMIT 5";
$assigned_stmt = $db->query($assigned_query);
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
    
    .dashboard-title {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        padding: 25px;
        border-radius: 15px;
        margin-bottom: 25px;
        color: white;
    }
    
    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: transform 0.3s;
        margin-bottom: 20px;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
    }
    
    .stat-label {
        color: #6c757d;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .stat-icon {
        font-size: 2rem;
        margin-bottom: 10px;
    }
    
    .chart-container {
        background: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .chart-title {
        font-size: 1.1rem;
        font-weight: bold;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .list-group-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        border-bottom: 1px solid #e5e7eb;
        transition: all 0.3s;
    }
    
    .list-group-item:hover {
        background: #f8f9fa;
        padding-left: 20px;
    }
    
    .badge-count {
        background: #e5e7eb;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
    }
    
    .progress-bar-custom {
        height: 8px;
        border-radius: 4px;
        background: #e5e7eb;
        overflow: hidden;
        margin-top: 8px;
    }
    
    .progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s;
    }
    
    .warranty-active { background: #10b981; }
    .warranty-expired { background: #ef4444; }
    .warranty-none { background: #6c757d; }
</style>

<div class="dashboard-title">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2><i class="bi bi-laptop"></i> Laptop Analytics Dashboard</h2>
            <p class="mb-0 opacity-75">Complete laptop inventory statistics and insights</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="list.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <a href="add.php" class="btn btn-warning ms-2">
                <i class="bi bi-plus-circle"></i> Add Laptop
            </a>
        </div>
    </div>
</div>

<!-- Overview Stats -->
<div class="row">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-primary">
                <i class="bi bi-laptop"></i>
            </div>
            <div class="stat-number"><?php echo $total_laptops; ?></div>
            <div class="stat-label">Total Laptops</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-success">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-number text-success"><?php echo $status_data['In Stock'] ?? 0; ?></div>
            <div class="stat-label">In Stock</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-primary">
                <i class="bi bi-person-check"></i>
            </div>
            <div class="stat-number text-primary"><?php echo $status_data['Assigned'] ?? 0; ?></div>
            <div class="stat-label">Assigned</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-warning">
                <i class="bi bi-tools"></i>
            </div>
            <div class="stat-number text-warning"><?php echo $status_data['Maintenance'] ?? 0; ?></div>
            <div class="stat-label">Maintenance</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Status Distribution Chart -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-pie-chart text-primary"></i> Status Distribution
            </div>
            <canvas id="statusChart" height="250"></canvas>
            <div class="mt-3">
                <?php
                $status_colors = ['success' => '#10b981', 'primary' => '#3b82f6', 'warning' => '#f59e0b', 'danger' => '#ef4444'];
                foreach ($status_data as $status => $count):
                    $color_class = '';
                    if ($status == 'In Stock') $color_class = 'success';
                    elseif ($status == 'Assigned') $color_class = 'primary';
                    elseif ($status == 'Maintenance') $color_class = 'warning';
                    else $color_class = 'danger';
                ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="bi bi-circle-fill text-<?php echo $color_class; ?>"></i> <?php echo $status; ?></span>
                    <span class="badge-count"><?php echo $count; ?> (<?php echo round(($count / max(1, $total_laptops)) * 100, 1); ?>%)</span>
                </div>
                <div class="progress-bar-custom">
                    <div class="progress-fill bg-<?php echo $color_class; ?>" style="width: <?php echo ($count / max(1, $total_laptops)) * 100; ?>%"></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Warranty Status -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-shield-check text-info"></i> Warranty Status
            </div>
            <canvas id="warrantyChart" height="250"></canvas>
            <div class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="bi bi-circle-fill text-success"></i> Active Warranty</span>
                    <span class="badge-count"><?php echo $warranty_data['active_warranty']; ?></span>
                </div>
                <div class="progress-bar-custom">
                    <div class="progress-fill warranty-active" style="width: <?php echo ($warranty_data['active_warranty'] / max(1, $total_laptops)) * 100; ?>%"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2 mt-3">
                    <span><i class="bi bi-circle-fill text-danger"></i> Expired Warranty</span>
                    <span class="badge-count"><?php echo $warranty_data['expired_warranty']; ?></span>
                </div>
                <div class="progress-bar-custom">
                    <div class="progress-fill warranty-expired" style="width: <?php echo ($warranty_data['expired_warranty'] / max(1, $total_laptops)) * 100; ?>%"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2 mt-3">
                    <span><i class="bi bi-circle-fill text-secondary"></i> No Warranty</span>
                    <span class="badge-count"><?php echo $warranty_data['no_warranty']; ?></span>
                </div>
                <div class="progress-bar-custom">
                    <div class="progress-fill warranty-none" style="width: <?php echo ($warranty_data['no_warranty'] / max(1, $total_laptops)) * 100; ?>%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Department Distribution -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-building text-success"></i> Department Distribution
            </div>
            <div style="max-height: 300px; overflow-y: auto;">
                <?php while($dept = $dept_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="list-group-item">
                    <span><i class="bi bi-people-fill"></i> <?php echo htmlspecialchars($dept['department']); ?></span>
                    <span class="badge-count"><?php echo $dept['count']; ?> laptops</span>
                </div>
                <?php endwhile; ?>
                <?php if($dept_stmt->rowCount() == 0): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-inbox fs-1"></i>
                    <p>No department data available</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Brand Distribution -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-tag text-warning"></i> Top Brands
            </div>
            <canvas id="brandChart" height="250"></canvas>
        </div>
    </div>
</div>

<div class="row">
    <!-- Processor Distribution -->
    <div class="col-md-4">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-cpu text-primary"></i> Processors
            </div>
            <div style="max-height: 250px; overflow-y: auto;">
                <?php while($processor = $processor_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="list-group-item">
                    <span><i class="bi bi-microchip"></i> <?php echo htmlspecialchars($processor['processor']); ?></span>
                    <span class="badge-count"><?php echo $processor['count']; ?></span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- RAM Distribution -->
    <div class="col-md-4">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-memory text-info"></i> RAM Distribution
            </div>
            <canvas id="ramChart" height="200"></canvas>
        </div>
    </div>

    <!-- OS Distribution -->
    <div class="col-md-4">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-windows text-success"></i> Operating Systems
            </div>
            <div style="max-height: 250px; overflow-y: auto;">
                <?php while($os = $os_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="list-group-item">
                    <span><i class="bi bi-hdd-stack"></i> <?php echo htmlspecialchars($os['operating_system']); ?></span>
                    <span class="badge-count"><?php echo $os['count']; ?></span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Top Assigned People -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-person-badge text-primary"></i> Most Assigned To
            </div>
            <div style="max-height: 250px; overflow-y: auto;">
                <?php while($assigned = $assigned_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="list-group-item">
                    <span><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($assigned['assigned_to']); ?></span>
                    <span class="badge-count"><?php echo $assigned['count']; ?> laptops</span>
                </div>
                <?php endwhile; ?>
                <?php if($assigned_stmt->rowCount() == 0): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-person-x fs-1"></i>
                    <p>No assigned laptops</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Additions -->
    <div class="col-md-6">
        <div class="chart-container">
            <div class="chart-title">
                <i class="bi bi-clock-history text-warning"></i> Recently Added Laptops
            </div>
            <div style="max-height: 250px; overflow-y: auto;">
                <?php while($recent = $recent_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="list-group-item">
                    <div>
                        <strong><?php echo htmlspecialchars($recent['asset_tag']); ?></strong>
                        <br>
                        <small class="text-muted"><?php echo htmlspecialchars($recent['brand'] . ' ' . $recent['model']); ?></small>
                    </div>
                    <div class="text-end">
                        <span class="status-badge status-<?php echo str_replace(' ', '-', $recent['status']); ?>">
                            <?php echo $recent['status']; ?>
                        </span>
                        <br>
                        <small class="text-muted"><?php echo date('M d, Y', strtotime($recent['created_at'])); ?></small>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Status Distribution Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_keys($status_data)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($status_data)); ?>,
            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Warranty Chart
const warrantyCtx = document.getElementById('warrantyChart').getContext('2d');
new Chart(warrantyCtx, {
    type: 'pie',
    data: {
        labels: ['Active Warranty', 'Expired Warranty', 'No Warranty'],
        datasets: [{
            data: [
                <?php echo $warranty_data['active_warranty']; ?>,
                <?php echo $warranty_data['expired_warranty']; ?>,
                <?php echo $warranty_data['no_warranty']; ?>
            ],
            backgroundColor: ['#10b981', '#ef4444', '#6c757d'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Brand Chart
const brandData = <?php 
    $brands = [];
    $brand_counts = [];
    while($brand = $brand_stmt->fetch(PDO::FETCH_ASSOC)) {
        $brands[] = $brand['brand'];
        $brand_counts[] = $brand['count'];
    }
    echo json_encode(['labels' => $brands, 'data' => $brand_counts]);
?>;

const brandCtx = document.getElementById('brandChart').getContext('2d');
new Chart(brandCtx, {
    type: 'bar',
    data: {
        labels: brandData.labels,
        datasets: [{
            label: 'Number of Laptops',
            data: brandData.data,
            backgroundColor: '#667eea',
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false }
        }
    }
});

// RAM Chart
const ramData = <?php 
    $rams = [];
    $ram_counts = [];
    while($ram = $ram_stmt->fetch(PDO::FETCH_ASSOC)) {
        $rams[] = $ram['ram'];
        $ram_counts[] = $ram['count'];
    }
    echo json_encode(['labels' => $rams, 'data' => $ram_counts]);
?>;

const ramCtx = document.getElementById('ramChart').getContext('2d');
new Chart(ramCtx, {
    type: 'pie',
    data: {
        labels: ramData.labels,
        datasets: [{
            data: ramData.data,
            backgroundColor: ['#667eea', '#764ba2', '#10b981', '#f59e0b', '#ef4444', '#3b82f6'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 11 } } }
        }
    }
});
</script>

<style>
    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: bold;
    }
    .status-In-Stock { background: #28a745; color: white; }
    .status-Assigned { background: #007bff; color: white; }
    .status-Maintenance { background: #ffc107; color: black; }
    .status-Scrap { background: #dc3545; color: white; }
</style>

<?php include '../includes/footer.php'; ?>