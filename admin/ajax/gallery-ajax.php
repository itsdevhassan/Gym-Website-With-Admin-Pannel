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
        $category = clean($_POST['category'] ?? 'Gym');
        $validCats = ['Gym','Equipment','Workout','Cardio','Bodybuilding'];
        if (!in_array($category, $validCats, true)) $category = 'Gym';

        if (empty($_FILES['images']) || empty($_FILES['images']['name'][0])) {
            echo json_encode(['success' => false, 'message' => 'Please select at least one image.']);
            exit;
        }

        $count = count($_FILES['images']['name']);
        $inserted = 0;
        $stmt = $pdo->prepare("INSERT INTO gallery (title, category, image) VALUES (?, ?, ?)");

        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $tmpFile = ['name' => $_FILES['images']['name'][$i], 'tmp_name' => $_FILES['images']['tmp_name'][$i], 'error' => $_FILES['images']['error'][$i], 'size' => $_FILES['images']['size'][$i]];
            $_FILES['single_temp'] = $tmpFile;
            $filename = upload_image('single_temp', 'gallery');
            if ($filename) {
                $title = pathinfo($tmpFile['name'], PATHINFO_FILENAME);
                $stmt->execute([$title, $category, $filename]);
                $inserted++;
            }
        }

        if ($inserted === 0) {
            echo json_encode(['success' => false, 'message' => 'No valid images were uploaded.']);
            exit;
        }
        log_activity($pdo, $currentUserId, "Uploaded $inserted gallery image(s) to $category");
        echo json_encode(['success' => true, 'message' => "$inserted image(s) uploaded successfully."]);
        break;
    }

    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $title = clean($_POST['title'] ?? '');
        $category = clean($_POST['category'] ?? 'Gym');
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid image.']); exit; }
        $pdo->prepare("UPDATE gallery SET title=?, category=? WHERE id=?")->execute([$title, $category, $id]);
        echo json_encode(['success' => true, 'message' => 'Image updated.']);
        break;
    }

    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT image FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            delete_upload('gallery', $row['image']);
            $pdo->prepare("DELETE FROM gallery WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUserId, "Deleted gallery image #$id");
        }
        echo json_encode(['success' => true, 'message' => 'Image deleted.']);
        break;
    }

    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE gallery SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
