<?php
require_once 'config/db.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

if (isset($_GET['export'])) {
    $type = $_GET['export'];
    require_once 'config/export.php';

    switch ($type) {
        case 'all_assets':
            $query = "SELECT 'laptop' as type, asset_tag, serial_number, brand, model, status, department, assigned_to, location, purchase_date, warranty_expiry FROM laptops
                      UNION ALL
                      SELECT 'printer', asset_tag, serial_number, brand, model, status, department, assigned_to, location, purchase_date, warranty_expiry FROM printers
                      UNION ALL
                      SELECT 'network', asset_tag, NULL, brand, model, status, department, NULL, location, purchase_date, warranty_expiry FROM networks
                      UNION ALL
                      SELECT 'av_system', asset_tag, NULL, brand, model, status, department, NULL, location, purchase_date, warranty_expiry FROM av_systems
                      UNION ALL
                      SELECT 'desktop', asset_tag, serial_number, brand, model, status, department, assigned_to, location, purchase_date, warranty_expiry FROM desktops
                      ORDER BY type, asset_tag";
            $stmt = $db->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="all_assets_' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Type', 'Asset Tag', 'Serial Number', 'Brand', 'Model', 'Status', 'Department', 'Assigned To', 'Location', 'Purchase Date', 'Warranty Expiry']);
            foreach ($rows as $r) { fputcsv($out, array_values($r)); }
            fclose($out);
            exit;

        case 'warranty':
            $query = "SELECT type, asset_tag, brand, model, warranty_expiry, DATEDIFF(warranty_expiry, CURDATE()) as days_left FROM (
                        SELECT 'laptop' as type, asset_tag, brand, model, warranty_expiry FROM laptops WHERE warranty_expiry IS NOT NULL
                        UNION ALL SELECT 'printer', asset_tag, brand, model, warranty_expiry FROM printers WHERE warranty_expiry IS NOT NULL
                        UNION ALL SELECT 'network', asset_tag, brand, model, warranty_expiry FROM networks WHERE warranty_expiry IS NOT NULL
                        UNION ALL SELECT 'av', asset_tag, brand, model, warranty_expiry FROM av_systems WHERE warranty_expiry IS NOT NULL
                        UNION ALL SELECT 'desktop', asset_tag, brand, model, warranty_expiry FROM desktops WHERE warranty_expiry IS NOT NULL
                      ) as all_assets ORDER BY warranty_expiry ASC";
            $stmt = $db->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="warranty_report_' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Type', 'Asset Tag', 'Brand', 'Model', 'Warranty Expiry', 'Days Left']);
            foreach ($rows as $r) { fputcsv($out, array_values($r)); }
            fclose($out);
            exit;

        case 'status':
            $modules = ['laptops', 'printers', 'networks', 'av_systems', 'desktops'];
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="status_report_' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Module', 'Status', 'Count']);
            foreach ($modules as $mod) {
                $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM $mod GROUP BY status");
                $stmt->execute();
                while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    fputcsv($out, [ucwords(str_replace('_', ' ', $mod)), $r['status'], $r['count']]);
                }
            }
            fclose($out);
            exit;

        case 'department':
            $query = "SELECT type, department, COUNT(*) as count FROM (
                        SELECT 'laptop' as type, department FROM laptops WHERE department IS NOT NULL
                        UNION ALL SELECT 'printer', department FROM printers WHERE department IS NOT NULL
                        UNION ALL SELECT 'network', department FROM networks WHERE department IS NOT NULL
                        UNION ALL SELECT 'av', department FROM av_systems WHERE department IS NOT NULL
                        UNION ALL SELECT 'desktop', department FROM desktops WHERE department IS NOT NULL
                      ) as all_assets GROUP BY type, department ORDER BY type, count DESC";
            $stmt = $db->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="department_report_' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Asset Type', 'Department', 'Count']);
            foreach ($rows as $r) { fputcsv($out, array_values($r)); }
            fclose($out);
            exit;
    }
}

$totalAssets = 0;
$moduleData = [];
$modules = ['laptops' => 'Laptops', 'printers' => 'Printers', 'networks' => 'Networks', 'av_systems' => 'AV Systems', 'desktops' => 'Desktops'];
foreach ($modules as $table => $label) {
    $count = $db->query("SELECT COUNT(*) as c FROM $table")->fetch(PDO::FETCH_ASSOC)['c'];
    $totalAssets += $count;
    $statuses = $db->query("SELECT status, COUNT(*) as c FROM $table GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    $moduleData[$label] = ['total' => $count, 'statuses' => $statuses];
}

$deptData = $db->query("SELECT department, COUNT(*) as count FROM (
    SELECT department FROM laptops WHERE department IS NOT NULL
    UNION ALL SELECT department FROM printers WHERE department IS NOT NULL
    UNION ALL SELECT department FROM networks WHERE department IS NOT NULL
    UNION ALL SELECT department FROM av_systems WHERE department IS NOT NULL
    UNION ALL SELECT department FROM desktops WHERE department IS NOT NULL
) as d GROUP BY department ORDER BY count DESC")->fetchAll(PDO::FETCH_ASSOC);

$warrantyExpiring = $db->query("SELECT 'laptop' as type, asset_tag, brand, model, warranty_expiry FROM laptops WHERE warranty_expiry IS NOT NULL AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL SELECT 'printer', asset_tag, brand, model, warranty_expiry FROM printers WHERE warranty_expiry IS NOT NULL AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL SELECT 'network', asset_tag, brand, model, warranty_expiry FROM networks WHERE warranty_expiry IS NOT NULL AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL SELECT 'av', asset_tag, brand, model, warranty_expiry FROM av_systems WHERE warranty_expiry IS NOT NULL AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL SELECT 'desktop', asset_tag, brand, model, warranty_expiry FROM desktops WHERE warranty_expiry IS NOT NULL AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY warranty_expiry ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

$scrapItems = $db->query("SELECT 'laptop' as type, asset_tag, brand, model FROM laptops WHERE status='Scrap'
    UNION ALL SELECT 'printer', asset_tag, brand, model FROM printers WHERE status='Scrap'
    UNION ALL SELECT 'network', asset_tag, brand, model FROM networks WHERE status='Scrap'
    UNION ALL SELECT 'av', asset_tag, brand, model FROM av_systems WHERE status='Scrap'
    UNION ALL SELECT 'desktop', asset_tag, brand, model FROM desktops WHERE status='Scrap'")->fetchAll(PDO::FETCH_ASSOC);

$assignmentStats = $db->query("SELECT 
    COUNT(*) as total_assignments,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_count,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
    FROM asset_assignments")->fetch(PDO::FETCH_ASSOC);

$recentAccepted = $db->query("SELECT aa.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name 
    FROM asset_assignments aa 
    LEFT JOIN users u1 ON aa.assigned_to = u1.id 
    LEFT JOIN users u2 ON aa.assigned_by = u2.id 
    WHERE aa.status = 'accepted' ORDER BY aa.assigned_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

$pendingAssignments = $db->query("SELECT aa.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name 
    FROM asset_assignments aa 
    LEFT JOIN users u1 ON aa.assigned_to = u1.id 
    LEFT JOIN users u2 ON aa.assigned_by = u2.id 
    WHERE aa.status = 'pending' ORDER BY aa.assigned_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
include 'includes/header.php';
?>

<style>
    .report-header { background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 20px; padding: 30px; margin-bottom: 30px; color: white; position: relative; overflow: hidden; }
    .report-header::before { content: ''; position: absolute; top: -50%; right: -20%; width: 400px; height: 400px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .report-card { background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-bottom: 20px; overflow: hidden; }
    .report-card-header { padding: 18px 25px; border-bottom: 2px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
    .report-card-header h5 { margin: 0; font-weight: 700; }
    .report-card-body { padding: 25px; }
    .module-bar { display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #f3f4f6; }
    .module-bar:last-child { border-bottom: none; }
    .module-bar .label { width: 140px; font-weight: 600; }
    .module-bar .bar-container { flex: 1; height: 24px; background: #f3f4f6; border-radius: 12px; overflow: hidden; margin: 0 15px; }
    .module-bar .bar-fill { height: 100%; border-radius: 12px; transition: width 1s ease; display: flex; align-items: center; padding-left: 10px; color: white; font-size: 0.75rem; font-weight: 600; }
    .module-bar .count { width: 80px; text-align: right; font-weight: 700; color: #1f2937; }
    .dept-item { display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid #f3f4f6; }
    .dept-item:last-child { border-bottom: none; }
    .dept-item .bar { flex: 1; height: 8px; background: #e5e7eb; border-radius: 4px; margin: 0 15px; overflow: hidden; }
    .dept-item .bar-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, #f59e0b, #d97706); }
    .btn-export { border-radius: 10px; font-size: 0.8rem; padding: 5px 12px; }
    .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px; }
    .dot-green { background: #10b981; }
    .dot-blue { background: #3b82f6; }
    .dot-yellow { background: #f59e0b; }
    .dot-red { background: #ef4444; }
</style>

<div class="report-header">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <h2 style="font-size:1.8rem;font-weight:700;"><i class="bi bi-file-earmark-bar-graph"></i> Reports & Analytics</h2>
            <p class="mb-0 opacity-75"><i class="bi bi-shield-check"></i> Comprehensive asset reports for management review</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <h3 class="mb-0"><?php echo number_format($totalAssets); ?></h3>
            <small class="opacity-75">Total Assets</small>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <a href="reports.php?export=all_assets" class="btn btn-primary btn-lg w-100" style="border-radius:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;">
            <i class="bi bi-download"></i> Full Asset List
        </a>
    </div>
    <div class="col-md-3">
        <a href="reports.php?export=warranty" class="btn btn-warning btn-lg w-100" style="border-radius:12px;background:linear-gradient(135deg,#f59e0b,#d97706);border:none;color:white;">
            <i class="bi bi-shield-exclamation"></i> Warranty Report
        </a>
    </div>
    <div class="col-md-3">
        <a href="reports.php?export=status" class="btn btn-success btn-lg w-100" style="border-radius:12px;background:linear-gradient(135deg,#10b981,#059669);border:none;">
            <i class="bi bi-bar-chart"></i> Status Report
        </a>
    </div>
    <div class="col-md-3">
        <a href="reports.php?export=department" class="btn btn-info btn-lg w-100" style="border-radius:12px;background:linear-gradient(135deg,#8b5cf6,#7c3aed);border:none;">
            <i class="bi bi-building"></i> Department Report
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-bar-chart-fill"></i> Assets by Module</h5>
                <span class="badge bg-primary" style="border-radius:10px;"><?php echo number_format($totalAssets); ?> Total</span>
            </div>
            <div class="report-card-body">
                <?php
                $colors = ['#6366f1', '#f59e0b', '#10b981', '#ef4444', '#3b82f6'];
                $i = 0;
                foreach ($moduleData as $label => $data):
                    $pct = $totalAssets > 0 ? round(($data['total'] / $totalAssets) * 100) : 0;
                ?>
                <div class="module-bar">
                    <div class="label"><i class="bi bi-dot"></i> <?php echo $label; ?></div>
                    <div class="bar-container">
                        <div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $colors[$i]; ?>;"><?php echo $pct; ?>%</div>
                    </div>
                    <div class="count"><?php echo number_format($data['total']); ?></div>
                </div>
                <?php $i++; endforeach; ?>
            </div>
        </div>

        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-building-fill"></i> Assets by Department</h5>
            </div>
            <div class="report-card-body">
                <?php
                $maxDept = count($deptData) > 0 ? max(array_column($deptData, 'count')) : 1;
                foreach ($deptData as $dept):
                ?>
                <div class="dept-item">
                    <div class="label" style="width:140px;font-weight:600;"><i class="bi bi-building"></i> <?php echo htmlspecialchars($dept['department']); ?></div>
                    <div class="bar"><div class="bar-fill" style="width:<?php echo ($dept['count']/$maxDept)*100; ?>%"></div></div>
                    <div style="width:60px;text-align:right;font-weight:700;"><?php echo $dept['count']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-pie-chart-fill"></i> Status Breakdown</h5>
            </div>
            <div class="report-card-body">
                <?php foreach ($moduleData as $label => $data): ?>
                <div class="mb-3">
                    <strong><?php echo $label; ?></strong>
                    <?php foreach ($data['statuses'] as $s): ?>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span>
                            <span class="status-dot dot-<?php echo $s['status']=='In Stock'?'green':($s['status']=='Assigned'?'blue':($s['status']=='Maintenance'?'yellow':'red')); ?>"></span>
                            <?php echo $s['status']; ?>
                        </span>
                        <span class="badge" style="background:#f3f4f6;color:#374151;border-radius:10px;"><?php echo $s['count']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($label !== 'Desktops'): ?><hr><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (count($warrantyExpiring) > 0): ?>
        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-exclamation-triangle text-warning"></i> Warranty Expiring (30d)</h5>
                <span class="badge bg-warning text-dark" style="border-radius:10px;"><?php echo count($warrantyExpiring); ?></span>
            </div>
            <div class="report-card-body" style="max-height:300px;overflow-y:auto;">
                <?php foreach ($warrantyExpiring as $w): ?>
                <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #f3f4f6;">
                    <div>
                        <strong><small><?php echo htmlspecialchars($w['asset_tag']); ?></small></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($w['brand'] . ' ' . $w['model']); ?></small>
                    </div>
                    <small class="text-danger fw-bold"><?php echo date('M d, Y', strtotime($w['warranty_expiry'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (count($scrapItems) > 0): ?>
        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-trash text-danger"></i> Decommissioned Assets</h5>
                <span class="badge bg-danger" style="border-radius:10px;"><?php echo count($scrapItems); ?></span>
            </div>
            <div class="report-card-body" style="max-height:250px;overflow-y:auto;">
                <?php foreach ($scrapItems as $s): ?>
                <div class="py-2" style="border-bottom:1px solid #f3f4f6;">
                    <strong><small><?php echo htmlspecialchars($s['asset_tag']); ?></small></strong>
                    <small class="text-muted d-block"><?php echo htmlspecialchars($s['type'] . ' - ' . $s['brand'] . ' ' . $s['model']); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Asset Assignments Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="report-card">
            <div class="report-card-header">
                <h5><i class="bi bi-arrow-left-right"></i> Asset Assignments</h5>
                <div>
                    <span class="badge bg-primary" style="border-radius:10px;"><?php echo number_format($assignmentStats['total_assignments']); ?> Total</span>
                    <span class="badge bg-warning text-dark" style="border-radius:10px;"><?php echo number_format($assignmentStats['pending_count']); ?> Pending</span>
                    <span class="badge bg-success" style="border-radius:10px;"><?php echo number_format($assignmentStats['accepted_count']); ?> Accepted</span>
                </div>
            </div>
            <div class="report-card-body">
                <div class="row">
                    <!-- Summary Cards -->
                    <div class="col-md-3 mb-3">
                        <div class="text-center p-3 rounded" style="background: linear-gradient(135deg, #e0e7ff, #c7d2fe);">
                            <i class="bi bi-arrow-left-right fs-2 text-primary"></i>
                            <h3 class="mb-0 mt-2"><?php echo number_format($assignmentStats['total_assignments']); ?></h3>
                            <small class="text-muted">Total Assignments</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center p-3 rounded" style="background: linear-gradient(135deg, #fef3c7, #fde68a);">
                            <i class="bi bi-hourglass-split fs-2 text-warning"></i>
                            <h3 class="mb-0 mt-2"><?php echo number_format($assignmentStats['pending_count']); ?></h3>
                            <small class="text-muted">Pending Acceptance</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center p-3 rounded" style="background: linear-gradient(135deg, #d1fae5, #a7f3d0);">
                            <i class="bi bi-check-circle fs-2 text-success"></i>
                            <h3 class="mb-0 mt-2"><?php echo number_format($assignmentStats['accepted_count']); ?></h3>
                            <small class="text-muted">Accepted</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center p-3 rounded" style="background: linear-gradient(135deg, #fee2e2, #fecaca);">
                            <i class="bi bi-x-circle fs-2 text-danger"></i>
                            <h3 class="mb-0 mt-2"><?php echo number_format($assignmentStats['rejected_count']); ?></h3>
                            <small class="text-muted">Rejected</small>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <!-- Recently Accepted -->
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-check-circle text-success"></i> Recently Accepted (Last 10)</h6>
                        <?php if(count($recentAccepted) > 0): ?>
                        <div style="max-height:300px;overflow-y:auto;">
                            <?php foreach($recentAccepted as $ra): ?>
                            <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #f3f4f6;">
                                <div>
                                    <strong><small><i class="bi bi-tag"></i> <?php echo htmlspecialchars($ra['asset_tag']); ?></small></strong>
                                    <br>
                                    <small class="text-muted"><?php echo ucfirst(htmlspecialchars($ra['asset_type'])); ?> &rarr; <?php echo htmlspecialchars($ra['assigned_to_name'] ?? $ra['assigned_to']); ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success" style="border-radius:10px;font-size:10px;">Accepted</span>
                                    <br>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($ra['assigned_at'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center py-3"><i class="bi bi-inbox"></i> No accepted assignments yet</p>
                        <?php endif; ?>
                    </div>

                    <!-- Pending Assignments -->
                    <div class="col-md-6">
                        <h6 class="mb-3"><i class="bi bi-hourglass-split text-warning"></i> Pending Acceptances</h6>
                        <?php if(count($pendingAssignments) > 0): ?>
                        <div style="max-height:300px;overflow-y:auto;">
                            <?php foreach($pendingAssignments as $pa): ?>
                            <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #f3f4f6;">
                                <div>
                                    <strong><small><i class="bi bi-tag"></i> <?php echo htmlspecialchars($pa['asset_tag']); ?></small></strong>
                                    <br>
                                    <small class="text-muted"><?php echo ucfirst(htmlspecialchars($pa['asset_type'])); ?> &rarr; <?php echo htmlspecialchars($pa['assigned_to_name'] ?? $pa['assigned_to']); ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark" style="border-radius:10px;font-size:10px;">Pending</span>
                                    <br>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($pa['assigned_at'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center py-3"><i class="bi bi-check-circle"></i> No pending assignments</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
