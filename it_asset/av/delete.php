<?php
require_once '../config/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method.';
    redirect('list.php');
}

requireCSRF();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Invalid AV system ID.';
    redirect('list.php');
}

$id = (int) $_GET['id'];

$database = new Database();
$db = $database->getConnection();

$query = "DELETE FROM av_systems WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $id]);

logAudit($db, 'Deleted AV device', 'ID: ' . $id, 'av_systems');

$_SESSION['success'] = 'AV device deleted successfully!';
redirect('list.php');
