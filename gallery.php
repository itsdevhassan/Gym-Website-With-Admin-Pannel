<?php
require_once __DIR__ . '/config/config.php';
$activePage = 'gallery';
$pageTitle = 'Gallery - ' . get_setting($pdo, 'site_name', 'Spark Gym');
$categories = ['Gym', 'Equipment', 'Workout', 'Cardio', 'Bodybuilding'];
include __DIR__ . '/includes/header.php';
?>

<section class="hero-slide" style="height:50vh;min-height:340px;background:linear-gradient(135deg,#121612,#0a0d0a);">
  <div class="container hero-content text-center mx-auto" data-aos="fade-up">
    <h1>Our <span class="highlight">Gallery</span></h1>
    <p class="mx-auto">A look inside Spark Gym — our facility, equipment, and the energy that drives our members.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">

    <!-- Search + Filters -->
    <div class="row justify-content-between align-items-center mb-4 g-3" data-aos="fade-up">
      <div class="col-md-6 text-center text-md-start">
        <button class="gallery-filter-btn active" data-filter="all">All</button>
        <?php foreach ($categories as $cat): ?>
          <button class="gallery-filter-btn" data-filter="<?= e($cat) ?>"><?= e($cat) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="col-md-4">
        <div class="input-group">
          <span class="input-group-text bg-darkgray border-0 text-hulk"><i class="fa-solid fa-search"></i></span>
          <input type="text" id="gallerySearch" class="form-control" placeholder="Search gallery...">
        </div>
      </div>
    </div>

    <!-- Grid -->
    <div class="row g-4" id="galleryGrid"></div>
    <div class="text-center py-5 d-none" id="galleryEmpty">
      <i class="fa-solid fa-images fa-2x text-muted mb-3"></i>
      <p class="text-muted">No images found.</p>
    </div>

    <!-- Pagination -->
    <nav class="mt-5">
      <ul class="pagination justify-content-center" id="galleryPagination"></ul>
    </nav>
  </div>
</section>

<!-- Lightbox Modal -->
<div class="modal fade" id="lightboxModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-black border-0">
      <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
      <img id="lightboxImage" src="" class="w-100 rounded" alt="Preview">
      <div class="p-3 text-center">
        <h5 id="lightboxTitle" class="text-hulk mb-0"></h5>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
let currentCategory = 'all';
let currentSearch = '';
let currentPage = 1;

function loadGallery() {
  $.getJSON('<?= BASE_URL ?>/ajax/gallery-load.php', {
    category: currentCategory, search: currentSearch, page: currentPage
  }, function (res) {
    const grid = $('#galleryGrid').empty();
    if (!res.images.length) {
      $('#galleryEmpty').removeClass('d-none');
    } else {
      $('#galleryEmpty').addClass('d-none');
      res.images.forEach(function (img) {
        grid.append(`
          <div class="col-md-3 col-6" data-aos="zoom-in">
            <div class="gallery-item" data-bs-toggle="modal" data-bs-target="#lightboxModal"
                 onclick="openLightbox('${img.image}', '${img.title.replace(/'/g, "\\'")}')" style="cursor:pointer;">
              <img src="${img.image}" alt="${img.title}">
              <div class="gallery-overlay"><span class="text-hulk fw-bold">${img.title}</span></div>
            </div>
          </div>
        `);
      });
    }

    // Pagination
    const pag = $('#galleryPagination').empty();
    for (let p = 1; p <= res.pages; p++) {
      pag.append(`<li class="page-item ${p === res.current_page ? 'active' : ''}">
        <a class="page-link" href="#" onclick="goToPage(${p});return false;" style="background:${p === res.current_page ? '#39ff6a' : '#181d18'};color:${p === res.current_page ? '#04170a' : '#f4f7f4'};border-color:rgba(57,255,106,.25);">${p}</a>
      </li>`);
    }
  });
}
function goToPage(p) { currentPage = p; loadGallery(); }
function openLightbox(src, title) {
  $('#lightboxImage').attr('src', src);
  $('#lightboxTitle').text(title);
}

$('.gallery-filter-btn').on('click', function () {
  $('.gallery-filter-btn').removeClass('active');
  $(this).addClass('active');
  currentCategory = $(this).data('filter');
  currentPage = 1;
  loadGallery();
});

let searchTimer;
$('#gallerySearch').on('keyup', function () {
  clearTimeout(searchTimer);
  const val = $(this).val();
  searchTimer = setTimeout(function () {
    currentSearch = val;
    currentPage = 1;
    loadGallery();
  }, 400);
});

$(document).ready(loadGallery);
</script>
