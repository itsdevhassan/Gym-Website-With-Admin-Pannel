<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Website Settings';
$activeMenu = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid session, please try again.');
        redirect('settings.php');
    }

    $fields = ['site_name','contact_phone','contact_email','address','google_map','facebook','instagram','twitter','youtube','meta_title','meta_description'];
    foreach ($fields as $f) {
        $val = clean($_POST[$f] ?? '');
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$f, $val]);
    }

    $logo = upload_image('logo', 'settings');
    if ($logo) {
        $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('logo', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$logo]);
    }
    $favicon = upload_image('favicon', 'settings');
    if ($favicon) {
        $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('favicon', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$favicon]);
    }

    log_activity($pdo, $currentUserId, 'Updated website settings');
    set_flash('success', 'Settings updated successfully.');
    redirect('settings.php');
}

$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$flash = get_flash();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h2>Website Settings</h2><div class="breadcrumb-muted">General site configuration and SEO</div></div></div>

<?php if ($flash): ?><div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<div class="admin-card">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h5 class="text-hulk mb-3">General</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><label>Website Name</label><input type="text" name="site_name" class="form-control" value="<?= e($settings['site_name'] ?? '') ?>"></div>
      <div class="col-md-3"><label>Logo</label><input type="file" name="logo" class="form-control" accept="image/*">
        <?php if (!empty($settings['logo'])): ?><img src="<?= UPLOAD_URL . 'settings/' . e($settings['logo']) ?>" class="thumb-sm mt-2"><?php endif; ?>
      </div>
      <div class="col-md-3"><label>Favicon</label><input type="file" name="favicon" class="form-control" accept="image/*">
        <?php if (!empty($settings['favicon'])): ?><img src="<?= UPLOAD_URL . 'settings/' . e($settings['favicon']) ?>" class="thumb-sm mt-2"><?php endif; ?>
      </div>
    </div>

    <h5 class="text-hulk mb-3">Contact Information</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-4"><label>Phone Number</label><input type="text" name="contact_phone" class="form-control" value="<?= e($settings['contact_phone'] ?? '') ?>"></div>
      <div class="col-md-4"><label>Email</label><input type="email" name="contact_email" class="form-control" value="<?= e($settings['contact_email'] ?? '') ?>"></div>
      <div class="col-md-4"><label>Address</label><input type="text" name="address" class="form-control" value="<?= e($settings['address'] ?? '') ?>"></div>
      <div class="col-12"><label>Google Map Embed URL</label><input type="text" name="google_map" class="form-control" value="<?= e($settings['google_map'] ?? '') ?>"></div>
    </div>

    <h5 class="text-hulk mb-3">Social Links</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-3"><label>Facebook</label><input type="text" name="facebook" class="form-control" value="<?= e($settings['facebook'] ?? '') ?>"></div>
      <div class="col-md-3"><label>Instagram</label><input type="text" name="instagram" class="form-control" value="<?= e($settings['instagram'] ?? '') ?>"></div>
      <div class="col-md-3"><label>Twitter</label><input type="text" name="twitter" class="form-control" value="<?= e($settings['twitter'] ?? '') ?>"></div>
      <div class="col-md-3"><label>YouTube</label><input type="text" name="youtube" class="form-control" value="<?= e($settings['youtube'] ?? '') ?>"></div>
    </div>

    <h5 class="text-hulk mb-3">SEO Settings</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><label>Meta Title</label><input type="text" name="meta_title" class="form-control" value="<?= e($settings['meta_title'] ?? '') ?>"></div>
      <div class="col-md-6"><label>Meta Description</label><input type="text" name="meta_description" class="form-control" value="<?= e($settings['meta_description'] ?? '') ?>"></div>
    </div>

    <button type="submit" class="btn btn-hulk"><i class="fa-solid fa-save me-1"></i> Save Settings</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
