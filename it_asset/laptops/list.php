<?php
require_once '../config/db.php';

$database = new Database();
$db = $database->getConnection();

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$assigned_to = $_GET['assigned_to'] ?? '';
$department = $_GET['department'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$valid_limits = [10, 25, 50, 100, 200];
if (!in_array($limit, $valid_limits)) { $limit = 10; }
$offset = ($page - 1) * $limit;

$query = "SELECT *, laa.status as assign_status, laa.id as assignment_id, laa.assigned_at as assign_date FROM laptops LEFT JOIN asset_assignments laa ON laa.asset_type = 'laptop' AND laa.asset_id = laptops.id AND laa.status IN ('pending','accepted') WHERE 1=1";
$params = [];

if ($search) { $query .= " AND (asset_tag LIKE :search OR brand LIKE :search OR model LIKE :search OR serial_number LIKE :search OR location LIKE :search OR assigned_to LIKE :search)"; $params[':search'] = "%$search%"; }
if ($status) { $query .= " AND laptops.status = :status"; $params[':status'] = $status; }
if ($assigned_to) { $query .= " AND assigned_to LIKE :assigned_to"; $params[':assigned_to'] = "%$assigned_to%"; }
if ($department) { $query .= " AND department = :department"; $params[':department'] = $department; }

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportQuery = str_replace("LIMIT $offset, $limit", "", $query);
    $exportStmt = $db->prepare($exportQuery);
    foreach ($params as $k => $v) { $exportStmt->bindValue($k, $v); }
    $exportStmt->execute();
    $rows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laptops_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Asset Tag','Serial Number','Brand','Model','Processor','RAM','Storage','Storage Type','OS','Status','Department','Assigned To','Location','Purchase Date','Warranty Expiry','Notes']);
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
    COUNT(DISTINCT department) as total_departments,
    COUNT(DISTINCT assigned_to) as total_users,
    SUM(CASE WHEN warranty_expiry < CURDATE() THEN 1 ELSE 0 END) as expired_warranty,
    SUM(CASE WHEN warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_soon
FROM laptops";
$stats = $db->query($stats_query)->fetch(PDO::FETCH_ASSOC);

// Get department distribution
$dept_query = "SELECT department, COUNT(*) as count FROM laptops WHERE department IS NOT NULL GROUP BY department ORDER BY count DESC";
$dept_stmt = $db->query($dept_query);
$departments = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get brand distribution
$brand_query = "SELECT brand, COUNT(*) as count FROM laptops WHERE brand IS NOT NULL GROUP BY brand ORDER BY count DESC LIMIT 5";
$brand_stmt = $db->query($brand_query);
$brands = $brand_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent additions
$recent_query = "SELECT asset_tag, brand, model, created_at FROM laptops ORDER BY created_at DESC LIMIT 5";
$recent_stmt = $db->query($recent_query);
$recent_laptops = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate showing range
$start_from = ($page - 1) * $limit + 1;
$end_to = min($page * $limit, $total);
?>

<style>
    :root {
        --primary: #4f46e5;
        --primary-dark: #4338ca;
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
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    
    .stat-box.total::before { background: linear-gradient(135deg, #667eea, #764ba2); }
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
        background: linear-gradient(135deg, #667eea, #764ba2);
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
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
        font-size: 1rem;
        box-shadow: 0 4px 15px rgba(102,126,234,0.4);
    }
    
    .btn-add:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(102,126,234,0.5);
        color: white;
    }
    
    .btn-analytics {
        background: linear-gradient(135deg, #11998e, #38ef7d);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 50px;
        font-weight: 500;
        transition: all 0.3s;
        margin-right: 12px;
        box-shadow: 0 4px 15px rgba(17,153,142,0.3);
    }
    
    .btn-analytics:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(17,153,142,0.4);
        color: white;
    }
    
    .btn-export {
        background: linear-gradient(135deg, #f59e0b, #f97316);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
        font-size: 1rem;
        box-shadow: 0 4px 15px rgba(245,158,11,0.4);
    }
    
    .btn-export:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(245,158,11,0.5);
        color: white;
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
    .laptops-table {
        margin: 0;
    }
    
    .laptops-table thead th {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        font-weight: 600;
        padding: 15px;
        border: none;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .laptops-table tbody tr {
        transition: all 0.3s ease;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .laptops-table tbody tr:hover {
        background: linear-gradient(90deg, #f8f9fa 0%, #ffffff 100%);
        transform: scale(1.01);
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .laptops-table tbody td {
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
    
    /* Department Badges */
    .dept-badge {
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
        color: #3730a3;
    }
    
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
        background: linear-gradient(135deg, #667eea, #764ba2);
        border: none;
        color: white;
    }
    
    /* Entries Selector */
    .entries-selector {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .entries-selector select {
        width: auto;
        display: inline-block;
        border-radius: 8px;
        padding: 5px 10px;
        border: 1px solid #e5e7eb;
        background: white;
    }
    
    .table-info-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: #f8f9fa;
        border-bottom: 1px solid #e5e7eb;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .showing-info {
        color: #6b7280;
        font-size: 14px;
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
        
        .laptops-table thead th {
            font-size: 0.7rem;
            padding: 10px;
        }
        
        .laptops-table tbody td {
            padding: 10px;
            font-size: 0.8rem;
        }
        
        .table-info-bar {
            flex-direction: column;
            align-items: flex-start;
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
                    <i class="bi bi-laptop-fill" style="font-size: 3rem; opacity: 0.9;"></i>
                </div>
                <div>
                    <h2 class="mb-1" style="font-size: 1.8rem; font-weight: 700;">
                        Laptops Management
                    </h2>
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-shield-check"></i> Complete laptop asset tracking and management system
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
                <i class="bi bi-plus-circle"></i> Add New Laptop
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
        <i class="bi bi-laptop stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
        <div class="stat-label">Total Laptops</div>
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
        <i class="bi bi-person-check-fill stat-icon"></i>
        <div class="stat-value"><?php echo number_format($stats['assigned']); ?></div>
        <div class="stat-label">Assigned</div>
        <div class="stat-trend text-primary">
            <i class="bi bi-people-fill"></i> Currently in use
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
        <h6 class="mb-0"><i class="bi bi-funnel-fill"></i> Search & Filter Laptops</h6>
    </div>
    <div class="filter-section">
        <form method="GET">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by Asset, Brand, Model..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="In Stock" <?php echo $status == 'In Stock' ? 'selected' : ''; ?>>In Stock (<?php echo $stats['in_stock']; ?>)</option>
                        <option value="Assigned" <?php echo $status == 'Assigned' ? 'selected' : ''; ?>>Assigned (<?php echo $stats['assigned']; ?>)</option>
                        <option value="Maintenance" <?php echo $status == 'Maintenance' ? 'selected' : ''; ?>>Maintenance (<?php echo $stats['maintenance']; ?>)</option>
                        <option value="Scrap" <?php echo $status == 'Scrap' ? 'selected' : ''; ?>>Decommissioned (<?php echo $stats['scrap']; ?>)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        <?php foreach($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo $department == $dept['department'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['department']); ?> (<?php echo $dept['count']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="assigned_to" class="form-control" placeholder="Search by Assigned To..." value="<?php echo htmlspecialchars($assigned_to); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100" style="border-radius: 12px; background: linear-gradient(135deg, #667eea, #764ba2); border: none;">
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
                    <i class="bi bi-info-circle"></i> Total records: <strong><?php echo $total; ?></strong>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Laptops Table -->
<div class="dashboard-card animate-in">
    <div class="card-header-custom">
        <h6 class="mb-0"><i class="bi bi-table"></i> Laptops Inventory List</h6>
    </div>
    
    <!-- Table Info Bar with Show Entries Dropdown -->
    <div class="table-info-bar">
        <div class="entries-selector">
            <span>Show</span>
            <select name="limit" class="form-select form-select-sm" onchange="changeLimit(this.value)" style="width: 80px;">
                <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
            </select>
            <span>entries</span>
        </div>
        <div class="showing-info">
            Showing <strong><?php echo $start_from; ?></strong> to <strong><?php echo $end_to; ?></strong> of <strong><?php echo $total; ?></strong> entries
        </div>
    </div>
    
    <div class="p-0">
        <div class="table-responsive">
            <table class="table laptops-table mb-0">
                <thead>
                    <tr>
                        <th>Asset Tag</th>
                        <th>Brand & Model</th>
                        <th>Serial Number</th>
                        <th>Status</th>
                        <th>Assignment</th>
                        <th>Department</th>
                        <th>Assigned To</th>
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
                                <i class="bi bi-laptop"></i> <?php echo htmlspecialchars($row['brand']); ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($row['model']); ?></small>
                             </span>
                            <td>
                                <code><?php echo htmlspecialchars($row['serial_number']); ?></code>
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
                                <a href="../asset_tracking.php?type=laptop&id=<?php echo $row['id']; ?>" title="Track Asset" class="btn btn-sm btn-outline-info ms-1" style="padding:2px 6px;"><i class="bi bi-geo-alt"></i></a>
                             </span>
                            <td>
                                <?php if($row['department']): ?>
                                    <span class="dept-badge">
                                        <i class="bi bi-building"></i> <?php echo htmlspecialchars($row['department']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td>
                                <?php if($row['assigned_to']): ?>
                                    <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($row['assigned_to']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td>
                                <?php if($row['location']): ?>
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($row['location']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </span>
                            <td class="text-center">
                                <?php if(isAdmin()): ?>
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit Laptop">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="confirmDelete('delete.php?id=<?php echo $row['id']; ?>')" class="btn btn-sm btn-danger action-btn" title="Delete Laptop">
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
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">No laptops found in the inventory</p>
                                <?php if(isAdmin()): ?>
                                <a href="add.php" class="btn btn-primary btn-sm" style="border-radius: 10px;">
                                    <i class="bi bi-plus-circle"></i> Add Your First Laptop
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
            <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&assigned_to=<?php echo urlencode($assigned_to); ?>&department=<?php echo urlencode($department); ?>&limit=<?php echo $limit; ?>">
                <i class="bi bi-chevron-left"></i> Previous
            </a>
        </li>
        <?php endif; ?>
        
        <?php for($i = 1; $i <= $totalPages; $i++): ?>
            <?php if($i >= $page-2 && $i <= $page+2): ?>
            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&assigned_to=<?php echo urlencode($assigned_to); ?>&department=<?php echo urlencode($department); ?>&limit=<?php echo $limit; ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if($page < $totalPages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&assigned_to=<?php echo urlencode($assigned_to); ?>&department=<?php echo urlencode($department); ?>&limit=<?php echo $limit; ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<script>
// Function to change the number of entries per page
function changeLimit(limit) {
    var url = new URL(window.location.href);
    url.searchParams.set('limit', limit);
    url.searchParams.set('page', 1); // Reset to first page
    window.location.href = url.toString();
}

// Advanced Analytics Modal Chart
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

function printDetails(laptop) {
    var printWindow = window.open('', '_blank', 'width=900,height=700');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Laptop Details - ${laptop.asset_tag}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
            <style>
                body { padding: 30px; font-family: 'Segoe UI', Arial, sans-serif; }
                .header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #667eea; }
                .details-table { width: 100%; margin-top: 20px; }
                .label { font-weight: bold; background: linear-gradient(135deg, #f8f9fa, #e9ecef); width: 35%; }
                .header h2 { color: #667eea; }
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
                    <h4 class="mt-2">Laptop Asset Details</h4>
                    <hr>
                </div>
                <table class="table table-bordered details-table">
                    <tr><td class="label">Asset Tag:</td><td><strong>${laptop.asset_tag}</strong></td></tr>
                    <tr><td class="label">Serial Number:</td><td>${laptop.serial_number}</td></tr>
                    <tr><td class="label">Brand:</td><td>${laptop.brand}</td></tr>
                    <tr><td class="label">Model:</td><td>${laptop.model}</td></tr>
                    <tr><td class="label">Processor:</td><td>${laptop.processor || 'N/A'}</td></tr>
                    <tr><td class="label">RAM:</td><td>${laptop.ram || 'N/A'}</td></tr>
                    <tr><td class="label">Storage:</td><td>${laptop.storage || 'N/A'} ${laptop.storage_type || ''}</td></tr>
                    <tr><td class="label">Operating System:</td><td>${laptop.operating_system || 'N/A'}</td></tr>
                    <tr><td class="label">Status:</td><td><span class="badge bg-${laptop.status == 'In Stock' ? 'success' : (laptop.status == 'Assigned' ? 'primary' : (laptop.status == 'Maintenance' ? 'warning' : 'danger'))}">${laptop.status}</span></td></tr>
                    <tr><td class="label">Department:</td><td>${laptop.department || 'N/A'}</td></tr>
                    <tr><td class="label">Assigned To:</td><td>${laptop.assigned_to || 'N/A'}</td></tr>
                    <tr><td class="label">Location:</td><td>${laptop.location || 'N/A'}</td></tr>
                    <tr><td class="label">Purchase Date:</td><td>${laptop.purchase_date || 'N/A'}</td></tr>
                    <tr><td class="label">Warranty Expiry:</td><td>${laptop.warranty_expiry || 'N/A'}</td></tr>
                    <tr><td class="label">Notes:</td><td>${laptop.notes || 'N/A'}</td></tr>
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

<!-- Advanced Analytics Modal -->
<div class="modal fade analytics-modal" id="analyticsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none;">
                <h5 class="modal-title">
                    <i class="bi bi-graph-up"></i> Laptop Analytics Dashboard
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 25px;">
                <!-- Summary Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: linear-gradient(135deg, #667eea20, #764ba220);">
                                <i class="bi bi-laptop fs-1" style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; background-clip: text; color: transparent;"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                            <small class="text-muted">Total Laptops</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #10b98120;">
                                <i class="bi bi-building fs-1 text-success"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['total_departments']; ?></h3>
                            <small class="text-muted">Departments</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #3b82f620;">
                                <i class="bi bi-people fs-1 text-info"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['total_users']; ?></h3>
                            <small class="text-muted">Users Assigned</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="text-center">
                            <div class="stat-circle" style="background: #f59e0b20;">
                                <i class="bi bi-calendar fs-1 text-warning"></i>
                            </div>
                            <h3 class="mb-0"><?php echo $stats['expiring_soon']; ?></h3>
                            <small class="text-muted">Warranty Expiring</small>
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
                        <h6 class="mb-3"><i class="bi bi-building-fill"></i> Department Distribution</h6>
                        <div style="max-height: 250px; overflow-y: auto;">
                            <?php foreach($departments as $dept): ?>
                            <div class="dist-item">
                                <span><i class="bi bi-people-fill"></i> <?php echo htmlspecialchars($dept['department']); ?></span>
                                <div class="dist-bar">
                                    <div class="dist-fill" style="width: <?php echo ($dept['count'] / $stats['total']) * 100; ?>%; background: linear-gradient(90deg, #3b82f6, #60a5fa);"></div>
                                </div>
                                <span class="badge bg-secondary" style="border-radius: 10px;"><?php echo $dept['count']; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Brand Distribution -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-tag-fill"></i> Top Brands</h6>
                        <?php foreach($brands as $brand): ?>
                        <div class="dist-item">
                            <span><i class="bi bi-laptop-fill"></i> <?php echo htmlspecialchars($brand['brand']); ?></span>
                            <div class="dist-bar">
                                <div class="dist-fill" style="width: <?php echo ($brand['count'] / $stats['total']) * 100; ?>%; background: linear-gradient(90deg, #10b981, #34d399);"></div>
                            </div>
                            <span class="badge bg-success" style="border-radius: 10px;"><?php echo $brand['count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-clock-history"></i> Recent Additions</h6>
                        <div class="list-group" style="border-radius: 12px; overflow: hidden;">
                            <?php foreach($recent_laptops as $recent): ?>
                            <div class="list-group-item" style="border-left: 3px solid #667eea;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><i class="bi bi-laptop"></i> <?php echo htmlspecialchars($recent['asset_tag']); ?></strong>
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
                
                <!-- Warranty Alert -->
                <?php if($stats['expired_warranty'] > 0 || $stats['expiring_soon'] > 0): ?>
                <div class="alert alert-warning" style="border-radius: 15px; border-left: 4px solid #f59e0b;">
                    <i class="bi bi-exclamation-triangle-fill"></i> <strong>Warranty Alert:</strong>
                    <?php if($stats['expired_warranty'] > 0): ?>
                        <span class="badge bg-danger"><?php echo $stats['expired_warranty']; ?></span> laptops have expired warranty. 
                    <?php endif; ?>
                    <?php if($stats['expiring_soon'] > 0): ?>
                        <span class="badge bg-warning"><?php echo $stats['expiring_soon']; ?></span> laptops warranty expiring soon.
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer" style="background: #f8f9fa;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()" style="border-radius: 10px; background: linear-gradient(135deg, #667eea, #764ba2); border: none;">
                    <i class="bi bi-printer"></i> Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>