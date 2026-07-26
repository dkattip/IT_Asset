<?php
require_once 'config/db.php';
require_once 'config/email.php';

$database = new Database();
$db = $database->getConnection();

$token = $_GET['token'] ?? '';
if (empty($token) || strlen($token) !== 64) {
    die('<div style="text-align:center;padding:100px;font-family:sans-serif;"><h2>Invalid Link</h2><p>This acceptance link is invalid.</p><a href="login.php">Go to Login</a></div>');
}

$stmt = $db->prepare("SELECT aa.*, u.full_name as assigned_by_name 
    FROM asset_assignments aa 
    LEFT JOIN users u ON aa.assigned_by = u.id 
    WHERE aa.token = :token AND aa.status = 'pending'");
$stmt->execute([':token' => $token]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    die('<div style="text-align:center;padding:100px;font-family:sans-serif;"><h2>Link Expired or Already Used</h2><p>This assignment has already been accepted or the link has expired.</p><a href="login.php">Go to Login</a></div>');
}

if ($assignment['token_expires'] && strtotime($assignment['token_expires']) < time()) {
    die('<div style="text-align:center;padding:100px;font-family:sans-serif;"><h2>Link Expired</h2><p>This acceptance link has expired. Please contact your IT department.</p><a href="login.php">Go to Login</a></div>');
}

$assetType = $assignment['asset_type'];
$assetId = $assignment['asset_id'];
$tableMap = ['laptop'=>'laptops','desktop'=>'desktops','printer'=>'printers','network'=>'networks','av'=>'av_systems'];
$table = $tableMap[$assetType] ?? 'laptops';

$assetStmt = $db->prepare("SELECT * FROM {$table} WHERE id = :id");
$assetStmt->execute([':id' => $assetId]);
$asset = $assetStmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    die('<div style="text-align:center;padding:100px;font-family:sans-serif;"><h2>Asset Not Found</h2></div>');
}

$isLoggedIn = isLoggedIn();
$isAssignedUser = $isLoggedIn && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $assignment['assigned_to'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Asset — IT Asset Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; font-family: 'Segoe UI', sans-serif; }
        .accept-card { max-width: 700px; margin: 40px auto; background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .accept-header { background: linear-gradient(135deg, #667eea, #764ba2); padding: 30px; color: white; text-align: center; }
        .accept-body { padding: 30px; }
        .asset-info { background: #f8f9ff; border-radius: 12px; padding: 20px; margin-bottom: 25px; border-left: 4px solid #667eea; }
        .asset-info h5 { color: #667eea; margin-bottom: 15px; font-weight: 700; }
        .condition-group { margin-bottom: 20px; }
        .condition-group label { font-weight: 600; color: #333; display: block; margin-bottom: 8px; }
        .condition-options { display: flex; gap: 8px; flex-wrap: wrap; }
        .condition-options input[type="radio"] { display: none; }
        .condition-options label { padding: 8px 16px; border-radius: 25px; border: 2px solid #e5e7eb; cursor: pointer; font-weight: 500; font-size: 0.85rem; transition: all 0.3s; }
        .condition-options input[type="radio"]:checked + label.good { background: #d1fae5; border-color: #22c55e; color: #065f46; }
        .condition-options input[type="radio"]:checked + label.fair { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .condition-options input[type="radio"]:checked + label.poor { background: #fee2e2; border-color: #ef4444; color: #991b1b; }
        .condition-options input[type="radio"]:checked + label.broken { background: #fecaca; border-color: #dc2626; color: #7f1d1d; }
        .signature-box { border: 2px dashed #d1d5db; border-radius: 12px; padding: 10px; margin-top: 10px; background: #fafafa; }
        .signature-box canvas { width: 100%; height: 200px; cursor: crosshair; border-radius: 8px; background: white; }
        .btn-accept { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 14px 40px; border-radius: 50px; font-weight: 600; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(102,126,234,0.4); transition: all 0.3s; }
        .btn-accept:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(102,126,234,0.5); color: white; }
        .btn-accept:disabled { opacity: 0.6; transform: none; }
        .login-notice { background: #fff3cd; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 20px; border: 1px solid #ffc107; }
    </style>
</head>
<body>
<div class="accept-card">
    <div class="accept-header">
        <h2 style="margin:0;font-size:1.6rem;font-weight:700;"><i class="bi bi-box-arrow-in-right"></i> Asset Acceptance</h2>
        <p class="mb-0 mt-2 opacity-75">Please review and accept your assigned asset</p>
    </div>
    <div class="accept-body">
        <?php if (!$isLoggedIn): ?>
        <div class="login-notice">
            <h5><i class="bi bi-exclamation-triangle-fill text-warning"></i> Login Required</h5>
            <p class="mb-2">You need to log in to accept this asset.</p>
            <a href="login.php?redirect=<?php echo urlencode('accept_asset.php?token='.$token); ?>" class="btn btn-primary" style="border-radius:50px;">Login to Accept</a>
        </div>
        <?php elseif (!$isAssignedUser): ?>
        <div class="login-notice" style="background:#fee2e2;border-color:#ef4444;">
            <h5><i class="bi bi-shield-lock text-danger"></i> Not Your Assignment</h5>
            <p>This asset is assigned to a different user. Please log in with the correct account.</p>
        </div>
        <?php endif; ?>
        
        <div class="asset-info">
            <h5><i class="bi bi-<?php echo $assetType === 'laptop' ? 'laptop' : ($assetType === 'desktop' ? 'pc-display' : ($assetType === 'printer' ? 'printer' : ($assetType === 'network' ? 'hdd-network' : 'tv'))); ?>"></i> Asset Details</h5>
            <div class="row">
                <div class="col-md-6"><strong>Asset Tag:</strong> <?php echo htmlspecialchars($asset['asset_tag']); ?></div>
                <div class="col-md-6"><strong>Type:</strong> <?php echo htmlspecialchars(ucfirst($assetType)); ?></div>
                <div class="col-md-6"><strong>Brand:</strong> <?php echo htmlspecialchars($asset['brand'] ?? '-'); ?></div>
                <div class="col-md-6"><strong>Model:</strong> <?php echo htmlspecialchars($asset['model'] ?? '-'); ?></div>
                <?php if (!empty($asset['serial_number'])): ?><div class="col-md-6"><strong>Serial:</strong> <?php echo htmlspecialchars($asset['serial_number']); ?></div><?php endif; ?>
                <?php if (!empty($asset['processor'])): ?><div class="col-md-6"><strong>Processor:</strong> <?php echo htmlspecialchars($asset['processor']); ?></div><?php endif; ?>
                <?php if (!empty($asset['ram'])): ?><div class="col-md-6"><strong>RAM:</strong> <?php echo htmlspecialchars($asset['ram']); ?></div><?php endif; ?>
                <?php if (!empty($asset['storage'])): ?><div class="col-md-6"><strong>Storage:</strong> <?php echo htmlspecialchars($asset['storage'] . ' ' . ($asset['storage_type'] ?? '')); ?></div><?php endif; ?>
                <?php if (!empty($asset['operating_system'])): ?><div class="col-md-6"><strong>OS:</strong> <?php echo htmlspecialchars($asset['operating_system']); ?></div><?php endif; ?>
                <div class="col-12 mt-2"><strong>Assigned By:</strong> <?php echo htmlspecialchars($assignment['assigned_by_name'] ?? 'Administrator'); ?></div>
                <div class="col-12"><strong>Assignment Date:</strong> <?php echo date('M d, Y', strtotime($assignment['assigned_at'])); ?></div>
            </div>
        </div>

        <?php if ($isLoggedIn && $isAssignedUser): ?>
        <form id="acceptForm" method="POST" action="api/accept_asset.php">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="hidden" name="signature_data" id="signature_data">
            
            <h5 style="color:#333;font-weight:700;margin-bottom:15px;"><i class="bi bi-clipboard-check"></i> Condition Assessment</h5>
            
            <?php 
            $conditions = ['Screen', 'Keyboard', 'Body', 'Ports'];
            foreach ($conditions as $cond): ?>
            <div class="condition-group">
                <label><?php echo $cond; ?></label>
                <div class="condition-options">
                    <input type="radio" name="condition_<?php echo strtolower($cond); ?>" id="cond_<?php echo strtolower($cond); ?>_good" value="Good" checked>
                    <label for="cond_<?php echo strtolower($cond); ?>_good" class="good">Good</label>
                    <input type="radio" name="condition_<?php echo strtolower($cond); ?>" id="cond_<?php echo strtolower($cond); ?>_fair" value="Fair">
                    <label for="cond_<?php echo strtolower($cond); ?>_fair" class="fair">Fair</label>
                    <input type="radio" name="condition_<?php echo strtolower($cond); ?>" id="cond_<?php echo strtolower($cond); ?>_poor" value="Poor">
                    <label for="cond_<?php echo strtolower($cond); ?>_poor" class="poor">Poor</label>
                    <input type="radio" name="condition_<?php echo strtolower($cond); ?>" id="cond_<?php echo strtolower($cond); ?>_broken" value="Broken">
                    <label for="cond_<?php echo strtolower($cond); ?>_broken" class="broken">Broken</label>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Accessories Received</label>
                <div class="row">
                    <?php foreach (['Charger/Adapter', 'Mouse', 'Laptop Bag', 'Headset', 'USB Cable'] as $acc): ?>
                    <div class="col-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="accessories[]" value="<?php echo $acc; ?>" id="acc_<?php echo md5($acc); ?>">
                            <label class="form-check-label" for="acc_<?php echo md5($acc); ?>"><?php echo $acc; ?></label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Other Notes</label>
                <textarea name="condition_other" class="form-control" rows="3" placeholder="Any additional observations..."></textarea>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold">Digital Signature <span class="text-danger">*</span></label>
                <p class="text-muted" style="font-size:0.85rem;">Please sign in the box below using your mouse or touch screen.</p>
                <div class="signature-box">
                    <canvas id="signatureCanvas" width="640" height="200"></canvas>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm mt-2" onclick="clearSignature()"><i class="bi bi-eraser"></i> Clear Signature</button>
            </div>
            
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="agreeCheck" required>
                <label class="form-check-label" for="agreeCheck">
                    I confirm that I have received the above asset in the condition described and agree to the IT asset usage policy.
                </label>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-accept" id="acceptBtn" disabled>
                    <i class="bi bi-check-circle"></i> Accept Asset
                </button>
            </div>
        </form>
        <?php elseif (!$isLoggedIn): ?>
        <div class="text-center py-4">
            <p class="text-muted">Please log in to accept this asset.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
const canvas = document.getElementById('signatureCanvas');
if (canvas) {
    const ctx = canvas.getContext('2d');
    let drawing = false;
    
    function resizeCanvas() {
        const rect = canvas.parentElement.getBoundingClientRect();
        canvas.width = rect.width - 20;
        canvas.height = 200;
        ctx.strokeStyle = '#333';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);
    
    canvas.addEventListener('mousedown', (e) => { drawing = true; ctx.beginPath(); ctx.moveTo(e.offsetX, e.offsetY); });
    canvas.addEventListener('mousemove', (e) => { if (drawing) { ctx.lineTo(e.offsetX, e.offsetY); ctx.stroke(); } });
    canvas.addEventListener('mouseup', () => { drawing = false; });
    canvas.addEventListener('mouseleave', () => { drawing = false; });
    
    canvas.addEventListener('touchstart', (e) => { e.preventDefault(); drawing = true; const r = canvas.getBoundingClientRect(); ctx.beginPath(); ctx.moveTo(e.touches[0].clientX - r.left, e.touches[0].clientY - r.top); });
    canvas.addEventListener('touchmove', (e) => { e.preventDefault(); if (drawing) { const r = canvas.getBoundingClientRect(); ctx.lineTo(e.touches[0].clientX - r.left, e.touches[0].clientY - r.top); ctx.stroke(); } });
    canvas.addEventListener('touchend', () => { drawing = false; });
}

function clearSignature() {
    if (canvas) { ctx.clearRect(0, 0, canvas.width, canvas.height); }
    document.getElementById('acceptBtn').disabled = true;
    document.getElementById('agreeCheck').checked = false;
}

document.getElementById('agreeCheck')?.addEventListener('change', function() {
    const hasSignature = canvas && canvas.toDataURL().length > 100;
    document.getElementById('acceptBtn').disabled = !(this.checked && hasSignature);
});

document.getElementById('acceptForm')?.addEventListener('submit', function(e) {
    if (canvas) {
        const dataUrl = canvas.toDataURL('image/png');
        if (dataUrl.length < 100) {
            e.preventDefault();
            alert('Please provide your signature before accepting.');
            return;
        }
        document.getElementById('signature_data').value = dataUrl;
    }
});
</script>
</body>
</html>
