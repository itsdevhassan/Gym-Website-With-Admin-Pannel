<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Banner Management';
$activeMenu = 'banners';
$banners = $pdo->query("SELECT * FROM banners ORDER BY display_order ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h2>Banner Management</h2>
    <div class="breadcrumb-muted">Manage the home page hero slider</div>
  </div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#bannerModal" onclick="openAddBanner()">
    <i class="fa-solid fa-plus me-1"></i> Add Banner
  </button>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="bannersTable" style="width:100%;">
      <thead>
        <tr><th>Image</th><th>Heading</th><th>Button</th><th>Order</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($banners as $b): ?>
        <tr>
          <td><img src="<?= $b['image'] ? UPLOAD_URL . 'banners/' . e($b['image']) : 'https://via.placeholder.com/60x40/161c16/39ff6a?text=No+Img' ?>" class="thumb-sm"></td>
          <td>
            <div class="fw-semibold"><?= e($b['heading']) ?></div>
            <div class="text-muted small"><?= e(mb_strimwidth($b['description'] ?? '', 0, 50, '...')) ?></div>
          </td>
          <td><?= e($b['button_text'] ?: '-') ?></td>
          <td><?= (int) $b['display_order'] ?></td>
          <td>
            <span class="badge-status-<?= $b['status'] === 'active' ? 'active' : 'inactive' ?> toggle-status" style="cursor:pointer;" data-id="<?= $b['id'] ?>">
              <?= ucfirst($b['status']) ?>
            </span>
          </td>
          <td>
            <button class="action-btn edit" onclick='openEditBanner(<?= json_encode($b) ?>)'><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $b['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="bannerModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content admin-modal">
      <form id="bannerForm" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="bannerAction" value="add">
        <input type="hidden" name="id" id="bannerId">
        <div class="modal-header">
          <h5 class="modal-title" id="bannerModalTitle">Add Banner</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label>Heading *</label>
              <input type="text" name="heading" id="bannerHeading" class="form-control" required maxlength="200">
            </div>
            <div class="col-md-6">
              <label>Button Text</label>
              <input type="text" name="button_text" id="bannerButtonText" class="form-control" maxlength="50">
            </div>
            <div class="col-md-6">
              <label>Button Link</label>
              <input type="text" name="button_link" id="bannerButtonLink" class="form-control" placeholder="contact.php">
            </div>
            <div class="col-md-6">
              <label>Display Order</label>
              <input type="number" name="display_order" id="bannerOrder" class="form-control" value="0">
            </div>
            <div class="col-12">
              <label>Description</label>
              <textarea name="description" id="bannerDescription" class="form-control" rows="3"></textarea>
            </div>
            <div class="col-md-6">
              <label>Background Image <span class="text-muted small">(leave empty to keep current)</span></label>
              <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-md-6">
              <label>Optional Video URL</label>
              <input type="text" name="video_url" id="bannerVideo" class="form-control" placeholder="https://.../video.mp4">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-hulk">Save Banner</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
let bannersTable;
$(function () {
  bannersTable = initDataTable('#bannersTable');
});

function openAddBanner() {
  $('#bannerForm')[0].reset();
  $('#bannerAction').val('add');
  $('#bannerId').val('');
  $('#bannerModalTitle').text('Add Banner');
}

function openEditBanner(b) {
  $('#bannerForm')[0].reset();
  $('#bannerAction').val('edit');
  $('#bannerId').val(b.id);
  $('#bannerHeading').val(b.heading);
  $('#bannerButtonText').val(b.button_text);
  $('#bannerButtonLink').val(b.button_link);
  $('#bannerOrder').val(b.display_order);
  $('#bannerDescription').val(b.description);
  $('#bannerVideo').val(b.video_url);
  $('#bannerModalTitle').text('Edit Banner');
  new bootstrap.Modal(document.getElementById('bannerModal')).show();
}

$('#bannerForm').on('submit', function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  $.ajax({
    url: 'ajax/banners-ajax.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json'
  }).done(function (res) {
    if (res.success) {
      toastSuccess(res.message);
      bootstrap.Modal.getInstance(document.getElementById('bannerModal')).hide();
      setTimeout(() => location.reload(), 700);
    } else {
      toastError(res.message);
    }
  }).fail(() => toastError('Something went wrong.'));
});

$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/banners-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message);
      setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});

$(document).on('click', '.toggle-status', function () {
  const id = $(this).data('id');
  $.post('ajax/banners-ajax.php', { action: 'toggle', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    toastSuccess(res.message);
    setTimeout(() => location.reload(), 600);
  }, 'json');
});
</script>
