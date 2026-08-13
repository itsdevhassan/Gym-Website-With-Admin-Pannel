<?php
require_once __DIR__ . '/config/config.php';
$activePage = 'about';
$pageTitle = 'About Us - ' . get_setting($pdo, 'site_name', 'Spark Gym');

$about = $pdo->query("SELECT * FROM about_content LIMIT 1")->fetch();
$stats = get_display_statistics($pdo);
$whyUs = $pdo->query("SELECT * FROM why_choose_us WHERE status='active' ORDER BY display_order ASC")->fetchAll();
$trainers = $pdo->query("SELECT * FROM trainers WHERE status='active' ORDER BY display_order ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="hero-slide" style="height:50vh;min-height:340px;background:linear-gradient(135deg,#121612,#0a0d0a);">
  <div class="container hero-content text-center mx-auto" data-aos="fade-up">
    <h1>About <span class="highlight">Spark Gym</span></h1>
    <p class="mx-auto">Discover our story, mission, and the passion that drives us to help you succeed.</p>
  </div>
</section>

<!-- Story -->
<section class="section-pad">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6" data-aos="fade-right">
        <img src="<?= $about && $about['image'] ? UPLOAD_URL . 'settings/' . e($about['image']) : 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800' ?>" class="img-fluid rounded-4" style="border:1px solid var(--border-glow);" alt="Our Story">
      </div>
      <div class="col-lg-6" data-aos="fade-left">
        <span class="section-title">Our Story</span>
        <h2 class="section-heading">How It All Started</h2>
        <p class="text-muted"><?= nl2br(e($about['story'] ?? '')) ?></p>
      </div>
    </div>
  </div>
</section>

<!-- Mission & Vision -->
<section class="section-pad bg-darkgray">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-6" data-aos="fade-up">
        <div class="card-hulk p-4 h-100">
          <div class="why-icon mb-3"><i class="fa-solid fa-bullseye"></i></div>
          <h4>Our Mission</h4>
          <p class="text-muted"><?= nl2br(e($about['mission'] ?? '')) ?></p>
        </div>
      </div>
      <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
        <div class="card-hulk p-4 h-100">
          <div class="why-icon mb-3"><i class="fa-solid fa-eye"></i></div>
          <h4>Our Vision</h4>
          <p class="text-muted"><?= nl2br(e($about['vision'] ?? '')) ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Gym Features / Achievements -->
<section class="section-pad">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Gym Features</span>
    <h2 class="section-heading">Why Members Trust Us</h2>
  </div>
  <div class="container">
    <div class="row g-4">
      <?php foreach ($whyUs as $wi => $w): ?>
        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($wi % 4) * 100 ?>">
          <div class="card-hulk why-card h-100">
            <div class="why-icon"><i class="fa-solid <?= e($w['icon']) ?>"></i></div>
            <h5><?= e($w['title']) ?></h5>
            <p class="text-muted small"><?= e($w['description']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Achievements / Stats -->
<section class="stats-section py-5">
  <div class="container">
    <div class="row">
      <?php foreach ($stats as $s): ?>
        <div class="col-6 col-lg-3" data-aos="fade-up">
          <div class="stat-box">
            <i class="fa-solid <?= e($s['icon'] ?: 'fa-star') ?>"></i>
            <div class="stat-number" data-count="<?= (int) $s['value'] ?>">0</div>
            <div class="stat-label"><?= e($s['label']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Trainers -->
<section class="section-pad bg-darkgray">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Our Team</span>
    <h2 class="section-heading">Meet the Coaches</h2>
  </div>
  <div class="container">
    <div class="row g-4">
      <?php foreach ($trainers as $ti => $t): ?>
        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($ti % 4) * 100 ?>">
          <div class="card-hulk trainer-card h-100">
            <div class="trainer-img-wrap">
              <img src="<?= $t['image'] ? UPLOAD_URL . 'trainers/' . e($t['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($t['name']) . '&background=1b201b&color=39ff6a' ?>" alt="<?= e($t['name']) ?>">
            </div>
            <h5><?= e($t['name']) ?></h5>
            <p class="text-hulk small mb-1"><?= e($t['designation']) ?></p>
            <p class="text-muted small"><?= (int) $t['experience_years'] ?> years experience</p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
