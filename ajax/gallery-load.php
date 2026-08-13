<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$category = $_GET['category'] ?? 'all';
$search   = trim($_GET['search'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 8;
$offset   = ($page - 1) * $perPage;

$where = ["status = 'active'"];
$params = [];

if ($category !== 'all') {
    $where[] = "category = ?";
    $params[] = $category;
}
if ($search !== '') {
    $where[] = "(title LIKE ? OR category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM gallery $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM gallery $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$images = $stmt->fetchAll();

$data = [];
foreach ($images as $img) {
    $data[] = [
        'id' => $img['id'],
        'title' => $img['title'] ?: $img['category'],
        'category' => $img['category'],
        'image' => UPLOAD_URL . 'gallery/' . $img['image'],
    ];
}

echo json_encode([
    'success' => true,
    'images' => $data,
    'total' => $total,
    'pages' => (int) ceil($total / $perPage),
    'current_page' => $page,
]);
