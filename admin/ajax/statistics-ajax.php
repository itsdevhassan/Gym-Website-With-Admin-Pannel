<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? '';
if (!csrf_verify($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false, 'message' => 'Invalid session.']); exit; }

switch ($action) {
    case 'add': {
        $label = clean($_POST['label'] ?? '');
        $value = (int) ($_POST['value'] ?? 0);
        $icon = clean($_POST['icon'] ?? 'fa-star');
        $order = (int) ($_POST['display_order'] ?? 0);
        if ($label === '') { echo json_encode(['success' => false, 'message' => 'Label is required.']); exit; }
        $pdo->prepare("INSERT INTO site_statistics (label, value, icon, display_order) VALUES (?,?,?,?)")->execute([$label, $value, $icon, $order]);
        echo json_encode(['success' => true, 'message' => 'Statistic added.']);
        break;
    }
    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $label = clean($_POST['label'] ?? '');
        $value = (int) ($_POST['value'] ?? 0);
        $icon = clean($_POST['icon'] ?? 'fa-star');
        $order = (int) ($_POST['display_order'] ?? 0);
        if (!$id || $label === '') { echo json_encode(['success' => false, 'message' => 'Invalid data.']); exit; }
        $pdo->prepare("UPDATE site_statistics SET label=?, value=?, icon=?, display_order=? WHERE id=?")->execute([$label, $value, $icon, $order, $id]);
        echo json_encode(['success' => true, 'message' => 'Statistic updated.']);
        break;
    }
    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM site_statistics WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Statistic deleted.']);
        break;
    }
    default: echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
