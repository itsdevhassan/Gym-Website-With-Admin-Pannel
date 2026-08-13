<?php
require_once __DIR__ . '/config/config.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$success = false;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND reset_token = ? AND reset_expires > NOW() LIMIT 1");
$stmt->execute([$id, hash('sha256', $token)]);
$user = $stmt->fetch();

if (!$user) {
    $error = 'This password reset link is invalid or has expired.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session, please refresh and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?")
                ->execute([$hash, $user['id']]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password - Spark Gym</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card glass-card">
    <div class="text-center mb-4">
      <a href="index.php" class="logo-text"><i class="fa-solid fa-dumbbell"></i> SPARK<span>GYM</span></a>
      <p class="text-muted mt-2">Choose a new password</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">Password updated successfully. <a href="login.php">Sign in now</a>.</div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($user && !$success): ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <input type="password" name="password" class="form-control" minlength="8" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
      </div>
      <button type="submit" class="btn btn-hulk w-100">Update Password</button>
    </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
