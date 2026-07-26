<?php
require_once '../config/db.php';

$database = new Database();
$db = $database->getConnection();

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$device_type = $_GET['device_type'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "SELECT *, aaa.status as assign_status, aaa.id as assignment_id, aaa.assigned_at as assign_date FROM av_systems LEFT JOIN asset_assignments aaa ON aaa.asset_type = 'av' AND aaa.asset_id = av_systems.id AND aaa.status IN ('pending','accepted') WHERE 1=1";
$params = [];

if ($search) { $query .= " AND (asset_tag LIKE :search OR brand LIKE :search OR model LIKE :search OR location LIKE :search)"; $params[':search'] = "%$search%"; }
if ($status) { $query .= " AND av_systems.status = :status"; $params[':status'] = $status; }
if ($device_type) { $query .= " AND av_type = :device_type"; $params[':device_type'] = $device_type; }

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportQuery = str_replace("LIMIT $offset, $limit", "", $query);
    $exportStmt = $db->prepare($exportQuery);
    foreach ($params as $k => $v) { $exportStmt->bindValue($k, $v); }
    $exportStmt->execute();
    $rows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="av_systems_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Asset Tag','Brand','Model','AV Type','Screen Size','Resolution','Department','Location','Status','Purchase Date','Warranty Expiry','Notes']);
    foreach ($rows as $r) { fputcsv($out, array_values($r)); }
    fclose($out); exit;
}

include '../includes/header.php';

$countQuery = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) { $countStmt->bindValue($key, $value); }
$countStmt->execute();
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($total / $limit);

$query .= " ORDER BY created_at DESC LIMIT $offset, $limit";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) { $stmt->bindValue($key, $value); }
$stmt->execute();

// Get comprehensive statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'In Stock' THEN 1 ELSE 0 END) as in_stock,
    SUM(CASE WHEN status = 'Assigned' THEN 1 ELSE 0 END) as assigned,
    SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) as maintenance,
    SUM(CASE WHEN status = 'Scrap' THEN 1 ELSE 0 END) as scrap,
    SUM(CASE WHEN av_type = 'Projector' THEN 1 ELSE 0 END) as projector_count,
    SUM(CASE WHEN av_type = 'TV' THEN 1 ELSE 0 END) as tv_count,
    SUM(CASE WHEN av_type = 'VC Device' THEN 1 ELSE 0 END) as vc_count,
    COUNT(DISTINCT location) as total_locations
FROM av_systems";
$stats = $db->query($stats_query)->fetch(PDO::FETCH_ASSOC);

// Get device type distribution
$type_query = "SELECT av_type as device_type, COUNT(*) as count FROM av_systems GROUP BY av_type ORDER BY count DESC";
$type_stmt = $db->query($type_query);
$device_types = $type_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get brand distribution
$brand_query = "SELECT brand, COUNT(*) as count FROM av_systems WHERE brand IS NOT NULL GROUP BY brand ORDER BY count DESC LIMIT 5";
$brand_stmt = $db->query($brand_query);
$brands = $brand_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent additions
$recent_query = "SELECT asset_tag, brand, model, av_type as device_type, created_at FROM av_systems ORDER BY created_at DESC LIMIT 5";
$recent_stmt = $db->query($recent_query);
$recent_devices = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get location distribution
$room_query = "SELECT location as assigned_room, COUNT(*) as count FROM av_systems WHERE location IS NOT NULL GROUP BY location ORDER BY count DESC LIMIT 5";
$room_stmt = $db->query($room_query);
$rooms = $room_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    :root {
        --primary: #f59e0b;
        --primary-dark: #d97706;
        --success: #10b981;
        --success-dark: #059669;
        --warning: #f59e0b;
        --warning-dark: #d97706;
        --danger: #ef4444;
        --danger-dark: #dc2626;
        --info: #3b82f6;
        --info-dark: #2563eb;
        --dark: #1f2937;
        --light: #f3f4f6;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 400px;
        height: 400px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        animation: float 6s ease-in-out infinite;
        pointer-events: none;
    }
    
    .page-header::after {
        content: '';
        position: absolute;
        bottom: -30%;
        left: -10%;
        width: 300px;
        height: 300px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        animation: float 8s ease-in-out infinite reverse;
        pointer-events: none;
    }

    .page-header .row { position: relative; z-index: 2; }
    
    @keyframes float {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(10deg); }
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-box {
        background: white;
        border-radius: 20px;
        padding: 20px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.05);
    }
    
    .stat-box:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    }
    
    .stat-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 5px;
        height: 100%;
        border-radius: 20px 0 0 20px;
    }
    
    .stat-box.total::before { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .stat-box.instock::before { background: var(--success); }
    .stat-box.assigned::before { background: var(--info); }
    .stat-box.maintenance::before { background: var(--warning); }
    .stat-box.scrap::before { background: var(--danger); }
    
    .stat-icon {
        position: absolute;
        right: 20px;
        top: 20px;
        font-size: 2.5rem;
        opacity: 0.1;
    }
    
    .stat-value {
        font-size: 2.2rem;
        font-weight: 800;
        margin-bottom: 8px;
        background: linear-gradient(135deg, #f59e0b, #d97706);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .stat-box.instock .stat-value { background: linear-gradient(135deg, var(--success), var(--success-dark)); -webkit-background-clip: text; background-clip: text; }
    .stat-box.assigned .stat-value { background: linear-gradient(135deg, var(--info), var(--info-dark)); -webkit-background-clip: text; background-clip: text; }
    .stat-box.maintenance .stat-value { background: linear-gradient(135deg, var(--warning), var(--warning-dark)); -webkit-background-clip: text; background-clip: text; }
    .stat-box.scrap .stat-value { background: linear-gradient(135deg, var(--danger), var(--danger-dark)); -webkit-background-clip: text; background-clip: text; }
    
    .stat-label {
        color: #6b7280;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-weight: 600;
    }
    
    .stat-trend {
        font-size: 0.7rem;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #e5e7eb;
    }
    
    /* Dashboard Cards */
    .dashboard-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 25px;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .dashboard-card:hover {
        box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    }
    
    .card-header-custom {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 18px 25px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .card-header-custom h6 {
        font-weight: 700;
        color: var(--dark);
    }
    
    /* Button Styles */
    .btn-add {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
        font-size: 1rem;
        box-shadow: 0 4px 15px rgba(245,158,11,0.4);
    }
    
    .btn-add:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(245,158,11,0.5);
        color: white;
    }
    
    .btn-analytics {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 50px;
        font-weight: 500;
        transition: all 0.3s;
        margin-right: 12px;
        box-shadow: 0 4px 15px rgba(102,126,234,0.3);
    }
    
    .btn-analytics:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102,126,234,0.4);
        color: white;
    }
    
    .btn-export {
        background: linear-gradient(135deg, #ffffff, #f1f5f9);
        color: #d97706;
        border: 2px solid rgba(255,255,255,0.6);
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
        font-size: 1rem;
        box-shadow: 0 4px 15px rgba(255,255,255,0.3);
    }
    
    .btn-export:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(255,255,255,0.4);
        background: linear-gradient(135deg, #ffffff, #e2e8f0);
        color: #b45309;
    }
    
    /* Filter Section */
    .filter-section {
        padding: 25px;
    }
    
    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 10px 15px;
        transition: all 0.3s;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    
    .input-group-text {
        border-radius: 12px 0 0 12px;
        background: white;
        border-right: none;
    }
    
    .input-group .form-control {
        border-radius: 0 12px 12px 0;
        border-left: none;
    }
    
    /* Table Styles */
    .av-table {
        margin: 0;
    }
    
    .av-table thead th {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
        font-weight: 600;
        padding: 15px;
        border: none;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .av-table tbody tr {
        transition: all 0.3s ease;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .av-table tbody tr:hover {
        background: linear-gradient(90deg, #f8f9fa 0%, #ffffff 100%);
        transform: scale(1.01);
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .av-table tbody td {
        padding: 15px;
        vertical-align: middle;
    }
    
    /* Status Badges */
    .status-badge {
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .status-In-Stock { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; }
    .status-Assigned { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1e40af; }
    .status-Maintenance { background: linear-gradient(135deg, #fed7aa, #fde68a); color: #92400e; }
    .status-Scrap { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #991b1b; }
    
    /* Device Type Badges */
    .type-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .type-projector { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); color: #3730a3; }
    .type-tv { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; }
    .type-vc { background: linear-gradient(135deg, #fed7aa, #fde68a); color: #92400e; }
    
    /* Action Buttons */
    .action-btn {
        padding: 6px 12px;
        margin: 0 3px;
        border-radius: 10px;
        transition: all 0.3s;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
    }
    
    .view-only-badge {
        background: #e5e7eb;
        color: #6b7280;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    
    /* Pagination */
    .pagination {
        gap: 5px;
    }
    
    .page-link {
        border-radius: 12px;
        padding: 8px 16px;
        color: var(--primary);
        border: 1px solid #e5e7eb;
        transition: all 0.3s;
    }
    
    .page-link:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-2px);
    }
    
    .page-item.active .page-link {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        border: none;
        color: white;
    }
    
    /* Modal Styles */
    .analytics-modal .modal-dialog {
        max-width: 900px;
    }
    
    .modal-header {
        border-radius: 20px 20px 0 0;
    }
    
    .stat-circle {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        transition: all 0.3s;
    }
    
    .stat-circle:hover {
        transform: scale(1.1);
    }
    
    /* Distribution Items */
    .dist-item {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s;
    }
    
    .dist-item:hover {
        background: #f8f9fa;
        transform: translateX(5px);
    }
    
    .dist-bar {
        flex: 1;
        margin: 0 12px;
        height: 6px;
        background: #e5e7eb;
        border-radius: 3px;
        overflow: hidden;
    }
    
    .dist-fill {
        height: 100%;
        border-radius: 3px;
        transition: width 0.8s ease;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .stat-value {
            font-size: 1.5rem;
        }
        
        .page-header {
            padding: 20px;
        }
        
        .btn-add, .btn-analytics {
            padding: 8px 16px;
            font-size: 0.8rem;
        }
        
        .av-table thead th {
            font-size: 0.7rem;
            padding: 10px;
        }
        
        .av-table tbody td {
            padding: 10px;
            font-size: 0.8rem;
        }
    }
    
    /* Animations */
    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .animate-in {
        animation: slideInUp 0.6s ease-out;
    }
    
    .stat-box {
        animation: fadeIn 0.5s ease-out;
        animation-fill-mode: both;
    }
    
    .stat-box:nth-child(1) { animation-delay: 0.1s; }
    .stat-box:nth-child(2) { animation-delay: 0.2s; }
    .stat-box:nth-child(3) { animation-delay: 0.3s; }
    .stat-box:nth-child(4) { animation-delay: 0.4s; }
    .stat-box:nth-child(5) { animation-delay: 0.5s; }
</style>

<!-- Page Header with Add Button on Right -->
<div class="page-header animate-in">
    <div class="row align-items-center">
        <div class="col-lg-7">
            <div class="d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-tv-fill" style="font-size: 3rem; opacity: 0.9;"></i>
                </div>
                <div>
                    <h2 class="mb-1" style="font-size: 1.8rem; font-weight: 700;">
                        AV Systems Management
                    </h2>
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-shield-check"></i> Complete AV equipment tracking and management system
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-5 d-flex justify-content-lg-end align-items-center flex-wrap gap-2 mt-3 mt-lg-0">
            <button type="button" class="btn btn-analytics" data-bs-toggle="modal" data-bs-target="#analyticsModal">
                <i class="bi bi-graph-up"></i> Analytics
            </button>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['export'=>'csv'])); ?>" class="btn btn-export">
                <i class="bi bi-download"></i> Export CSV
            </a>
            <?php if(isAdmin()): ?>
            <a href="add.php" class="btn btn-add">
                <i class="bi bi-plus-circle"></i> Add AV Device
            </a>
            <?php else: ?>
            <span class="view-only-badge">
                <i class="bi bi-eye"></i> View Only Mode
            </span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Statistics Dashboard -->
<div class="stats-grid animate-in">
    <div class="stat-box total" onclick="window.location.href='list.php'">
        <i class="bi bi-tv stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
        <div class="stat-label">Total AV Devices</div>
        <div class="stat-trend text-muted">
            <i class="bi bi-database"></i> In inventory
        </div>
    </div>
    
    <div class="stat-box instock" onclick="window.location.href='?status=In Stock'">
        <i class="bi bi-box-seam stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['in_stock']); ?></div>
        <div class="stat-label">In Stock</div>
        <div class="stat-trend text-success">
            <i class="bi bi-check-circle-fill"></i> Available for deployment
        </div>
    </div>
    
    <div class="stat-box assigned" onclick="window.location.href='?status=Assigned'">
        <i class="bi bi-easel stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['assigned']); ?></div>
        <div class="stat-label">Assigned</div>
        <div class="stat-trend text-primary">
            <i class="bi bi-building-fill"></i> Currently in use
        </div>
    </div>
    
    <div class="stat-box maintenance" onclick="window.location.href='?status=Maintenance'">
        <i class="bi bi-tools stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['maintenance']); ?></div>
        <div class="stat-label">Maintenance</div>
        <div class="stat-trend text-warning">
            <i class="bi bi-gear-fill"></i> Under repair
        </div>
    </div>
    
    <div class="stat-box scrap" onclick="window.location.href='?status=Scrap'">
        <i class="bi bi-trash-fill stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['scrap']); ?></div>
        <div class="stat-label">Decommissioned</div>
        <div class="stat-trend text-danger">
            <i class="bi bi-exclamation-triangle-fill"></i> Decommissioned
        </div>
    </div>
</div>

<!-- Search and Filter Section -->
<div class="dashboard-card animate-in">
    <div class="card-header-custom">
        <h6 class="mb-0"><i class="bi bi-funnel-fill"></i> Search & Filter AV Devices</h6>
    </div>
    <div class="filter-section">
        <form method="GET">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by Asset Tag, Brand, Room..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="device_type" class="form-select">
                        <option value="">All Device Types</option>
                        <option value="Projector" <?php echo $device_type == 'Projector' ? 'selected' : ''; ?>>Projector (<?php echo $stats['projector_count']; ?>)</option>
                        <option value="TV" <?php echo $device_type == 'TV' ? 'selected' : ''; ?>>TV (<?php echo $stats['tv_count']; ?>)</option>
                        <option value="VC Device" <?php echo $device_type == 'VC Device' ? 'selected' : ''; ?>>Video Conference (<?php echo $stats['vc_count']; ?>)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="In Stock" <?php echo $status == 'In Stock' ? 'selected' : ''; ?>>In Stock (<?php echo $stats['in_stock']; ?>)</option>
                        <option value="Assigned" <?php echo $status == 'Assigned' ? 'selected' : ''; ?>>Assigned (<?php echo $stats['assigned']; ?>)</option>
                        <option value="Maintenance" <?php echo $status == 'Maintenance' ? 'selected' : ''; ?>>Maintenance (<?php echo $stats['maintenance']; ?>)</option>
                        <option value="Scrap" <?php echo $status == 'Scrap' ? 'selected' : ''; ?>>Decommissioned (<?php echo $stats['scrap']; ?>)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100" style="border-radius: 12px; background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                        <i class="bi bi-filter"></i> Apply Filters
                    </button>
                </div>
            </div>
        </form>
        
        <div class="row mt-3">
            <div class="col-12">
                <a href="list.php" class="btn btn-sm btn-outline-secondary" style="border-radius: 10px;">
                    <i class="bi bi-arrow-repeat"></i> Clear All Filters
                </a>
                <span class="text-muted ms-2">
                    <i class="bi bi-info-circle"></i> Showing <strong><?php echo $stmt->rowCount(); ?></strong> of <strong><?php echo $total; ?></strong> AV devices
                </span>
            </div>
        </div>
    </div>
</div>

<!-- AV Systems Table -->
<div class="dashboard-card animate-in">
    <div class="card-header-custom">
        <h6 class="mb-0"><i class="bi bi-table"></i> AV Systems Inventory List</h6>
    </div>
    <div class="p-0">
        <div class="table-responsive">
            <table class="table av-table mb-0">
                <thead>
                    <tr>
                        <th>Asset Tag</th>
                        <th>Device Type</th>
                        <th>Brand & Model</th>
                        <th>Screen Size</th>
                        <th>Resolution</th>
                        <th>Status</th>
                        <th>Assignment</th>
                        <th>Department</th>
                        <th>Location</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($stmt->rowCount() > 0): ?>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td>
                                <strong><i class="bi bi-tag"></i> <?php echo htmlspecialchars($row['asset_tag']); ?></strong>
                             </span>
                            <td>
                                <span class="type-badge type-<?php echo strtolower(str_replace(' ', '', $row['av_type'] == 'VC Device' ? 'vc' : $row['av_type'])); ?>">
                                    <i class="bi bi-<?php echo $row['av_type'] == 'Projector' ? 'film' : ($row['av_type'] == 'TV' ? 'tv' : 'camera-video'); ?>"></i>
                                    <?php echo htmlspecialchars($row['av_type']); ?>
                                </span>
                             </span>
                            <td>
                                <i class="bi bi-device-desktop"></i> <?php echo htmlspecialchars($row['brand']); ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($row['model']); ?></small>
                             </span>
                            <td>
                                <?php if($row['resolution']): ?>
                                    <code><?php echo htmlspecialchars($row['resolution']); ?></code>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td>
                                <?php if($row['screen_size']): ?>
                                    <small><?php echo htmlspecialchars($row['screen_size']); ?></small>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td>
                                <span class="status-badge status-<?php echo htmlspecialchars(str_replace(' ', '-', $row['status']), ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                             </span>
                            <td>
                                <?php if(!empty($row['assign_status']) && $row['assign_status'] == 'pending'): ?>
                                    <span class="badge bg-warning text-dark" style="border-radius:10px;font-size:10px;"><i class="bi bi-hourglass-split"></i> Pending Acceptance</span>
                                <?php elseif(!empty($row['assign_status']) && $row['assign_status'] == 'accepted'): ?>
                                    <span class="badge bg-success" style="border-radius:10px;font-size:10px;"><i class="bi bi-check-circle"></i> Accepted <small>(<?php echo date('M d', strtotime($row['assign_date'])); ?>)</small></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary" style="border-radius:10px;font-size:10px;"><i class="bi bi-dash-circle"></i> Not Assigned</span>
                                <?php endif; ?>
                                <a href="../asset_tracking.php?type=av&id=<?php echo $row['id']; ?>" title="Track Asset" class="btn btn-sm btn-outline-info ms-1" style="padding:2px 6px;"><i class="bi bi-geo-alt"></i></a>
                             </span>
                            <td>
                                <?php if($row['location']): ?>
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($row['location']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td>
                                <?php if($row['department']): ?>
                                    <i class="bi bi-building"></i> <?php echo htmlspecialchars($row['department']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td class="text-center">
                                <?php if(isAdmin()): ?>
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit AV Device">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="confirmDelete('delete.php?id=<?php echo $row['id']; ?>')" class="btn btn-sm btn-danger action-btn" title="Delete AV Device">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php endif; ?>
                                <button onclick="printDetails(<?php echo htmlspecialchars(json_encode($row, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)" class="btn btn-sm btn-info action-btn" title="Print Details">
                                    <i class="bi bi-printer"></i>
                                </button>
                             </span>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">No AV devices found in the inventory</p>
                                <?php if(isAdmin()): ?>
                                <a href="add.php" class="btn btn-primary btn-sm" style="border-radius: 10px; background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                                    <i class="bi bi-plus-circle"></i> Add Your First AV Device
                                </a>
                                <?php endif; ?>
                             </span>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if($totalPages > 1): ?>
<nav class="mt-4 animate-in">
    <ul class="pagination justify-content-center">
        <?php if($page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&device_type=<?php echo urlencode($device_type); ?>">
                <i class="bi bi-chevron-left"></i> Previous
            </a>
        </li>
        <?php endif; ?>
        
        <?php for($i = 1; $i <= $totalPages; $i++): ?>
            <?php if($i >= $page-2 && $i <= $page+2): ?>
            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&device_type=<?php echo urlencode($device_type); ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if($page < $totalPages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&device_type=<?php echo urlencode($device_type); ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<!-- Advanced Analytics Modal -->
<div class="modal fade analytics-modal" id="analyticsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; border: none;">
                <h5 class="modal-title">
                    <i class="bi bi-graph-up"></i> AV Systems Analytics Dashboard
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 25px;">
                <!-- Summary Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: linear-gradient(135deg, #f59e0b20, #d9770620);">
                                <i class="bi bi-tv fs-1" style="background: linear-gradient(135deg, #f59e0b, #d97706); -webkit-background-clip: text; background-clip: text; color: transparent;"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                            <small class="text-muted">Total Devices</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #10b98120;">
                                <i class="bi bi-film fs-1 text-primary"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['projector_count']; ?></h3>
                            <small class="text-muted">Projectors</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #3b82f620;">
                                <i class="bi bi-tv fs-1 text-info"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['tv_count']; ?></h3>
                            <small class="text-muted">TVs</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #8b5cf620;">
                                <i class="bi bi-camera-video fs-1 text-purple"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['vc_count']; ?></h3>
                            <small class="text-muted">VC Devices</small>
                        </div>
                    </div>
                </div>
                
                <!-- Status Distribution Chart -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-pie-chart-fill"></i> Status Distribution</h6>
                        <canvas id="statusChart" height="200"></canvas>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-building-fill"></i> Location Distribution</h6>
                        <div style="max-height: 250px; overflow-y: auto;">
                            <?php foreach($rooms as $room): ?>
                            <div class="dist-item">
                                <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($room['assigned_room']); ?></span>
                                <div class="dist-bar">
                                    <div class="dist-fill" style="width: <?php echo ($room['count'] / $stats['total']) * 100; ?>%; background: linear-gradient(90deg, #f59e0b, #d97706);"></div>
                                </div>
                                <span class="badge bg-warning" style="border-radius: 10px;"><?php echo $room['count']; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Device Type Distribution -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-tag-fill"></i> Device Type Distribution</h6>
                        <?php foreach($device_types as $type): ?>
                        <div class="dist-item">
                            <span><i class="bi bi-<?php echo $type['device_type'] == 'Projector' ? 'film' : ($type['device_type'] == 'TV' ? 'tv' : 'camera-video'); ?>"></i> <?php echo htmlspecialchars($type['device_type']); ?></span>
                            <div class="dist-bar">
                                <div class="dist-fill" style="width: <?php echo ($type['count'] / $stats['total']) * 100; ?>%; background: linear-gradient(90deg, #667eea, #764ba2);"></div>
                            </div>
                            <span class="badge bg-primary" style="border-radius: 10px;"><?php echo $type['count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-clock-history"></i> Recent Additions</h6>
                        <div class="list-group" style="border-radius: 12px; overflow: hidden;">
                            <?php foreach($recent_devices as $recent): ?>
                            <div class="list-group-item" style="border-left: 3px solid #f59e0b;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><i class="bi bi-<?php echo $recent['device_type'] == 'Projector' ? 'film' : ($recent['device_type'] == 'TV' ? 'tv' : 'camera-video'); ?>"></i> <?php echo htmlspecialchars($recent['asset_tag']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($recent['brand'] . ' ' . $recent['model']); ?></small>
                                    </div>
                                    <small class="text-muted"><i class="bi bi-calendar"></i> <?php echo date('M d, Y', strtotime($recent['created_at'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Brand Distribution -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <h6 class="mb-3"><i class="bi bi-star-fill"></i> Top Brands</h6>
                        <div class="row">
                            <?php foreach($brands as $brand): ?>
                            <div class="col-md-6 mb-2">
                                <div class="dist-item">
                                    <span><i class="bi bi-trophy"></i> <?php echo htmlspecialchars($brand['brand']); ?></span>
                                    <div class="dist-bar">
                                        <div class="dist-fill" style="width: <?php echo ($brand['count'] / $stats['total']) * 100; ?>%; background: linear-gradient(90deg, #10b981, #34d399);"></div>
                                    </div>
                                    <span class="badge bg-success" style="border-radius: 10px;"><?php echo $brand['count']; ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Location Summary -->
                <div class="alert alert-info" style="border-radius: 15px; border-left: 4px solid #3b82f6;">
                    <i class="bi bi-info-circle-fill"></i> <strong>Facility Overview:</strong>
                    <div class="row mt-2">
                        <div class="col-6">
                            <small>Total Locations:</small>
                            <h5 class="mb-0"><?php echo $stats['total_locations']; ?></h5>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8f9fa;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()" style="border-radius: 10px; background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                    <i class="bi bi-printer"></i> Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Status Distribution Chart
const ctx = document.getElementById('statusChart')?.getContext('2d');
if(ctx) {
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['In Stock', 'Assigned', 'Maintenance', 'Decommissioned'],
            datasets: [{
                data: [
                    <?php echo $stats['in_stock']; ?>,
                    <?php echo $stats['assigned']; ?>,
                    <?php echo $stats['maintenance']; ?>,
                    <?php echo $stats['scrap']; ?>
                ],
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 15,
                cutout: '60%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { 
                        font: { size: 11, weight: '600' },
                        padding: 15,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = <?php echo $stats['total']; ?>;
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    },
                    backgroundColor: '#1f2937',
                    titleColor: '#fff',
                    bodyColor: '#e5e7eb',
                    padding: 12,
                    cornerRadius: 8
                }
            }
        }
    });
}

function printDetails(device) {
    var printWindow = window.open('', '_blank', 'width=900,height=700');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>AV System Details - ${device.asset_tag}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
            <style>
                body { padding: 30px; font-family: 'Segoe UI', Arial, sans-serif; }
                .header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #f59e0b; }
                .details-table { width: 100%; margin-top: 20px; }
                .label { font-weight: bold; background: linear-gradient(135deg, #f8f9fa, #e9ecef); width: 35%; }
                .header h2 { color: #f59e0b; }
                @media print {
                    body { margin: 0; padding: 15px; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2><i class="bi bi-building"></i> INNOVATIONS IT MANAGEMENT SYSTEM</h2>
                    <h4 class="mt-2">AV System Asset Details</h4>
                    <hr>
                </div>
                <table class="table table-bordered details-table">
                    <tr><td class="label">Asset Tag:</td><td><strong>${device.asset_tag}</strong></td></tr>
                    <tr><td class="label">Device Type:</span><td>${device.device_type || device.av_type}</span></tr>
                    <tr><td class="label">Brand:</span><td>${device.brand}</span></tr>
                    <tr><td class="label">Model:</span><td>${device.model}</span></tr>
                    <tr><td class="label">Screen Size:</span><td>${device.screen_size || 'N/A'}</span></tr>
                    <tr><td class="label">Resolution:</span><td>${device.resolution || 'N/A'}</span></tr>
                    <tr><td class="label">Status:</span><td><span class="badge bg-${device.status == 'In Stock' ? 'success' : (device.status == 'Assigned' ? 'primary' : (device.status == 'Maintenance' ? 'warning' : 'danger'))}">${device.status}</span></span></tr>
                    <tr><td class="label">Location:</span><td>${device.location || 'N/A'}</span></tr>
                    <tr><td class="label">Notes:</span><td>${device.notes || 'N/A'}</span></tr>
                </table>
                <div class="text-center mt-4 no-print">
                    <button onclick="window.print()" class="btn btn-primary">Print</button>
                    <button onclick="window.close()" class="btn btn-secondary">Close</button>
                </div>
                <div class="text-center mt-4">
                    <small>Printed on: ${new Date().toLocaleString()}</small>
                </div>
            </div>
            <script>
                setTimeout(function() { window.print(); }, 500);
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}
</script>

<?php include '../includes/footer.php'; ?>