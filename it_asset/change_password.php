<?php
require_once 'config/db.php';
requireLogin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid security token. Please try again.";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        $current_password = $_POST['current_password'] ?? '';
        $username = trim($_POST['username'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (isAdmin()) {
            if (empty($current_password)) {
                $error = "Please enter your current password to change another user's password.";
            } elseif (empty($username)) {
                $error = "Please select a user.";
            } elseif (!password_verify($current_password, $_SESSION['password'] ?? '')) {
                $error = "Current password is incorrect.";
            }
        } else {
            if (empty($current_password)) {
                $error = "Please enter your current password.";
            } elseif (!password_verify($current_password, $_SESSION['password'] ?? '')) {
                $error = "Current password is incorrect.";
            } else {
                $username = $_SESSION['username'] ?? '';
            }
        }

        if (empty($error)) {
            if ($new_password !== $confirm_password) {
                $error = "Passwords do not match!";
            } elseif (strlen($new_password) < 8) {
                $error = "Password must be at least 8 characters long.";
            } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password) || !preg_match('/[^A-Za-z0-9]/', $new_password)) {
                $error = "Password must contain uppercase, lowercase, number, and a special character.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $query = "UPDATE users SET password = :password WHERE username = :username";
                $stmt = $db->prepare($query);

                try {
                    if ($stmt->execute([':password' => $hashed_password, ':username' => $username])) {
                        logAudit($db, 'Changed password for', $username, 'users');
                        $message = "Password changed successfully for user: " . htmlspecialchars($username);
                    } else {
                        $error = "Failed to update password. User may not exist.";
                    }
                } catch(PDOException $e) {
                    error_log("Password change failed: " . $e->getMessage());
                    $error = "An error occurred while changing the password.";
                }
            }
        }
    }
}

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT password FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
$_SESSION['password'] = $currentUser['password'] ?? '';

if (isAdmin()) {
    $users = $db->query("SELECT id, username, full_name, role FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $users = $db->query("SELECT id, username, full_name, role FROM users WHERE id = " . (int)$_SESSION['user_id'])->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Admin Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 50px 0;
        }
        .container {
            max-width: 500px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Change Admin/User Password</h4>
            </div>
            <div class="card-body">
                <?php if($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php echo csrfField(); ?>
                    <div class="mb-3">
                        <label>Your Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>

                    <?php if (isAdmin()): ?>
                    <div class="mb-3">
                        <label>Select User</label>
                        <select name="username" class="form-select" required>
                            <option value="">Choose user...</option>
                            <?php foreach($users as $user): ?>
                            <option value="<?php echo htmlspecialchars($user['username']); ?>">
                                <?php echo htmlspecialchars($user['username']); ?>
                                (<?php echo htmlspecialchars($user['full_name']); ?> - <?php echo htmlspecialchars($user['role']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($_SESSION['username']); ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8" maxlength="128">
                        <small class="text-muted">Min 8 characters, must include uppercase, lowercase, and a number.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="8" maxlength="128">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Change Password</button>
                </form>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="index.php" class="text-white">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
