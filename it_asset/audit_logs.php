<?php
require_once 'config/db.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$search = $_GET['search'] ?? '';
$action_filter = $_GET['action'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$query = "SELECT al.*, u.username, u.full_name 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (al.action LIKE :search OR u.username LIKE :search OR u.full_name LIKE :search OR al.ip_address LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($action_filter) {
    $query .= " AND al.action LIKE :action";
    $params[':action'] = "%$action_filter%";
}
if ($date_from) {
    $query .= " AND al.created_at >= :date_from";
    $params[':date_from'] = $date_from . ' 00:00:00';
}
if ($date_to) {
    $query .= " AND al.created_at <= :date_to";
    $params[':date_to'] = $date_to . ' 23:59:59';
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportQuery = str_replace("LIMIT $offset, $limit", "", $query);
    $exportStmt = $db->prepare($exportQuery);
    foreach ($params as $k => $v) { $exportStmt->bindValue($k, $v); }
    $exportStmt->execute();
    $exportLogs = $exportStmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="activity_logs_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['ID', 'Date/Time', 'User', 'Full Name', 'Action', 'Details', 'IP Address']);
    foreach ($exportLogs as $row) {
        $rawAction = $row['action'];
        $details = '';
        if (preg_match('/^(.*?)\s*\[(.*)\]$/', $rawAction, $m)) {
            $rawAction = $m[1];
            $details = $m[2];
        }
        fputcsv($out, [
            $row['id'],
            $row['created_at'],
            $row['username'] ?? 'System',
            $row['full_name'] ?? '',
            $rawAction,
            $details,
            $row['ip_address']
        ]);
    }
    fclose($out); exit;
}

include 'includes/header.php';

$countQuery = str_replace("SELECT al.*, u.username, u.full_name", "SELECT COUNT(*) as total", $query);
$countStmt = $db->prepare($countQuery);
foreach ($params as $k => $v) { $countStmt->bindValue($k, $v); }
$countStmt->execute();
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($total / $limit);

$query .= " ORDER BY al.created_at DESC LIMIT $offset, $limit";
$stmt = $db->prepare($query);
foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$action_stats = $db->query("SELECT 
    SUM(CASE WHEN action LIKE '%login%' THEN 1 ELSE 0 END) as logins,
    SUM(CASE WHEN action LIKE '%logout%' THEN 1 ELSE 0 END) as logouts,
    SUM(CASE WHEN action LIKE '%Added%' OR action LIKE '%added%' THEN 1 ELSE 0 END) as creates,
    SUM(CASE WHEN action LIKE '%Updated%' OR action LIKE '%updated%' THEN 1 ELSE 0 END) as updates,
    SUM(CASE WHEN action LIKE '%Deleted%' OR action LIKE '%deleted%' THEN 1 ELSE 0 END) as deletes,
    SUM(CASE WHEN action LIKE '%Import%' OR action LIKE '%import%' THEN 1 ELSE 0 END) as imports,
    COUNT(*) as total
FROM activity_logs")->fetch(PDO::FETCH_ASSOC);
?>

<style>
    :root { --primary: #6366f1; --primary-dark: #4f46e5; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; }
    .log-header { background: linear-gradient(135deg, #6366f1, #8b5cf6); border-radius: 20px; padding: 30px; margin-bottom: 30px; color: white; position: relative; overflow: hidden; }
    .log-header::before { content: ''; position: absolute; top: -50%; right: -20%; width: 400px; height: 400px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; }
    .stat-box { background: white; border-radius: 15px; padding: 18px; box-shadow: 0 3px 12px rgba(0,0,0,0.06); border-left: 4px solid var(--primary); transition: transform 0.3s; }
    .stat-box:hover { transform: translateY(-3px); }
    .stat-box .stat-num { font-size: 1.8rem; font-weight: 800; color: var(--primary); }
    .stat-box .stat-label { font-size: 0.75rem; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
    .filter-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 3px 12px rgba(0,0,0,0.06); }
    .log-table { background: white; border-radius: 15px; box-shadow: 0 3px 12px rgba(0,0,0,0.06); overflow: visible; }
    .log-table .table-responsive { border-radius: 15px; overflow-x: auto; }
    .log-table thead th { background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; padding: 14px 16px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; border: none; white-space: nowrap; }
    .log-table tbody td { padding: 12px 16px; vertical-align: middle; border-bottom: 1px solid #f3f4f6; font-size: 0.85rem; white-space: nowrap; }
    .log-table tbody tr:hover { background: #f8f9ff; }
    .action-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
    .action-login { background: #dbeafe; color: #1e40af; }
    .action-logout { background: #e5e7eb; color: #374151; }
    .action-create { background: #d1fae5; color: #065f46; }
    .action-update { background: #fef3c7; color: #92400e; }
    .action-delete { background: #fee2e2; color: #991b1b; }
    .action-import { background: #e0e7ff; color: #3730a3; }
    .page-link { border-radius: 10px; margin: 0 2px; color: var(--primary); }
    .page-item.active .page-link { background: var(--primary); border-color: var(--primary); }
</style>

<div class="log-header">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <h2 style="font-size:1.8rem;font-weight:700;"><i class="bi bi-journal-text"></i> Activity Logs</h2>
            <p class="mb-0 opacity-75"><i class="bi bi-shield-check"></i> Complete audit trail of all system activities</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="audit_logs.php?<?php echo http_build_query(array_filter(['search'=>$search,'action'=>$action_filter,'date_from'=>$date_from,'date_to'=>$date_to,'export'=>'csv'])); ?>" class="btn btn-light btn-lg">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-box" style="border-left-color:#6366f1;">
        <div class="stat-num"><?php echo number_format($action_stats['total']); ?></div>
        <div class="stat-label">Total Events</div>
    </div>
    <div class="stat-box" style="border-left-color:#3b82f6;">
        <div class="stat-num"><?php echo number_format($action_stats['logins']); ?></div>
        <div class="stat-label">Logins</div>
    </div>
    <div class="stat-box" style="border-left-color:#10b981;">
        <div class="stat-num"><?php echo number_format($action_stats['creates']); ?></div>
        <div class="stat-label">Creates</div>
    </div>
    <div class="stat-box" style="border-left-color:#f59e0b;">
        <div class="stat-num"><?php echo number_format($action_stats['updates']); ?></div>
        <div class="stat-label">Updates</div>
    </div>
    <div class="stat-box" style="border-left-color:#ef4444;">
        <div class="stat-num"><?php echo number_format($action_stats['deletes']); ?></div>
        <div class="stat-label">Deletes</div>
    </div>
    <div class="stat-box" style="border-left-color:#8b5cf6;">
        <div class="stat-num"><?php echo number_format($action_stats['imports']); ?></div>
        <div class="stat-label">Imports</div>
    </div>
</div>

<div class="filter-card">
    <form method="GET" class="row g-3">
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search actions, users, IPs..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <select name="action" class="form-select">
                <option value="">All Actions</option>
                <option value="login" <?php echo $action_filter == 'login' ? 'selected' : ''; ?>>Login</option>
                <option value="logout" <?php echo $action_filter == 'logout' ? 'selected' : ''; ?>>Logout</option>
                <option value="Added" <?php echo $action_filter == 'Added' ? 'selected' : ''; ?>>Created</option>
                <option value="Updated" <?php echo $action_filter == 'Updated' ? 'selected' : ''; ?>>Updated</option>
                <option value="Deleted" <?php echo $action_filter == 'Deleted' ? 'selected' : ''; ?>>Deleted</option>
                <option value="Import" <?php echo $action_filter == 'Import' ? 'selected' : ''; ?>>Import</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
        </div>
        <div class="col-md-2">
            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary me-2" style="border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none;"><i class="bi bi-funnel"></i> Filter</button>
            <a href="audit_logs.php" class="btn btn-outline-secondary" style="border-radius:10px;"><i class="bi bi-arrow-repeat"></i> Reset</a>
        </div>
    </form>
    <div class="mt-2"><small class="text-muted"><i class="bi bi-info-circle"></i> Showing <?php echo number_format($stmt->rowCount()); ?> of <?php echo number_format($total); ?> records</small></div>
</div>

<div class="log-table">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="60">#</th>
                    <th>Date & Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="text-muted"><?php echo $log['id']; ?></td>
                        <td><i class="bi bi-clock"></i> <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($log['full_name'] ?? $log['username'] ?? 'System'); ?></strong>
                            <?php if ($log['username']): ?><br><small class="text-muted">@<?php echo htmlspecialchars($log['username']); ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $rawAction = $log['action'];
                            $details = '';
                            if (preg_match('/^(.*?)\s*\[(.*)\]$/', $rawAction, $m)) {
                                $cleanAction = $m[1];
                                $details = $m[2];
                            } else {
                                $cleanAction = $rawAction;
                            }
                            $actClass = 'action-login';
                            if (strpos($cleanAction, 'logout') !== false) { $actClass = 'action-logout'; }
                            elseif (strpos($cleanAction, 'Added') !== false || strpos($cleanAction, 'added') !== false) { $actClass = 'action-create'; }
                            elseif (strpos($cleanAction, 'Updated') !== false || strpos($cleanAction, 'updated') !== false) { $actClass = 'action-update'; }
                            elseif (strpos($cleanAction, 'Deleted') !== false || strpos($cleanAction, 'deleted') !== false) { $actClass = 'action-delete'; }
                            elseif (strpos($cleanAction, 'Import') !== false || strpos($cleanAction, 'import') !== false) { $actClass = 'action-import'; }
                            ?>
                            <span class="action-badge <?php echo $actClass; ?>"><?php echo htmlspecialchars($cleanAction); ?></span>
                        </td>
                        <td class="text-muted"><?php echo $details ? htmlspecialchars($details) : '-'; ?></td>
                        <td class="text-muted"><i class="bi bi-globe2"></i> <?php echo htmlspecialchars(($log['ip_address'] === '::1') ? '127.0.0.1 (localhost)' : ($log['ip_address'] ?? '-')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center py-5"><i class="bi bi-journal-x fs-1 text-muted"></i><p class="text-muted mt-2">No logs found</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
        <li class="page-item"><a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><i class="bi bi-chevron-left"></i></a></li>
        <?php endif; ?>
        <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><?php echo $i; ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
        <li class="page-item"><a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><i class="bi bi-chevron-right"></i></a></li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
