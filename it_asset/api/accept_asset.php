<?php
require_once '../config/db.php';
require_once '../config/email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$token = $_POST['token'] ?? '';
$signatureData = $_POST['signature_data'] ?? '';
$conditionScreen = $_POST['condition_screen'] ?? 'Good';
$conditionKeyboard = $_POST['condition_keyboard'] ?? 'Good';
$conditionBody = $_POST['condition_body'] ?? 'Good';
$conditionPorts = $_POST['condition_ports'] ?? 'Good';
$conditionOther = $_POST['condition_other'] ?? '';
$accessories = $_POST['accessories'] ?? [];

if (empty($token) || empty($signatureData)) {
    echo json_encode(['success' => false, 'error' => 'Token and signature are required']);
    exit;
}

if (strlen($signatureData) < 100) {
    echo json_encode(['success' => false, 'error' => 'Please provide a valid signature']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT * FROM asset_assignments WHERE token = :token AND status = 'pending'");
$stmt->execute([':token' => $token]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'error' => 'Invalid or already used token']);
    exit;
}

if ($assignment['token_expires'] && strtotime($assignment['token_expires']) < time()) {
    echo json_encode(['success' => false, 'error' => 'This link has expired. Please contact IT.']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Please log in first', 'redirect' => 'login.php?redirect=' . urlencode('accept_asset.php?token=' . $token)]);
    exit;
}

if ($_SESSION['user_id'] != $assignment['assigned_to']) {
    echo json_encode(['success' => false, 'error' => 'This asset is not assigned to you']);
    exit;
}

$acceptanceStmt = $db->prepare("INSERT INTO asset_acceptances (assignment_id, asset_type, asset_id, condition_screen, condition_keyboard, condition_body, condition_ports, condition_other, accessories_received, signature_data, accepted_by, ip_address) VALUES (:aid, :atype, :aid2, :cs, :ck, :cb, :cp, :co, :ar, :sig, :ab, :ip)");
$acceptanceStmt->execute([
    ':aid' => $assignment['id'],
    ':atype' => $assignment['asset_type'],
    ':aid2' => $assignment['asset_id'],
    ':cs' => $conditionScreen,
    ':ck' => $conditionKeyboard,
    ':cb' => $conditionBody,
    ':cp' => $conditionPorts,
    ':co' => $conditionOther,
    ':ar' => implode(', ', $accessories),
    ':sig' => $signatureData,
    ':ab' => $_SESSION['user_id'],
    ':ip' => $_SERVER['REMOTE_ADDR']
]);
$acceptanceId = $db->lastInsertId();

$updateStmt = $db->prepare("UPDATE asset_assignments SET status = 'accepted', accepted_at = NOW() WHERE id = :id");
$updateStmt->execute([':id' => $assignment['id']]);

$assetTag = $assignment['asset_tag'];
$assetType = $assignment['asset_type'];
$assetId = $assignment['asset_id'];
$tableMap = ['laptop'=>'laptops','desktop'=>'desktops','printer'=>'printers','network'=>'networks','av'=>'av_systems'];
$table = $tableMap[$assetType];

$assetStmt = $db->prepare("SELECT * FROM {$table} WHERE id = :id");
$assetStmt->execute([':id' => $assetId]);
$asset = $assetStmt->fetch(PDO::FETCH_ASSOC);

$userStmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$userStmt->execute([':id' => $_SESSION['user_id']]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

$conditionSummary = "Screen: {$conditionScreen}, Keyboard: {$conditionKeyboard}, Body: {$conditionBody}, Ports: {$conditionPorts}";
trackAsset($db, $assetType, $assetId, $assetTag, 'accepted', $_SESSION['user_id'], "Accepted by {$user['full_name']}. Condition: {$conditionSummary}");

notifyUser($db, $assignment['assigned_by'], 'Asset Accepted', "Asset {$assetTag} (".ucfirst($assetType).") has been accepted by {$user['full_name']}.", 'acceptance', 'assignment', $assignment['id']);

$adminStmt = $db->prepare("SELECT id FROM users WHERE role = 'admin' AND id != :assigned_by");
$adminStmt->execute([':assigned_by' => $assignment['assigned_by']]);
$admins = $adminStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($admins as $admin) {
    notifyUser($db, $admin['id'], 'Asset Accepted', "Asset {$assetTag} (".ucfirst($assetType).") has been accepted by {$user['full_name']}.", 'acceptance', 'assignment', $assignment['id']);
}

if (!empty($user['email'])) {
    $adminEmailStmt = $db->prepare("SELECT email, full_name FROM users WHERE id = :id");
    $adminEmailStmt->execute([':id' => $assignment['assigned_by']]);
    $adminInfo = $adminEmailStmt->fetch(PDO::FETCH_ASSOC);
    if ($adminInfo && !empty($adminInfo['email'])) {
        sendAcceptanceNotificationEmail($adminInfo['email'], $adminInfo['full_name'], $assetTag, $assetType, $user['full_name']);
    }
}

logAudit($db, "Asset {$assetTag} accepted by {$user['full_name']}", $assetTag, ucfirst($assetType));

echo json_encode(['success' => true, 'message' => 'Asset accepted successfully!', 'redirect' => 'login.php?accepted=1']);
