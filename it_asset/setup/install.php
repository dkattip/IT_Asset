<?php
/**
 * IT Asset Management - Setup Script
 * 
 * Run this ONCE after copying files to XAMPP htdocs:
 *   http://localhost/it_asset/setup/install.php
 * 
 * Safe for production: uses IF NOT EXISTS, no data loss
 */

$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (strpos($envContent, 'DB_HOST') !== false && preg_match('/DB_HOST=(\S+)/', $envContent, $m) && $m[1] !== '') {
        die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
            <h2>Setup Already Complete</h2>
            <p>This application is already configured. To reconfigure, edit the <code>.env</code> file manually.</p>
            <a href="../login.php">Go to Login</a>
        </div>');
    }
}

function validateDBInput($input, $pattern = '/^[a-zA-Z0-9._-]+$/') {
    return preg_match($pattern, $input) ? $input : '';
}

$host = validateDBInput($_POST['db_host'] ?? 'localhost');
$dbName = validateDBInput($_POST['db_name'] ?? 'it_assets_management');
$dbUser = validateDBInput($_POST['db_user'] ?? 'root');
$dbPass = $_POST['db_pass'] ?? '';
$adminUser = validateDBInput($_POST['admin_user'] ?? 'admin', '/^[a-zA-Z0-9_]+$/');
$adminPass = $_POST['admin_pass'] ?? '';
$adminName = $_POST['admin_name'] ?? 'Administrator';
$adminEmail = $_POST['admin_email'] ?? '';

$results = [];
$success = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1: Connect to MySQL server
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $results[] = ['step' => 'Connect to MySQL', 'status' => true, 'msg' => 'Connected successfully'];
    } catch (PDOException $e) {
        $results[] = ['step' => 'Connect to MySQL', 'status' => false, 'msg' => $e->getMessage()];
        $success = false;
    }

    // Step 2: Create database
    if ($success) {
        try {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            $results[] = ['step' => 'Create Database', 'status' => true, 'msg' => "Database '$dbName' ready"];
            $pdo->exec("USE `$dbName`");
        } catch (PDOException $e) {
            $results[] = ['step' => 'Create Database', 'status' => false, 'msg' => $e->getMessage()];
            $success = false;
        }
    }

    // Step 3: Run migration SQL
    if ($success) {
        $sqlFile = dirname(__DIR__) . '/database/migration.sql';
        if (file_exists($sqlFile)) {
            try {
                $sql = file_get_contents($sqlFile);
                $pdo->exec($sql);
                $results[] = ['step' => 'Run Migration', 'status' => true, 'msg' => 'All tables created/updated'];
            } catch (PDOException $e) {
                $results[] = ['step' => 'Run Migration', 'status' => false, 'msg' => $e->getMessage()];
                $success = false;
            }
        } else {
            $results[] = ['step' => 'Run Migration', 'status' => false, 'msg' => 'database/migration.sql not found'];
            $success = false;
        }
    }

    // Step 4: Create admin user (if not exists)
    if ($success && !empty($adminUser) && !empty($adminPass)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$adminUser]);
            if ($stmt->fetchColumn() == 0) {
                $hash = password_hash($adminPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, 'admin')");
                $stmt->execute([$adminUser, $hash, $adminName, $adminEmail]);
                $results[] = ['step' => 'Create Admin User', 'status' => true, "msg" => "Admin user '$adminUser' created"];
            } else {
                // Update password
                $hash = password_hash($adminPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
                $stmt->execute([$hash, $adminUser]);
                $results[] = ['step' => 'Update Admin User', 'status' => true, "msg" => "Password updated for '$adminUser'"];
            }
        } catch (PDOException $e) {
            $results[] = ['step' => 'Create Admin User', 'status' => false, 'msg' => $e->getMessage()];
            $success = false;
        }
    }

    // Step 5: Write .env file
    if ($success) {
        $envPath = dirname(__DIR__) . '/.env';
        $envContent = "DB_HOST=$host\nDB_NAME=$dbName\nDB_USER=$dbUser\nDB_PASS=$dbPass\nAPP_NAME=Innovations IT Asset Management\nAPP_URL=http://localhost/" . basename(dirname(__DIR__)) . "\n";
        if (file_put_contents($envPath, $envContent)) {
            $results[] = ['step' => 'Write .env', 'status' => true, 'msg' => 'Configuration saved'];
        } else {
            $results[] = ['step' => 'Write .env', 'status' => false, 'msg' => 'Could not write .env (check permissions)'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - IT Asset Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h3><i class="bi bi-gear"></i> IT Asset Management - Setup</h3>
                    <small>One-click setup for XAMPP / MySQL</small>
                </div>
                <div class="card-body">
                    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                        <h5 class="mb-3">Setup Results</h5>
                        <?php foreach ($results as $r): ?>
                            <div class="alert alert-<?php echo $r['status'] ? 'success' : 'danger'; ?> py-2 mb-2">
                                <i class="bi bi-<?php echo $r['status'] ? 'check-circle' : 'x-circle'; ?>"></i>
                                <strong><?php echo htmlspecialchars($r['step']); ?>:</strong>
                                <?php echo htmlspecialchars($r['msg']); ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-info mt-3">
                                <h5><i class="bi bi-check-circle"></i> Setup Complete!</h5>
                                <p class="mb-1"><strong>Login:</strong> <?php echo htmlspecialchars($adminUser); ?> / <?php echo htmlspecialchars($adminPass); ?></p>
                                <hr>
                                <a href="../login.php" class="btn btn-primary">
                                    <i class="bi bi-box-arrow-in-right"></i> Go to Login
                                </a>
                                <a href="../index.php" class="btn btn-success">
                                    <i class="bi bi-speedometer2"></i> Go to Dashboard
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <a href="install.php" class="btn btn-outline-secondary mt-2">Run Setup Again</a>
                    <?php else: ?>
                        <form method="POST">
                            <h5>Database Configuration</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">DB Host</label>
                                    <input type="text" name="db_host" class="form-control" value="<?php echo htmlspecialchars($host); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">DB Name</label>
                                    <input type="text" name="db_name" class="form-control" value="<?php echo htmlspecialchars($dbName); ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">DB Username</label>
                                    <input type="text" name="db_user" class="form-control" value="<?php echo htmlspecialchars($dbUser); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">DB Password</label>
                                    <input type="text" name="db_pass" class="form-control" value="<?php echo htmlspecialchars($dbPass); ?>">
                                </div>
                            </div>
                            
                            <hr>
                            <h5>Admin Account</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="admin_user" class="form-control" value="<?php echo htmlspecialchars($adminUser); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password</label>
                                    <input type="text" name="admin_pass" class="form-control" value="<?php echo htmlspecialchars($adminPass); ?>" placeholder="Min 8 chars, include A-Z, a-z, 0-9">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="admin_name" class="form-control" value="<?php echo htmlspecialchars($adminName); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="admin_email" class="form-control" value="<?php echo htmlspecialchars($adminEmail); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-rocket"></i> Run Setup
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
