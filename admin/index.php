<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

/* ---------------- Stat queries ---------------- */
$totalClients = (int) $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$totalTrainers = (int) $pdo->query("SELECT COUNT(*) FROM trainers")->fetchColumn();
$totalMemberships = (int) $pdo->query("SELECT COUNT(*) FROM membership_plans WHERE status='active'")->fetchColumn();
$totalIncome = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'")->fetchColumn();
$todayAdmissions = (int) $pdo->query("SELECT COUNT(*) FROM clients WHERE admission_date = CURDATE()")->fetchColumn();
$pendingPayments = (int) $pdo->query("SELECT COUNT(*) FROM clients WHERE payment_status IN ('Unpaid','Partial')")->fetchColumn();
$paidMembers = (int) $pdo->query("SELECT COUNT(*) FROM clients WHERE payment_status='Paid'")->fetchColumn();
$inactiveMembers = (int) $pdo->query("SELECT COUNT(*) FROM clients WHERE active_status='Inactive'")->fetchColumn();

/* Revenue trend - last 6 months */
$revenueTrend = $pdo->query("
  SELECT DATE_FORMAT(payment_date, '%b %Y') AS ym, SUM(amount) AS total
  FROM payments WHERE status='Paid' AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(payment_date, '%Y-%m') ORDER BY DATE_FORMAT(payment_date, '%Y-%m') ASC
")->fetchAll();

/* Membership plan distribution */
$planDist = $pdo->query("
  SELECT mp.name, COUNT(c.id) AS cnt FROM membership_plans mp
  LEFT JOIN clients c ON c.plan_id = mp.id
  GROUP BY mp.id ORDER BY cnt DESC
")->fetchAll();

/* Recent activity */
$activities = $pdo->query("
  SELECT al.*, u.name AS user_name FROM activity_log al
  LEFT JOIN users u ON u.id = al.user_id
  ORDER BY al.created_at DESC LIMIT 8
")->fetchAll();

/* Recent clients */
$recentClients = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 5")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h2>Welcome back, <?= e($currentUserName) ?> 👋</h2>
    <div class="breadcrumb-muted">Here's what's happening at Spark Gym today.</div>
  </div>
  <div class="breadcrumb-muted"><?= date('l, F j, Y') ?></div>
</div>

<!-- Stat Cards Row 1 -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(57,255,106,.12);color:#39ff6a;"><i class="fa-solid fa-users"></i></div>
      <div><h3><?= number_format($totalClients) ?></h3><small>Total Clients</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(77,208,225,.12);color:#4dd0e1;"><i class="fa-solid fa-user-tie"></i></div>
      <div><h3><?= number_format($totalTrainers) ?></h3><small>Total Trainers</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(168,255,62,.12);color:#a8ff3e;"><i class="fa-solid fa-id-card"></i></div>
      <div><h3><?= number_format($totalMemberships) ?></h3><small>Membership Plans</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(255,202,40,.12);color:#ffca28;"><i class="fa-solid fa-money-bill-wave"></i></div>
      <div><h3><?= money($totalIncome) ?></h3><small>Total Income</small></div>
    </div>
  </div>
</div>

<!-- Stat Cards Row 2 -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(57,255,106,.12);color:#39ff6a;"><i class="fa-solid fa-user-plus"></i></div>
      <div><h3><?= number_format($todayAdmissions) ?></h3><small>Today's Admissions</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(255,82,82,.12);color:#ff5252;"><i class="fa-solid fa-clock"></i></div>
      <div><h3><?= number_format($pendingPayments) ?></h3><small>Pending Payments</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(57,255,106,.12);color:#39ff6a;"><i class="fa-solid fa-circle-check"></i></div>
      <div><h3><?= number_format($paidMembers) ?></h3><small>Paid Members</small></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="admin-card stat-card">
      <div class="icon-box" style="background:rgba(146,160,146,.12);color:#92a092;"><i class="fa-solid fa-user-slash"></i></div>
      <div><h3><?= number_format($inactiveMembers) ?></h3><small>Inactive Members</small></div>
    </div>
  </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="admin-card h-100">
      <h5 class="mb-3">Revenue Trend (Last 6 Months)</h5>
      <canvas id="revenueChart" height="110"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="admin-card h-100">
      <h5 class="mb-3">Membership Distribution</h5>
      <canvas id="planChart" height="200"></canvas>
    </div>
  </div>
</div>

<!-- Recent Activity + Recent Clients -->
<div class="row g-4">
  <div class="col-lg-5">
    <div class="admin-card h-100">
      <h5 class="mb-3">Recent Activity</h5>
      <?php if (!$activities): ?>
        <p class="text-muted small">No recent activity.</p>
      <?php endif; ?>
      <ul class="list-unstyled">
        <?php foreach ($activities as $a): ?>
          <li class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid rgba(255,255,255,.05);">
            <div class="icon-box" style="width:36px;height:36px;font-size:.9rem;background:rgba(57,255,106,.1);color:#39ff6a;flex-shrink:0;"><i class="fa-solid fa-bolt"></i></div>
            <div>
              <div class="small"><?= e($a['action']) ?></div>
              <div class="text-muted" style="font-size:.75rem;"><?= e($a['user_name'] ?? 'System') ?> &middot; <?= format_date($a['created_at'], 'd M, h:i A') ?></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="admin-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Recent Clients</h5>
        <a href="clients.php" class="text-hulk small">View All <i class="fa-solid fa-arrow-right"></i></a>
      </div>
      <div class="table-responsive">
        <table class="table table-borderless align-middle mb-0">
          <thead><tr class="text-muted small text-uppercase"><th>Client</th><th>Plan</th><th>Status</th><th>Admission</th></tr></thead>
          <tbody>
          <?php foreach ($recentClients as $c): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= $c['image'] ? UPLOAD_URL . 'clients/' . e($c['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($c['name']) . '&background=161c16&color=39ff6a' ?>" class="thumb-sm rounded-circle">
                  <div>
                    <div class="small fw-semibold"><?= e($c['name']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= e($c['client_code']) ?></div>
                  </div>
                </div>
              </td>
              <td class="small text-muted">#<?= (int) ($c['plan_id'] ?? 0) ?></td>
              <td><span class="badge-status-<?= $c['active_status'] === 'Active' ? 'active' : 'inactive' ?>"><?= e($c['active_status']) ?></span></td>
              <td class="small text-muted"><?= format_date($c['admission_date']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
const revenueLabels = <?= json_encode(array_column($revenueTrend, 'ym')) ?>;
const revenueData = <?= json_encode(array_map('floatval', array_column($revenueTrend, 'total'))) ?>;

new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: revenueLabels.length ? revenueLabels : ['No data'],
    datasets: [{
      label: 'Revenue ($)',
      data: revenueData.length ? revenueData : [0],
      borderColor: '#39ff6a',
      backgroundColor: 'rgba(57,255,106,.12)',
      fill: true, tension: 0.4, pointBackgroundColor: '#39ff6a',
    }]
  },
  options: {
    plugins: { legend: { labels: { color: '#eef2ee' } } },
    scales: {
      x: { ticks: { color: '#92a092' }, grid: { color: 'rgba(255,255,255,.05)' } },
      y: { ticks: { color: '#92a092' }, grid: { color: 'rgba(255,255,255,.05)' } }
    }
  }
});

const planLabels = <?= json_encode(array_column($planDist, 'name')) ?>;
const planData = <?= json_encode(array_map('intval', array_column($planDist, 'cnt'))) ?>;

new Chart(document.getElementById('planChart'), {
  type: 'doughnut',
  data: {
    labels: planLabels.length ? planLabels : ['No data'],
    datasets: [{
      data: planData.length ? planData : [1],
      backgroundColor: ['#39ff6a', '#4dd0e1', '#ffca28', '#a8ff3e', '#ff5252'],
      borderColor: '#161c16', borderWidth: 3,
    }]
  },
  options: { plugins: { legend: { position: 'bottom', labels: { color: '#eef2ee', padding: 14 } } } }
});
</script>
