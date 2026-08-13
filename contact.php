<?php
require_once __DIR__ . '/config/config.php';
$activePage = 'contact';
$pageTitle = 'Contact Us - ' . get_setting($pdo, 'site_name', 'Spark Gym');
$phone = get_setting($pdo, 'contact_phone', '');
$email = get_setting($pdo, 'contact_email', '');
$address = get_setting($pdo, 'address', '');
$map = get_setting($pdo, 'google_map', '');
$plans = $pdo->query("SELECT * FROM membership_plans WHERE status='active' ORDER BY display_order ASC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<section class="hero-slide" style="height:50vh;min-height:340px;background:linear-gradient(135deg,#121612,#0a0d0a);">
  <div class="container hero-content text-center mx-auto" data-aos="fade-up">
    <h1>Get In <span class="highlight">Touch</span></h1>
    <p class="mx-auto">Leave your number and preferred plan — our team will call you back shortly.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4 mb-5">
      <div class="col-md-4" data-aos="fade-up">
        <div class="card-hulk why-card h-100">
          <div class="why-icon"><i class="fa-solid fa-location-dot"></i></div>
          <h5>Address</h5>
          <p class="text-muted small"><?= e($address) ?></p>
        </div>
      </div>
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
        <div class="card-hulk why-card h-100">
          <div class="why-icon"><i class="fa-solid fa-phone"></i></div>
          <h5>Phone</h5>
          <p class="text-muted small"><?= e($phone) ?></p>
        </div>
      </div>
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
        <div class="card-hulk why-card h-100">
          <div class="why-icon"><i class="fa-solid fa-envelope"></i></div>
          <h5>Email</h5>
          <p class="text-muted small"><?= e($email) ?></p>
        </div>
      </div>
    </div>

    <div class="row g-5 align-items-start">
      <div class="col-lg-6" data-aos="fade-right">
        <div class="card-hulk p-4 p-md-5">
          <h3 class="mb-2">Request a Callback</h3>
          <p class="text-muted small mb-4">Just your name, number, and the plan you're interested in — that's it.</p>
          <form id="contactForm">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label text-muted">Your Name</label>
                <input type="text" name="name" class="form-control" required maxlength="100">
              </div>
              <div class="col-12">
                <label class="form-label text-muted">Phone Number</label>
                <input type="text" name="phone" class="form-control" required maxlength="20" placeholder="03XX-XXXXXXX">
              </div>
              <div class="col-12">
                <label class="form-label text-muted">Preferred Plan</label>
                <select name="preferred_plan" class="form-select" required>
                  <option value="">-- Select a Plan --</option>
                  <?php foreach ($plans as $p): ?><option value="<?= e($p['name']) ?>"><?= e($p['name']) ?> (<?= money($p['price']) ?>)</option><?php endforeach; ?>
                  <option value="Not Sure">Not Sure Yet</option>
                </select>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-hulk px-5 w-100">Request Callback</button>
              </div>
            </div>
          </form>
        </div>
      </div>
      <div class="col-lg-6" data-aos="fade-left">
        <?php if ($map): ?>
        <div class="ratio ratio-1x1 rounded-4 overflow-hidden" style="border:1px solid var(--border-glow);">
          <iframe src="<?= e($map) ?>" style="border:0;" allowfullscreen loading="lazy"></iframe>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
$('#contactForm').on('submit', function (e) {
  e.preventDefault();
  const $btn = $(this).find('button[type=submit]');
  const originalText = $btn.text();
  $btn.prop('disabled', true).text('Sending...');

  $.post('<?= BASE_URL ?>/ajax/contact-submit.php', $(this).serialize(), function (res) {
    $btn.prop('disabled', false).text(originalText);
    if (res.success) {
      Swal.fire({ icon: 'success', title: 'Got it!', text: res.message, background: '#181d18', color: '#f4f7f4', confirmButtonColor: '#39ff6a' });
      document.getElementById('contactForm').reset();
    } else {
      Swal.fire({ icon: 'error', title: 'Oops!', text: res.message, background: '#181d18', color: '#f4f7f4', confirmButtonColor: '#39ff6a' });
    }
  }, 'json').fail(function () {
    $btn.prop('disabled', false).text(originalText);
    Swal.fire({ icon: 'error', title: 'Error', text: 'Something went wrong. Please try again.', background: '#181d18', color: '#f4f7f4' });
  });
});
</script>
