/* =====================================================================
   SPARK GYM — Main Frontend JS
   ===================================================================== */
$(function () {

  // Global loading bar - shows automatically during any AJAX call (gallery load, contact form, etc.)
  let loadingBarTimer;
  $(document).ajaxStart(function () {
    clearTimeout(loadingBarTimer);
    $('#pageLoadingBar').css({ width: '0%', opacity: 1 }).stop().animate({ width: '75%' }, 700);
  });
  $(document).ajaxStop(function () {
    $('#pageLoadingBar').stop().animate({ width: '100%' }, 200, function () {
      loadingBarTimer = setTimeout(() => $('#pageLoadingBar').css('opacity', 0), 250);
    });
  });

  // Smooth image fade-in once each image finishes loading
  $('img').each(function () {
    const $img = $(this);
    if (this.complete) { $img.addClass('img-loaded'); return; }
    $img.addClass('img-loading');
    $img.on('load', function () { $img.removeClass('img-loading').addClass('img-loaded'); });
  });

  // AOS Init
  if (typeof AOS !== 'undefined') {
    AOS.init({ duration: 900, once: true, offset: 80, easing: 'ease-out-cubic' });
  }

  // Navbar shrink on scroll
  $(window).on('scroll', function () {
    if ($(this).scrollTop() > 60) {
      $('.navbar-hulk').css({ 'padding-top': '10px', 'padding-bottom': '10px' });
      $('.back-to-top').addClass('show');
    } else {
      $('.navbar-hulk').css({ 'padding-top': '', 'padding-bottom': '' });
      $('.back-to-top').removeClass('show');
    }
  });

  $('.back-to-top').on('click', function (e) {
    e.preventDefault();
    $('html, body').animate({ scrollTop: 0 }, 500);
  });

  // Smooth scroll for in-page anchors
  $('a[href*="#"]').not('[href="#"]').each(function () {
    const href = $(this).attr('href');
    if (href.indexOf(window.location.pathname.split('/').pop()) > -1 || href.startsWith('#')) {
      $(this).on('click', function (e) {
        const hash = href.split('#')[1];
        const target = $('#' + hash);
        if (target.length) {
          e.preventDefault();
          $('html, body').animate({ scrollTop: target.offset().top - 80 }, 600);
        }
      });
    }
  });

  /* ---------------------- Animated Counters ---------------------- */
  function animateCounters() {
    $('.stat-number').each(function () {
      const $this = $(this);
      if ($this.data('counted')) return;
      const target = parseInt($this.data('count'), 10) || 0;
      const elTop = $this.offset().top;
      if ($(window).scrollTop() + $(window).height() > elTop) {
        $this.data('counted', true);
        $({ val: 0 }).animate({ val: target }, {
          duration: 1800,
          step: function () { $this.text(Math.floor(this.val).toLocaleString()); },
          complete: function () { $this.text(target.toLocaleString()); }
        });
      }
    });
  }
  $(window).on('scroll', animateCounters);
  animateCounters();

  /* ---------------------- BMI Calculator ---------------------- */
  $('#bmiForm').on('submit', function (e) {
    e.preventDefault();
    const heightCm = parseFloat($('#bmiHeight').val());
    const weightKg = parseFloat($('#bmiWeight').val());
    if (!heightCm || !weightKg || heightCm <= 0 || weightKg <= 0) {
      Swal.fire({ icon: 'warning', title: 'Missing values', text: 'Please enter valid height and weight.', background: '#181d18', color: '#f4f7f4' });
      return;
    }
    const heightM = heightCm / 100;
    const bmi = weightKg / (heightM * heightM);
    let category = '', color = '';
    if (bmi < 18.5) { category = 'Underweight'; color = '#4dd0e1'; }
    else if (bmi < 25) { category = 'Normal Weight'; color = '#39ff6a'; }
    else if (bmi < 30) { category = 'Overweight'; color = '#ffca28'; }
    else { category = 'Obese'; color = '#ff5252'; }

    $('#bmiResultBox').removeClass('d-none');
    $('#bmiValue').text(bmi.toFixed(1));
    $('#bmiCategory').text(category).css('color', color);
  });

  /* ---------------------- Gallery Filter (client-side, home preview) ---------------------- */
  $('.gallery-filter-btn').on('click', function () {
    const filter = $(this).data('filter');
    $('.gallery-filter-btn').removeClass('active');
    $(this).addClass('active');
    if (filter === 'all') {
      $('.gallery-item').fadeIn(300);
    } else {
      $('.gallery-item').each(function () {
        if ($(this).data('category') === filter) $(this).fadeIn(300);
        else $(this).hide();
      });
    }
  });

});
