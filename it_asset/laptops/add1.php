<?php
require_once '../config/db.php';
requireAdmin();
include '../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    requireCSRF();
    
    $database = new Database();
    $db = $database->getConnection();
    
    $required = ['asset_tag', 'serial_number', 'brand', 'model'];
    $missing = validateRequired($required, $_POST);
    
    if (!empty($missing)) {
        $error = "Please fill in all required fields: " . implode(', ', $missing);
    } else {
        $data = sanitizeInput($_POST);
        $allowed = ['asset_tag', 'serial_number', 'brand', 'model', 'processor', 'ram', 'storage', 
                     'storage_type', 'operating_system', 'status', 'department', 'assigned_to', 
                     'location', 'purchase_date', 'warranty_expiry', 'notes'];
        $clean = array_intersect_key($data, array_flip($allowed));
        
        $query = "INSERT INTO laptops (asset_tag, serial_number, brand, model, processor, ram, storage, 
                  storage_type, operating_system, status, department, assigned_to, location, 
                  purchase_date, warranty_expiry, notes) 
                  VALUES (:asset_tag, :serial_number, :brand, :model, :processor, :ram, :storage, 
                  :storage_type, :operating_system, :status, :department, :assigned_to, :location, 
                  :purchase_date, :warranty_expiry, :notes)";
        
        $stmt = $db->prepare($query);
        
        try {
            $stmt->execute($clean);
            logAudit($db, 'Added laptop', $clean['asset_tag'], 'laptops');
            $_SESSION['success'] = "Laptop added successfully!";
            redirect('list.php');
        } catch(PDOException $e) {
            error_log("Add laptop failed: " . $e->getMessage());
            $error = "An error occurred while adding the laptop. Please try again.";
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h4>Add New Laptop</h4>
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
                    <input type="text" name="asset_tag" class="form-control" required maxlength="50">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Serial Number *</label>
                    <input type="text" name="serial_number" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Brand *</label>
                    <input type="text" name="brand" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Model *</label>
                    <input type="text" name="model" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Processor</label>
                    <select name="processor" class="form-select">
                        <option value="">Select</option>
                        <option>Intel i3</option>
                        <option>Intel i5</option>
                        <option>Intel i7</option>
                        <option>Intel i9</option>
                        <option>AMD Ryzen 3</option>
                        <option>AMD Ryzen 5</option>
                        <option>AMD Ryzen 7</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label>RAM</label>
                    <select name="ram" class="form-select">
                        <option>4GB</option>
                        <option>8GB</option>
                        <option>16GB</option>
                        <option>32GB</option>
                        <option>64GB</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Storage</label>
                    <input type="text" name="storage" class="form-control" placeholder="e.g., 256GB, 512GB" maxlength="50">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Storage Type</label>
                    <select name="storage_type" class="form-select">
                        <option>SSD</option>
                        <option>HDD</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Operating System</label>
                    <input type="text" name="operating_system" class="form-control" placeholder="Windows 10/11, macOS, Linux" maxlength="50">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="In Stock">In Stock</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Scrap">Scrap</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Department</label>
                    <select name="department" class="form-select">
                        <option value="">Select</option>
                        <option>IT</option>
                        <option>HR</option>
                        <option>Finance</option>
                        <option>Operations</option>
                        <option>GPM</option>
                        <option>Sales</option>
                        <option>Marketing</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Assigned To</label>
                    <input type="text" name="assigned_to" class="form-control" maxlength="100">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Location</label>
                    <input type="text" name="location" class="form-control" maxlength="100">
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
                    <textarea name="notes" class="form-control" rows="3" maxlength="500"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Laptop</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
