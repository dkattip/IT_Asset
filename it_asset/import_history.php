<?php
require_once 'config/db.php';
requireAdmin();
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT il.*, u.username FROM import_logs il 
          LEFT JOIN users u ON il.imported_by = u.id 
          ORDER BY il.created_at DESC LIMIT 50";
$stmt = $db->query($query);
?>

<div class="card">
    <div class="card-header">
        <h4>Import History</h4>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Module</th>
                        <th>Filename</th>
                        <th>Total</th>
                        <th>Successful</th>
                        <th>Failed</th>
                        <th>Imported By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                        <td><?php echo ucfirst($row['module']); ?></td>
                        <td><?php echo htmlspecialchars($row['filename']); ?></td>
                        <td><?php echo $row['total_records']; ?></td>
                        <td class="text-success"><?php echo $row['successful']; ?></td>
                        <td class="text-danger"><?php echo $row['failed']; ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>