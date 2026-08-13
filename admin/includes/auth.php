<?php
/**
 * Admin area bootstrap + role guard.
 * Include this at the very top of every file inside /admin.
 */
require_once __DIR__ . '/../../config/config.php';
require_role('admin');

$currentUserId = $_SESSION['user_id'];
$currentUserName = $_SESSION['user_name'] ?? 'Admin';
$currentUserImage = $_SESSION['user_image'] ?? '';

// New (not-yet-contacted) leads count (for topbar notification bell)
// Wrapped defensively: an outdated DB schema should never take down the whole admin panel.
try {
    $unreadCount = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_contacted = 0")->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}
