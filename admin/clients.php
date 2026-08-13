<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Client Management';
$activeMenu = 'clients';
$clients = $pdo->query("SELECT c.*, mp.name AS plan_name, tr.name AS trainer_name FROM clients c LEFT JOIN membership_plans mp ON mp.id = c.plan_id LEFT JOIN trainers tr ON tr.id = c.assigned_trainer_id ORDER BY c.created_at DESC")->fetchAll();
$plans = $pdo->query("SELECT * FROM membership_plans WHERE status='active' ORDER BY display_order ASC")->fetchAll();
$trainersList = $pdo->query("SELECT id, name, specialty FROM trainers WHERE status='active' ORDER BY name ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div><h2>Client Management</h2><div class="breadcrumb-muted">Manage gym members and their memberships</div></div>
  <div class="d-flex gap-2 flex-wrap">
    <button class="btn btn-outline-hulk" id="importBtn"><i class="fa-solid fa-file-import me-1"></i> Import Excel</button>
    <input type="file" id="importFile" accept=".xlsx,.xls,.csv" class="d-none">
    <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#clientModal" onclick="openAddClient()"><i class="fa-solid fa-plus me-1"></i> Add Client</button>
  </div>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="clientsTable" style="width:100%;">
      <thead>
        <tr><th>Client</th><th>Code</th><th>Plan</th><th>Trainer</th><th>Phone</th><th>Fee</th><th>Paid</th><th>Payment</th><th>Status</th><th>Admission</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($clients as $c): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?= $c['image'] ? UPLOAD_URL . 'clients/' . e($c['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($c['name']) . '&background=161c16&color=39ff6a' ?>" class="thumb-sm rounded-circle">
              <div class="fw-semibold"><?= e($c['name']) ?></div>
            </div>
          </td>
          <td class="small text-muted"><?= e($c['client_code']) ?></td>
          <td><?= e($c['plan_name'] ?: '-') ?></td>
          <td><?= e($c['trainer_name'] ?: '-') ?></td>
          <td><?= e($c['phone']) ?></td>
          <td><?= money($c['fee_amount']) ?></td>
          <td><?= money($c['paid_amount']) ?></td>
          <td>
            <?php $ps = $c['payment_status']; $psClass = $ps === 'Paid' ? 'active' : ($ps === 'Partial' ? 'warning' : 'inactive'); ?>
            <span class="badge-status-<?= $psClass ?> pay-badge" style="cursor:pointer;" data-id="<?= $c['id'] ?>" data-code="<?= e($c['client_code']) ?>" title="Click to record a payment"><?= e($ps) ?></span>
          </td>
          <td><span class="badge-status-<?= $c['active_status'] === 'Active' ? 'active' : 'inactive' ?> toggle-status" style="cursor:pointer;" data-id="<?= $c['id'] ?>"><?= e($c['active_status']) ?></span></td>
          <td class="small text-muted"><?= format_date($c['admission_date']) ?></td>
          <td>
            <button class="action-btn view" onclick='viewClient(<?= json_encode($c) ?>)' title="View"><i class="fa-solid fa-eye"></i></button>
            <button class="action-btn edit" onclick='openEditClient(<?= json_encode($c) ?>)' title="Edit"><i class="fa-solid fa-pen"></i></button>
            <button class="action-btn view btn-history" data-id="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" title="Payment History"><i class="fa-solid fa-clock-rotate-left"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $c['id'] ?>" title="Delete"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="clientModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content admin-modal">
      <form id="clientForm" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="clientAction" value="add">
        <input type="hidden" name="id" id="clientId">
        <div class="modal-header"><h5 class="modal-title" id="clientModalTitle">Add Client</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4"><label>Full Name *</label><input type="text" name="name" id="cName" class="form-control" required></div>
            <div class="col-md-4"><label>Father Name</label><input type="text" name="father_name" id="cFatherName" class="form-control"></div>
            <div class="col-md-2"><label>Gender</label><select name="gender" id="cGender" class="form-select"><option>Male</option><option>Female</option><option>Other</option></select></div>
            <div class="col-md-2"><label>Age</label><input type="number" name="age" id="cAge" class="form-control"></div>

            <div class="col-md-4"><label>CNIC</label><input type="text" name="cnic" id="cCnic" class="form-control" placeholder="xxxxx-xxxxxxx-x"></div>
            <div class="col-md-4"><label>Phone *</label><input type="text" name="phone" id="cPhone" class="form-control" required></div>
            <div class="col-md-4"><label>Email</label><input type="email" name="email" id="cEmail" class="form-control"></div>

            <div class="col-12"><label>Address</label><textarea name="address" id="cAddress" class="form-control" rows="2"></textarea></div>

            <div class="col-md-4">
              <label>Membership Plan</label>
              <select name="plan_id" id="cPlanId" class="form-select">
                <option value="">-- None --</option>
                <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>"><?= e($p['name']) ?> (<?= money($p['price']) ?>)</option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label>Admission Date *</label><input type="date" name="admission_date" id="cAdmissionDate" class="form-control" required></div>
            <div class="col-md-4"><label>Renew Date</label><input type="date" name="renew_date" id="cRenewDate" class="form-control"></div>
            <div class="col-md-4"><label>Expiry Date</label><input type="date" name="expiry_date" id="cExpiryDate" class="form-control"></div>

            <div class="col-12">
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="cHireTrainerToggle">
                <label class="form-check-label" for="cHireTrainerToggle">Hire a Personal Trainer for this client</label>
              </div>
            </div>
            <div class="col-md-6 d-none" id="cTrainerWrap">
              <label>Select Trainer</label>
              <select name="assigned_trainer_id" id="cTrainerId" class="form-select">
                <option value="">-- Select Trainer --</option>
                <?php foreach ($trainersList as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?><?= $t['specialty'] ? ' — ' . e($t['specialty']) : '' ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 d-none" id="cTrainerFeeWrap">
              <label>Personal Training Fee (added to total) <span class="text-muted small">PKR</span></label>
              <input type="number" step="0.01" name="trainer_fee" id="cTrainerFee" class="form-control" value="0">
            </div>

            <div class="col-md-4"><label>Fee Amount <span class="text-muted small">PKR</span></label><input type="number" step="0.01" name="fee_amount" id="cFeeAmount" class="form-control" value="0"></div>
            <div class="col-md-4"><label>Paid Amount <span class="text-muted small">PKR</span></label><input type="number" step="0.01" name="paid_amount" id="cPaidAmount" class="form-control" value="0"></div>

            <div class="col-md-4"><label>Active Status</label><select name="active_status" id="cActiveStatus" class="form-select"><option>Active</option><option>Inactive</option></select></div>
            <div class="col-md-4"><label>Emergency Contact</label><input type="text" name="emergency_contact" id="cEmergencyContact" class="form-control"></div>
            <div class="col-md-4"><label>Profile Image <span class="text-muted small">(optional)</span></label><input type="file" name="image" class="form-control" accept="image/*"></div>

            <div class="col-md-6"><label>Medical Notes</label><textarea name="medical_notes" id="cMedicalNotes" class="form-control" rows="2"></textarea></div>
            <div class="col-md-6"><label>Remarks</label><textarea name="remarks" id="cRemarks" class="form-control" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save Client</button></div>
      </form>
    </div>
  </div>
</div>

<!-- View Modal -->
<div class="modal fade" id="viewClientModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content admin-modal">
      <div class="modal-header"><h5 class="modal-title">Client Details</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="viewClientBody"></div>
    </div>
  </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="payModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="payForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="pay">
        <input type="hidden" name="id" id="payClientId">
        <div class="modal-header"><h5 class="modal-title">Record Payment - <span id="payClientCode"></span></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Number of Months</label>
            <select name="months" class="form-select">
              <option value="1">1 Month</option>
              <option value="2">2 Months</option>
              <option value="3">3 Months</option>
              <option value="6">6 Months</option>
            </select>
          </div>
          <div class="mb-3">
            <label>Payment Method</label>
            <select name="payment_method" class="form-select">
              <option>Cash</option>
              <option>Bank Transfer</option>
              <option>Card</option>
              <option>Online</option>
            </select>
          </div>
          <div class="alert alert-info small mb-0" style="background:rgba(57,255,106,.08);border-color:var(--a-border);color:var(--a-text);">
            Amount is calculated automatically from the client's plan price, and their expiry date will be extended accordingly.
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Confirm Payment</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Payment History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content admin-modal">
      <div class="modal-header"><h5 class="modal-title">Payment History - <span id="historyClientName"></span></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-dark align-middle mb-0">
            <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Receipt</th><th>Processed By</th></tr></thead>
            <tbody id="historyBody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$(function () { initDataTable('#clientsTable', { order: [[9, 'desc']] }); });

// Hire Trainer toggle
$('#cHireTrainerToggle').on('change', function () {
  $('#cTrainerWrap, #cTrainerFeeWrap').toggleClass('d-none', !this.checked);
  if (!this.checked) { $('#cTrainerId').val(''); $('#cTrainerFee').val(0); }
});

function openAddClient() {
  $('#clientForm')[0].reset();
  $('#clientAction').val('add'); $('#clientId').val('');
  $('#cAdmissionDate').val(new Date().toISOString().slice(0,10));
  $('#cTrainerWrap, #cTrainerFeeWrap').addClass('d-none');
  $('#clientModalTitle').text('Add Client');
}

function openEditClient(c) {
  $('#clientForm')[0].reset();
  $('#clientAction').val('edit'); $('#clientId').val(c.id);
  $('#cName').val(c.name); $('#cFatherName').val(c.father_name); $('#cGender').val(c.gender); $('#cAge').val(c.age);
  $('#cCnic').val(c.cnic); $('#cPhone').val(c.phone); $('#cEmail').val(c.email); $('#cAddress').val(c.address);
  $('#cPlanId').val(c.plan_id); $('#cAdmissionDate').val(c.admission_date); $('#cRenewDate').val(c.renew_date); $('#cExpiryDate').val(c.expiry_date);
  $('#cFeeAmount').val(c.fee_amount); $('#cPaidAmount').val(c.paid_amount); $('#cActiveStatus').val(c.active_status);
  $('#cEmergencyContact').val(c.emergency_contact); $('#cMedicalNotes').val(c.medical_notes); $('#cRemarks').val(c.remarks);
  if (c.assigned_trainer_id) {
    $('#cHireTrainerToggle').prop('checked', true);
    $('#cTrainerWrap, #cTrainerFeeWrap').removeClass('d-none');
    $('#cTrainerId').val(c.assigned_trainer_id);
    $('#cTrainerFee').val(c.trainer_fee);
  } else {
    $('#cHireTrainerToggle').prop('checked', false);
    $('#cTrainerWrap, #cTrainerFeeWrap').addClass('d-none');
  }
  $('#clientModalTitle').text('Edit Client - ' + c.client_code);
  new bootstrap.Modal(document.getElementById('clientModal')).show();
}

function viewClient(c) {
  const html = `
    <div class="row g-3">
      <div class="col-md-3 text-center">
        <img src="${c.image ? '<?= UPLOAD_URL ?>clients/' + c.image : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(c.name) + '&background=161c16&color=39ff6a'}" class="rounded-circle mb-2" style="width:100px;height:100px;object-fit:cover;border:2px solid #39ff6a;">
        <h6>${c.name}</h6>
        <div class="text-muted small">${c.client_code}</div>
      </div>
      <div class="col-md-9">
        <div class="row g-2 small">
          <div class="col-6"><strong class="text-hulk">Father:</strong> ${c.father_name || '-'}</div>
          <div class="col-6"><strong class="text-hulk">Gender:</strong> ${c.gender}</div>
          <div class="col-6"><strong class="text-hulk">Age:</strong> ${c.age || '-'}</div>
          <div class="col-6"><strong class="text-hulk">CNIC:</strong> ${c.cnic || '-'}</div>
          <div class="col-6"><strong class="text-hulk">Phone:</strong> ${c.phone}</div>
          <div class="col-6"><strong class="text-hulk">Email:</strong> ${c.email || '-'}</div>
          <div class="col-12"><strong class="text-hulk">Address:</strong> ${c.address || '-'}</div>
          <div class="col-6"><strong class="text-hulk">Admission:</strong> ${c.admission_date}</div>
          <div class="col-6"><strong class="text-hulk">Expiry:</strong> ${c.expiry_date || '-'}</div>
          <div class="col-6"><strong class="text-hulk">Fee:</strong> Rs. ${c.fee_amount}</div>
          <div class="col-6"><strong class="text-hulk">Paid:</strong> Rs. ${c.paid_amount}</div>
          <div class="col-6"><strong class="text-hulk">Payment Status:</strong> ${c.payment_status}</div>
          <div class="col-6"><strong class="text-hulk">Attendance:</strong> ${c.attendance_count} days</div>
          <div class="col-6"><strong class="text-hulk">Emergency Contact:</strong> ${c.emergency_contact || '-'}</div>
          <div class="col-12"><strong class="text-hulk">Medical Notes:</strong> ${c.medical_notes || '-'}</div>
          <div class="col-12"><strong class="text-hulk">Remarks:</strong> ${c.remarks || '-'}</div>
        </div>
      </div>
    </div>`;
  $('#viewClientBody').html(html);
  new bootstrap.Modal(document.getElementById('viewClientModal')).show();
}

$('#clientForm').on('submit', function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  $.ajax({ url: 'ajax/clients-ajax.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json' })
    .done(function (res) {
      if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('clientModal')).hide(); setTimeout(() => location.reload(), 700); }
      else toastError(res.message);
    }).fail(() => toastError('Something went wrong.'));
});

$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/clients-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  }, 'This will permanently delete the client and all related records.');
});

$(document).on('click', '.toggle-status', function () {
  const id = $(this).data('id');
  $.post('ajax/clients-ajax.php', { action: 'toggle', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    toastSuccess(res.message); setTimeout(() => location.reload(), 600);
  }, 'json');
});

// Click a payment badge -> open "Record Payment" modal (choose months + method)
$(document).on('click', '.pay-badge', function () {
  $('#payClientId').val($(this).data('id'));
  $('#payClientCode').text($(this).data('code'));
  new bootstrap.Modal(document.getElementById('payModal')).show();
});

$('#payForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/clients-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('payModal')).hide(); setTimeout(() => location.reload(), 900); }
    else toastError(res.message);
  }, 'json');
});

// Payment History
$(document).on('click', '.btn-history', function () {
  const id = $(this).data('id');
  $('#historyClientName').text($(this).data('name'));
  $.post('ajax/clients-ajax.php', { action: 'history', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
    const body = $('#historyBody').empty();
    if (!res.data.length) {
      body.append('<tr><td colspan="5" class="text-center text-muted py-3">No payment history yet.</td></tr>');
    }
    res.data.forEach(p => {
      body.append(`<tr>
        <td>${p.payment_date}</td>
        <td>Rs. ${Number(p.amount).toLocaleString()}</td>
        <td>${p.payment_method}</td>
        <td>${p.receipt_no}</td>
        <td>${p.received_by_name || '-'}</td>
      </tr>`);
    });
    new bootstrap.Modal(document.getElementById('historyModal')).show();
  }, 'json');
});

/* ---------------- Import Excel (client-side parse with SheetJS, then bulk AJAX insert) ---------------- */
$('#importBtn').on('click', function () { $('#importFile').trigger('click'); });

$('#importFile').on('change', function (e) {
  const file = e.target.files[0];
  if (!file) return;

  if (typeof XLSX === 'undefined') {
    // Load SheetJS on demand
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
    script.onload = () => parseAndImport(file);
    document.head.appendChild(script);
  } else {
    parseAndImport(file);
  }
});

function parseAndImport(file) {
  const reader = new FileReader();
  reader.onload = function (evt) {
    const data = new Uint8Array(evt.target.result);
    const wb = XLSX.read(data, { type: 'array' });
    const sheet = wb.Sheets[wb.SheetNames[0]];
    const rows = XLSX.utils.sheet_to_json(sheet, { defval: '' });

    if (!rows.length) { toastError('No rows found in the file.'); return; }

    Swal.fire({
      ...swalDark, title: `Import ${rows.length} client(s)?`,
      text: 'Expected columns: name, phone, email, gender, age, address, fee_amount, paid_amount',
      icon: 'question', showCancelButton: true, confirmButtonText: 'Yes, import'
    }).then((result) => {
      if (!result.isConfirmed) return;
      $.ajax({
        url: 'ajax/clients-import-ajax.php', type: 'POST',
        data: { rows: JSON.stringify(rows), csrf_token: '<?= $_SESSION['csrf_token'] ?>' },
        dataType: 'json'
      }).done(function (res) {
        if (res.success) { toastSuccess(res.message); setTimeout(() => location.reload(), 900); }
        else toastError(res.message);
      }).fail(() => toastError('Import failed.'));
    });
  };
  reader.readAsArrayBuffer(file);
}
</script>
