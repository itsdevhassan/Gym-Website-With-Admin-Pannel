<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? '';
if (!in_array($action, ['toggle'], true) && !csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session.']); exit;
}
switch ($action) {
    case 'add': {
        $icon = clean($_POST['icon'] ?? 'fa-star');
        $title = clean($_POST['title'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $order = (int) ($_POST['display_order'] ?? 0);
        if ($title === '') { echo json_encode(['success' => false, 'message' => 'Title is required.']); exit; }
        $pdo->prepare("INSERT INTO why_choose_us (icon, title, description, display_order) VALUES (?,?,?,?)")->execute([$icon, $title, $description, $order]);
        echo json_encode(['success' => true, 'message' => 'Item added.']);
        break;
    }
    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $icon = clean($_POST['icon'] ?? 'fa-star');
        $title = clean($_POST['title'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $order = (int) ($_POST['display_order'] ?? 0);
        if (!$id || $title === '') { echo json_encode(['success' => false, 'message' => 'Invalid data.']); exit; }
        $pdo->prepare("UPDATE why_choose_us SET icon=?, title=?, description=?, display_order=? WHERE id=?")->execute([$icon, $title, $description, $order, $id]);
        echo json_encode(['success' => true, 'message' => 'Item updated.']);
        break;
    }
    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM why_choose_us WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Item deleted.']);
        break;
    }
    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE why_choose_us SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }
    default: echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
