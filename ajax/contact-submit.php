<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh the page and try again.']);
    exit;
}

$name = clean($_POST['name'] ?? '');
$phone = clean($_POST['phone'] ?? '');
$preferredPlan = clean($_POST['preferred_plan'] ?? '');

$errors = [];
if ($name === '' || strlen($name) > 100) $errors[] = 'Please enter your name.';
if ($phone === '') $errors[] = 'Please enter your phone number.';
if ($preferredPlan === '') $errors[] = 'Please select a preferred plan.';

if ($errors) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO contact_messages (name, phone, preferred_plan) VALUES (?, ?, ?)");
$stmt->execute([$name, $phone, $preferredPlan]);

echo json_encode(['success' => true, 'message' => 'Thanks! We received your request and will call you back shortly.']);
