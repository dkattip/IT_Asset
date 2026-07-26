<?php
require_once '../config/db.php';
require_once '../config/email.php';
requireAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('list.php');
}

$database = new Database();
$db = $database->getConnection();

$usersStmt = $db->query("SELECT id, full_name, username, email FROM users WHERE role = 'user' ORDER BY full_name");
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$id = (int)$_GET['id'];
$query = "SELECT * FROM laptops WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    redirect('list.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    requireCSRF();

    $required = ['asset_tag', 'serial_number', 'brand', 'model'];
    $missing = validateRequired($required, $_POST);
    if (!empty($missing)) {
        $error = "Please fill in all required fields: " . implode(', ', $missing);
    } else {
        $data = sanitizeInput($_POST);

        $allowed = ['asset_tag', 'serial_number', 'brand', 'model', 'processor', 'ram', 'storage', 'storage_type', 'operating_system', 'status', 'department', 'assigned_to', 'assigned_user_id', 'location', 'purchase_date', 'warranty_expiry', 'notes'];
        $clean = array_intersect_key($data, array_flip($allowed));

        $setParts = [];
        $params = [];
        foreach ($clean as $key => $value) {
            $setParts[] = "$key = :$key";
            $params[":$key"] = $value;
        }
        $params[':id'] = $id;

        try {
            $updateQuery = "UPDATE laptops SET " . implode(', ', $setParts) . " WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute($params);
            
            $newUserId = $_POST['assigned_user_id'] ?? null;
            $oldUserId = $item['assigned_user_id'] ?? null;

            if ($newUserId && $newUserId != $oldUserId && $newUserId != '') {
                $assignUserStmt = $db->prepare("SELECT * FROM users WHERE id = :id");
                $assignUserStmt->execute([':id' => $newUserId]);
                $assignUser = $assignUserStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($assignUser && !empty($assignUser['email'])) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
                    
                    $assetType = 'laptop';
                    $assignStmt = $db->prepare("INSERT INTO asset_assignments (asset_type, asset_id, asset_tag, assigned_to, assigned_by, status, token, token_expires, assigned_at) VALUES (:atype, :aid, :atag, :ato, :aby, 'pending', :token, :expires, NOW())");
                    $assignStmt->execute([
                        ':atype' => $assetType,
                        ':aid' => $id,
                        ':atag' => $item['asset_tag'],
                        ':ato' => $newUserId,
                        ':aby' => $_SESSION['user_id'],
                        ':token' => $token,
                        ':expires' => $expires
                    ]);
                    $assignmentId = $db->lastInsertId();
                    
                    $db->prepare("UPDATE laptops SET assigned_user_id = :uid, assigned_to = :name WHERE id = :id")->execute([':uid' => $newUserId, ':name' => $assignUser['full_name'], ':id' => $id]);
                    
                    notifyUser($db, $newUserId, 'Asset Assigned', 'Asset ' . $item['asset_tag'] . ' (Laptop) has been assigned to you. Please accept it.', 'assignment', 'assignment', $assignmentId);
                    
                    $assetDetails = [];
                    foreach (['brand','model','processor','ram','storage','operating_system','serial_number'] as $f) {
                        if (!empty($item[$f])) $assetDetails[$f] = $item[$f];
                    }
                    sendAssignmentEmail($db, $assignmentId, $item['asset_tag'], $assetType, $assetDetails, $assignUser['email'], $assignUser['full_name'], $token);
                    
                    trackAsset($db, $assetType, $id, $item['asset_tag'], 'assigned', $_SESSION['user_id'], 'Assigned to ' . $assignUser['full_name']);
                }
            }

            if (empty($newUserId) && !empty($oldUserId)) {
                $assetType = 'laptop';
                trackAsset($db, $assetType, $id, $item['asset_tag'], 'unassigned', $_SESSION['user_id'], 'Unassigned');
                $db->prepare("UPDATE laptops SET assigned_user_id = NULL, assigned_to = NULL WHERE id = :id")->execute([':id' => $id]);
                $db->prepare("UPDATE asset_assignments SET status = 'returned' WHERE asset_type = :atype AND asset_id = :aid AND status IN ('pending','accepted')")->execute([':atype' => $assetType, ':aid' => $id]);
            }
            
            logAudit($db, 'Updated laptop', $clean['asset_tag'] ?? '', 'Laptops');
            trackAsset($db, 'laptop', $id, $clean['asset_tag'] ?? '', 'updated', $_SESSION['user_id'], 'Asset details updated');
            if (isset($_POST['status']) && $_POST['status'] !== ($item['status'] ?? '')) {
                trackAsset($db, 'laptop', $id, $item['asset_tag'] ?? '', 'status_changed', $_SESSION['user_id'], 'Status changed from ' . ($item['status'] ?? '') . ' to ' . $_POST['status']);
            }
            $_SESSION['success'] = "Laptop updated successfully!";
            redirect('list.php');
        } catch(PDOException $e) {
            error_log("Update laptop failed: " . $e->getMessage());
            $error = "An error occurred while updating the record. Please try again.";
        }
    }
}

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h4>Edit Laptop</h4>
    </div>
    <div class="card-body">
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Asset Tag *</label>
                    <input type="text" name="asset_tag" class="form-control" value="<?php echo htmlspecialchars($item['asset_tag']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Serial Number *</label>
                    <input type="text" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($item['serial_number']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Brand *</label>
                    <input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($item['brand']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Model *</label>
                    <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($item['model']); ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Processor</label>
                    <select name="processor" class="form-select">
                        <option value="">Select</option>
                        <option <?php echo $item['processor'] == 'Intel i3' ? 'selected' : ''; ?>>Intel i3</option>
                        <option <?php echo $item['processor'] == 'Intel i5' ? 'selected' : ''; ?>>Intel i5</option>
                        <option <?php echo $item['processor'] == 'Intel i7' ? 'selected' : ''; ?>>Intel i7</option>
                        <option <?php echo $item['processor'] == 'Intel i9' ? 'selected' : ''; ?>>Intel i9</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label>RAM</label>
                    <select name="ram" class="form-select">
                        <option <?php echo $item['ram'] == '4GB' ? 'selected' : ''; ?>>4GB</option>
                        <option <?php echo $item['ram'] == '8GB' ? 'selected' : ''; ?>>8GB</option>
                        <option <?php echo $item['ram'] == '16GB' ? 'selected' : ''; ?>>16GB</option>
                        <option <?php echo $item['ram'] == '32GB' ? 'selected' : ''; ?>>32GB</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Storage</label>
                    <input type="text" name="storage" class="form-control" value="<?php echo htmlspecialchars($item['storage']); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Storage Type</label>
                    <select name="storage_type" class="form-select">
                        <option <?php echo $item['storage_type'] == 'SSD' ? 'selected' : ''; ?>>SSD</option>
                        <option <?php echo $item['storage_type'] == 'HDD' ? 'selected' : ''; ?>>HDD</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Operating System</label>
                    <input type="text" name="operating_system" class="form-control" value="<?php echo htmlspecialchars($item['operating_system']); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option <?php echo $item['status'] == 'In Stock' ? 'selected' : ''; ?>>In Stock</option>
                        <option <?php echo $item['status'] == 'Assigned' ? 'selected' : ''; ?>>Assigned</option>
                        <option <?php echo $item['status'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        <option <?php echo $item['status'] == 'Scrap' ? 'selected' : ''; ?>>Decommissioned</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Department</label>
                    <select name="department" class="form-select">
                        <option value="">Select</option>
                        <option <?php echo $item['department'] == 'IT' ? 'selected' : ''; ?>>IT</option>
                        <option <?php echo $item['department'] == 'HR' ? 'selected' : ''; ?>>HR</option>
                        <option <?php echo $item['department'] == 'Finance' ? 'selected' : ''; ?>>Finance</option>
                        <option <?php echo $item['department'] == 'Operations' ? 'selected' : ''; ?>>Operations</option>
                        <option <?php echo $item['department'] == 'GPM' ? 'selected' : ''; ?>>GPM</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Assigned To</label>
                    <select name="assigned_user_id" class="form-select" id="assigned_user_id">
                        <option value="">-- Select User --</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo ($item['assigned_user_id'] ?? '') == $u['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['full_name'] . ' (@' . $u['username'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Location</label>
                    <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($item['location']); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?php echo $item['purchase_date']; ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Warranty Expiry</label>
                    <input type="date" name="warranty_expiry" class="form-control" value="<?php echo $item['warranty_expiry']; ?>">
                </div>
                <div class="col-12 mb-3">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($item['notes']); ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Update Laptop</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
