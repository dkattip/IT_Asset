<?php
require_once '../config/db.php';
require_once '../config/email.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['bulk'])) {
    requireCSRF();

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
            logAudit($db, 'Added Laptop', $clean['asset_tag'] ?? '', 'laptops');
            trackAsset($db, 'laptop', $db->lastInsertId(), $clean['asset_tag'] ?? '', 'created', $_SESSION['user_id'], 'Asset created');
            $_SESSION['success'] = "Laptop added successfully!";
            redirect('list.php');
        } catch(PDOException $e) {
            error_log("Add laptop failed: " . $e->getMessage());
            $error = "An error occurred while adding the record. Please try again.";
        }
    }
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
                $errors = [];
                $lineNum = 1;

                while (($row = fgetcsv($handle)) !== false) {
                    $lineNum++;
                    if (count($row) < 4) { $errors[] = "Line $lineNum: Not enough columns"; continue; }

                    $asset_tag = trim($row[0]);
                    $serial_number = trim($row[1]);
                    $brand = trim($row[2]);
                    $model = trim($row[3]);

                    if (empty($asset_tag) || empty($brand) || empty($model)) {
                        $errors[] = "Line $lineNum: Missing required fields (Asset Tag, Brand, Model)";
                        continue;
                    }

                    try {
                        $stmt = $db->prepare("INSERT INTO laptops (asset_tag, serial_number, brand, model, processor, ram, storage, storage_type, operating_system, status, department, assigned_to, location, purchase_date, warranty_expiry, notes)
                            VALUES (:asset_tag, :serial_number, :brand, :model, :processor, :ram, :storage, :storage_type, :operating_system, :status, :department, :assigned_to, :location, :purchase_date, :warranty_expiry, :notes)");
                        $stmt->execute([
                            ':asset_tag' => $asset_tag,
                            ':serial_number' => trim($row[1] ?? ''),
                            ':brand' => $brand,
                            ':model' => $model,
                            ':processor' => trim($row[4] ?? ''),
                            ':ram' => trim($row[5] ?? ''),
                            ':storage' => trim($row[6] ?? ''),
                            ':storage_type' => trim($row[7] ?? 'SSD'),
                            ':operating_system' => trim($row[8] ?? ''),
                            ':status' => trim($row[9] ?? 'In Stock'),
                            ':department' => trim($row[10] ?? ''),
                            ':assigned_to' => trim($row[11] ?? ''),
                            ':location' => trim($row[12] ?? ''),
                            ':purchase_date' => trim($row[13] ?? '') ?: null,
                            ':warranty_expiry' => trim($row[14] ?? '') ?: null,
                            ':notes' => trim($row[15] ?? ''),
                        ]);
                        $imported++;
                    } catch (PDOException $e) {
                        $errors[] = "Line $lineNum: " . $e->getMessage();
                    }
                }
                fclose($handle);

                logAudit($db, "Bulk imported $imported laptops", "$imported records", 'laptops');
                $_SESSION['success'] = "Imported $imported laptops successfully.";
                if (!empty($errors)) {
                    $_SESSION['error'] = count($errors) . " rows had errors: " . implode('; ', array_slice($errors, 0, 5));
                }
                redirect('add.php');
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h4 class="mb-0"><i class="bi bi-laptop"></i> Add Laptops</h4>
    </div>
    <div class="card-body">
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo !isset($_GET['tab']) || $_GET['tab'] != 'bulk' ? 'active' : ''; ?>" href="?tab=single">
                    <i class="bi bi-plus-circle"></i> Add Single
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo isset($_GET['tab']) && $_GET['tab'] == 'bulk' ? 'active' : ''; ?>" href="?tab=bulk">
                    <i class="bi bi-upload"></i> Bulk Import (CSV)
                </a>
            </li>
        </ul>

        <?php if (!isset($_GET['tab']) || $_GET['tab'] != 'bulk'): ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Asset Tag <span class="text-danger">*</span></label>
                    <input type="text" name="asset_tag" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Serial Number <span class="text-danger">*</span></label>
                    <input type="text" name="serial_number" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Brand *</label>
                    <select name="brand" class="form-select" required>
                        <option value="">Select Brand</option>
                        <option>Dell</option>
                        <option>HP</option>
                        <option>Lenovo</option>
                        <option>Apple</option>
                        <option>Acer</option>
                        <option>Asus</option>
                        <option>Samsung</option>
                        <option>MSI</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Model *</label>
                    <input type="text" name="model" class="form-control" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Processor</label>
                    <select name="processor" class="form-select">
                        <option value="">Select</option>
                        <optgroup label="Intel">
                            <option>Intel Core i3</option>
                            <option>Intel Core i5</option>
                            <option>Intel Core i7</option>
                            <option>Intel Core i9</option>
                        </optgroup>
                        <optgroup label="AMD">
                            <option>AMD Ryzen 3</option>
                            <option>AMD Ryzen 5</option>
                            <option>AMD Ryzen 7</option>
                            <option>AMD Ryzen 9</option>
                        </optgroup>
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
                    <input type="text" name="storage" class="form-control" placeholder="e.g., 256GB, 512GB">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Storage Type</label>
                    <select name="storage_type" class="form-select">
                        <option>SSD</option>
                        <option>HDD</option>
                        <option>NVMe</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Operating System</label>
                    <select name="operating_system" class="form-select">
                        <option value="">Select OS</option>
                        <option>Windows 10</option>
                        <option>Windows 11</option>
                        <option>macOS</option>
                        <option>Ubuntu</option>
                        <option>Linux Mint</option>
                        <option>FreeDOS</option>
                        <option>Chrome OS</option>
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
                        <option>Development</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Assigned To</label>
                    <select name="assigned_to" class="form-select">
                        <option value="">Select Employee</option>
                        <?php
                        $assigned_users = $db->query("SELECT DISTINCT assigned_to FROM laptops WHERE assigned_to IS NOT NULL AND assigned_to != '' ORDER BY assigned_to")->fetchAll(PDO::FETCH_COLUMN);
                        $all_users = $db->query("SELECT full_name FROM users ORDER BY full_name")->fetchAll(PDO::FETCH_COLUMN);
                        $merged = array_unique(array_merge($assigned_users, $all_users));
                        sort($merged);
                        foreach ($merged as $u):
                        ?>
                        <option><?php echo htmlspecialchars($u); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Location</label>
                    <input type="text" name="location" class="form-control">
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
            <button type="submit" class="btn btn-primary">Save Laptop</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>

        <?php else: ?>

        <!-- Bulk Import Section -->
        <div class="row">
            <div class="col-md-8">
                <div class="card border-primary">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-upload"></i> Import Laptops from CSV</h5>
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
                                <div class="form-text">Upload a CSV file with laptop data. Max 5MB.</div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-cloud-upload"></i> Import CSV
                            </button>
                            <a href="list.php" class="btn btn-secondary">Cancel</a>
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
                            <li>Asset Tag *</li>
                            <li>Serial Number *</li>
                            <li>Brand *</li>
                            <li>Model *</li>
                            <li>Processor</li>
                            <li>RAM</li>
                            <li>Storage</li>
                            <li>Storage Type</li>
                            <li>Operating System</li>
                            <li>Status</li>
                            <li>Department</li>
                            <li>Assigned To</li>
                            <li>Location</li>
                            <li>Purchase Date (YYYY-MM-DD)</li>
                            <li>Warranty Expiry (YYYY-MM-DD)</li>
                            <li>Notes</li>
                        </ol>
                        <p class="small text-muted">* = Required fields</p>
                        <a href="export_sample.php" class="btn btn-sm btn-outline-success w-100" style="border-radius:10px;">
                            <i class="bi bi-download"></i> Download Template
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
