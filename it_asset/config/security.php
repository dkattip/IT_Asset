<?php

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken()) . '">';
}

function requireCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Invalid security token. Please try again.";
            header("Location: index.php");
            exit();
        }
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['error'] = "You do not have permission to access this page.";
        redirect('index.php');
    }
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validateRequired($fields, $data) {
    $missing = [];
    foreach ($fields as $field) {
        if (empty($data[$field]) || trim($data[$field]) === '') {
            $missing[] = str_replace('_', ' ', $field);
        }
    }
    return $missing;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateAssetTag($tag) {
    return preg_match('/^[A-Za-z0-9\-_]+$/', $tag);
}

function logAudit($db, $action, $details = '', $module = '') {
    if (!isLoggedIn()) return;
    try {
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, ip_address, created_at) 
                              VALUES (:user_id, :action, :ip, NOW())");
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':action' => $action . ($details ? ' [' . $details . ']' : ''),
            ':ip' => $_SERVER['REMOTE_ADDR']
        ]);
    } catch (Exception $e) {
        error_log("Audit log failed: " . $e->getMessage());
    }
}

function checkRateLimit($key, $maxAttempts = 5, $windowSeconds = 900) {
    $cacheFile = sys_get_temp_dir() . '/rate_' . md5($key);
    $now = time();
    
    $attempts = [];
    if (file_exists($cacheFile)) {
        $data = file_get_contents($cacheFile);
        $attempts = json_decode($data, true) ?: [];
    }
    
    $attempts = array_filter($attempts, function($time) use ($now, $windowSeconds) {
        return ($now - $time) < $windowSeconds;
    });
    
    if (count($attempts) >= $maxAttempts) {
        return false;
    }
    
    $attempts[] = $now;
    file_put_contents($cacheFile, json_encode($attempts));
    return true;
}

function clearRateLimit($key) {
    $cacheFile = sys_get_temp_dir() . '/rate_' . md5($key);
    if (file_exists($cacheFile)) {
        unlink($cacheFile);
    }
}

function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('X-Permitted-Cross-Domain-Policies: none');
    header_remove('X-Powered-By');
    header_remove('Server');
}

function destroySessionAndRedirect($url = 'login.php') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: $url");
    exit();
}
