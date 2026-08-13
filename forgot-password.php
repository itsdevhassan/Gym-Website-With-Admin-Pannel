<?php
require_once __DIR__ . '/config/config.php';

$message = '';
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid session, please refresh and try again.';
        $msgType = 'danger';
    } else {
        $email = clean($_POST['email'] ?? '');
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always show a generic success message (prevents email enumeration)
        $message = 'If an account exists with that email, a password reset link has been generated.';
        $msgType = 'success';

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
            $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?")
                ->execute([hash('sha256', $token), $expires, $user['id']]);

            // In production this would be emailed. Reset link shown here for completeness:
            $resetLink = BASE_URL . '/reset-password.php?token=' . $token . '&id=' . $user['id'];
            $message .= '<br><small class="text-muted">(Dev mode) Reset link: <a href="' . e($resetLink) . '">' . e($resetLink) . '</a></small>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password - Spark Gym</title>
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
      <p class="text-muted mt-2">Reset your password</p>
    </div>
    <?php if ($message): ?>
      <div class="alert alert-<?= e($msgType) ?>"><?= $message /* trusted internal content */ ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" required autofocus>
      </div>
      <button type="submit" class="btn btn-hulk w-100">Send Reset Link</button>
    </form>
    <p class="text-center mt-4"><a href="login.php" class="text-hulk small">Back to Sign In</a></p>
  </div>
</div>
</body>
</html>
