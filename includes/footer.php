<?php
$siteName = get_setting($pdo, 'site_name', 'Spark Gym');
$address = get_setting($pdo, 'address', '');
$phone = get_setting($pdo, 'contact_phone', '');
$email = get_setting($pdo, 'contact_email', '');
$map = get_setting($pdo, 'google_map', '');
?>
<!-- Footer -->
<footer class="footer-hulk">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <a href="<?= BASE_URL ?>/index.php" class="logo-text d-block mb-3"><i class="fa-solid fa-dumbbell"></i> <?= strtoupper(e($siteName)) ?></a>
        <p class="text-muted">Premium fitness training, expert coaches, and modern equipment — built to help you become the strongest version of yourself.</p>
        <div class="social-icons mt-3">
          <a href="<?= e(get_setting($pdo,'facebook','#')) ?>"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="<?= e(get_setting($pdo,'instagram','#')) ?>"><i class="fa-brands fa-instagram"></i></a>
          <a href="<?= e(get_setting($pdo,'twitter','#')) ?>"><i class="fa-brands fa-twitter"></i></a>
          <a href="<?= e(get_setting($pdo,'youtube','#')) ?>"><i class="fa-brands fa-youtube"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-6">
        <h5>Quick Links</h5>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
          <li><a href="<?= BASE_URL ?>/about.php">About</a></li>
          <li><a href="<?= BASE_URL ?>/gallery.php">Gallery</a></li>
          <li><a href="<?= BASE_URL ?>/contact.php">Contact</a></li>
          <li><a href="<?= BASE_URL ?>/login.php">Sign In</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-6">
        <h5>Contact Info</h5>
        <ul class="list-unstyled footer-links">
          <li><i class="fa-solid fa-location-dot text-hulk me-2"></i><?= e($address) ?></li>
          <li><i class="fa-solid fa-phone text-hulk me-2"></i><?= e($phone) ?></li>
          <li><i class="fa-solid fa-envelope text-hulk me-2"></i><?= e($email) ?></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h5>Find Us</h5>
        <?php if ($map): ?>
        <div class="ratio ratio-4x3 rounded overflow-hidden" style="border:1px solid var(--border-glow);">
          <iframe src="<?= e($map) ?>" style="border:0;" allowfullscreen loading="lazy"></iframe>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom text-center small">
      &copy; <?= date('Y') ?> <?= e($siteName) ?>. All Rights Reserved.
    </div>
  </div>
</footer>

<a href="#" class="back-to-top"><i class="fa-solid fa-arrow-up"></i></a>

<!-- JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
