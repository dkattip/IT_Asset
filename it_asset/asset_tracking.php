<?php
require_once 'config/db.php';
require_once 'config/email.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$asset_type = $_GET['type'] ?? '';
$asset_id = (int)($_GET['id'] ?? 0);
$asset_tag = trim($_GET['tag'] ?? '');

$valid_types = ['laptop', 'desktop', 'printer', 'network', 'av'];
$table_map = [
    'laptop' => 'laptops',
    'desktop' => 'desktops',
    'printer' => 'printers',
    'network' => 'networks',
    'av' => 'av_systems'
];

if ($asset_tag && (!$asset_type || !$asset_id)) {
    foreach ($table_map as $type => $table) {
        $stmt = $db->prepare("SELECT id, asset_tag FROM {$table} WHERE asset_tag = :tag LIMIT 1");
        $stmt->execute([':tag' => $asset_tag]);
        $found = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $asset_type = $type;
            $asset_id = $found['id'];
            break;
        }
    }
}

$asset = null;
if ($asset_type && $asset_id && isset($table_map[$asset_type])) {
    $table = $table_map[$asset_type];
    $stmt = $db->prepare("SELECT * FROM {$table} WHERE id = :id");
    $stmt->execute([':id' => $asset_id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
}

$tracking = [];
if ($asset_type && $asset_id) {
    $stmt = $db->prepare("SELECT at.*, u.full_name as performed_by_name FROM asset_tracking at LEFT JOIN users u ON at.performed_by = u.id WHERE at.asset_type = :type AND at.asset_id = :id ORDER BY at.created_at DESC");
    $stmt->execute([':type' => $asset_type, ':id' => $asset_id]);
    $tracking = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$assignments = [];
if ($asset_type && $asset_id) {
    $stmt = $db->prepare("SELECT aa.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name FROM asset_assignments aa LEFT JOIN users u1 ON aa.assigned_to = u1.id LEFT JOIN users u2 ON aa.assigned_by = u2.id WHERE aa.asset_type = :type AND aa.asset_id = :id ORDER BY aa.assigned_at DESC");
    $stmt->execute([':type' => $asset_type, ':id' => $asset_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getActionIcon($action) {
    $icons = [
        'created' => ['icon' => 'bi-plus-circle-fill', 'color' => '#198754'],
        'updated' => ['icon' => 'bi-pencil-square', 'color' => '#0d6efd'],
        'assigned' => ['icon' => 'bi-person-check-fill', 'color' => '#6f42c1'],
        'unassigned' => ['icon' => 'bi-person-dash-fill', 'color' => '#fd7e14'],
        'accepted' => ['icon' => 'bi-check-circle-fill', 'color' => '#198754'],
        'returned' => ['icon' => 'bi-arrow-return-left', 'color' => '#fd7e14'],
        'status_changed' => ['icon' => 'bi-arrow-repeat', 'color' => '#6c757d'],
        'deleted' => ['icon' => 'bi-trash-fill', 'color' => '#dc3545'],
    ];
    return $icons[strtolower($action)] ?? ['icon' => 'bi-circle-fill', 'color' => '#6c757d'];
}

include 'includes/header.php';
?>

<style>
    .tracking-header { background: linear-gradient(135deg, #0ea5e9, #2563eb); border-radius: 20px; padding: 30px; margin-bottom: 30px; color: white; }
    .asset-info-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 3px 15px rgba(0,0,0,0.06); border-left: 5px solid #0ea5e9; }
    .info-label { font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; font-weight: 600; }
    .info-value { font-size: 0.95rem; font-weight: 600; color: #212529; }
    .timeline-container { position: relative; padding-left: 35px; }
    .timeline-container::before { content: ''; position: absolute; left: 16px; top: 0; bottom: 0; width: 3px; background: linear-gradient(to bottom, #0ea5e9, #e2e8f0); border-radius: 3px; }
    .timeline-item { position: relative; margin-bottom: 20px; }
    .timeline-dot { position: absolute; left: -26px; top: 6px; width: 16px; height: 16px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 0 3px rgba(0,165,233,0.2); z-index: 1; }
    .timeline-content { background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 4px solid transparent; transition: transform 0.2s, box-shadow 0.2s; }
    .timeline-content:hover { transform: translateX(5px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .timeline-date { font-size: 0.75rem; color: #999; }
    .timeline-action { font-weight: 700; font-size: 0.9rem; }
    .timeline-details { font-size: 0.82rem; color: #666; margin-top: 5px; padding: 8px 12px; background: #f8f9fa; border-radius: 8px; }
    .timeline-user { font-size: 0.78rem; color: #888; }
    .assign-card { background: white; border-radius: 12px; padding: 18px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 4px solid; }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-accepted { background: #d1fae5; color: #065f46; }
    .badge-rejected { background: #fee2e2; color: #991b1b; }
    .badge-returned { background: #e5e7eb; color: #374151; }
    .empty-state { text-align: center; padding: 50px 20px; color: #999; }
    .empty-state i { font-size: 3rem; opacity: 0.3; }
</style>

<div class="tracking-header animate-in">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <h2 style="margin:0;font-size:1.8rem;font-weight:700;"><i class="bi bi-geo-alt-fill"></i> Asset Tracking</h2>
            <p class="mb-0 opacity-75">Full lifecycle history and assignment trail</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="asset_tracking.php" class="btn btn-light" style="border-radius:50px;"><i class="bi bi-search"></i> Search Another</a>
        </div>
    </div>
</div>

<?php if (!$asset_type || !$asset_id || !$asset): ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card" style="border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.08);">
            <div class="card-body p-4">
                <h5 class="mb-3 fw-bold"><i class="bi bi-search me-2"></i>Find Asset</h5>
                <form method="GET">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asset Tag</label>
                        <input type="text" name="tag" class="form-control" placeholder="Enter asset tag (e.g., LPT-001)" value="<?php echo htmlspecialchars($asset_tag); ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="type" class="form-select">
                                <option value="">All Types</option>
                                <?php foreach ($valid_types as $t): ?>
                                <option value="<?php echo $t; ?>" <?php echo $asset_type === $t ? 'selected' : ''; ?>><?php echo ucfirst($t); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">ID</label>
                            <input type="number" name="id" class="form-control" placeholder="Asset ID" value="<?php echo $asset_id ?: ''; ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" style="border-radius:50px;background:linear-gradient(135deg,#0ea5e9,#2563eb);border:none;"><i class="bi bi-search me-1"></i>Track Asset</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<div class="asset-info-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="margin:0;color:#0ea5e9;font-weight:700;"><i class="bi bi-box-seam"></i> Asset Details — <?php echo htmlspecialchars(ucfirst($asset_type)); ?></h5>
        <span class="badge" style="background:<?php echo $asset['status'] === 'In Stock' ? '#22c55e' : ($asset['status'] === 'Assigned' ? '#3b82f6' : ($asset['status'] === 'Maintenance' ? '#f59e0b' : '#ef4444')); ?>;color:white;padding:8px 16px;border-radius:20px;font-size:0.8rem;">
            <?php echo htmlspecialchars($asset['status'] ?? 'Unknown'); ?>
        </span>
    </div>
    <div class="row g-3">
        <?php
        $fields = ['asset_tag'=>'Asset Tag','serial_number'=>'Serial','brand'=>'Brand','model'=>'Model','processor'=>'Processor','ram'=>'RAM','storage'=>'Storage','operating_system'=>'OS','printer_type'=>'Type','ip_address'=>'IP Address','mac_address'=>'MAC Address','av_type'=>'AV Type','screen_size'=>'Screen Size','device_type'=>'Device Type','location'=>'Location','department'=>'Department','purchase_date'=>'Purchase Date','warranty_expiry'=>'Warranty Expiry'];
        foreach ($fields as $field => $label):
            if (!empty($asset[$field])):
        ?>
        <div class="col-md-3 col-lg-2">
            <div class="info-label"><?php echo $label; ?></div>
            <div class="info-value"><?php echo htmlspecialchars($asset[$field]); ?></div>
        </div>
        <?php endif; endforeach; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <h5 style="font-weight:700;margin-bottom:15px;"><i class="bi bi-activity me-2" style="color:#0ea5e9;"></i>Activity Timeline</h5>
        <?php if (empty($tracking)): ?>
        <div class="empty-state">
            <i class="bi bi-clock-history"></i>
            <h5 class="mt-3">No Activity Yet</h5>
            <p>No events have been recorded for this asset.</p>
        </div>
        <?php else: ?>
        <div class="timeline-container">
            <?php foreach ($tracking as $event): ?>
            <?php $iconData = getActionIcon($event['action']); ?>
            <div class="timeline-item">
                <div class="timeline-dot" style="background:<?php echo $iconData['color']; ?>;"></div>
                <div class="timeline-content" style="border-left-color:<?php echo $iconData['color']; ?>;">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="timeline-action">
                                <i class="bi <?php echo $iconData['icon']; ?> me-1" style="color:<?php echo $iconData['color']; ?>;"></i>
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $event['action']))); ?>
                            </span>
                            <div class="timeline-user mt-1">
                                <i class="bi bi-person-fill me-1"></i>
                                <?php echo htmlspecialchars($event['performed_by_name'] ?? 'System'); ?>
                            </div>
                        </div>
                        <span class="timeline-date"><?php echo date('M d, Y H:i', strtotime($event['created_at'])); ?></span>
                    </div>
                    <?php if (!empty($event['details'])): ?>
                    <div class="timeline-details">
                        <?php echo nl2br(htmlspecialchars($event['details'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <h5 style="font-weight:700;margin-bottom:15px;"><i class="bi bi-clipboard-data me-2" style="color:#0ea5e9;"></i>Assignment History</h5>
        <?php if (empty($assignments)): ?>
        <div class="empty-state">
            <i class="bi bi-clipboard-x"></i>
            <h5 class="mt-3">No Assignments</h5>
            <p>This asset has not been assigned yet.</p>
        </div>
        <?php else: ?>
        <?php foreach ($assignments as $assign): ?>
        <?php
        $borderColor = '#ffc107';
        $badgeClass = 'badge-pending';
        if ($assign['status'] === 'accepted') { $borderColor = '#22c55e'; $badgeClass = 'badge-accepted'; }
        elseif ($assign['status'] === 'rejected') { $borderColor = '#ef4444'; $badgeClass = 'badge-rejected'; }
        elseif ($assign['status'] === 'returned') { $borderColor = '#6b7280'; $badgeClass = 'badge-returned'; }
        ?>
        <div class="assign-card" style="border-left-color:<?php echo $borderColor; ?>;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <strong><?php echo htmlspecialchars($assign['assigned_to_name'] ?? 'Unknown'); ?></strong>
                    <div style="font-size:0.75rem;color:#888;">Assigned by: <?php echo htmlspecialchars($assign['assigned_by_name'] ?? 'Unknown'); ?></div>
                </div>
                <span class="badge <?php echo $badgeClass; ?>" style="padding:5px 12px;border-radius:20px;font-size:0.7rem;">
                    <?php echo htmlspecialchars(ucfirst($assign['status'])); ?>
                </span>
            </div>
            <div style="font-size:0.75rem;color:#888;">
                <i class="bi bi-calendar3 me-1"></i><?php echo date('M d, Y H:i', strtotime($assign['assigned_at'])); ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
