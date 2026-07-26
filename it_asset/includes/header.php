<?php
if (basename($_SERVER['PHP_SELF']) != 'login.php' && !isLoggedIn()) {
    redirect('login.php');
}
setSecurityHeaders();
require_once __DIR__ . '/../config/email.php';
$depth = count(explode('/', trim(dirname($_SERVER['SCRIPT_NAME']), '/'))) - 1;
$base = str_repeat('../', $depth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Asset Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
            padding-left: 30px;
        }
        .sidebar .active {
            background: rgba(255,255,255,0.2);
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-In-Stock { background: #28a745; color: white; }
        .status-Assigned { background: #007bff; color: white; }
        .status-Maintenance { background: #ffc107; color: black; }
        .status-Scrap { background: #dc3545; color: white; }
        .navbar-brand {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center py-4">
                    <h4 class="text-white">IT Asset Manager</h4>
                    <small class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User'); ?></small>
                </div>
                <nav>
                    <a href="<?php echo $base; ?>index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="<?php echo $base; ?>laptops/list.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'laptops') !== false ? 'active' : ''; ?>">
                        <i class="bi bi-laptop"></i> Laptops
                    </a>
                    <a href="<?php echo $base; ?>printers/list.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'printers') !== false ? 'active' : ''; ?>">
                        <i class="bi bi-printer"></i> Printers
                    </a>
                    <a href="<?php echo $base; ?>networks/list.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'networks') !== false ? 'active' : ''; ?>">
                        <i class="bi bi-hdd-network"></i> Network Devices
                    </a>
                    <a href="<?php echo $base; ?>av/list.php" class="<?php echo strpos($_SERVER['PHP_SELF'], '/av/') !== false ? 'active' : ''; ?>">
                        <i class="bi bi-tv"></i> AV Systems
                    </a>
                    <a href="<?php echo $base; ?>desktops/list.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'desktops') !== false ? 'active' : ''; ?>">
                        <i class="bi bi-pc-display"></i> Desktops
                    </a>
                    <?php if (isAdmin()): ?>
                    <a href="<?php echo $base; ?>users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i> Users
                    </a>
                    <a href="<?php echo $base; ?>assignments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'assignments.php' ? 'active' : ''; ?>">
                        <i class="bi bi-arrow-left-right"></i> Assignments
                    </a>
                    <a href="<?php echo $base; ?>audit_logs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'audit_logs.php' ? 'active' : ''; ?>">
                        <i class="bi bi-journal-text"></i> Activity Logs
                    </a>
                    <a href="<?php echo $base; ?>asset_tracking.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'asset_tracking.php' ? 'active' : ''; ?>">
                        <i class="bi bi-geo-alt"></i> Asset Tracking
                    </a>
                    <a href="<?php echo $base; ?>reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                        <i class="bi bi-file-earmark-bar-graph"></i> Reports
                    </a>
                    <a href="<?php echo $base; ?>backup.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'backup.php' ? 'active' : ''; ?>">
                        <i class="bi bi-cloud-arrow-down"></i> Backup
                    </a>
                    <a href="<?php echo $base; ?>import_history.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'import_history.php' ? 'active' : ''; ?>">
                        <i class="bi bi-clock-history"></i> Import History
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo $base; ?>logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </nav>
            </div>
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-end mb-2">
                    <a href="<?php echo $base; ?>notifications.php" class="btn btn-outline-secondary btn-sm position-relative" style="border-radius:50px;" id="notifBell">
                        <i class="bi bi-bell"></i> Notifications
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notif-badge" style="display:none;font-size:0.6rem;">
                            0
                        </span>
                    </a>
                </div>
                <?php 
                $success = getSuccess();
                $error = getError();
                ?>
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
    <?php endif; ?>
