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

$stmt = $db->prepare("SELECT aa.*, u.email, u.full_name FROM asset_assignments aa JOIN users u ON aa.assigned_to = u.id WHERE aa.id = :id AND aa.status = 'pending'");
$stmt->execute([':id' => $id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Pending assignment not found']);
    exit;
}

$token = $assignment['token'];
$tableMap = ['laptop'=>'laptops','desktop'=>'desktops','printer'=>'printers','network'=>'networks','av'=>'av_systems'];
$table = $tableMap[$assignment['asset_type']];

$assetStmt = $db->prepare("SELECT * FROM {$table} WHERE id = :id");
$assetStmt->execute([':id' => $assignment['asset_id']]);
$asset = $assetStmt->fetch(PDO::FETCH_ASSOC);

$assetDetails = [];
if ($asset) {
    foreach ($asset as $k => $v) {
        if (!in_array($k, ['id','created_at','updated_at','assigned_to']) && !empty($v)) {
            $assetDetails[$k] = $v;
        }
    }
}

sendAssignmentEmail($db, $assignment['id'], $assignment['asset_tag'], $assignment['asset_type'], $assetDetails, $assignment['email'], $assignment['full_name'], $token);

logAudit($db, "Resent acceptance email for assignment #{$id}", $assignment['asset_tag'], ucfirst($assignment['asset_type']));

echo json_encode(['success' => true, 'message' => 'Email resent successfully']);
