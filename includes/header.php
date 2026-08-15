<?php
/**
 * Shared public site header.
 * Expects $pdo to be available and $activePage set by the calling page.
 */
$activePage = $activePage ?? '';
$siteName = get_setting($pdo, 'site_name', 'Spark Gym');
$logo = get_setting($pdo, 'logo', '');
$favicon = get_setting($pdo, 'favicon', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? $siteName) ?></title>
<meta name="description" content="<?= e(get_setting($pdo, 'meta_description', '')) ?>">
<?php if ($favicon): ?><link rel="icon" href="<?= UPLOAD_URL . 'settings/' . e($favicon) ?>"><?php endif; ?>

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<!-- Bootstrap 5 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<!-- AOS Animation -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.css">
<!-- Custom Theme -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="container-fluid">
 
<div id="pageLoadingBar"></div>
<div id="preloader"><i class="fa-solid fa-dumbbell loader-dumbbell"></i></div>
<script>
  // Fail-safe: hide preloader even if a CDN asset is slow/blocked (no jQuery dependency here).
  (function () {
    function hidePreloader() {
      var el = document.getElementById('preloader');
      if (el) { el.style.transition = 'opacity .4s ease'; el.style.opacity = '0'; setTimeout(function(){ el.style.display = 'none'; }, 400); }
    }
    window.addEventListener('load', hidePreloader);
    setTimeout(hidePreloader, 2500); // absolute fallback so it can never hang forever
  })();
</script>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-hulk fixed-top py-3">
  <div class="container">
    <a class="navbar-brand logo-text" href="<?= BASE_URL ?>/index.php">
      <?php if ($logo): ?>
        <img src="<?= UPLOAD_URL . 'settings/' . e($logo) ?>" alt="<?= e($siteName) ?>" style="height:38px;object-fit:contain;vertical-align:middle;margin-right:8px;">
      <?php else: ?>
        <i class="fa-solid fa-dumbbell"></i> <?= strtoupper(e($siteName)) ?>
      <?php endif; ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>" href="<?= BASE_URL ?>/about.php">About</a></li>
        <li class="nav-item"><a class="nav-link <?= $activePage === 'gallery' ? 'active' : '' ?>" href="<?= BASE_URL ?>/gallery.php">Gallery</a></li>
        <li class="nav-item"><a class="nav-link <?= $activePage === 'contact' ? 'active' : '' ?>" href="<?= BASE_URL ?>/contact.php">Contact</a></li>
        <li class="nav-item ms-lg-3">
          <a href="<?= BASE_URL ?>/login.php" class="btn btn-hulk btn-sm px-4">Sign In</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
