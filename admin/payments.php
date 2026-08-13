<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Payments';
$activeMenu = 'payments';
$payments = $pdo->query("SELECT p.*, c.name AS client_name, c.client_code FROM payments p JOIN clients c ON c.id = p.client_id ORDER BY p.created_at DESC")->fetchAll();
$clients = $pdo->query("SELECT id, client_code, name, fee_amount, paid_amount FROM clients ORDER BY name ASC")->fetchAll();

$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'")->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status='Pending'")->fetchColumn();
$overdueCount = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status='Overdue'")->fetchColumn();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div><h2>Payments</h2><div class="breadcrumb-muted">Track and manage all client payments</div></div>
  <button class="btn btn-hulk" data-bs-toggle="modal" data-bs-target="#paymentModal" onclick="openAddPayment()"><i class="fa-solid fa-plus me-1"></i> Record Payment</button>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-4"><div class="admin-card stat-card"><div class="icon-box" style="background:rgba(57,255,106,.12);color:#39ff6a;"><i class="fa-solid fa-sack-dollar"></i></div><div><h3><?= money($totalRevenue) ?></h3><small>Total Revenue</small></div></div></div>
  <div class="col-md-4"><div class="admin-card stat-card"><div class="icon-box" style="background:rgba(255,202,40,.12);color:#ffca28;"><i class="fa-solid fa-hourglass-half"></i></div><div><h3><?= $pendingCount ?></h3><small>Pending Payments</small></div></div></div>
  <div class="col-md-4"><div class="admin-card stat-card"><div class="icon-box" style="background:rgba(255,82,82,.12);color:#ff5252;"><i class="fa-solid fa-triangle-exclamation"></i></div><div><h3><?= $overdueCount ?></h3><small>Overdue Payments</small></div></div></div>
</div>

<div class="admin-card">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle" id="paymentsTable" style="width:100%;">
      <thead><tr><th>Receipt</th><th>Client</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
        <tr>
          <td class="fw-semibold"><?= e($p['receipt_no']) ?></td>
          <td><?= e($p['client_name']) ?> <span class="text-muted small">(<?= e($p['client_code']) ?>)</span></td>
          <td><?= money($p['amount']) ?></td>
          <td><?= e($p['payment_method']) ?></td>
          <td class="small text-muted"><?= format_date($p['payment_date']) ?></td>
          <td><span class="badge-status-<?= $p['status'] === 'Paid' ? 'active' : ($p['status'] === 'Pending' ? 'warning' : 'inactive') ?>"><?= e($p['status']) ?></span></td>
          <td>
            <button class="action-btn view" onclick="printReceipt(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)"><i class="fa-solid fa-print"></i></button>
            <button class="action-btn delete btn-delete" data-id="<?= $p['id'] ?>"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="paymentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content admin-modal">
      <form id="paymentForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <div class="modal-header"><h5 class="modal-title">Record Payment</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label>Client *</label>
            <select name="client_id" class="form-select" required>
              <option value="">-- Select Client --</option>
              <?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?> (<?= e($c['client_code']) ?>) - Owes <?= money($c['fee_amount'] - $c['paid_amount']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3">
            <div class="col-6"><label>Amount ($) *</label><input type="number" step="0.01" name="amount" class="form-control" required min="0.01"></div>
            <div class="col-6"><label>Payment Date *</label><input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
            <div class="col-6"><label>Method</label><select name="payment_method" class="form-select"><option>Cash</option><option>Card</option><option>Bank Transfer</option><option>Online</option></select></div>
            <div class="col-6"><label>Status</label><select name="status" class="form-select"><option>Paid</option><option>Pending</option><option>Overdue</option></select></div>
            <div class="col-12"><label>Notes</label><input type="text" name="notes" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-hulk" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-hulk">Save Payment</button></div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$(function () { initDataTable('#paymentsTable'); });
function openAddPayment() { $('#paymentForm')[0].reset(); }
$('#paymentForm').on('submit', function (e) {
  e.preventDefault();
  $.post('ajax/payments-ajax.php', $(this).serialize(), function (res) {
    if (res.success) { toastSuccess(res.message); bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide(); setTimeout(() => location.reload(), 900); }
    else toastError(res.message);
  }, 'json');
});
$(document).on('click', '.btn-delete', function () {
  const id = $(this).data('id');
  confirmDelete(() => {
    $.post('ajax/payments-ajax.php', { action: 'delete', id: id, csrf_token: '<?= $_SESSION['csrf_token'] ?>' }, function (res) {
      toastSuccess(res.message); setTimeout(() => location.reload(), 700);
    }, 'json');
  });
});
function printReceipt(p) {
  const w = window.open('', '_blank', 'width=420,height=600');
  w.document.write(`
    <html><head><title>Receipt ${p.receipt_no}</title>
    <style>body{font-family:Arial;padding:30px;color:#111;} h2{color:#0f9d58;} table{width:100%;border-collapse:collapse;margin-top:20px;} td{padding:8px 0;border-bottom:1px solid #eee;}</style>
    </head><body>
    <h2>Spark Gym</h2><p>Payment Receipt</p>
    <table>
      <tr><td><strong>Receipt No</strong></td><td>${p.receipt_no}</td></tr>
      <tr><td><strong>Client</strong></td><td>${p.client_name} (${p.client_code})</td></tr>
      <tr><td><strong>Amount</strong></td><td>Rs. ${p.amount}</td></tr>
      <tr><td><strong>Method</strong></td><td>${p.payment_method}</td></tr>
      <tr><td><strong>Date</strong></td><td>${p.payment_date}</td></tr>
      <tr><td><strong>Status</strong></td><td>${p.status}</td></tr>
    </table>
    <script>window.print();<\/script>
    </body></html>`);
}
</script>
