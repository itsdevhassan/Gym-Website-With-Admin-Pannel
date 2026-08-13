<?php
/**
 * Spark Gym - Shared Helper Functions
 */

/** Sanitize a string for safe output (XSS protection) */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Sanitize raw input (trim + strip tags) */
function clean($value) {
    return trim(strip_tags($value ?? ''));
}

/** Generate & verify CSRF token */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}
function csrf_verify($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/** Redirect helper */
function redirect($url) {
    header("Location: $url");
    exit;
}

/** Flash messages (SweetAlert2 friendly) */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Auth helpers */
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}
function current_role() {
    return $_SESSION['user_role'] ?? null;
}
function require_login() {
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
}
function require_role($roles) {
    require_login();
    $roles = (array) $roles;
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        die('Access denied: insufficient permissions.');
    }
}

/** Fetch a single site setting by key */
function get_setting($pdo, $key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** Secure file upload helper. Returns filename on success, false on failure. */
function upload_image($fileInputName, $destSubfolder, $allowed = ['jpg','jpeg','png','webp'], $maxSizeMB = 5) {
    if (empty($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    $file = $_FILES[$fileInputName];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) {
        return false;
    }
    if ($file['size'] > $maxSizeMB * 1024 * 1024) {
        return false;
    }
    // Validate it's actually an image
    if (getimagesize($file['tmp_name']) === false) {
        return false;
    }

    $destDir = UPLOAD_PATH . trim($destSubfolder, '/') . '/';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $filename = uniqid('img_', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
        return $filename;
    }
    return false;
}

/** Delete an uploaded file safely */
function delete_upload($subfolder, $filename) {
    if (!$filename) return;
    $path = UPLOAD_PATH . trim($subfolder, '/') . '/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

/** Format currency (Pakistani Rupees) */
function money($amount) {
    return 'Rs. ' . number_format((float) $amount, 0);
}

/** Format date nicely */
function format_date($date, $format = 'd M, Y') {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

/** Generate the next sequential client code e.g. SG-0004 */
function next_client_code($pdo) {
    $stmt = $pdo->query("SELECT client_code FROM clients ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $num = $last ? ((int) substr($last, 3)) + 1 : 1;
    return 'SG-' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

/** Generate the next sequential receipt number */
function next_receipt_no($pdo) {
    $stmt = $pdo->query("SELECT receipt_no FROM payments ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $num = $last ? ((int) substr($last, 5)) + 1 : 1;
    return 'RCPT-' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

/** Log an admin/trainer activity */
function log_activity($pdo, $userId, $action) {
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action) VALUES (?, ?)");
    $stmt->execute([$userId, $action]);
}

/** Get statistics for display - Client/Trainer counts are always live, others come from admin-entered values */
function get_display_statistics($pdo) {
    try {
        $totalClients = (int) $pdo->query("SELECT COUNT(*) FROM clients WHERE active_status='Active'")->fetchColumn();
    } catch (PDOException $e) {
        $totalClients = 0;
    }
    try {
        $totalTrainers = (int) $pdo->query("SELECT COUNT(*) FROM trainers WHERE status='active'")->fetchColumn();
    } catch (PDOException $e) {
        $totalTrainers = 0;
    }
    try {
        $stats = $pdo->query("SELECT * FROM site_statistics ORDER BY display_order ASC")->fetchAll();
    } catch (PDOException $e) {
        $stats = [];
    }
    foreach ($stats as &$s) {
        if (stripos($s['label'], 'client') !== false) {
            $s['value'] = $totalClients;
            $s['auto'] = true;
        } elseif (stripos($s['label'], 'trainer') !== false) {
            $s['value'] = $totalTrainers;
            $s['auto'] = true;
        } else {
            $s['auto'] = false;
        }
    }
    return $stats;
}

/** Recalculate a client's payment_status based on paid vs fee amount */
function recalc_payment_status($pdo, $clientId) {
    $stmt = $pdo->prepare("SELECT fee_amount, paid_amount FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $row = $stmt->fetch();
    if (!$row) return;

    if ($row['paid_amount'] <= 0) {
        $status = 'Unpaid';
    } elseif ($row['paid_amount'] >= $row['fee_amount']) {
        $status = 'Paid';
    } else {
        $status = 'Partial';
    }
    $upd = $pdo->prepare("UPDATE clients SET payment_status = ? WHERE id = ?");
    $upd->execute([$status, $clientId]);
}
