<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Leads / Callback Requests';
$activeMenu = 'messages';
$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h2>Leads / Callback Requests</h2><div class="breadcrumb-muted">People who left their number via the Contact page</div></div>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="msgTable" style="width:100%;">
      <thead><tr><th>Name</th><th>Phone</th><th>Preferred Plan</th><th>Date</th><th>Contacted</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr>
          <td class="fw-semibold"><?= e($m['name']) ?></td>
          <td><a href="tel:<?= e($m['phone']) ?>" class="text-hulk"><?= e($m['phone']) ?></a></td>
          <td><span class="badge-status-warning"><?= e($m['preferred_plan'] ?: '-') ?></span></td>
          <td class="small text-muted"><?= format_date($m['created_at'], 'd M, h:i A') ?></td>
          <td><?= $m['is_contacted'] ? '<span class="badge-status-active">Yes</span>' : '<span class="badge-status-inactive">No</span>' ?></td>
          <td>
            <button class="action-btn view" onclick='openLead(<?= json_encode($m) ?>)'><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $m['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="leadModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="leadForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_notes">
        <input type="hidden" name="id" id="leadId">
        <div class="modal-header"><h5 class="modal-title">Lead Details - <span id="leadName"></span></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="small text-muted mb-3">Phone: <span id="leadPhone" class="text-hulk"></span> &middot; Plan: <span id="leadPlan" class="text-hulk"></span></p>
          <div class="mb-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_contacted" id="leadContacted">
              <label class="form-check-label" for="leadContacted">Marked as Contacted</label>
            </div>
          </div>
          <label>Follow-up Notes</label>
          <textarea name="notes" id="leadNotes" class="form-control" rows="4" placeholder="e.g. Called on 10 Aug, will visit on Monday..."></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save</button></div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () { initDataTable('#msgTable'); });

function openLead(m) {
  $('#leadId').val(m.id);
  $('#leadName').text(m.name);
  $('#leadPhone').text(m.phone);
  $('#leadPlan').text(m.preferred_plan || '-');
  $('#leadContacted').prop('checked', m.is_contacted == 1);
  $('#leadNotes').val(m.notes || '');
  new bootstrap.Modal(document.getElementById('leadModal')).show();
}

$('#leadForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/messages-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 700); }
    else toastError(res.message);
  }, 'json');
});

$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/messages-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});
</script>
