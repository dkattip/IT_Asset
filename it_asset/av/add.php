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

        $allowed = ['asset_tag', 'brand', 'model', 'av_type', 'screen_size', 'resolution',
                     'department', 'location', 'status', 'purchase_date', 'warranty_expiry', 'notes'];
        $clean = array_intersect_key($data, array_flip($allowed));

        $query = "INSERT INTO av_systems (asset_tag, brand, model, av_type, screen_size, resolution,
                  department, location, status, purchase_date, warranty_expiry, notes)
                  VALUES (:asset_tag, :brand, :model, :av_type, :screen_size, :resolution,
                  :department, :location, :status, :purchase_date, :warranty_expiry, :notes)";

        $stmt = $db->prepare($query);

        try {
            $stmt->execute($clean);
            logAudit($db, 'Added AV Device', $clean['asset_tag'] ?? '', 'av');
            trackAsset($db, 'av', $db->lastInsertId(), $clean['asset_tag'] ?? '', 'created', $_SESSION['user_id'], 'Asset created');
            $_SESSION['success'] = "AV device added successfully!";
            redirect('list.php');
        } catch(PDOException $e) {
            error_log("Add AV device failed: " . $e->getMessage());
            $error = "An error occurred while adding the record. Please try again.";
        }
    }
}
include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h4>Add AV Device</h4>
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
                    <label>Brand *</label>
                    <input type="text" name="brand" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Model *</label>
                    <input type="text" name="model" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>AV Type</label>
                    <select name="av_type" class="form-select">
                        <option value="">Select</option>
                        <option value="Projector">Projector</option>
                        <option value="TV">TV</option>
                        <option value="Video Conference">Video Conference</option>
                        <option value="Display">Display</option>
                        <option value="Speaker System">Speaker System</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Screen Size</label>
                    <input type="text" name="screen_size" class="form-control" placeholder="e.g., 55 inch, 75 inch">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Resolution</label>
                    <input type="text" name="resolution" class="form-control" placeholder="1920x1080, 4K UHD, etc.">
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
                    <label>Location</label>
                    <input type="text" name="location" class="form-control">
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
            <button type="submit" class="btn btn-primary">Save AV Device</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>