<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page.']);
    exit;
}

switch ($action) {

    case 'add': {
        $name = clean($_POST['name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Please provide a valid name, email, and a password of at least 6 characters.']);
            exit;
        }

        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'A user with this email already exists.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (role, name, email, password) VALUES ('admin', ?, ?, ?)")->execute([$name, $email, $hash]);

        log_activity($pdo, $currentUserId, "Added new admin account: $name");
        echo json_encode(['success' => true, 'message' => 'Admin account created successfully.']);
        break;
    }

    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id === (int) $currentUserId) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own account while logged in.']);
            exit;
        }

        $totalAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
        if ($totalAdmins <= 1) {
            echo json_encode(['success' => false, 'message' => 'At least one admin account must remain.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT name, image FROM users WHERE id = ? AND role = 'admin'");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Admin account not found.']);
            exit;
        }

        delete_upload('trainers', $row['image']);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

        log_activity($pdo, $currentUserId, "Deleted admin account: {$row['name']}");
        echo json_encode(['success' => true, 'message' => 'Admin account deleted.']);
        break;
    }

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}