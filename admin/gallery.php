<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Gallery Management';
$activeMenu = 'gallery';
$categories = ['Gym','Equipment','Workout','Cardio','Bodybuilding'];
$images = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h2>Gallery Management</h2>
    <div class="breadcrumb-muted">Upload and organize gym photos by category</div>
  </div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#uploadModal">
    <i class="fa-solid fa-upload me-1"></i> Upload Images
  </button>
</div>

<div class="admin-card">
  <div class="row g-4" id="galleryGrid">
    <?php foreach ($images as $img): ?>
    <div class="col-lg-3 col-md-4 col-6" data-id="<?= $img['id'] ?>">
      <div class="admin-card p-2">
        <img src="<?= UPLOAD_URL . 'gallery/' . e($img['image']) ?>" class="w-100 rounded mb-2" style="height:150px;object-fit:cover;">
        <div class="small fw-semibold text-truncate"><?= e($img['title'] ?: $img['category']) ?></div>
        <div class="d-flex justify-content-between align-items-center mt-2">
          <span class="badge-status-<?= $img['category'] === 'Gym' ? 'active' : 'warning' ?>" style="font-size:.68rem;"><?= e($img['category']) ?></span>
          <div>
            <button class="action-btn edit" style="width:28px;height:28px;" onclick='openEditImage(<?= json_encode($img) ?>)'><i class="fa-solid fa-pen" style="font-size:.7rem;"></i></button>
            <button class="action-btn delete btn-delete-img" style="width:28px;height:28px;" data-id="<?= $img['id'] ?>"><i class="fa-solid fa-trash" style="font-size:.7rem;"></i></button>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$images): ?>
      <p class="text-muted text-center py-5">No images uploaded yet. Click "Upload Images" to get started.</p>
    <?php endif; ?>
  </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="uploadForm" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title">Upload Gallery Images</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Category</label>
            <select name="category" class="form-select" required>
              <?php foreach ($categories as $cat): ?><option value="<?= e($cat) ?>"><?= e($cat) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label>Images <span class="text-muted small">(you can select multiple)</span></label>
            <input type="file" name="images[]" class="form-control" accept="image/*" multiple required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-hulk">Upload</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editImageModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="editImageForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="editImgId">
        <div class="modal-header">
          <h5 class="modal-title">Edit Image</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Title</label>
            <input type="text" name="title" id="editImgTitle" class="form-control">
          </div>
          <div class="mb-3">
            <label>Category</label>
            <select name="category" id="editImgCategory" class="form-select">
              <?php foreach ($categories as $cat): ?><option value="<?= e($cat) ?>"><?= e($cat) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-hulk">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$('#uploadForm').on('submit', function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  $.ajax({ url: 'ajax/gallery-ajax.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json' })
    .done(function (res) {
      if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 700); }
      else toastError(res.message);
    }).fail(() => toastError('Upload failed.'));
});

function openEditImage(img) {
  $('#editImgId').val(img.id);
  $('#editImgTitle').val(img.title);
  $('#editImgCategory').val(img.category);
  new bootstrap.Modal(document.getElementById('editImageModal')).show();
}

$('#editImageForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/gallery-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});

$(document).on('click', '.btn-delete-img', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/gallery-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message);
      setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});
</script>
