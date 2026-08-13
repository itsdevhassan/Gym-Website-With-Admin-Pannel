<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Attendance Management';
$activeMenu = 'attendance';

$today = date('Y-m-d');
$clients = $pdo->query("SELECT id, client_code, name, image, active_status FROM clients WHERE active_status='Active' ORDER BY name ASC")->fetchAll();

// Today's already-marked attendance for quick display
$stmt = $pdo->prepare("SELECT client_id, status FROM attendance WHERE attendance_date = ?");
$stmt->execute([$today]);
$todayAttendance = [];
foreach ($stmt->fetchAll() as $row) { $todayAttendance[$row['client_id']] = $row['status']; }

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div><h2>Attendance Management</h2><div class="breadcrumb-muted">Mark daily attendance and review reports</div></div>
  <div class="breadcrumb-muted">Today: <?= format_date($today) ?></div>
</div>

<ul class="nav nav-tabs mb-4" style="border-color:var(--a-border);">
  <li class="nav-item"><button class="nav-link active" style="background:transparent;color:var(--a-hulk);border-color:var(--a-border);" data-bs-toggle="tab" data-bs-target="#markTab">Mark Attendance</button></li>
  <li class="nav-item"><button class="nav-link" style="background:transparent;color:var(--a-muted);border-color:var(--a-border);" data-bs-toggle="tab" data-bs-target="#reportTab">Attendance Reports</button></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="markTab">
    <div class="admin-card">
      <div class="row g-3">
        <?php foreach ($clients as $c): $status = $todayAttendance[$c['id']] ?? null; ?>
        <div class="col-lg-3 col-md-4 col-6">
          <div class="admin-card p-3 text-center" style="background:#0f130f;">
            <img src="<?= $c['image'] ? UPLOAD_URL . 'clients/' . e($c['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($c['name']) . '&background=161c16&color=39ff6a' ?>" class="rounded-circle mb-2" style="width:56px;height:56px;object-fit:cover;">
            <div class="small fw-semibold text-truncate"><?= e($c['name']) ?></div>
            <div class="text-muted mb-2" style="font-size:.7rem;"><?= e($c['client_code']) ?></div>
            <div class="btn-group btn-group-sm w-100" role="group">
              <button class="btn attendance-btn <?= $status === 'Present' ? 'btn-hulk' : 'btn-outline-hulk' ?>" data-id="<?= $c['id'] ?>" data-status="Present">P</button>
              <button class="btn attendance-btn <?= $status === 'Late' ? 'btn-warning' : 'btn-outline-hulk' ?>" data-id="<?= $c['id'] ?>" data-status="Late">L</button>
              <button class="btn attendance-btn <?= $status === 'Absent' ? 'btn-danger' : 'btn-outline-hulk' ?>" data-id="<?= $c['id'] ?>" data-status="Absent">A</button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$clients): ?><p class="text-muted text-center py-4">No active clients found.</p><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="reportTab">
    <div class="admin-card">
      <div class="row g-3 mb-3">
        <div class="col-md-3"><label>From</label><input type="date" id="reportFrom" class="form-control" value="<?= date('Y-m-01') ?>"></div>
        <div class="col-md-3"><label>To</label><input type="date" id="reportTo" class="form-control" value="<?= $today ?>"></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-hulk w-100" id="loadReportBtn">Load Report</button></div>
      </div>
      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle" id="reportTable" style="width:100%;">
          <thead><tr><th>Date</th><th>Client</th><th>Code</th><th>Status</th></tr></thead>
          <tbody id="reportBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$(document).on('click', '.attendance-btn', function () {
  const id = $(this).data('id');
  const status = $(this).data('status');
  $.post('ajax/attendance-ajax.php', {
    action: 'mark', client_id: id, attendance_date: '<?= $today ?>', status: status, csrf_token: '<?= $_SESSION['csrf_token'] ?>'
  }, function (res) {
    if (res.success) {
      toastSuccess('Marked as ' + status);
      const group = $(`button[data-id=${id}]`).parent();
      group.find('button').removeClass('btn-hulk btn-warning btn-danger').addClass('btn-outline-hulk');
      const btn = group.find(`button[data-status="${status}"]`);
      btn.removeClass('btn-outline-hulk');
      btn.addClass(status === 'Present' ? 'btn-hulk' : (status === 'Late' ? 'btn-warning' : 'btn-danger'));
    } else toastError(res.message);
  }, 'json');
});

let reportTable;
$('#loadReportBtn').on('click', function () {
  const from = $('#reportFrom').val(), to = $('#reportTo').val();
  $.getJSON('ajax/attendance-ajax.php', { action: 'report', from: from, to: to }, function (res) {
    const body = $('#reportBody').empty();
    res.data.forEach(row => {
      const badgeClass = row.status === 'Present' ? 'active' : (row.status === 'Late' ? 'warning' : 'inactive');
      body.append(`<tr><td>${row.attendance_date}</td><td>${row.name}</td><td>${row.client_code}</td><td><span class="badge-status-${badgeClass}">${row.status}</span></td></tr>`);
    });
    if (reportTable) reportTable.destroy();
    reportTable = initDataTable('#reportTable');
  });
});
$(document).ready(function(){ $('#loadReportBtn').trigger('click'); });
</script>
