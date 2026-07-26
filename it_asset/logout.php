<?php
require_once 'config/db.php';

$database = new Database();
$db = $database->getConnection();

if (isLoggedIn()) {
    logAudit($db, 'User logged out', $_SESSION['username'] . ' from ' . $_SERVER['REMOTE_ADDR']);
}

destroySessionAndRedirect('login.php');
?>
