<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Trainer Management';
$activeMenu = 'trainers';
$trainers = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM clients c WHERE c.assigned_trainer_id = t.id) AS client_count FROM trainers t ORDER BY t.display_order ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h2>Trainer Management</h2>
    <div class="breadcrumb-muted">Trainers shown on the public Home &amp; About pages — no login account needed</div>
  </div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#trainerModal" onclick="openAddTrainer()">
    <i class="fa-solid fa-plus me-1"></i> Add Trainer
  </button>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="trainersTable" style="width:100%;">
      <thead><tr><th>Trainer</th><th>Designation</th><th>Specialty</th><th>Experience</th><th>Clients Assigned</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($trainers as $t): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?= $t['image'] ? UPLOAD_URL . 'trainers/' . e($t['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($t['name']) . '&background=161c16&color=39ff6a' ?>" class="thumb-sm rounded-circle">
              <div class="fw-semibold"><?= e($t['name']) ?></div>
            </div>
          </td>
          <td><?= e($t['designation']) ?></td>
          <td><?= e($t['specialty']) ?></td>
          <td><?= (int) $t['experience_years'] ?> yrs</td>
          <td><span class="badge-status-active"><?= (int) $t['client_count'] ?> client<?= $t['client_count'] == 1 ? '' : 's' ?></span></td>
          <td><span class="badge-status-<?= $t['status'] === 'active' ? 'active' : 'inactive' ?> toggle-status" style="cursor:pointer;" data-id="<?= $t['id'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td>
            <button class="action-btn edit" onclick='openEditTrainer(<?= json_encode($t) ?>)'><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $t['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="trainerModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content admin-modal">
      <form id="trainerForm" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="trainerAction" value="add">
        <input type="hidden" name="id" id="trainerId">
        <div class="modal-header">
          <h5 class="modal-title" id="trainerModalTitle">Add Trainer</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label>Full Name *</label><input type="text" name="name" id="trainerName" class="form-control" required></div>
            <div class="col-md-6"><label>Designation</label><input type="text" name="designation" id="trainerDesignation" class="form-control" placeholder="e.g. Head Strength Coach"></div>
            <div class="col-md-6"><label>Specialty</label><input type="text" name="specialty" id="trainerSpecialty" class="form-control"></div>
            <div class="col-md-3"><label>Experience (years)</label><input type="number" name="experience_years" id="trainerExperience" class="form-control" value="0"></div>
            <div class="col-md-3"><label>Display Order</label><input type="number" name="display_order" id="trainerOrder" class="form-control" value="0"></div>
            <div class="col-12"><label>Bio</label><textarea name="bio" id="trainerBio" class="form-control" rows="2"></textarea></div>
            <div class="col-md-6"><label>Profile Image <span class="text-muted small">(optional)</span></label><input type="file" name="image" class="form-control" accept="image/*"></div>
            <div class="col-md-3"><label>Facebook</label><input type="text" name="facebook" id="trainerFacebook" class="form-control"></div>
            <div class="col-md-3"><label>Instagram</label><input type="text" name="instagram" id="trainerInstagram" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-hulk">Save Trainer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$(function () { initDataTable('#trainersTable'); });

function openAddTrainer() {
  $('#trainerForm')[0].reset();
  $('#trainerAction').val('add');
  $('#trainerId').val('');
  $('#trainerModalTitle').text('Add Trainer');
}

function openEditTrainer(t) {
  $('#trainerForm')[0].reset();
  $('#trainerAction').val('edit');
  $('#trainerId').val(t.id);
  $('#trainerName').val(t.name);
  $('#trainerDesignation').val(t.designation);
  $('#trainerSpecialty').val(t.specialty);
  $('#trainerExperience').val(t.experience_years);
  $('#trainerOrder').val(t.display_order);
  $('#trainerBio').val(t.bio);
  $('#trainerFacebook').val(t.facebook);
  $('#trainerInstagram').val(t.instagram);
  $('#trainerModalTitle').text('Edit Trainer');
  new bootstrap.Modal(document.getElementById('trainerModal')).show();
}

$('#trainerForm').on('submit', function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  $.ajax({ url: 'ajax/trainers-ajax.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json' })
    .done(function (res) {
      if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('trainerModal')).hide(); setTimeout(() => location.reload(), 700); }
      else toastError(res.message);
    }).fail(() => toastError('Something went wrong.'));
});

$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/trainers-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});

$(document).on('click', '.toggle-status', function () {
  const id = $(this).data('id');
  $.post('ajax/trainers-ajax.php', { action: 'toggle', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    toastSuccess(res.message); setTimeout(() => location.reload(), 600);
  }, 'json');
});
</script>
