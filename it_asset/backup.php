<?php
require_once 'config/db.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) { mkdir($backupDir, 0755, true); }

$message = '';

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_NAME') ?: 'it_assets_management';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$mysqldump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
$mysql = 'C:\\xampp\\mysql\\bin\\mysql.exe';

if (!file_exists($mysqldump) || !file_exists($mysql)) {
    $mysqldump = 'mysqldump';
    $mysql = 'mysql';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCSRF();

    if ($_POST['action'] === 'backup') {
        $filename = 'backup_' . preg_replace('/[^a-zA-Z0-9_]/', '', $dbName) . '_' . date('Y-m-d_His') . '.sql';
        $filepath = $backupDir . '/' . $filename;

        $cmdParts = [
            escapeshellarg($mysqldump),
            '--host=' . escapeshellarg($dbHost),
            '--user=' . escapeshellarg($dbUser),
        ];
        if ($dbPass !== '') {
            $cmdParts[] = '--password=' . escapeshellarg($dbPass);
        }
        $cmdParts[] = escapeshellarg($dbName);
        $cmdParts[] = '>';
        $cmdParts[] = escapeshellarg($filepath);

        $cmd = implode(' ', $cmdParts);
        exec($cmd, $output, $returnCode);

        if ($returnCode === 0 && file_exists($filepath) && filesize($filepath) > 0) {
            logAudit($db, 'Database backup created', $filename, 'System');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($filepath));
            readfile($filepath);
            unlink($filepath);
            exit;
        } else {
            $message = '<div class="alert alert-danger">Backup failed. Please check MySQL configuration.</div>';
        }
    }

    if ($_POST['action'] === 'restore' && isset($_FILES['backup_file'])) {
        $file = $_FILES['backup_file'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $maxSize = 50 * 1024 * 1024;

            if ($ext !== 'sql') {
                $message = '<div class="alert alert-danger">Invalid file type. Only .sql files are accepted.</div>';
            } elseif ($file['size'] > $maxSize) {
                $message = '<div class="alert alert-danger">File too large. Maximum size is 50MB.</div>';
            } else {
                $realTmp = realpath($file['tmp_name']);
                $uploadTmp = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
                if ($realTmp === false || (strpos($realTmp, $uploadTmp) !== 0 && strpos($realTmp, sys_get_temp_dir()) !== 0)) {
                    $message = '<div class="alert alert-danger">Invalid upload file.</div>';
                } else {
                $content = file_get_contents($realTmp);
                $dangerous = ['DROP DATABASE', 'GRANT ALL', 'CREATE USER', 'SELECT INTO OUTFILE', 'LOAD_FILE', 'INTO DUMPFILE'];
                $isDangerous = false;
                foreach ($dangerous as $word) {
                    if (stripos($content, $word) !== false) {
                        $isDangerous = true;
                        break;
                    }
                }

                if ($isDangerous) {
                    $message = '<div class="alert alert-danger">Backup file contains potentially dangerous SQL statements and was rejected.</div>';
                } else {
                    $tmpPath = $realTmp;
                    $cmdParts = [
                        escapeshellarg($mysql),
                        '--host=' . escapeshellarg($dbHost),
                        '--user=' . escapeshellarg($dbUser),
                    ];
                    if ($dbPass !== '') {
                        $cmdParts[] = '--password=' . escapeshellarg($dbPass);
                    }
                    $cmdParts[] = escapeshellarg($dbName);
                    $cmdParts[] = '<';
                    $cmdParts[] = escapeshellarg($tmpPath);

                    $cmd = implode(' ', $cmdParts);
                    exec($cmd, $output, $returnCode);
                    if ($returnCode === 0) {
                        logAudit($db, 'Database restored from backup', $file['name'], 'System');
                        $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Database restored successfully from: ' . htmlspecialchars($file['name']) . '</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Restore failed. ' . htmlspecialchars(implode("\n", $output)) . '</div>';
                    }
                }
                }
                }
            } else {
            $message = '<div class="alert alert-danger">File upload error.</div>';
        }
    }
}

$existingBackups = glob($backupDir . '/backup_*.sql');
usort($existingBackups, function($a, $b) { return filemtime($b) - filemtime($a); });

$allowedStats = ['laptops', 'printers', 'networks', 'av_systems', 'desktops', 'users', 'activity_logs', 'toner_management', 'import_logs'];
$stats = [];
foreach ($allowedStats as $tbl) {
    try {
        $r = $db->query("SELECT COUNT(*) as c FROM `$tbl`")->fetch(PDO::FETCH_ASSOC);
        $stats[$tbl] = $r['c'];
    } catch (Exception $e) {
        $stats[$tbl] = 0;
    }
}
$totalRecords = array_sum($stats);
include 'includes/header.php';
?>

<style>
    .backup-header { background: linear-gradient(135deg, #059669, #10b981); border-radius: 20px; padding: 30px; margin-bottom: 30px; color: white; position: relative; overflow: hidden; }
    .backup-header::before { content: ''; position: absolute; top: -50%; right: -20%; width: 400px; height: 400px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .backup-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .backup-card h5 { font-weight: 700; margin-bottom: 15px; }
    .table-stats td { padding: 10px 15px; border-bottom: 1px solid #f3f4f6; }
    .table-stats td:last-child { font-weight: 700; color: #059669; text-align: right; }
</style>

<div class="backup-header">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <h2 style="font-size:1.8rem;font-weight:700;"><i class="bi bi-database"></i> Database Backup & Restore</h2>
            <p class="mb-0 opacity-75"><i class="bi bi-shield-check"></i> Secure Backup & Recovery System</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <h3 class="mb-0"><?php echo number_format($totalRecords); ?></h3>
            <small class="opacity-75">Total Records</small>
        </div>
    </div>
</div>

<?php echo $message; // Message is pre-built with htmlspecialchars on all user data ?>

<div class="row">
    <div class="col-md-6">
        <div class="backup-card">
            <h5><i class="bi bi-download-circle text-success"></i> Create Backup</h5>
            <p class="text-muted">Download a complete SQL dump of the database. This backup contains all tables and data.</p>
            <table class="table table-stats mb-3">
                <?php foreach ($stats as $tbl => $count): ?>
                <tr>
                    <td><i class="bi bi-table"></i> <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $tbl))); ?></td>
                    <td><?php echo number_format($count); ?> rows</td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;border-top:2px solid #e5e7eb;">
                    <td>Total Records</td>
                    <td><?php echo number_format($totalRecords); ?></td>
                </tr>
            </table>
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="backup">
                <button type="submit" class="btn btn-success btn-lg w-100" style="border-radius:12px;">
                    <i class="bi bi-download"></i> Download Backup Now
                </button>
            </form>
        </div>
    </div>
    <div class="col-md-6">
        <div class="backup-card">
            <h5><i class="bi bi-upload-circle text-warning"></i> Restore from Backup</h5>
            <p class="text-muted">Upload a previously exported .sql file to restore the database. This will overwrite existing data.</p>
            <div class="alert alert-warning" style="border-radius:10px;">
                <i class="bi bi-exclamation-triangle"></i> <strong>Warning:</strong> This action is irreversible. Make sure you have a current backup before restoring.
            </div>
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="restore">
                <div class="mb-3">
                    <label class="form-label">Select .sql backup file (max 50MB)</label>
                    <input type="file" name="backup_file" class="form-control" accept=".sql" required>
                </div>
                <button type="submit" class="btn btn-warning btn-lg w-100" style="border-radius:12px;" onclick="return confirm('Are you sure you want to restore? This will overwrite all current data.');">
                    <i class="bi bi-upload"></i> Restore Database
                </button>
            </form>
        </div>
    </div>
</div>

<?php if (count($existingBackups) > 0): ?>
<div class="backup-card mt-3">
    <h5><i class="bi bi-clock-history"></i> Server Backups</h5>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Filename</th><th>Size</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($existingBackups, 0, 20) as $f): ?>
                <tr>
                    <td><i class="bi bi-file-earmark-code"></i> <?php echo htmlspecialchars(basename($f)); ?></td>
                    <td><?php echo round(filesize($f) / 1024, 1); ?> KB</td>
                    <td><?php echo date('M d, Y H:i:s', filemtime($f)); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
