<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/email.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();
$userId = $_SESSION['user_id'];

if (isset($_GET['mark_read'])) {
    $notifId = (int)$_GET['mark_read'];
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    header('Location: notifications.php');
    exit;
}

if (isset($_GET['mark_all'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
    $stmt->execute([':uid' => $userId]);
    header('Location: notifications.php');
    exit;
}

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$countStmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = :uid");
$countStmt->execute([':uid' => $userId]);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($total / $limit);

$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT $offset, $limit");
$stmt->execute([':uid' => $userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<style>
    :root { --primary: #6366f1; }
    .notif-header { background: linear-gradient(135deg, #6366f1, #8b5cf6); border-radius: 20px; padding: 30px; margin-bottom: 30px; color: white; }
    .notif-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid var(--primary); transition: transform 0.2s; }
    .notif-card:hover { transform: translateX(5px); }
    .notif-card.unread { border-left-color: #ef4444; background: #fef2f2; }
    .notif-card .notif-time { font-size: 0.8rem; color: #999; }
    .notif-card .notif-title { font-weight: 600; color: #333; margin-bottom: 5px; }
    .notif-card .notif-message { color: #666; font-size: 0.9rem; }
    .notif-card .notif-actions { margin-top: 10px; }
    .notif-card .notif-actions a { font-size: 0.8rem; margin-right: 10px; }
    .type-badge { padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
    .type-assignment { background: #dbeafe; color: #1e40af; }
    .type-acceptance { background: #d1fae5; color: #065f46; }
    .type-rejection { background: #fee2e2; color: #991b1b; }
    .type-info { background: #e5e7eb; color: #374151; }
    .empty-state { text-align: center; padding: 60px 20px; color: #999; }
</style>

<div class="notif-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="margin:0;font-size:1.8rem;font-weight:700;"><i class="bi bi-bell-fill"></i> Notifications</h2>
            <p class="mb-0 opacity-75"><?php echo number_format($total); ?> total notifications</p>
        </div>
        <?php if ($total > 0): ?>
        <a href="?mark_all=1" class="btn btn-light btn-sm" style="border-radius:50px;"><i class="bi bi-check-all"></i> Mark All Read</a>
        <?php endif; ?>
    </div>
</div>

<?php if (count($notifications) > 0): ?>
    <?php foreach ($notifications as $n): ?>
    <div class="notif-card <?php echo !$n['is_read'] ? 'unread' : ''; ?>">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <span class="type-badge type-<?php echo htmlspecialchars($n['type']); ?>"><?php echo htmlspecialchars(ucfirst($n['type'])); ?></span>
                <div class="notif-title mt-2"><?php echo htmlspecialchars($n['title']); ?></div>
                <div class="notif-message"><?php echo htmlspecialchars($n['message']); ?></div>
            </div>
            <div class="notif-time text-nowrap ms-3">
                <?php echo date('M d, H:i', strtotime($n['created_at'])); ?>
                <?php if (!$n['is_read']): ?>
                    <span class="badge bg-danger rounded-pill ms-1" style="font-size:0.6rem;">NEW</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="notif-actions">
            <?php if (!$n['is_read']): ?>
                <a href="?mark_read=<?php echo $n['id']; ?>" class="text-decoration-none"><i class="bi bi-check-circle"></i> Mark as read</a>
            <?php endif; ?>
            <?php if ($n['related_type'] === 'assignment' && $n['related_id']): ?>
                <a href="assignments.php" class="text-decoration-none"><i class="bi bi-box-arrow-right"></i> View Assignment</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>" style="border-radius:10px;"><?php echo $i; ?></a></li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
<?php else: ?>
<div class="empty-state">
    <i class="bi bi-bell-slash" style="font-size:4rem;"></i>
    <h4 class="mt-3">No notifications yet</h4>
    <p>You'll see notifications here when assets are assigned to you.</p>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
