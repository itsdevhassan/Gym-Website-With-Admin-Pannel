<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
if (!csrf_verify($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false, 'message' => 'Invalid session.']); exit; }

switch ($action) {
    case 'add': {
        $clientId = (int) ($_POST['client_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $method = clean($_POST['payment_method'] ?? 'Cash');
        $date = clean($_POST['payment_date'] ?? date('Y-m-d'));
        $status = clean($_POST['status'] ?? 'Paid');
        $notes = clean($_POST['notes'] ?? '');

        if (!$clientId || $amount <= 0) { echo json_encode(['success' => false, 'message' => 'Please select a client and enter a valid amount.']); exit; }

        $pdo->beginTransaction();
        $receipt = next_receipt_no($pdo);
        $stmt = $pdo->prepare("INSERT INTO payments (client_id, receipt_no, amount, payment_method, payment_date, status, notes, received_by) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$clientId, $receipt, $amount, $method, $date, $status, $notes, $currentUserId]);

        if ($status === 'Paid') {
            $pdo->prepare("UPDATE clients SET paid_amount = paid_amount + ? WHERE id = ?")->execute([$amount, $clientId]);
            recalc_payment_status($pdo, $clientId);
        }
        $pdo->commit();

        log_activity($pdo, $currentUserId, "Recorded payment of $$amount (Receipt: $receipt)");
        echo json_encode(['success' => true, 'message' => "Payment recorded successfully. Receipt: $receipt"]);
        break;
    }
    case 'delete': {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if ($payment) {
            if ($payment['status'] === 'Paid') {
                $pdo->prepare("UPDATE clients SET paid_amount = GREATEST(0, paid_amount - ?) WHERE id = ?")->execute([$payment['amount'], $payment['client_id']]);
                recalc_payment_status($pdo, $payment['client_id']);
            }
            $pdo->prepare("DELETE FROM payments WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUserId, "Deleted payment #{$payment['receipt_no']}");
        }
        echo json_encode(['success' => true, 'message' => 'Payment record deleted.']);
        break;
    }
    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
