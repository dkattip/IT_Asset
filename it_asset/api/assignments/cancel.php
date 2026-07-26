<?php
require_once '../../config/db.php';
require_once '../../config/email.php';
$database = new Database();
$db = $database->getConnection();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid assignment ID']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM asset_assignments WHERE id = :id AND status = 'pending'");
$stmt->execute([':id' => $id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Pending assignment not found']);
    exit;
}

$update = $db->prepare("UPDATE asset_assignments SET status = 'cancelled', updated_at = NOW() WHERE id = :id");
$update->execute([':id' => $id]);

$tableMap = ['laptop'=>'laptops','desktop'=>'desktops','printer'=>'printers','network'=>'networks','av'=>'av_systems'];
$table = $tableMap[$assignment['asset_type']];
$clearUser = $db->prepare("UPDATE {$table} SET assigned_user_id = NULL WHERE assigned_user_id = :uid");
$clearUser->execute([':uid' => $assignment['assigned_to']]);

notifyUser($db, $assignment['assigned_to'], 'Assignment Cancelled', "Your assignment for asset {$assignment['asset_tag']} (".ucfirst($assignment['asset_type']).") has been cancelled by an administrator.", 'info', 'assignment', $id);

logAudit($db, "Cancelled assignment #{$id} for {$assignment['asset_tag']}", $assignment['asset_tag'], ucfirst($assignment['asset_type']));

echo json_encode(['success' => true, 'message' => 'Assignment cancelled']);
