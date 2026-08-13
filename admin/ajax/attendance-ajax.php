<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'mark') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false, 'message' => 'Invalid session.']); exit; }
    $clientId = (int) ($_POST['client_id'] ?? 0);
    $date = clean($_POST['attendance_date'] ?? date('Y-m-d'));
    $status = clean($_POST['status'] ?? 'Present');

    if (!$clientId) { echo json_encode(['success' => false, 'message' => 'Invalid client.']); exit; }

    $stmt = $pdo->prepare("INSERT INTO attendance (client_id, attendance_date, status, marked_by) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)");
    $stmt->execute([$clientId, $date, $status, $currentUserId]);

    if ($status === 'Present' || $status === 'Late') {
        $pdo->prepare("UPDATE clients SET attendance_count = (SELECT COUNT(*) FROM attendance WHERE client_id = ? AND status IN ('Present','Late')) WHERE id = ?")
            ->execute([$clientId, $clientId]);
    }

    $clientName = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
    $clientName->execute([$clientId]);
    $cName = $clientName->fetchColumn();
    log_activity($pdo, $currentUserId, "Marked $cName as $status for $date");

    echo json_encode(['success' => true, 'message' => 'Attendance marked.']);
    exit;
}

if ($action === 'report') {
    $from = clean($_GET['from'] ?? date('Y-m-01'));
    $to = clean($_GET['to'] ?? date('Y-m-d'));
    $stmt = $pdo->prepare("SELECT a.*, c.name, c.client_code FROM attendance a JOIN clients c ON c.id = a.client_id WHERE a.attendance_date BETWEEN ? AND ? ORDER BY a.attendance_date DESC");
    $stmt->execute([$from, $to]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
