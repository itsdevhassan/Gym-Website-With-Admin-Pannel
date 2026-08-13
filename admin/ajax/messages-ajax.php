<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? '';
if (!csrf_verify($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false, 'message' => 'Invalid session.']); exit; }

switch ($action) {
    case 'save_notes': {
        $id = (int) ($_POST['id'] ?? 0);
        $notes = clean($_POST['notes'] ?? '');
        $contacted = isset($_POST['is_contacted']) ? 1 : 0;
        $pdo->prepare("UPDATE contact_messages SET notes=?, is_contacted=? WHERE id=?")->execute([$notes, $contacted, $id]);
        echo json_encode(['success' => true, 'message' => 'Saved.']);
        break;
    }
    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Lead deleted.']);
        break;
    }
    default: echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
