<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page.']);
    exit;
}

$rows = json_decode($_POST['rows'] ?? '[]', true);
if (!is_array($rows) || !$rows) {
    echo json_encode(['success' => false, 'message' => 'No rows to import.']);
    exit;
}

$imported = 0;
$skipped = 0;

$stmt = $pdo->prepare("INSERT INTO clients (client_code, name, phone, email, gender, age, address, admission_date, fee_amount, paid_amount, payment_status, active_status, added_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");

foreach ($rows as $row) {
    // Accept flexible column naming (case-insensitive keys from the spreadsheet)
    $row = array_change_key_case($row, CASE_LOWER);

    $name = clean($row['name'] ?? '');
    $phone = clean((string) ($row['phone'] ?? ''));
    if ($name === '' || $phone === '') { $skipped++; continue; }

    $email = clean($row['email'] ?? '');
    $gender = clean($row['gender'] ?? 'Male');
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $gender = 'Male';
    $age = (int) ($row['age'] ?? 0);
    $address = clean($row['address'] ?? '');
    $feeAmount = (float) ($row['fee_amount'] ?? 0);
    $paidAmount = (float) ($row['paid_amount'] ?? 0);
    $paymentStatus = $paidAmount <= 0 ? 'Unpaid' : ($paidAmount >= $feeAmount ? 'Paid' : 'Partial');

    $clientCode = next_client_code($pdo);
    $stmt->execute([$clientCode, $name, $phone, $email ?: null, $gender, $age, $address, date('Y-m-d'), $feeAmount, $paidAmount, $paymentStatus, 'Active', $currentUserId]);
    $imported++;
}

log_activity($pdo, $currentUserId, "Imported $imported client(s) via Excel import");
echo json_encode(['success' => true, 'message' => "$imported client(s) imported successfully." . ($skipped ? " $skipped row(s) skipped (missing name/phone)." : '')]);
