<?php

function sendEmail($to, $subject, $htmlBody, $plainBody = '') {
    $siteName = 'IT Asset Management System';
    $fromEmail = 'noreply@itasset.local';
    
    $headers = "From: {$siteName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "X-Mailer: ITAssetManager/1.0\r\n";
    
    $fullHtml = '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;font-family:\'Segoe UI\',Tahoma,sans-serif;background:#f5f7fa;">
<div style="max-width:600px;margin:20px auto;background:white;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);">
<div style="background:linear-gradient(135deg,#667eea,#764ba2);padding:30px;text-align:center;">
<h1 style="color:white;margin:0;font-size:1.5rem;">'.$siteName.'</h1>
</div>
<div style="padding:30px;">
'.$htmlBody.'
</div>
<div style="background:#f8f9fa;padding:20px;text-align:center;border-top:1px solid #eee;">
<small style="color:#999;">This is an automated message from the IT Asset Management System.</small>
</div>
</div>
</body>
</html>';
    
    $sent = @mail($to, "=?UTF-8?B?" . base64_encode($subject) . "?=", $fullHtml, $headers);
    
    error_log("Email sent to {$to}: {$subject} - " . ($sent ? 'SUCCESS' : 'FAILED'));
    return $sent;
}

function generateAcceptanceToken() {
    return bin2hex(random_bytes(32));
}

function sendAssignmentEmail($db, $assignmentId, $assetTag, $assetType, $assetDetails, $assignedUserEmail, $assignedUserName, $token) {
    $acceptUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/../accept_asset.php?token=' . $token;
    
    $subject = "Asset Assigned to You — Action Required";
    $body = '
    <h2 style="color:#333;margin-top:0;">Hello '.htmlspecialchars($assignedUserName).',</h2>
    <p style="color:#555;font-size:1rem;">You have been assigned an IT asset. Please review the details below and accept the asset by clicking the button.</p>
    
    <div style="background:#f0f4ff;border-left:4px solid #667eea;padding:20px;border-radius:8px;margin:20px 0;">
        <h3 style="margin:0 0 10px 0;color:#667eea;">Asset Details</h3>
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;width:40%;">Asset Tag</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars($assetTag).'</td></tr>
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;">Type</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars(ucfirst($assetType)).'</td></tr>';
    
    foreach ($assetDetails as $key => $val) {
        if (!empty($val)) {
            $body .= '<tr><td style="padding:5px 0;color:#666;font-weight:bold;">'.htmlspecialchars(ucwords(str_replace('_',' ',$key))).'</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars($val).'</td></tr>';
        }
    }
    
    $body .= '
        </table>
    </div>
    
    <div style="text-align:center;margin:30px 0;">
        <a href="'.$acceptUrl.'" style="display:inline-block;background:linear-gradient(135deg,#667eea,#764ba2);color:white;padding:14px 40px;border-radius:50px;text-decoration:none;font-weight:600;font-size:1.1rem;box-shadow:0 4px 15px rgba(102,126,234,0.4);">Accept Asset</a>
    </div>
    
    <p style="color:#999;font-size:0.85rem;">If you have any questions, please contact your IT department. This link expires in 7 days.</p>';
    
    return sendEmail($assignedUserEmail, $subject, $body);
}

function sendAcceptanceNotificationEmail($toEmail, $toName, $assetTag, $assetType, $userName) {
    $subject = "Asset Accepted — " . $assetTag;
    $body = '
    <h2 style="color:#333;margin-top:0;">Asset Accepted</h2>
    <p style="color:#555;font-size:1rem;"><strong>'.htmlspecialchars($userName).'</strong> has accepted the assigned asset.</p>
    
    <div style="background:#f0fdf4;border-left:4px solid #22c55e;padding:20px;border-radius:8px;margin:20px 0;">
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;width:40%;">Asset Tag</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars($assetTag).'</td></tr>
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;">Type</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars(ucfirst($assetType)).'</td></tr>
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;">Accepted By</td><td style="padding:5px 0;color:#333;">'.htmlspecialchars($userName).'</td></tr>
            <tr><td style="padding:5px 0;color:#666;font-weight:bold;">Date</td><td style="padding:5px 0;color:#333;">'.date('M d, Y H:i:s').'</td></tr>
        </table>
    </div>';
    
    return sendEmail($toEmail, $subject, $body);
}

function notifyUser($db, $userId, $title, $message, $type = 'info', $relatedType = null, $relatedId = null) {
    try {
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, related_type, related_id, created_at) VALUES (:uid, :title, :msg, :type, :rtype, :rid, NOW())");
        $stmt->execute([
            ':uid' => $userId,
            ':title' => $title,
            ':msg' => $message,
            ':type' => $type,
            ':rtype' => $relatedType,
            ':rid' => $relatedId
        ]);
        return true;
    } catch (Exception $e) {
        error_log("Notification failed: " . $e->getMessage());
        return false;
    }
}

function getUnreadCount($db, $userId) {
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    } catch (Exception $e) {
        return 0;
    }
}

function trackAsset($db, $assetType, $assetId, $assetTag, $action, $performedBy, $details = '') {
    try {
        $stmt = $db->prepare("INSERT INTO asset_tracking (asset_type, asset_id, asset_tag, action, performed_by, details, created_at) VALUES (:type, :id, :tag, :action, :by, :details, NOW())");
        $stmt->execute([
            ':type' => $assetType,
            ':id' => $assetId,
            ':tag' => $assetTag,
            ':action' => $action,
            ':by' => $performedBy,
            ':details' => $details
        ]);
    } catch (Exception $e) {
        error_log("Asset tracking failed: " . $e->getMessage());
    }
}
?>