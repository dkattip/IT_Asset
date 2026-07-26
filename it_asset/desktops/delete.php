<?php
require_once '../config/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method.';
    redirect('list.php');
}

requireCSRF();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Invalid desktop ID.';
    redirect('list.php');
}

$id = (int) $_GET['id'];

$database = new Database();
$db = $database->getConnection();

$query = "DELETE FROM desktops WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $id]);

logAudit($db, 'Deleted desktop', 'ID: ' . $id, 'desktops');

$_SESSION['success'] = 'Desktop deleted successfully!';
redirect('list.php');
