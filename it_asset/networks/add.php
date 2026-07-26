<?php
require_once '../config/db.php';
require_once '../config/email.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    requireCSRF();

    $database = new Database();
    $db = $database->getConnection();

    $required = ['asset_tag', 'brand', 'model'];
    $missing = validateRequired($required, $_POST);
    if (!empty($missing)) {
        $error = "Please fill in all required fields: " . implode(', ', $missing);
    } else {
        $data = sanitizeInput($_POST);

        $allowed = ['asset_tag', 'brand', 'model', 'device_type', 'ip_address', 'mac_address',
                     'port_count', 'location', 'department', 'status', 'purchase_date',
                     'warranty_expiry', 'notes'];
        $clean = array_intersect_key($data, array_flip($allowed));

        $query = "INSERT INTO networks (asset_tag, brand, model, device_type, ip_address, mac_address,
                  port_count, location, department, status, purchase_date, warranty_expiry, notes)
                  VALUES (:asset_tag, :brand, :model, :device_type, :ip_address, :mac_address,
                  :port_count, :location, :department, :status, :purchase_date, :warranty_expiry, :notes)";

        $stmt = $db->prepare($query);

        try {
            $stmt->execute($clean);
            logAudit($db, 'Added Network Device', $clean['asset_tag'] ?? '', 'networks');
            trackAsset($db, 'network', $db->lastInsertId(), $clean['asset_tag'] ?? '', 'created', $_SESSION['user_id'], 'Asset created');
            $_SESSION['success'] = "Network device added successfully!";
            redirect('list.php');
        } catch(PDOException $e) {
            error_log("Add network device failed: " . $e->getMessage());
            $error = "An error occurred while adding the record. Please try again.";
        }
    }
}
include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h4>Add Network Device</h4>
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
                    <input type="text" name="asset_tag" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Device Type</label>
                    <select name="device_type" class="form-select">
                        <option value="">Select</option>
                        <option value="Router">Router</option>
                        <option value="Switch">Switch</option>
                        <option value="Firewall">Firewall</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Brand *</label>
                    <input type="text" name="brand" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Model *</label>
                    <input type="text" name="model" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>IP Address</label>
                    <input type="text" name="ip_address" class="form-control" placeholder="192.168.1.1">
                </div>
                <div class="col-md-6 mb-3">
                    <label>MAC Address</label>
                    <input type="text" name="mac_address" class="form-control" placeholder="00:1A:2B:3C:4D:5E">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Port Count</label>
                    <input type="number" name="port_count" class="form-control" placeholder="e.g., 24, 48">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Location</label>
                    <input type="text" name="location" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Department</label>
                    <select name="department" class="form-select">
                        <option value="">Select</option>
                        <option>IT</option>
                        <option>HR</option>
                        <option>Finance</option>
                        <option>Operations</option>
                        <option>Sales</option>
                        <option>Marketing</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="In Stock">In Stock</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Scrap">Decommissioned</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Warranty Expiry</label>
                    <input type="date" name="warranty_expiry" class="form-control">
                </div>
                <div class="col-12 mb-3">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Device</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>