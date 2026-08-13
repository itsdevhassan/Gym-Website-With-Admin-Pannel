<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
if (!in_array($action, ['toggle'], true) && !csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page.']);
    exit;
}

switch ($action) {
    case 'add': {
        $name = clean($_POST['name'] ?? '');
        $duration = (int) ($_POST['duration_months'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0);
        $features = clean($_POST['features'] ?? '');
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $order = (int) ($_POST['display_order'] ?? 0);

        if ($name === '' || $duration <= 0 || $price < 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields correctly.']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO membership_plans (name, duration_months, price, features, is_featured, display_order) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$name, $duration, $price, $features, $featured, $order]);
        log_activity($pdo, $currentUserId, "Added membership plan: $name");
        echo json_encode(['success' => true, 'message' => 'Plan added successfully.']);
        break;
    }
    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $duration = (int) ($_POST['duration_months'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0);
        $features = clean($_POST['features'] ?? '');
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $order = (int) ($_POST['display_order'] ?? 0);

        if (!$id || $name === '') { echo json_encode(['success' => false, 'message' => 'Invalid data.']); exit; }
        $stmt = $pdo->prepare("UPDATE membership_plans SET name=?, duration_months=?, price=?, features=?, is_featured=?, display_order=? WHERE id=?");
        $stmt->execute([$name, $duration, $price, $features, $featured, $order, $id]);
        log_activity($pdo, $currentUserId, "Updated membership plan: $name");
        echo json_encode(['success' => true, 'message' => 'Plan updated successfully.']);
        break;
    }
    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $inUse = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE plan_id = ?");
        $inUse->execute([$id]);
        if ($inUse->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'This plan is assigned to clients and cannot be deleted. Deactivate it instead.']);
            exit;
        }
        $pdo->prepare("DELETE FROM membership_plans WHERE id = ?")->execute([$id]);
        log_activity($pdo, $currentUserId, "Deleted membership plan #$id");
        echo json_encode(['success' => true, 'message' => 'Plan deleted.']);
        break;
    }
    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE membership_plans SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }
    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
