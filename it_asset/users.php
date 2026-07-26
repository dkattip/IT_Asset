<?php
require_once 'config/db.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    requireCSRF();

    if ($_POST['action'] == 'add') {
        $required = ['username', 'password', 'full_name', 'email'];
        $missing = validateRequired($required, $_POST);

        if (!empty($missing)) {
            $_SESSION['error'] = "Please fill in all required fields: " . implode(', ', $missing);
        } elseif (!validateEmail($_POST['email'])) {
            $_SESSION['error'] = "Please enter a valid email address.";
        } elseif (strlen($_POST['password']) < 8) {
            $_SESSION['error'] = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/[A-Z]/', $_POST['password']) || !preg_match('/[a-z]/', $_POST['password']) || !preg_match('/[0-9]/', $_POST['password']) || !preg_match('/[^A-Za-z0-9]/', $_POST['password'])) {
            $_SESSION['error'] = "Password must contain uppercase, lowercase, number, and a special character.";
        } else {
            $data = sanitizeInput($_POST);

            $checkStmt = $db->prepare("SELECT COUNT(*) as cnt FROM users WHERE username = :username");
            $checkStmt->execute([':username' => $data['username']]);
            if ($checkStmt->fetch()['cnt'] > 0) {
                $_SESSION['error'] = "Username already exists. Please choose a different one.";
            } else {
                $query = "INSERT INTO users (username, password, email, full_name, role)
                          VALUES (:username, :password, :email, :full_name, :role)";
                $stmt = $db->prepare($query);
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);

                try {
                    $stmt->execute([
                        ':username' => $data['username'],
                        ':password' => $hashedPassword,
                        ':email' => $data['email'],
                        ':full_name' => $data['full_name'],
                        ':role' => in_array($data['role'] ?? '', ['admin', 'user']) ? $data['role'] : 'user'
                    ]);
                    logAudit($db, 'Created user', $data['username'], 'users');
                    $_SESSION['success'] = "User created successfully!";
                } catch(PDOException $e) {
                    error_log("Create user failed: " . $e->getMessage());
                    $_SESSION['error'] = "An error occurred while creating the user.";
                }
            }
        }
    } elseif ($_POST['action'] == 'delete') {
        if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
            $_SESSION['error'] = "Invalid user ID.";
        } elseif ($_POST['id'] == $_SESSION['user_id']) {
            $_SESSION['error'] = "You cannot delete your own account.";
        } else {
            $id = (int)$_POST['id'];

            $userStmt = $db->prepare("SELECT username FROM users WHERE id = :id");
            $userStmt->execute([':id' => $id]);
            $targetUser = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($targetUser) {
                $query = "DELETE FROM users WHERE id = :id";
                $stmt = $db->prepare($query);
                try {
                    $stmt->execute([':id' => $id]);
                    logAudit($db, 'Deleted user', $targetUser['username'], 'users');
                    $_SESSION['success'] = "User deleted successfully!";
                } catch(PDOException $e) {
                    error_log("Delete user failed: " . $e->getMessage());
                    $_SESSION['error'] = "An error occurred while deleting the user.";
                }
            } else {
                $_SESSION['error'] = "User not found.";
            }
        }
    }
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk'])) {
    requireCSRF();

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $import_error = "Please select a valid CSV file.";
    } else {
        $file = $_FILES['csv_file'];
        if ($file['size'] > 5 * 1024 * 1024) {
            $import_error = "File too large. Maximum 5MB allowed.";
        } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
            $import_error = "Only .csv files are accepted.";
        } else {
            $realTmp = realpath($file['tmp_name']);
                $uploadTmp = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
                if ($realTmp === false || (strpos($realTmp, $uploadTmp) !== 0 && strpos($realTmp, sys_get_temp_dir()) !== 0)) {
                $import_error = "Invalid upload file.";
            } else {
                $handle = fopen($realTmp, 'r');
                if ($handle === false) {
                    $import_error = "Cannot read the uploaded file.";
                } else {
                    $header = fgetcsv($handle);
                    $imported = 0;
                    $skipped = 0;
                    $errors = [];
                    $lineNum = 1;

                    while (($row = fgetcsv($handle)) !== false) {
                        $lineNum++;
                        if (count($row) < 4) { $errors[] = "Line $lineNum: Not enough columns (need: username, password, full_name, email)"; continue; }

                        $username = trim($row[0]);
                        $password = trim($row[1]);
                        $full_name = trim($row[2]);
                        $email = trim($row[3]);
                        $role = trim($row[4] ?? 'user');

                        if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
                            $errors[] = "Line $lineNum: Missing required fields (username, password, full_name, email)";
                            continue;
                        }

                        if (strlen($password) < 8) {
                            $errors[] = "Line $lineNum: Password too short (min 8 chars) for user '$username'";
                            continue;
                        }

                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Line $lineNum: Invalid email '$email' for user '$username'";
                            continue;
                        }

                        $checkStmt = $db->prepare("SELECT COUNT(*) as cnt FROM users WHERE username = :username");
                        $checkStmt->execute([':username' => $username]);
                        if ($checkStmt->fetch()['cnt'] > 0) {
                            $skipped++;
                            continue;
                        }

                        try {
                            $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (:username, :password, :email, :full_name, :role)");
                            $stmt->execute([
                                ':username' => $username,
                                ':password' => password_hash($password, PASSWORD_DEFAULT),
                                ':email' => $email,
                                ':full_name' => $full_name,
                                ':role' => in_array($role, ['admin', 'user']) ? $role : 'user'
                            ]);
                            $imported++;
                        } catch (PDOException $e) {
                            $errors[] = "Line $lineNum: " . $e->getMessage();
                        }
                    }
                    fclose($handle);

                    logAudit($db, "Bulk imported $imported users", "$imported imported, $skipped skipped", 'users');
                    $msg = "Imported $imported users successfully.";
                    if ($skipped > 0) { $msg .= " $skipped duplicate(s) skipped."; }
                    $_SESSION['success'] = $msg;
                    if (!empty($errors)) {
                        $_SESSION['error'] = count($errors) . " rows had errors: " . implode('; ', array_slice($errors, 0, 5));
                    }
                    redirect('users.php');
                }
            }
        }
    }
}

$query = "SELECT * FROM users ORDER BY created_at DESC";
$stmt = $db->query($query);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>User Management</h2>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Add User
        </button>
        <a href="?tab=bulk" class="btn btn-success <?php echo isset($_GET['tab']) && $_GET['tab'] == 'bulk' ? 'd-none' : ''; ?>">
            <i class="bi bi-upload"></i> Bulk Import
        </a>
    </div>
</div>

<?php if (isset($_GET['tab']) && $_GET['tab'] == 'bulk'): ?>

<div class="row">
    <div class="col-md-8">
        <div class="card border-primary">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-upload"></i> Import Users from CSV</h5>
            </div>
            <div class="card-body">
                <?php if (isset($import_error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($import_error); ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="bulk" value="1">
                    <div class="mb-3">
                        <label class="form-label">Select CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <div class="form-text">Upload a CSV file with user data. Max 5MB. Duplicates are skipped.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Import CSV
                    </button>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-success">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> CSV Format</h5>
            </div>
            <div class="card-body">
                <p class="mb-2">Your CSV must have these columns in order:</p>
                <ol class="small" style="font-size:0.8rem;">
                    <li>Username *</li>
                    <li>Password * (min 8 chars)</li>
                    <li>Full Name *</li>
                    <li>Email *</li>
                    <li>Role (user / admin)</li>
                </ol>
                <p class="small text-muted">* = Required fields. Existing usernames are skipped automatically.</p>
                <div class="alert alert-info small py-2 mb-0">
                    <strong>Example row:</strong><br>
                    <code>john, Pass@1234, John Smith, john@company.com, user</code>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'info'; ?>">
                                <?php echo htmlspecialchars($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user? This action cannot be undone.')">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php echo csrfField(); ?>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label>Username *</label>
                        <input type="text" name="username" class="form-control" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label>Password * (min 8 chars: upper, lower, number, special)</label>
                        <input type="password" name="password" class="form-control" required minlength="8" maxlength="128">
                    </div>
                    <div class="mb-3">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label>Role</label>
                        <select name="role" class="form-select">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
