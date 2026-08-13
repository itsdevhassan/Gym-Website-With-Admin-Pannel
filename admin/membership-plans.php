<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Membership Plans';
$activeMenu = 'plans';
$plans = $pdo->query("SELECT * FROM membership_plans ORDER BY display_order ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div><h2>Membership Plans</h2><div class="breadcrumb-muted">Manage pricing plans shown on the website</div></div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#planModal" onclick="openAddPlan()"><i class="fa-solid fa-plus me-1"></i> Add Plan</button>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="plansTable" style="width:100%;">
      <thead><tr><th>Name</th><th>Duration</th><th>Price</th><th>Featured</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($plans as $p): ?>
        <tr>
          <td class="fw-semibold"><?= e($p['name']) ?></td>
          <td><?= (int) $p['duration_months'] ?> month(s)</td>
          <td><?= money($p['price']) ?></td>
          <td><?= $p['is_featured'] ? '<span class="badge-status-active">Yes</span>' : '<span class="text-muted">No</span>' ?></td>
          <td><span class="badge-status-<?= $p['status'] === 'active' ? 'active' : 'inactive' ?> toggle-status" style="cursor:pointer;" data-id="<?= $p['id'] ?>"><?= ucfirst($p['status']) ?></span></td>
          <td>
            <button class="action-btn edit" onclick='openEditPlan(<?= json_encode($p) ?>)'><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $p['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="planModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="planForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="planAction" value="add">
        <input type="hidden" name="id" id="planId">
        <div class="modal-header"><h5 class="modal-title" id="planModalTitle">Add Plan</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label>Plan Name *</label><input type="text" name="name" id="planName" class="form-control" required></div>
          <div class="row g-3">
            <div class="col-6"><label>Duration (months) *</label><input type="number" name="duration_months" id="planDuration" class="form-control" required min="1"></div>
            <div class="col-6"><label>Price (PKR) *</label><input type="number" step="0.01" name="price" id="planPrice" class="form-control" required min="0"></div>
          </div>
          <div class="mb-3 mt-3"><label>Features <span class="text-muted small">(one per line)</span></label><textarea name="features" id="planFeatures" class="form-control" rows="5" placeholder="Full Gym Access&#10;Locker Facility&#10;Free Trainer Session"></textarea></div>
          <div class="row g-3">
            <div class="col-6"><label>Display Order</label><input type="number" name="display_order" id="planOrder" class="form-control" value="0"></div>
            <div class="col-6 d-flex align-items-end">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_featured" id="planFeatured">
                <label class="form-check-label" for="planFeatured">Mark as Featured</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save Plan</button></div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$(function () { initDataTable('#plansTable'); });

function openAddPlan() {
  $('#planForm')[0].reset();
  $('#planAction').val('add'); $('#planId').val('');
  $('#planModalTitle').text('Add Plan');
}
function openEditPlan(p) {
  $('#planForm')[0].reset();
  $('#planAction').val('edit'); $('#planId').val(p.id);
  $('#planName').val(p.name); $('#planDuration').val(p.duration_months); $('#planPrice').val(p.price);
  $('#planFeatures').val(p.features); $('#planOrder').val(p.display_order);
  $('#planFeatured').prop('checked', p.is_featured == 1);
  $('#planModalTitle').text('Edit Plan');
  new bootstrap.Modal(document.getElementById('planModal')).show();
}
$('#planForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/plans-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('planModal')).hide(); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});
$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/plans-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 700); } else toastError(res.message);
    }, 'json');
  });
});
$(document).on('click', '.toggle-status', function () {
  const id = $(this).data('id');
  $.post('ajax/plans-ajax.php', { action: 'toggle', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    toastSuccess(res.message); setTimeout(() => location.reload(), 600);
  }, 'json');
});
</script>
