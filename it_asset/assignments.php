<?php
require_once 'config/db.php';
$database = new Database();
$db = $database->getConnection();
requireAdmin();
include 'includes/header.php';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$stats = [];
foreach (['total', 'pending', 'accepted', 'rejected', 'returned'] as $s) {
    if ($s === 'total') {
        $stats[$s] = $db->query("SELECT COUNT(*) as cnt FROM asset_assignments")->fetch(PDO::FETCH_ASSOC)['cnt'];
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM asset_assignments WHERE status = :status");
        $stmt->execute([':status' => $s]);
        $stats[$s] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
}

$where = "WHERE 1=1";
$params = [];

if ($status_filter && in_array($status_filter, ['pending', 'accepted', 'rejected', 'returned'])) {
    $where .= " AND aa.status = :status";
    $params[':status'] = $status_filter;
}

if ($search) {
    $where .= " AND (aa.asset_tag LIKE :search OR u1.full_name LIKE :search OR u2.full_name LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$count_sql = "SELECT COUNT(*) as total FROM asset_assignments aa LEFT JOIN users u1 ON aa.assigned_to = u1.id LEFT JOIN users u2 ON aa.assigned_by = u2.id " . $where;
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_rows / $per_page);

$query_params = $params;
$query_params[':limit'] = $per_page;
$query_params[':offset'] = $offset;

$sql = "SELECT aa.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name
        FROM asset_assignments aa
        LEFT JOIN users u1 ON aa.assigned_to = u1.id
        LEFT JOIN users u2 ON aa.assigned_by = u2.id
        " . $where . " ORDER BY aa.assigned_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($sql);
$stmt->execute($query_params);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.stat-box { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 12px rgba(0,0,0,.08); text-align: center; transition: transform .2s; }
.stat-box:hover { transform: translateY(-3px); }
.stat-box .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 10px; }
.stat-box .stat-number { font-size: 28px; font-weight: 700; margin-bottom: 2px; }
.stat-box .stat-label { font-size: 13px; color: #6c757d; text-transform: uppercase; letter-spacing: .5px; }
.card-custom { border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
.table-custom { margin-bottom: 0; }
.table-custom thead th { border-bottom: 2px solid #dee2e6; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; color: #6c757d; background: #f8f9fc; }
.table-custom tbody td { vertical-align: middle; font-size: 14px; }
.badge-pending { background: #ffc107; color: #212529; }
.badge-accepted { background: #198754; color: #fff; }
.badge-rejected { background: #dc3545; color: #fff; }
.badge-returned { background: #6c757d; color: #fff; }
.asset-type-badge { background: #e9ecef; color: #495057; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
.filter-btn { border-radius: 20px; font-size: 13px; padding: 5px 16px; }
.filter-btn.active { color: #fff; }
.table-responsive { border-radius: 12px; }
.modal-custom .modal-header { background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; border-radius: 12px 12px 0 0; }
.modal-custom .modal-header .btn-close { filter: invert(1); }
.condition-label { font-weight: 600; color: #495057; }
.condition-value { color: #212529; }
.sig-img { max-width: 300px; border: 1px solid #dee2e6; border-radius: 8px; }
.empty-state { padding: 40px; text-align: center; color: #6c757d; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Asset Assignments</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active">Assignments</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stat-box">
                <div class="stat-icon" style="background:#e8eaf6;color:#5c6bc0;"><i class="bi bi-clipboard-data"></i></div>
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Assignments</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-box">
                <div class="stat-icon" style="background:#fff3cd;color:#ffc107;"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-number"><?= $stats['pending'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-box">
                <div class="stat-icon" style="background:#d1e7dd;color:#198754;"><i class="bi bi-check-circle-fill"></i></div>
                <div class="stat-number"><?= $stats['accepted'] ?></div>
                <div class="stat-label">Accepted</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-box">
                <div class="stat-icon" style="background:#f8d7da;color:#dc3545;"><i class="bi bi-x-circle-fill"></i></div>
                <div class="stat-number"><?= $stats['rejected'] ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size:13px;">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Asset tag or user name..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size:13px;">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="accepted" <?= $status_filter === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="returned" <?= $status_filter === 'returned' ? 'selected' : '' ?>>Returned</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="assignments.php" class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Asset Tag</th>
                            <th>Asset Type</th>
                            <th>Assigned To</th>
                            <th>Assigned By</th>
                            <th>Status</th>
                            <th>Assigned Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignments)): ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="bi bi-inbox" style="font-size:40px;"></i>
                                    <p class="mt-2">No assignments found.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['asset_tag']) ?></strong></td>
                                    <td><span class="asset-type-badge"><?= htmlspecialchars(ucfirst($row['asset_type'])) ?></span></td>
                                    <td><?= htmlspecialchars($row['assigned_to_name'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['assigned_by_name'] ?? 'N/A') ?></td>
                                    <td>
                                        <?php
                                        $status_class = 'badge-pending';
                                        if ($row['status'] === 'accepted') $status_class = 'badge-accepted';
                                        elseif ($row['status'] === 'rejected') $status_class = 'badge-rejected';
                                        elseif ($row['status'] === 'returned') $status_class = 'badge-returned';
                                        ?>
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                                    </td>
                                    <td><?= date('d M Y, h:i A', strtotime($row['assigned_at'])) ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="resendEmail(<?= $row['id'] ?>)" title="Resend Email"><i class="bi bi-envelope-arrow-up"></i></button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="cancelAssignment(<?= $row['id'] ?>)" title="Cancel"><i class="bi bi-x-lg"></i></button>
                                        <?php elseif ($row['status'] === 'accepted'): ?>
                                            <button class="btn btn-sm btn-outline-info me-1" onclick="viewAcceptance(<?= htmlspecialchars(json_encode($row, JSON_HEX_APOS)) ?>)" title="View Acceptance"><i class="bi bi-eye"></i></button>
                                            <button class="btn btn-sm btn-outline-warning" onclick="markReturned(<?= $row['id'] ?>)" title="Mark Returned"><i class="bi bi-arrow-return-left"></i></button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:13px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($total_pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= htmlspecialchars($status_filter) ?>&search=<?= htmlspecialchars($search) ?>">Previous</a>
                </li>
                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&status=<?= htmlspecialchars($status_filter) ?>&search=<?= htmlspecialchars($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= htmlspecialchars($status_filter) ?>&search=<?= htmlspecialchars($search) ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<div class="modal fade modal-custom" id="acceptanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-clipboard-check me-2"></i>Acceptance Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="acceptanceBody">
            </div>
        </div>
    </div>
</div>

<script>
function viewAcceptance(row) {
    let html = '';
    html += '<div class="row g-3">';
    html += '<div class="col-md-6"><span class="condition-label">Asset Tag:</span><br><span class="condition-value">' + escapeHtml(row.asset_tag) + '</span></div>';
    html += '<div class="col-md-6"><span class="condition-label">Asset Type:</span><br><span class="condition-value">' + escapeHtml(row.asset_type) + '</span></div>';

    try {
        const details = typeof row.condition_details === 'string' ? JSON.parse(row.condition_details) : (row.condition_details || {});
        const conditions = details.conditions || details;
        if (typeof conditions === 'object' && conditions !== null) {
            for (const [key, val] of Object.entries(conditions)) {
                html += '<div class="col-md-6"><span class="condition-label">' + escapeHtml(key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())) + ':</span><br><span class="condition-value">' + escapeHtml(String(val)) + '</span></div>';
            }
        }
        if (details.accessories) {
            html += '<div class="col-12"><span class="condition-label">Accessories:</span><br><span class="condition-value">' + escapeHtml(details.accessories) + '</span></div>';
        }
        if (details.signature) {
            html += '<div class="col-12"><span class="condition-label">Signature:</span><br><img src="' + details.signature + '" class="sig-img mt-2"></div>';
        }
    } catch(e) {
        if (row.condition_details) {
            html += '<div class="col-12"><span class="condition-label">Details:</span><br><span class="condition-value">' + escapeHtml(row.condition_details) + '</span></div>';
        }
    }

    html += '<div class="col-md-6"><span class="condition-label">Accepted Date:</span><br><span class="condition-value">' + (row.accepted_at || 'N/A') + '</span></div>';
    html += '<div class="col-md-6"><span class="condition-label">IP Address:</span><br><span class="condition-value">' + escapeHtml(row.ip_address || 'N/A') + '</span></div>';
    html += '</div>';

    document.getElementById('acceptanceBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('acceptanceModal')).show();
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}

function resendEmail(id) {
    if (!confirm('Resend acceptance email?')) return;
    fetch('api/assignments/resend.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id
    }).then(r => r.json()).then(d => {
        if (d.success) {
            location.reload();
        } else {
            alert(d.message || 'Failed to resend email.');
        }
    }).catch(() => alert('Request failed.'));
}

function cancelAssignment(id) {
    if (!confirm('Cancel this assignment?')) return;
    fetch('api/assignments/cancel.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id
    }).then(r => r.json()).then(d => {
        if (d.success) {
            location.reload();
        } else {
            alert(d.message || 'Failed to cancel assignment.');
        }
    }).catch(() => alert('Request failed.'));
}

function markReturned(id) {
    if (!confirm('Mark this asset as returned?')) return;
    fetch('api/assignments/return.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id
    }).then(r => r.json()).then(d => {
        if (d.success) {
            location.reload();
        } else {
            alert(d.message || 'Failed to mark as returned.');
        }
    }).catch(() => alert('Request failed.'));
}
</script>

<?php include 'includes/footer.php'; ?>
