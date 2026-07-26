<?php
require_once '../config/db.php';
include '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get all toner records with printer info
$query = "SELECT t.*, p.asset_tag, p.brand, p.model, p.location 
          FROM toner_management t 
          JOIN printers p ON t.printer_id = p.id 
          ORDER BY t.added_date DESC";
$stmt = $db->query($query);
$toners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary
$total_toners = count($toners);
$total_cost = array_sum(array_column($toners, 'cost'));
$low_stock = count(array_filter($toners, function($t) { return $t['status'] == 'Low'; }));
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-cart"></i> Toner Management Report</h2>
    <button onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer"></i> Print Report
    </button>
</div>

<!-- Summary -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5>Total Toners</h5>
                <h2><?php echo $total_toners; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5>Total Cost</h5>
                <h2>$<?php echo number_format($total_cost, 2); ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5>Low Stock Alert</h5>
                <h2><?php echo $low_stock; ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Toner Table -->
<div class="table-responsive">
    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Printer</th>
                <th>Toner Model</th>
                <th>Color</th>
                <th>Purchase Date</th>
                <th>Added Date</th>
                <th>Cost</th>
                <th>Vendor</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($toners as $toner): ?>
            <tr>
                <td><?php echo $toner['id']; ?></td>
                <td><?php echo htmlspecialchars($toner['asset_tag'] . ' - ' . $toner['brand'] . ' ' . $toner['model']); ?></td>
                <td><strong><?php echo htmlspecialchars($toner['toner_model']); ?></strong></td>
                <td><?php echo htmlspecialchars($toner['toner_color']); ?></td>
                <td><?php echo $toner['purchase_date'] ? date('Y-m-d', strtotime($toner['purchase_date'])) : '-'; ?></td>
                <td><?php echo date('Y-m-d', strtotime($toner['added_date'])); ?></td>
                <td>$<?php echo number_format($toner['cost'], 2); ?></td>
                <td><?php echo htmlspecialchars($toner['vendor']); ?></td>
                <td>
                    <span class="status-badge status-<?php echo str_replace(' ', '-', $toner['status']); ?>">
                        <?php echo htmlspecialchars($toner['status']); ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
     </table>
</div>

<?php include '../includes/footer.php'; ?>