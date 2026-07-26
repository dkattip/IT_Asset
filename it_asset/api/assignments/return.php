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

$stmt = $db->prepare("SELECT * FROM asset_assignments WHERE id = :id AND status = 'accepted'");
$stmt->execute([':id' => $id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Accepted assignment not found']);
    exit;
}

$update = $db->prepare("UPDATE asset_assignments SET status = 'returned', returned_at = NOW(), updated_at = NOW() WHERE id = :id");
$update->execute([':id' => $id]);

$tableMap = ['laptop'=>'laptops','desktop'=>'desktops','printer'=>'printers','network'=>'networks','av'=>'av_systems'];
$table = $tableMap[$assignment['asset_type']];
$clearUser = $db->prepare("UPDATE {$table} SET assigned_user_id = NULL WHERE assigned_user_id = :uid");
$clearUser->execute([':uid' => $assignment['assigned_to']]);

$tagName = $assignment['asset_tag'];
trackAsset($db, $assignment['asset_type'], $assignment['asset_id'], $tagName, 'returned', $_SESSION['user_id'], "Asset returned by user");

notifyUser($db, $assignment['assigned_by'], 'Asset Returned', "Asset {$tagName} (".ucfirst($assignment['asset_type']).") has been marked as returned.", 'info', 'assignment', $id);
notifyUser($db, $assignment['assigned_to'], 'Asset Return Confirmed', "Your asset {$tagName} (".ucfirst($assignment['asset_type']).") has been processed as returned.", 'info', 'assignment', $id);

logAudit($db, "Marked assignment #{$id} as returned: {$tagName}", $tagName, ucfirst($assignment['asset_type']));

echo json_encode(['success' => true, 'message' => 'Asset marked as returned']);
