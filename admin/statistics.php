<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Statistics';
$activeMenu = 'statistics';
$stats = get_display_statistics($pdo);
include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h2>Animated Counters</h2><div class="breadcrumb-muted">Statistics shown on the home page. "Clients" and "Trainers" update automatically — add custom ones (like Years Experience) manually.</div></div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#statModal" onclick="openAdd()"><i class="fa-solid fa-plus me-1"></i> Add Statistic</button>
</div>
<div class="row g-4">
  <?php foreach ($stats as $s): ?>
  <div class="col-lg-3 col-md-6">
    <div class="admin-card text-center">
      <i class="fa-solid <?= e($s['icon'] ?: 'fa-star') ?> fa-2x text-hulk mb-2"></i>
      <h3><?= number_format($s['value']) ?></h3>
      <div class="text-muted small mb-3"><?= e($s['label']) ?></div>
      <?php if ($s['auto']): ?>
        <span class="badge-status-active">Auto-counted live</span>
      <?php else: ?>
        <button class="btn btn-sm btn-outline-hulk" onclick='openEdit(<?= json_encode($s) ?>)'>Edit</button>
        <button class="btn btn-sm btn-outline-danger btn-delete" data-id="<?= $s['id'] ?>">Delete</button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="modal fade" id="statModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="statForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="statAction" value="add">
        <input type="hidden" name="id" id="statId">
        <div class="modal-header"><h5 class="modal-title" id="statModalTitle">Add Statistic</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label>Label *</label><input type="text" name="label" id="statLabel" class="form-control" placeholder="Total Clients" required></div>
          <div class="mb-3"><label>Value *</label><input type="number" name="value" id="statValue" class="form-control" required></div>
          <div class="mb-3"><label>Font Awesome Icon</label><input type="text" name="icon" id="statIcon" class="form-control" placeholder="fa-users"></div>
          <div class="mb-3"><label>Display Order</label><input type="number" name="display_order" id="statOrder" class="form-control" value="0"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save</button></div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
function openAdd() { $('#statForm')[0].reset(); $('#statAction').val('add'); $('#statId').val(''); $('#statModalTitle').text('Add Statistic'); }
function openEdit(s) {
  $('#statForm')[0].reset(); $('#statAction').val('edit'); $('#statId').val(s.id);
  $('#statLabel').val(s.label); $('#statValue').val(s.value); $('#statIcon').val(s.icon); $('#statOrder').val(s.display_order);
  $('#statModalTitle').text('Edit Statistic');
  new bootstrap.Modal(document.getElementById('statModal')).show();
}
$('#statForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/statistics-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('statModal')).hide(); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});
$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/statistics-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});
</script>
