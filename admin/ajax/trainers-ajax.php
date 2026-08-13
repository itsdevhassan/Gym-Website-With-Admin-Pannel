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
        $designation = clean($_POST['designation'] ?? '');
        $specialty = clean($_POST['specialty'] ?? '');
        $experience = (int) ($_POST['experience_years'] ?? 0);
        $bio = clean($_POST['bio'] ?? '');

        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Trainer name is required.']);
            exit;
        }

        $image = upload_image('image', 'trainers');

        $stmt = $pdo->prepare("INSERT INTO trainers (name, image, designation, specialty, experience_years, bio, facebook, instagram, twitter, linkedin, display_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $name, $image ?: null, $designation, $specialty, $experience, $bio,
            clean($_POST['facebook'] ?? ''), clean($_POST['instagram'] ?? ''), clean($_POST['twitter'] ?? ''), clean($_POST['linkedin'] ?? ''),
            (int) ($_POST['display_order'] ?? 0)
        ]);

        log_activity($pdo, $currentUserId, "Added trainer: $name");
        echo json_encode(['success' => true, 'message' => 'Trainer added successfully.']);
        break;
    }

    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $designation = clean($_POST['designation'] ?? '');
        $specialty = clean($_POST['specialty'] ?? '');
        $experience = (int) ($_POST['experience_years'] ?? 0);
        $bio = clean($_POST['bio'] ?? '');

        if (!$id || $name === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid data submitted.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT image FROM trainers WHERE id = ?");
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) { echo json_encode(['success' => false, 'message' => 'Trainer not found.']); exit; }

        $image = $existing['image'];
        $newImage = upload_image('image', 'trainers');
        if ($newImage) {
            delete_upload('trainers', $existing['image']);
            $image = $newImage;
        }

        $stmt = $pdo->prepare("UPDATE trainers SET name=?, image=?, designation=?, specialty=?, experience_years=?, bio=?, facebook=?, instagram=?, twitter=?, linkedin=?, display_order=? WHERE id=?");
        $stmt->execute([
            $name, $image, $designation, $specialty, $experience, $bio,
            clean($_POST['facebook'] ?? ''), clean($_POST['instagram'] ?? ''), clean($_POST['twitter'] ?? ''), clean($_POST['linkedin'] ?? ''),
            (int) ($_POST['display_order'] ?? 0), $id
        ]);

        log_activity($pdo, $currentUserId, "Updated trainer: $name");
        echo json_encode(['success' => true, 'message' => 'Trainer updated successfully.']);
        break;
    }

    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT image FROM trainers WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            delete_upload('trainers', $row['image']);
            $pdo->prepare("DELETE FROM trainers WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUserId, "Deleted trainer #$id");
        }
        echo json_encode(['success' => true, 'message' => 'Trainer removed.']);
        break;
    }

    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE trainers SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
