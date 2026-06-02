<?php
date_default_timezone_set('Asia/Manila');
include '../config/db.php';
include '../includes/dashboard-header.php';
$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
$page_title = "Calendar";
include '../includes/dashboard-navigation.php';

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ./login.php");
  exit();
}
?>

<div class="calendar">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">Calendar</h2>
        <p class="text text--left">View Operational Days</p>
      </div>
      <div class="dashboard__wrap">
        <?php if ($user_role !== 'patient'): ?>
          <button id="openModalBtn" class="button">Manage Closures</button>
        <?php endif; ?>
      </div>
    </div>
    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
      <p class="form__alert form__alert--success show">Date marked as closed successfully.</p>
    <?php endif; ?>
    <?php if (isset($_GET['delete']) && $_GET['delete'] == 1): ?>
      <p class="form__alert form__alert--error show">There was an error marking the date as closed.</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
      <p class="form__alert form__alert--error show">There was an error. Please try again later!</p>
    <?php endif; ?>
    <div id='clinicCalendar' class="calendar-wrap"></div>
  </div>
</div>

<!-- Modal Structure -->
<div id="closureModal" class="modal announcements__modal">
  <div class="announcements__modal-delete">
    <h3 class="title title--small">Mark a Date as Closed</h3>
    <div class="announcements__modal-item">
      <label class="form__label--required">Date:</label>
      <input class="" type="date" id="closureDate">
    </div>
    <div class="announcements__modal-item">
      <label>Reason:</label>
      <input class="" type="text" id="closureReason" placeholder="Reason (optional)">
    </div>
    <div class="calendar__button">
      <button class="button" onclick="addClosure()">Mark as Closed</button>
      <button class="close button button--white">Cancel</button>
    </div>
  </div>
</div>

<script>
  const CSRF_TOKEN = <?= json_encode(\WellMom\Security\CSRF::generate()) ?>;
  // Store closed dates globally
  let closedDates = [];

  // Fetch closed dates from the server
  fetch('../config/clinic-closure.php')
    .then(res => res.json())
    .then(data => {
      closedDates = data.map(event => new Date(event.start).toISOString().split('T')[0]);
    });

  const dateInput = document.getElementById('closureDate');
  const today = new Date().toISOString().split('T')[0];
  dateInput.min = today;

  // Disable weekends and closed dates
  dateInput.addEventListener('input', function () {
    const selectedDate = new Date(this.value);
    const day = selectedDate.getDay();
    const selectedISO = this.value;

    if (day === 0 || day === 6) {
      this.setCustomValidity("Weekends are not selectable.");
      this.reportValidity();
      this.value = '';
      return;
    }

    if (closedDates.includes(selectedISO)) {
      this.setCustomValidity("This date is already marked as closed.");
      this.reportValidity();
      this.value = '';
      return;
    }

    this.setCustomValidity("");
  });

  // Submit closure
  function addClosure() {
    const date = document.getElementById('closureDate').value;
    const reason = document.getElementById('closureReason').value;

    fetch('../config/add-closure.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ closure_date: date, reason: reason, csrf_token: CSRF_TOKEN })
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        window.location.href = window.location.pathname + "?success=1";
      } else {
        window.location.href = window.location.pathname + "?error=1";
      }
    });
  }

  // FullCalendar Setup
  document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('clinicCalendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: ''
      },
      businessHours: {
        daysOfWeek: [1, 2, 3, 4, 5],
        startTime: '09:00',
        endTime: '17:00',
      },
      events: '../config/clinic-closure.php',
      eventColor: '#ff4d4d',
    });
    calendar.render();
  });

  const modal = document.getElementById("closureModal");
  const openBtn = document.getElementById("openModalBtn");
  const closeBtn = document.querySelector(".modal .close");

  if (openBtn && closeBtn) {
    openBtn.onclick = () => modal.classList.add('open');
    closeBtn.onclick = () => modal.classList.remove('open');
    window.onclick = (e) => { if (e.target === modal) modal.classList.remove('open') };
  }


  const params = new URLSearchParams(window.location.search);

  if (params.has('success')) {
  window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('delete')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('error')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }
</script>

<?php
include '../includes/dashboard-footer.php';
?>
