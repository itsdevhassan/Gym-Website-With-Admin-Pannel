<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (!in_array($action, ['list', 'toggle'], true) && !csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page.']);
    exit;
}

switch ($action) {

    case 'add': {
        $heading = clean($_POST['heading'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $buttonText = clean($_POST['button_text'] ?? '');
        $buttonLink = clean($_POST['button_link'] ?? '');
        $videoUrl = clean($_POST['video_url'] ?? '');
        $order = (int) ($_POST['display_order'] ?? 0);

        if ($heading === '') {
            echo json_encode(['success' => false, 'message' => 'Heading is required.']);
            exit;
        }

        $image = upload_image('image', 'banners');

        $stmt = $pdo->prepare("INSERT INTO banners (heading, description, image, video_url, button_text, button_link, display_order) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$heading, $description, $image ?: null, $videoUrl ?: null, $buttonText ?: null, $buttonLink ?: null, $order]);
        log_activity($pdo, $currentUserId, "Added banner: $heading");

        echo json_encode(['success' => true, 'message' => 'Banner added successfully.']);
        break;
    }

    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $heading = clean($_POST['heading'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $buttonText = clean($_POST['button_text'] ?? '');
        $buttonLink = clean($_POST['button_link'] ?? '');
        $videoUrl = clean($_POST['video_url'] ?? '');
        $order = (int) ($_POST['display_order'] ?? 0);

        if (!$id || $heading === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid data submitted.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT image FROM banners WHERE id = ?");
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Banner not found.']);
            exit;
        }

        $image = $existing['image'];
        $newImage = upload_image('image', 'banners');
        if ($newImage) {
            delete_upload('banners', $existing['image']);
            $image = $newImage;
        }

        $stmt = $pdo->prepare("UPDATE banners SET heading=?, description=?, image=?, video_url=?, button_text=?, button_link=?, display_order=? WHERE id=?");
        $stmt->execute([$heading, $description, $image, $videoUrl ?: null, $buttonText ?: null, $buttonLink ?: null, $order, $id]);
        log_activity($pdo, $currentUserId, "Updated banner: $heading");

        echo json_encode(['success' => true, 'message' => 'Banner updated successfully.']);
        break;
    }

    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT image FROM banners WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            delete_upload('banners', $row['image']);
            $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUserId, "Deleted banner #$id");
        }
        echo json_encode(['success' => true, 'message' => 'Banner deleted.']);
        break;
    }

    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE banners SET status = IF(status='active','inactive','active') WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
