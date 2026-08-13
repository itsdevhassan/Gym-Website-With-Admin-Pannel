<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'About Section';
$activeMenu = 'about';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid session, please try again.');
        redirect('about.php');
    }
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');
    $mission = clean($_POST['mission'] ?? '');
    $vision = clean($_POST['vision'] ?? '');
    $story = clean($_POST['story'] ?? '');

    $existing = $pdo->query("SELECT * FROM about_content LIMIT 1")->fetch();
    $image = $existing['image'] ?? null;
    $newImage = upload_image('image', 'settings');
    if ($newImage) {
        delete_upload('settings', $image);
        $image = $newImage;
    }

    if ($existing) {
        $pdo->prepare("UPDATE about_content SET title=?, content=?, image=?, mission=?, vision=?, story=? WHERE id=?")
            ->execute([$title, $content, $image, $mission, $vision, $story, $existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO about_content (title, content, image, mission, vision, story) VALUES (?,?,?,?,?,?)")
            ->execute([$title, $content, $image, $mission, $vision, $story]);
    }
    log_activity($pdo, $currentUserId, 'Updated About section content');
    set_flash('success', 'About section updated successfully.');
    redirect('about.php');
}

$about = $pdo->query("SELECT * FROM about_content LIMIT 1")->fetch();
$flash = get_flash();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h2>About Section</h2><div class="breadcrumb-muted">Editable content shown on the Home and About pages</div></div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="admin-card">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6"><label>Section Title</label><input type="text" name="title" class="form-control" value="<?= e($about['title'] ?? '') ?>"></div>
      <div class="col-md-6"><label>Current / New Image</label><input type="file" name="image" class="form-control" accept="image/*">
        <?php if (!empty($about['image'])): ?><img src="<?= UPLOAD_URL . 'settings/' . e($about['image']) ?>" class="thumb-sm mt-2"><?php endif; ?>
      </div>
      <div class="col-12"><label>Main Content</label><textarea name="content" class="form-control" rows="4"><?= e($about['content'] ?? '') ?></textarea></div>
      <div class="col-12"><label>Our Story</label><textarea name="story" class="form-control" rows="4"><?= e($about['story'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label>Mission</label><textarea name="mission" class="form-control" rows="4"><?= e($about['mission'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label>Vision</label><textarea name="vision" class="form-control" rows="4"><?= e($about['vision'] ?? '') ?></textarea></div>
    </div>
    <button type="submit" class="btn btn-hulk mt-4"><i class="fa-solid fa-save me-1"></i> Save Changes</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
