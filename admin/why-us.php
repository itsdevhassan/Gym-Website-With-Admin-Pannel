<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Why Choose Us';
$activeMenu = 'why-us';
$items = $pdo->query("SELECT * FROM why_choose_us ORDER BY display_order ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h2>Why Choose Us</h2><div class="breadcrumb-muted">Feature cards shown on the home page</div></div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#itemModal" onclick="openAdd()"><i class="fa-solid fa-plus me-1"></i> Add Item</button>
</div>
<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="itemsTable" style="width:100%;">
      <thead><tr><th>Icon</th><th>Title</th><th>Description</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($items as $w): ?>
        <tr>
          <td><i class="fa-solid <?= e($w['icon']) ?> text-hulk fa-lg"></i></td>
          <td class="fw-semibold"><?= e($w['title']) ?></td>
          <td class="text-muted small"><?= e(mb_strimwidth($w['description'], 0, 60, '...')) ?></td>
          <td><?= (int) $w['display_order'] ?></td>
          <td><span class="badge-status-<?= $w['status'] === 'active' ? 'active' : 'inactive' ?> toggle-status" style="cursor:pointer;" data-id="<?= $w['id'] ?>"><?= ucfirst($w['status']) ?></span></td>
          <td>
            <button class="action-btn edit" onclick='openEdit(<?= json_encode($w) ?>)'><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $w['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="modal fade" id="itemModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="itemForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="itemAction" value="add">
        <input type="hidden" name="id" id="itemId">
        <div class="modal-header"><h5 class="modal-title" id="itemModalTitle">Add Item</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label>Font Awesome Icon Class *</label><input type="text" name="icon" id="itemIcon" class="form-control" placeholder="fa-dumbbell" required></div>
          <div class="mb-3"><label>Title *</label><input type="text" name="title" id="itemTitle" class="form-control" required></div>
          <div class="mb-3"><label>Description</label><textarea name="description" id="itemDescription" class="form-control" rows="3"></textarea></div>
          <div class="mb-3"><label>Display Order</label><input type="number" name="display_order" id="itemOrder" class="form-control" value="0"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save</button></div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () { initDataTable('#itemsTable'); });
function openAdd() { $('#itemForm')[0].reset(); $('#itemAction').val('add'); $('#itemId').val(''); $('#itemModalTitle').text('Add Item'); }
function openEdit(w) {
  $('#itemForm')[0].reset(); $('#itemAction').val('edit'); $('#itemId').val(w.id);
  $('#itemIcon').val(w.icon); $('#itemTitle').val(w.title); $('#itemDescription').val(w.description); $('#itemOrder').val(w.display_order);
  $('#itemModalTitle').text('Edit Item');
  new bootstrap.Modal(document.getElementById('itemModal')).show();
}
$('#itemForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/whyus-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('itemModal')).hide(); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});
$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/whyus-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});
$(document).on('click', '.toggle-status', function () {
  const id = $(this).data('id');
  $.post('ajax/whyus-ajax.php', { action: 'toggle', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    toastSuccess(res.message); setTimeout(() => location.reload(), 600);
  }, 'json');
});
</script>
