<?php
/** Expects $activeMenu to be set by the calling page. */
$activeMenu = $activeMenu ?? '';
function navlink($href, $icon, $label, $key, $activeMenu) {
    $active = $activeMenu === $key ? 'active' : '';
    echo '<a href="' . $href . '" class="nav-link ' . $active . '"><i class="fa-solid ' . $icon . '"></i> ' . $label . '</a>';
}
?>
<aside class="admin-sidebar">
  <div class="brand"><i class="fa-solid fa-dumbbell"></i>SPARK<span>GYM</span></div>
  <nav class="admin-nav">
    <div class="nav-section-title">Main</div>
    <?php navlink('index.php', 'fa-gauge-high', 'Dashboard', 'dashboard', $activeMenu); ?>

    <div class="nav-section-title">Website Content</div>
    <?php navlink('banners.php', 'fa-images', 'Banners', 'banners', $activeMenu); ?>
    <?php navlink('gallery.php', 'fa-photo-film', 'Gallery', 'gallery', $activeMenu); ?>
    <?php navlink('about.php', 'fa-circle-info', 'About Section', 'about', $activeMenu); ?>
    <?php navlink('why-us.php', 'fa-star', 'Why Choose Us', 'why-us', $activeMenu); ?>
    <?php navlink('statistics.php', 'fa-chart-simple', 'Statistics', 'statistics', $activeMenu); ?>

    <div class="nav-section-title">Gym Management</div>
    <?php navlink('trainers.php', 'fa-user-tie', 'Trainers', 'trainers', $activeMenu); ?>
    <?php navlink('clients.php', 'fa-users', 'Clients', 'clients', $activeMenu); ?>
    <?php navlink('membership-plans.php', 'fa-id-card', 'Membership Plans', 'plans', $activeMenu); ?>
    <?php navlink('attendance.php', 'fa-clipboard-check', 'Attendance', 'attendance', $activeMenu); ?>
    <?php navlink('payments.php', 'fa-money-bill-wave', 'Payments', 'payments', $activeMenu); ?>

    <div class="nav-section-title">Communication</div>
    <?php navlink('messages.php', 'fa-phone-volume', 'Leads', 'messages', $activeMenu); ?>

    <div class="nav-section-title">System</div>
    <?php navlink('profile.php', 'fa-user', 'My Profile', 'profile', $activeMenu); ?>
    <?php navlink('settings.php', 'fa-gear', 'Website Settings', 'settings', $activeMenu); ?>
    <a href="<?= BASE_URL ?>/logout.php" class="nav-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </nav>
</aside>
