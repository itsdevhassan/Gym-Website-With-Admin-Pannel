<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
if (!in_array($action, ['toggle', 'history'], true) && !csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page.']);
    exit;
}

switch ($action) {

    case 'add': {
        $name = clean($_POST['name'] ?? '');
        $fatherName = clean($_POST['father_name'] ?? '');
        $gender = clean($_POST['gender'] ?? 'Male');
        $age = (int) ($_POST['age'] ?? 0);
        $cnic = clean($_POST['cnic'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $address = clean($_POST['address'] ?? '');
        $planId = (int) ($_POST['plan_id'] ?? 0) ?: null;
        $trainerId = (int) ($_POST['assigned_trainer_id'] ?? 0) ?: null;
        $trainerFee = (float) ($_POST['trainer_fee'] ?? 0);
        $admissionDate = clean($_POST['admission_date'] ?? date('Y-m-d'));
        $renewDate = clean($_POST['renew_date'] ?? '') ?: null;
        $expiryDate = clean($_POST['expiry_date'] ?? '') ?: null;
        $feeAmount = (float) ($_POST['fee_amount'] ?? 0);
        $paidAmount = (float) ($_POST['paid_amount'] ?? 0);
        $activeStatus = clean($_POST['active_status'] ?? 'Active');
        $medicalNotes = clean($_POST['medical_notes'] ?? '');
        $emergencyContact = clean($_POST['emergency_contact'] ?? '');
        $remarks = clean($_POST['remarks'] ?? '');

        if ($name === '' || $phone === '') {
            echo json_encode(['success' => false, 'message' => 'Name and phone number are required.']);
            exit;
        }

        // If a personal trainer is hired, add their fee on top of the membership fee.
        if ($trainerId && $trainerFee > 0) {
            $feeAmount += $trainerFee;
        } else {
            $trainerId = null;
            $trainerFee = 0;
        }

        $paymentStatus = $paidAmount <= 0 ? 'Unpaid' : ($paidAmount >= $feeAmount ? 'Paid' : 'Partial');
        $clientCode = next_client_code($pdo);
        $image = upload_image('image', 'clients');

        $stmt = $pdo->prepare("INSERT INTO clients
            (client_code, image, name, father_name, gender, age, cnic, phone, email, address, plan_id, assigned_trainer_id, trainer_fee, admission_date, renew_date, expiry_date, fee_amount, paid_amount, payment_status, active_status, medical_notes, emergency_contact, remarks, added_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$clientCode, $image ?: null, $name, $fatherName, $gender, $age, $cnic, $phone, $email, $address, $planId, $trainerId, $trainerFee, $admissionDate, $renewDate, $expiryDate, $feeAmount, $paidAmount, $paymentStatus, $activeStatus, $medicalNotes, $emergencyContact, $remarks, $currentUserId]);

        $clientId = $pdo->lastInsertId();
        if ($paidAmount > 0) {
            $pdo->prepare("INSERT INTO payments (client_id, receipt_no, amount, payment_method, payment_date, status, received_by) VALUES (?,?,?,?,?,?,?)")
                ->execute([$clientId, next_receipt_no($pdo), $paidAmount, 'Cash', $admissionDate, 'Paid', $currentUserId]);
        }

        log_activity($pdo, $currentUserId, "Added new client: $name ($clientCode)");
        echo json_encode(['success' => true, 'message' => "Client added successfully as $clientCode."]);
        break;
    }

    case 'edit': {
        $id = (int) ($_POST['id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $fatherName = clean($_POST['father_name'] ?? '');
        $gender = clean($_POST['gender'] ?? 'Male');
        $age = (int) ($_POST['age'] ?? 0);
        $cnic = clean($_POST['cnic'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $address = clean($_POST['address'] ?? '');
        $planId = (int) ($_POST['plan_id'] ?? 0) ?: null;
        $trainerId = (int) ($_POST['assigned_trainer_id'] ?? 0) ?: null;
        $trainerFee = (float) ($_POST['trainer_fee'] ?? 0);
        $admissionDate = clean($_POST['admission_date'] ?? '');
        $renewDate = clean($_POST['renew_date'] ?? '') ?: null;
        $expiryDate = clean($_POST['expiry_date'] ?? '') ?: null;
        $feeAmount = (float) ($_POST['fee_amount'] ?? 0);
        $paidAmount = (float) ($_POST['paid_amount'] ?? 0);
        $activeStatus = clean($_POST['active_status'] ?? 'Active');
        $medicalNotes = clean($_POST['medical_notes'] ?? '');
        $emergencyContact = clean($_POST['emergency_contact'] ?? '');
        $remarks = clean($_POST['remarks'] ?? '');

        if (!$id || $name === '' || $phone === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid data submitted.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT image FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) { echo json_encode(['success' => false, 'message' => 'Client not found.']); exit; }

        $image = $existing['image'];
        $newImage = upload_image('image', 'clients');
        if ($newImage) { delete_upload('clients', $image); $image = $newImage; }

        if (!$trainerId || $trainerFee <= 0) { $trainerId = null; $trainerFee = 0; }

        $paymentStatus = $paidAmount <= 0 ? 'Unpaid' : ($paidAmount >= $feeAmount ? 'Paid' : 'Partial');

        $stmt = $pdo->prepare("UPDATE clients SET name=?, father_name=?, gender=?, age=?, cnic=?, phone=?, email=?, address=?, plan_id=?, assigned_trainer_id=?, trainer_fee=?, admission_date=?, renew_date=?, expiry_date=?, fee_amount=?, paid_amount=?, payment_status=?, active_status=?, medical_notes=?, emergency_contact=?, remarks=?, image=? WHERE id=?");
        $stmt->execute([$name, $fatherName, $gender, $age, $cnic, $phone, $email, $address, $planId, $trainerId, $trainerFee, $admissionDate, $renewDate, $expiryDate, $feeAmount, $paidAmount, $paymentStatus, $activeStatus, $medicalNotes, $emergencyContact, $remarks, $image, $id]);

        log_activity($pdo, $currentUserId, "Updated client: $name");
        echo json_encode(['success' => true, 'message' => 'Client updated successfully.']);
        break;
    }

    case 'pay': {
        // Records a renewal/payment for a client: choose number of months + payment method.
        // Extends expiry_date, updates paid/fee amounts, and logs the payment with the admin's name.
        $id = (int) ($_POST['id'] ?? 0);
        $months = (int) ($_POST['months'] ?? 1);
        $method = clean($_POST['payment_method'] ?? 'Cash');
        $validMonths = [1, 2, 3, 6];
        if (!in_array($months, $validMonths, true)) $months = 1;

        $stmt = $pdo->prepare("SELECT c.*, mp.price AS plan_price, mp.duration_months AS plan_duration FROM clients c LEFT JOIN membership_plans mp ON mp.id = c.plan_id WHERE c.id = ?");
        $stmt->execute([$id]);
        $client = $stmt->fetch();
        if (!$client) { echo json_encode(['success' => false, 'message' => 'Client not found.']); exit; }

        // Determine a monthly rate: prefer the assigned plan's monthly price, else fall back to the client's existing fee.
        if (!empty($client['plan_price']) && !empty($client['plan_duration'])) {
            $monthlyRate = $client['plan_price'] / $client['plan_duration'];
        } else {
            $monthlyRate = $client['fee_amount'] > 0 ? $client['fee_amount'] : 0;
        }
        $amount = round($monthlyRate * $months, 2);
        if ($amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'This client has no plan or fee set. Please assign a plan first.']);
            exit;
        }

        $pdo->beginTransaction();
        $receipt = next_receipt_no($pdo);
        $pdo->prepare("INSERT INTO payments (client_id, receipt_no, amount, payment_method, payment_date, status, notes, received_by) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $receipt, $amount, $method, date('Y-m-d'), 'Paid', "$months month(s) renewal", $currentUserId]);

        $newPaid = $client['paid_amount'] + $amount;
        $newFee = max($client['fee_amount'], $newPaid);

        // Extend expiry from the later of (current expiry, today)
        $baseDate = ($client['expiry_date'] && $client['expiry_date'] >= date('Y-m-d')) ? $client['expiry_date'] : date('Y-m-d');
        $newExpiry = date('Y-m-d', strtotime("$baseDate +$months months"));

        $pdo->prepare("UPDATE clients SET paid_amount = ?, fee_amount = ?, expiry_date = ?, payment_status = 'Paid' WHERE id = ?")
            ->execute([$newPaid, $newFee, $newExpiry, $id]);
        $pdo->commit();

        log_activity($pdo, $currentUserId, "Recorded {$months}-month payment (Rs. $amount, $method) for client #{$client['client_code']}");
        echo json_encode(['success' => true, 'message' => "Payment of Rs. " . number_format($amount) . " recorded. New expiry: $newExpiry"]);
        break;
    }

    case 'history': {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT p.*, u.name AS received_by_name FROM payments p LEFT JOIN users u ON u.id = p.received_by WHERE p.client_id = ? ORDER BY p.payment_date DESC, p.id DESC");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    }

    case 'delete': {
        // Delete a client and their uploaded photo.
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT image FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            delete_upload('clients', $row['image']);
            $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUserId, "Deleted client #$id");
        }
        echo json_encode(['success' => true, 'message' => 'Client removed.']);
        break;
    }

    case 'toggle': {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE clients SET active_status = IF(active_status='Active','Inactive','Active') WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        break;
    }

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
