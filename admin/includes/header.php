<?php
/** Expects $pageTitle and $activeMenu set by calling page. */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Admin') ?> - Spark Gym Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.3/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin.css">
</head>
<body class="admin-body">
<div id="pageLoadingBar"></div>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="topbar-icon-btn d-lg-none" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
      <h5 class="mb-0 d-none d-md-block"><?= e($pageTitle ?? 'Dashboard') ?></h5>
    </div>
    <div class="d-flex align-items-center gap-3">
      <a href="messages.php" class="topbar-icon-btn">
        <i class="fa-solid fa-bell"></i>
        <?php if (!empty($unreadCount)): ?><span class="notif-dot"><?= $unreadCount ?></span><?php endif; ?>
      </a>
      <a href="<?= BASE_URL ?>/index.php" target="_blank" class="topbar-icon-btn" title="View Website"><i class="fa-solid fa-globe"></i></a>
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none" data-bs-toggle="dropdown">
          <img src="<?= !empty($currentUserImage) ? UPLOAD_URL . 'trainers/' . e($currentUserImage) : 'https://ui-avatars.com/api/?name=' . urlencode($currentUserName) . '&background=161c16&color=39ff6a' ?>" class="thumb-sm rounded-circle" alt="">
          <span class="text-light d-none d-md-inline"><?= e($currentUserName) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end admin-modal" style="background:#161c16;border:1px solid var(--a-border);">
          <li><a class="dropdown-item text-light" href="profile.php"><i class="fa-solid fa-user me-2"></i>My Profile</a></li>
          <li><hr class="dropdown-divider" style="border-color:var(--a-border);"></li>
          <li><a class="dropdown-item text-light" href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="admin-content">
