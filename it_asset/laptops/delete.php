<?php
require_once '../config/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method.';
    redirect('list.php');
}

requireCSRF();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Invalid laptop ID.';
    redirect('list.php');
}

$id = (int) $_GET['id'];

$database = new Database();
$db = $database->getConnection();

$query = "DELETE FROM laptops WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $id]);

logAudit($db, 'Deleted laptop', 'ID: ' . $id, 'laptops');

$_SESSION['success'] = 'Laptop deleted successfully!';
redirect('list.php');
