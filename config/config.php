<?php
/**
 * Spark Gym - Global Config Bootstrap
 */

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie params
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 0); // set to 1 only in local debugging
date_default_timezone_set('Asia/Karachi');

// Show a clear, friendly diagnostic page instead of a blank HTTP 500 when something goes wrong.
// This is especially important for database schema mismatches (e.g. an outdated import) - the
// most common cause of "500 error on every page" - so it's obvious what to fix instead of guessing.
set_exception_handler(function ($e) {
    http_response_code(500);
    $isDbError = $e instanceof PDOException;
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>Something went wrong</title>
    <style>
        body{background:#0a0d0a;color:#f4f7f4;font-family:Arial,sans-serif;padding:40px;max-width:700px;margin:0 auto;}
        h1{color:#ff5252;} code{background:#181d18;padding:2px 8px;border-radius:4px;color:#3ddc73;}
        pre{background:#181d18;padding:16px;border-radius:8px;overflow-x:auto;color:#cdd5cd;}
        .box{background:#161c16;border:1px solid rgba(61,220,115,.2);border-radius:12px;padding:24px;margin-top:20px;}
        a{color:#3ddc73;}
    </style></head><body>
    <h1>Something went wrong (HTTP 500)</h1>
    <?php if ($isDbError): ?>
        <p>This looks like a <strong>database error</strong> — almost always caused by an outdated database that doesn't match the current code (missing tables/columns).</p>
        <div class="box">
            <strong>Fix it in 2 steps:</strong>
            <ol>
                <li>In phpMyAdmin (or your MySQL tool), completely <strong>drop</strong> the <code>spark_gym</code> database.</li>
                <li>Re-import <code>database/spark_gym.sql</code> fresh from the project files.</li>
            </ol>
            <p>Then hard-refresh your browser (Ctrl+Shift+R) and try again.</p>
        </div>
    <?php else: ?>
        <p>An unexpected error occurred. Details below (for the developer):</p>
    <?php endif; ?>
    <pre><?= htmlspecialchars($e->getMessage()) ?></pre>
    </body></html>
    <?php
    exit;
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../functions/functions.php';

// Simple CSRF token generator for forms
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
