<?php
require_once '../config/db.php';
include '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "SELECT * FROM laptops WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (asset_tag LIKE :search OR brand LIKE :search OR model LIKE :search OR serial_number LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status) {
    $query .= " AND status = :status";
    $params[':status'] = $status;
}

// Get total count
$countQuery = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($total / $limit);

$query .= " ORDER BY created_at DESC LIMIT $offset, $limit";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Laptop Management</h2>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add Laptop</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search by Asset Tag, Brand, Model..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="In Stock" <?php echo $status == 'In Stock' ? 'selected' : ''; ?>>In Stock</option>
                    <option value="Assigned" <?php echo $status == 'Assigned' ? 'selected' : ''; ?>>Assigned</option>
                    <option value="Maintenance" <?php echo $status == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    <option value="Scrap" <?php echo $status == 'Scrap' ? 'selected' : ''; ?>>Scrap</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover">
        <thead class="table-dark">
            <tr>
                <th>Asset Tag</th>
                <th>Brand/Model</th>
                <th>Serial Number</th>
                <th>Status</th>
                <th>Department</th>
                <th>Assigned To</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['asset_tag']); ?></td>
                <td><?php echo htmlspecialchars($row['brand'] . ' ' . $row['model']); ?></td>
                <td><?php echo htmlspecialchars($row['serial_number']); ?></td>
                <td><span class="status-badge status-<?php echo str_replace(' ', '-', $row['status']); ?>"><?php echo $row['status']; ?></span></td>
                <td><?php echo htmlspecialchars($row['department']); ?></td>
                <td><?php echo htmlspecialchars($row['assigned_to']); ?></td>
                <td>
                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                    <a href="javascript:void(0)" onclick="confirmDelete('delete.php?id=<?php echo $row['id']; ?>')" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></a>
                    <button onclick="printDetails(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="btn btn-sm btn-info"><i class="bi bi-printer"></i></button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php if($totalPages > 1): ?>
<nav>
    <ul class="pagination">
        <?php for($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<script>
function printDetails(laptop) {
    var printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head><title>Laptop Details</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
        <div class="container mt-5">
            <h2>Laptop Asset Details</h2>
            <table class="table table-bordered">
                <tr><th>Asset Tag</th><td>${laptop.asset_tag}</td></tr>
                <tr><th>Serial Number</th><td>${laptop.serial_number}</td></tr>
                <tr><th>Brand</th><td>${laptop.brand}</td></tr>
                <tr><th>Model</th><td>${laptop.model}</td></tr>
                <tr><th>Processor</th><td>${laptop.processor}</td></tr>
                <tr><th>RAM</th><td>${laptop.ram}</td></tr>
                <tr><th>Storage</th><td>${laptop.storage} ${laptop.storage_type}</td></tr>
                <tr><th>Status</th><td>${laptop.status}</td></tr>
                <tr><th>Assigned To</th><td>${laptop.assigned_to}</td></tr>
            </table>
        </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}
</script>

<?php include '../includes/footer.php'; ?>