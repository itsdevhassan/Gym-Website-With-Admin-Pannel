<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'My Profile';
$activeMenu = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid session, please try again.');
        redirect('profile.php');
    }
    $name = clean($_POST['name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');

    $stmt = $pdo->prepare("SELECT image FROM users WHERE id = ?");
    $stmt->execute([$currentUserId]);
    $existing = $stmt->fetch();
    $image = $existing['image'] ?? null;
    $newImage = upload_image('image', 'trainers');
    if ($newImage) { delete_upload('trainers', $image); $image = $newImage; }

    $pdo->prepare("UPDATE users SET name=?, phone=?, image=? WHERE id=?")->execute([$name, $phone, $image, $currentUserId]);
    $_SESSION['user_name'] = $name;
    $_SESSION['user_image'] = $image;

    if (!empty($_POST['password']) && strlen($_POST['password']) >= 6) {
        if (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
            set_flash('error', 'Passwords do not match.');
            redirect('profile.php');
        }
        $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $currentUserId]);
    }

    set_flash('success', 'Profile updated successfully.');
    redirect('profile.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$currentUserId]);
$user = $stmt->fetch();
$allAdmins = $pdo->query("SELECT * FROM users WHERE role='admin' ORDER BY created_at ASC")->fetchAll();
$flash = get_flash();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h2>My Profile</h2><div class="breadcrumb-muted">Update your account information</div></div></div>
<?php if ($flash): ?><div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<div class="row g-4">
<div class="col-lg-6">
<div class="admin-card">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="text-center mb-4">
      <img src="<?= $user['image'] ? UPLOAD_URL . 'trainers/' . e($user['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=161c16&color=39ff6a' ?>" class="rounded-circle" style="width:90px;height:90px;object-fit:cover;border:2px solid var(--a-hulk);">
    </div>
    <div class="mb-3"><label>Profile Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
    <div class="mb-3"><label>Full Name</label><input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required></div>
    <div class="mb-3"><label>Email (cannot be changed)</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
    <div class="mb-3"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
    <hr style="border-color:var(--a-border);">
    <div class="mb-3"><label>New Password <span class="text-muted small">(leave blank to keep current)</span></label><input type="password" name="password" class="form-control" minlength="6"></div>
    <div class="mb-3"><label>Confirm New Password</label><input type="password" name="confirm_password" class="form-control" minlength="6"></div>
    <button type="submit" class="btn btn-hulk"><i class="fa-solid fa-save me-1"></i> Save Changes</button>
  </form>
</div>
</div>

<div class="col-lg-6">
<div class="admin-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Manage Admin Accounts</h5>
    <button class="btn btn-sm btn-hulk" data-bs-toggle="modal" data-bs-target="#addAdminModal"><i class="fa-solid fa-plus me-1"></i> Add Admin</button>
  </div>
  <p class="text-muted small">Other people who can log into this admin panel.</p>
  <div class="table-responsive">
    <table class="table table-dark align-middle mb-0">
      <thead><tr><th>Name</th><th>Email</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($allAdmins as $a): ?>
        <tr>
          <td class="fw-semibold"><?= e($a['name']) ?></td>
          <td class="small text-muted"><?= e($a['email']) ?></td>
          <td class="text-end">
            <?php if ((int) $a['id'] === (int) $currentUserId): ?>
              <span class="text-muted small">You</span>
            <?php else: ?>
              <button class="action-btn delete btn-delete-admin" data-id="<?= $a['id'] ?>" data-name="<?= e($a['name']) ?>"><i class="fa-solid fa-trash"></i></button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</div>
</div>

<div class="modal fade" id="addAdminModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="addAdminForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <div class="modal-header"><h5 class="modal-title">Add Admin</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label>Full Name *</label><input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label>Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Create Admin</button></div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$('#addAdminForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/admins-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('addAdminModal')).hide(); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});

$(document).on('click', '.btn-delete-admin', function () {
  const id = $(this).data('id');
  const name = $(this).data('name');
  confirmDelete(() => {
    $.post('ajax/admins-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 700); }
      else toastError(res.message);
    }, 'json');
  }, `This will permanently remove ${name}'s admin access.`);
});
</script>
