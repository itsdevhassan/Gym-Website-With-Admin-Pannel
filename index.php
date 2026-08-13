<?php
require_once __DIR__ . '/config/config.php';
$activePage = 'home';
$pageTitle = get_setting($pdo, 'meta_title', 'Spark Gym - Premium Fitness Club');

/* ---------------- Fetch dynamic data ---------------- */
$banners = $pdo->query("SELECT * FROM banners WHERE status='active' ORDER BY display_order ASC")->fetchAll();
$stats = get_display_statistics($pdo);
$about = $pdo->query("SELECT * FROM about_content LIMIT 1")->fetch();
$galleryPreview = $pdo->query("SELECT * FROM gallery WHERE status='active' ORDER BY created_at DESC LIMIT 8")->fetchAll();
$trainers = $pdo->query("SELECT * FROM trainers WHERE status='active' ORDER BY display_order ASC LIMIT 4")->fetchAll();
$plans = $pdo->query("SELECT * FROM membership_plans WHERE status='active' ORDER BY display_order ASC")->fetchAll();
$whyUs = $pdo->query("SELECT * FROM why_choose_us WHERE status='active' ORDER BY display_order ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ============================= HERO BANNER ============================= -->
<section id="home">
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
  <div class="carousel-indicators">
    <?php foreach ($banners as $i => $b): ?>
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>"></button>
    <?php endforeach; ?>
  </div>
  <div class="carousel-inner">
    <?php if (empty($banners)): ?>
      <div class="carousel-item active">
        <div class="hero-slide" style="background:linear-gradient(135deg,#121612,#0a0d0a);">
          <div class="container hero-content">
            <h1>Welcome to <span class="highlight">Spark Gym</span></h1>
            <p>Add banners from the Admin Panel to customize this section.</p>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <?php foreach ($banners as $i => $b): ?>
      <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
        <div class="hero-slide" style="<?= $b['image'] ? "background-image:url('" . UPLOAD_URL . 'banners/' . e($b['image']) . "');" : '' ?>">
          <?php if (!empty($b['video_url'])): ?>
            <video class="hero-video" autoplay muted loop playsinline>
              <source src="<?= e($b['video_url']) ?>" type="video/mp4">
            </video>
          <?php endif; ?>
          <div class="container hero-content" data-aos="fade-up">
            <span class="hero-badge"><i class="fa-solid fa-bolt"></i> Premium Fitness Club</span>
            <h1><?= e($b['heading']) ?></h1>
            <p><?= e($b['description']) ?></p>
            <?php if ($b['button_text']): ?>
              <a href="<?= e($b['button_link'] ?: '#') ?>" class="btn btn-hulk btn-lg mt-3"><?= e($b['button_text']) ?></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (count($banners) > 1): ?>
  <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
  <?php endif; ?>
</div>
</section>

<!-- ============================= STATS ============================= -->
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

<!-- ============================= ABOUT ============================= -->
<section class="section-pad" id="about">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6" data-aos="fade-right">
        <img src="<?= $about && $about['image'] ? UPLOAD_URL . 'settings/' . e($about['image']) : 'https://images.unsplash.com/photo-1571902943202-507ec2618e8f?w=800' ?>" class="img-fluid rounded-4" style="border:1px solid var(--border-glow);" alt="About Spark Gym">
      </div>
      <div class="col-lg-6" data-aos="fade-left">
        <span class="section-title">About Us</span>
        <h2 class="section-heading"><?= e($about['title'] ?? 'About Spark Gym') ?></h2>
        <p class="text-muted"><?= nl2br(e($about['content'] ?? '')) ?></p>
        <a href="about.php" class="btn btn-outline-hulk mt-3">Learn More</a>
      </div>
    </div>
  </div>
</section>

<!-- ============================= GALLERY PREVIEW ============================= -->
<section class="section-pad bg-darkgray" id="gallery-preview">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Our Gallery</span>
    <h2 class="section-heading">Take a Look Inside</h2>
  </div>
  <div class="container">
    <div class="row g-4">
      <?php foreach ($galleryPreview as $gi => $g): ?>
        <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="<?= ($gi % 4) * 80 ?>">
          <div class="gallery-item">
            <img src="<?= UPLOAD_URL . 'gallery/' . e($g['image']) ?>" alt="<?= e($g['title']) ?>">
            <div class="gallery-overlay"><span class="text-hulk fw-bold"><?= e($g['title'] ?: $g['category']) ?></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-3">
      <a href="gallery.php" class="btn btn-hulk">View Full Gallery</a>
    </div>
  </div>
</section>

<!-- ============================= TRAINERS ============================= -->
<section class="section-pad" id="trainers">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Our Team</span>
    <h2 class="section-heading">Meet Our Expert Trainers</h2>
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
            <p class="text-muted small"><?= e($t['specialty']) ?> &middot; <?= (int) $t['experience_years'] ?> yrs exp</p>
            <div class="trainer-social mt-2">
              <?php if ($t['facebook']): ?><a href="<?= e($t['facebook']) ?>"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
              <?php if ($t['instagram']): ?><a href="<?= e($t['instagram']) ?>"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
              <?php if ($t['twitter']): ?><a href="<?= e($t['twitter']) ?>"><i class="fa-brands fa-twitter"></i></a><?php endif; ?>
              <?php if ($t['linkedin']): ?><a href="<?= e($t['linkedin']) ?>"><i class="fa-brands fa-linkedin-in"></i></a><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================= MEMBERSHIP PLANS ============================= -->
<section class="section-pad bg-darkgray" id="plans">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Membership</span>
    <h2 class="section-heading">Choose Your Plan</h2>
  </div>
  <div class="container">
    <div class="row g-4 justify-content-center">
      <?php foreach ($plans as $pi => $p):
        $features = array_filter(explode("\n", $p['features'])); ?>
        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($pi % 4) * 100 ?>">
          <div class="card-hulk plan-card h-100 <?= $p['is_featured'] ? 'featured' : '' ?>">
            <?php if ($p['is_featured']): ?><span class="plan-badge">Most Popular</span><?php endif; ?>
            <h5 class="text-uppercase"><?= e($p['name']) ?></h5>
            <div class="plan-price"><?= money($p['price']) ?><small>/<?= (int) $p['duration_months'] ?>mo</small></div>
            <ul class="plan-features">
              <?php foreach ($features as $f): ?>
                <li><i class="fa-solid fa-circle-check"></i><?= e(trim($f)) ?></li>
              <?php endforeach; ?>
            </ul>
            <a href="contact.php" class="btn btn-hulk w-100">Join Now</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================= WHY CHOOSE US ============================= -->
<section class="section-pad" id="why-us">
  <div class="container text-center mb-5" data-aos="fade-up">
    <span class="section-title">Why Spark Gym</span>
    <h2 class="section-heading">What Makes Us Different</h2>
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

<!-- ============================= BMI CALCULATOR ============================= -->
<section class="section-pad" id="bmi">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7" data-aos="zoom-in">
        <div class="card-hulk bmi-box text-center">
          <span class="section-title">Health Tool</span>
          <h2 class="section-heading mb-4">BMI Calculator</h2>
          <form id="bmiForm" class="row g-3 justify-content-center">
            <div class="col-md-5">
              <label class="form-label text-muted">Height (cm)</label>
              <input type="number" step="0.1" id="bmiHeight" class="form-control" placeholder="e.g. 175" required>
            </div>
            <div class="col-md-5">
              <label class="form-label text-muted">Weight (kg)</label>
              <input type="number" step="0.1" id="bmiWeight" class="form-control" placeholder="e.g. 70" required>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-hulk px-5 mt-2">Calculate BMI</button>
            </div>
          </form>
          <div id="bmiResultBox" class="mt-4 d-none">
            <div class="bmi-result"><span id="bmiValue">0</span></div>
            <div id="bmiCategory" class="fw-bold"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================= CONTACT CTA ============================= -->
<section class="cta-section section-pad text-center" id="cta">
  <div class="container" data-aos="zoom-in">
    <h2 class="section-heading">Ready to Start Your Transformation?</h2>
    <p class="section-sub mx-auto">Join Spark Gym today and take the first step towards a stronger, healthier you.</p>
    <a href="contact.php" class="btn btn-hulk btn-lg mt-3">Get In Touch</a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
