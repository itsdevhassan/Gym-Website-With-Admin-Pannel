  </div><!-- /.admin-content -->
</div><!-- /.admin-main -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.3/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.3/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.3/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.3/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Global loading bar - shows automatically during any AJAX call (form submits, uploads, DataTables actions)
let adminLoadingBarTimer;
$(document).ajaxStart(function () {
  clearTimeout(adminLoadingBarTimer);
  $('#pageLoadingBar').css({ width: '0%', opacity: 1 }).stop().animate({ width: '75%' }, 700);
});
$(document).ajaxStop(function () {
  $('#pageLoadingBar').stop().animate({ width: '100%' }, 200, function () {
    adminLoadingBarTimer = setTimeout(() => $('#pageLoadingBar').css('opacity', 0), 250);
  });
});

// Smooth image fade-in
$('img').each(function () {
  const $img = $(this);
  if (this.complete) { $img.addClass('img-loaded'); return; }
  $img.addClass('img-loading');
  $img.on('load', function () { $img.removeClass('img-loading').addClass('img-loaded'); });
});

// Universal smooth submit-button spinner - applies to every admin form automatically,
// so uploads/saves always feel responsive without needing per-page code.
$(document).on('submit', 'form', function () {
  const $btn = $(this).find('button[type="submit"]').first();
  if ($btn.length && !$btn.data('loading')) {
    $btn.data('loading', true);
    $btn.data('original-html', $btn.html());
    $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i>' + $btn.data('original-html'));
  }
});
$(document).ajaxStop(function () {
  $('button[type="submit"]').each(function () {
    const $btn = $(this);
    if ($btn.data('loading')) {
      $btn.prop('disabled', false).html($btn.data('original-html'));
      $btn.data('loading', false);
    }
  });
});

// Sidebar toggle (mobile)
$('#sidebarToggle').on('click', function () {
  $('body').toggleClass('sidebar-open');
});

// SweetAlert2 dark theme defaults
const swalDark = {
  background: '#161c16',
  color: '#eef2ee',
  confirmButtonColor: '#39ff6a',
  cancelButtonColor: '#333',
};

function toastSuccess(msg) {
  Swal.fire({ ...swalDark, icon: 'success', title: msg, toast: true, position: 'top-end', showConfirmButton: false, timer: 2200, timerProgressBar: true });
}
function toastError(msg) {
  Swal.fire({ ...swalDark, icon: 'error', title: msg, toast: true, position: 'top-end', showConfirmButton: false, timer: 2800, timerProgressBar: true });
}
function confirmDelete(callback, text = "This action cannot be undone.") {
  Swal.fire({
    ...swalDark, icon: 'warning', title: 'Are you sure?', text: text,
    showCancelButton: true, confirmButtonText: 'Yes, delete it', cancelButtonText: 'Cancel'
  }).then((result) => { if (result.isConfirmed) callback(); });
}

// Logout confirmation (applies to every link pointing to logout.php)
$(document).on('click', 'a[href$="logout.php"]', function (e) {
  e.preventDefault();
  const url = $(this).attr('href');
  Swal.fire({
    ...swalDark, icon: 'question', title: 'Log out?', text: 'You will need to sign in again to access the panel.',
    showCancelButton: true, confirmButtonText: 'Yes, log out', cancelButtonText: 'Stay'
  }).then((result) => { if (result.isConfirmed) window.location.href = url; });
});

// Default DataTable initializer (call from each page: initDataTable('#myTable'))
function initDataTable(selector, opts = {}) {
  return $(selector).DataTable($.extend(true, {
    dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
    buttons: ['excel', 'pdf', 'print', 'copy'],
    responsive: true,
    pageLength: 10,
  }, opts));
}
</script>
</body>
</html>
