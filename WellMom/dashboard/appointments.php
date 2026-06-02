<?php
include '../config/db.php';
$page_title = "Appointments";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';
date_default_timezone_set('Asia/Manila');
$user_role = $_SESSION['user_role'] ?? null;

// Redirect to login if user not logged in
if (!$user_role) {
  header("Location: ./login.php");
  exit();
}

$loggedInUserId = $_SESSION['user'] ?? null;

if ($user_role === 'patient') {
  $appointments = [];
  $sql = "SELECT 
              a.id,
              a.service_id,
              a.doctor_name,
              a.date,
              a.time,
              a.notes,
              a.role AS status,
              a.payment_status,
              a.previous_date,
              a.previous_time,
              CONCAT(p.first_name, ' ', p.middle_name, ' ', p.last_name) AS patient_name,
              s.name AS service_name
          FROM appointments a
          LEFT JOIN patients p ON a.patient_id = p.user_id
          LEFT JOIN services s ON a.service_id = s.id
          WHERE a.patient_id = ?
          ORDER BY a.date DESC, a.time DESC";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $loggedInUserId);

  if ($stmt->execute()) {
      $result = $stmt->get_result();
      $appointments = $result->fetch_all(MYSQLI_ASSOC);
  } else {
      die("Query failed: " . $stmt->error);
  }
} else {
  $appointments = [];

  $sql = "SELECT 
            a.id,
            a.service_id,
            a.doctor_name,
            a.date,
            a.time,
            a.notes,
            a.payment_status,
            a.role AS status,
            a.previous_date,
            a.previous_time,
            CONCAT(p.first_name, ' ', p.middle_name, ' ', p.last_name) AS patient_name,
            s.name AS service_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.user_id
        LEFT JOIN services s ON a.service_id = s.id
        ORDER BY a.date DESC, a.time DESC";

  $stmt = $conn->prepare($sql);

  if ($stmt->execute()) {
      $result = $stmt->get_result();
      $appointments = $result->fetch_all(MYSQLI_ASSOC);
  } else {
      die("Query failed: " . $stmt->error);
  }
}
?>

<div class="appointment">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">My Appointments</h2>
        <p class="text text--left">Manage your scheduled appointments</p>
      </div>
      <div class="dashboard__wrap">
        <div class="button js-modal-button">+ Book New Appointment</div>
      </div>
    </div>
    <?php if (isset($_GET['success']) && $_GET['success'] == 6): ?>
      <p class="form__alert form__alert--success show">Appointment is in progress!</p>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && $_GET['success'] == 3): ?>
      <p class="form__alert form__alert--success show">Changed to no show!</p>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && $_GET['success'] == 2): ?>
      <p class="form__alert form__alert--success show">Rescheduled Appointment successfully!</p>
    <?php endif; ?>
    <?php if (isset($_GET['cancel']) && $_GET['cancel'] == 1): ?>
      <p class="form__alert form__alert--success show">Cancelled successfully!</p>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
      <p class="form__alert form__alert--success show">Booked Appointment successfully!</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
      <p class="form__alert form__alert--success show">Booked Appointment Failed!</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] == 2): ?>
      <p class="form__alert form__alert--success show">Patient not found!</p>
    <?php endif; ?>

    <div class="appointment__filter">
      <div>
        <select class="appointment__select js-filter-select-service">
          <option value="">All Services</option>
          <option value="Backup Physician & Referral">Backup Physician &amp; Referral</option>
          <option value="Condom">Condom</option>
          <option value="Ear Piercing">Ear Piercing</option>
          <option value="Family Planning">Family Planning</option>
          <option value="Injectables">Injectables</option>
          <option value="IUD Insertion/Removal">IUD Insertion/Removal</option>
          <option value="Maternal and Child Health">Maternal and Child Health</option>
          <option value="Newborn Screening">Newborn Screening</option>
          <option value="Norplant">Norplant</option>
          <option value="Pap Smear">Pap Smear</option>
          <option value="Pill Dispensing">Pill Dispensing</option>
          <option value="Postnatal Check-up">Postnatal Check-up</option>
          <option value="Pregnancy Test">Pregnancy Test</option>
          <option value="Prenatal Check-up">Prenatal Check-up</option>
          <option value="Referral for BTL">Referral for BTL</option>
          <option value="Safe Normal Delivery">Safe Normal Delivery</option>
        </select>
      </div>
      <div>
        <select class="appointment__select js-filter-select">
          <option value="">All Statuses</option>
          <option value="upcoming">Upcoming</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
          <option value="rescheduled">Rescheduled</option>
          <option value="in_progress">In progress</option>
          <option value="no_show">No show</option>
        </select>
      </div>
    </div>
    <table class="appointment__table" border="1" cellspacing="0" cellpadding="8" style="width:100%; border-collapse: collapse;">
      <thead>
        <tr>
          <th>Service</th>
          <th>Doctor</th>
          <th>Date & Time</th>
          <th>Patient</th>
          <th>Status</th>
          <th style="width: 10%;">Actions</th>
        </tr>
      </thead>
      <tbody class="js-appointment-list">
        <?php
        // Define status priority
        $statusPriority = [
          'in_progress' => 1,
          'upcoming' => 2,
          'rescheduled' => 3,
          'completed' => 4,
          'cancelled' => 5,
          'no_show' => 6
        ];

        // Sort appointments
        usort($appointments, function($a, $b) use ($statusPriority) {
            $aDateTime = strtotime($a['date'] . ' ' . $a['time']);
            $bDateTime = strtotime($b['date'] . ' ' . $b['time']);

            $aStatus = $a['status'] ?? 'upcoming';
            $bStatus = $b['status'] ?? 'upcoming';

            // First: prioritize status
            $aPriority = $statusPriority[$aStatus] ?? 99;
            $bPriority = $statusPriority[$bStatus] ?? 99;

            // If status priority is different, sort by that
            if ($aPriority !== $bPriority) {
                return $aPriority - $bPriority;
            }

            // If status is the same, sort by nearest date/time
            return $aDateTime - $bDateTime;
        });
        ?>
        <?php foreach ($appointments as $appointment): ?>
            <?php
              $status = $appointment['status'] ?? '';
              $status_class = 'status-' . $status;
            ?>
            <tr class="appointment__column-status <?= htmlspecialchars($status_class) ?>">
              <?php
              $service_id = $appointment['service_id'] ?? 0;

              // Fetch the service details based on ID
              $service_name = 'Unknown';
              $service_price = 'N/A';
              
              if ($service_id) {
                  $stmt = $conn->prepare("SELECT name, price FROM services WHERE id = ?");
                  $stmt->bind_param("i", $service_id);
                  $stmt->execute();
                  $result = $stmt->get_result();
                  if ($result && $row = $result->fetch_assoc()) {
                      $service_name = $row['name'];
                      $service_price = $row['price'];
                  }
              }
            ?>
            <td><?= htmlspecialchars($appointment['service_name'] ?? 'Unknown') ?></td>
            <td><?= htmlspecialchars($appointment['doctor_name']) ?></td>
            <td><?= htmlspecialchars($appointment['date']) ?> <?= htmlspecialchars($appointment['time']) ?></td>
            <td><?= htmlspecialchars($appointment['patient_name'] ?? 'Unknown') ?></td>
            <td><?= ucfirst(str_replace('_', ' ', $appointment['status'])) ?></td>
            <td class="appointment__actions">
              <p class="action__button js-drp" style="cursor: pointer;"><svg xmlns="http://www.w3.org/2000/svg" width="25" height="25" fill="currentColor" class="bi bi-three-dots-vertical" viewBox="0 0 16 16">
                  <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                </svg>
              </p>
              <div class="action__buttons js-drp-wrp">
                <button
                  class="button js-view-details-button"
                    data-id="<?= htmlspecialchars($service_id) ?>"
                    data-service="<?= htmlspecialchars($appointment['service_name'] ?? 'Unknown') ?>"
                    data-doctor="<?= htmlspecialchars($appointment['doctor_name'] ?? 'Unknown') ?>"
                    data-date="<?= htmlspecialchars($appointment['date']) ?>"
                    data-time="<?= htmlspecialchars($appointment['time']) ?>"
                    data-patient="<?= htmlspecialchars($appointment['patient_name'] ?? 'Unknown') ?>"
                    data-status="<?= ucfirst(str_replace('_', ' ', $appointment['status'])) ?>"
                    data-price="<?= htmlspecialchars($service_price) ?>"
                    data-notes="<?= htmlspecialchars($appointment['notes']) ?>"
                    data-previous-date="<?= htmlspecialchars($appointment['previous_date']) ?>"
                    data-previous-time="<?= htmlspecialchars($appointment['previous_time']) ?>"
                >
                  View Details
                </button>
                <?php
                $appointmentDate = $appointment['date'];
                $appointmentTime = $appointment['time'];
                $currentDate = date('Y-m-d');
                $currentTime = date('H:i:s');

                $isToday = ($appointmentDate === $currentDate);
                $isTimePassed = ($appointmentTime > $currentTime);
                $status = strtolower($appointment['status']);
                ?>

                <!-- Reschedule: only for non-cancelled/completed/no_show/in_progress -->
                <?php if (!in_array($status, ['cancelled', 'completed', 'no_show', 'in_progress'])): ?>
                  <button 
                    class="button js-modal-button-resched" 
                    data-id="<?= $appointment['id'] ?>" 
                    data-date="<?= $appointment['date'] ?>" 
                    data-time="<?= substr($appointment['time'], 0, 5) ?>">
                    Reschedule
                  </button>
                <?php endif; ?>

                <!-- Cancel: visible to ALL users (including patients), hidden if status is cancelled, completed, or no_show -->
                <?php if (!in_array($status, ['cancelled', 'completed', 'no_show', 'in_progress'])): ?>
                  <form action="../config/cancel-appointment.php" method="POST" style="display:inline;">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <input type="hidden" name="cancel_appointment" value="1">
                    <button type="submit" class="button">Cancel</button>
                  </form>
                <?php endif; ?>

                <!-- Doctor/Admin/Secretary only -->
                <?php if ($user_role !== 'patient'): ?>

                  <!-- No Show: only if today, time passed, and not cancelled -->
                  <?php if ($isToday && $isTimePassed && $status !== 'cancelled' && $status !== 'no_show'): ?>
                    <form action="../config/noshow-appointment.php" method="POST">
                      <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($appointment['id']) ?>">
                      <input type="hidden" name="noshow_appointment" value="1">
                      <button class="button" data-id="<?= $appointment['id'] ?>">No Show</button>
                    </form>
                  <?php endif; ?>

                  <!-- In Progress: if not cancelled/completed/in_progress/no_show and time NOT passed -->
                  <?php if ( !in_array($status, ['cancelled', 'completed', 'in_progress', 'no_show'])): ?>
                    <form action="../config/inprogress-appointment.php" method="POST">
                      <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($appointment['id']) ?>">
                      <input type="hidden" name="inprogress_appointment" value="1">
                      <button class="button" data-id="<?= $appointment['id'] ?>">In progress</button>
                    </form>
                  <?php endif; ?>

                  <!-- Complete: only if status is in_progress -->
                  <?php if ($status === 'in_progress'): ?>
                    <form action="../config/complete-appointment.php" method="POST">
                      <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($appointment['id']) ?>">
                      <input type="hidden" name="complete_appointment" value="1">
                      <button class="button" data-id="<?= $appointment['id'] ?>">Complete</button>
                    </form>
                  <?php endif; ?>

                <?php endif; ?>

                <!-- Pay Now: only if completed and unpaid -->
                <?php if ($status === 'completed' && $appointment['payment_status'] === 'unpaid'): ?>
                  <form action="../config/create_payment.php" method="POST" target="_blank">
                    <input type="hidden" name="amount" required value="<?= htmlspecialchars($service_price) ?>">
                    <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($appointment['id']) ?>">
                    <button class="button" data-id="<?= $appointment['id'] ?>">Pay Now</button>
                  </form>
                <?php endif; ?>
              </div>

            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
    if ($user_role !== 'patient'):
  ?>
    <div class="container appointment__special">
      <button class="button js-special-btn">+ Make Special Appointment</button>
    </div>
  <?php
    endif;
  ?>
</div>

<?php
include '../includes/booking-modal.php';
include '../includes/reschedule-modal.php';
include '../includes/special-modal.php';
?>

<!-- View Details -->
<div class="modal js-view-details">
  <div class="container modal__container">
    <div class="form__content">
      <div class="form__close js-close-details">X</div>
      <h2 class="title">Appointment Details</h2>
      <div class="appointment__details-text">
        <p class="js-detail-service">Service: <span></span></p>
        <p class="js-detail-doctor">Doctor: <span></span></p>
        <p class="js-detail-date">Date: <span></span></p>
        <p class="js-detail-time">Time: <span></span></p>
        <p class="js-detail-patient">Patient: <span></span></p>
        <p class="js-detail-cost">Cost: <span></span></p>
        <p class="js-detail-status">Status: <span></span></p>
        <p class="js-detail-notes">Notes: <span></span></p>
        <p class="js-detail-previous-date" style="display: none;">Previous date: <span></span></p>
        <p class="js-detail-previous-time" style="display: none;">Previous time: <span></span></p>
      </div>
    </div>
  </div>
</div>


<script>
  document.addEventListener('DOMContentLoaded', function() {
    const serviceSelect = document.querySelector('.js-filter-select-service');
    const statusSelect = document.querySelector('.js-filter-select');
    const tableBody = document.querySelector('.js-appointment-list');
    const rows = Array.from(tableBody.querySelectorAll('tr'));

    function filterAppointments() {
      const searchTerm = serviceSelect.value.toLowerCase();
      const selectedStatus = statusSelect.value.toLowerCase();

      rows.forEach(row => {
        // Get text from each relevant cell
        const service = row.cells[0].textContent.toLowerCase();
        const doctor = row.cells[1].textContent.toLowerCase();
        const dateTime = row.cells[2].textContent.toLowerCase();
        const patient = row.cells[3].textContent.toLowerCase();
        const status = row.cells[4].textContent.toLowerCase();

        // Check if search term matches any of the text columns
        const matchesSearch = service.includes(searchTerm) || doctor.includes(searchTerm) || dateTime.includes(searchTerm) || patient.includes(searchTerm);

        // Check if status matches or if "All Statuses" is selected (empty value)
        const matchesStatus = (selectedStatus === '') || (status === selectedStatus);

        // Show row only if both match
        if (matchesSearch && matchesStatus) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    }

    // Attach events
    serviceSelect.addEventListener('change', filterAppointments);
    statusSelect.addEventListener('change', filterAppointments);
  });

  document.addEventListener('DOMContentLoaded', () => {
    const detailModal = document.querySelector('.js-view-details');

    document.querySelectorAll('.js-view-details-button').forEach(button => {
      button.addEventListener('click', () => {
        // Example dummy data, replace with your actual data source
        const service = button.dataset.service || 'N/A';
        const doctor = button.dataset.doctor || 'N/A';
        const date = button.dataset.date || 'N/A';
        const time = button.dataset.time || 'N/A';
        const patient = button.dataset.patient || 'N/A';
        const price = button.dataset.price || 'N/A';
        const status = button.dataset.status || 'N/A';
        const notes = button.dataset.notes || 'N/A';
        const previousDate = button.dataset.previousDate || 'N/A';
        const previousTime = button.dataset.previousTime || 'N/A';

        const prevDateEl = detailModal.querySelector('.js-detail-previous-date');
        const prevTimeEl = detailModal.querySelector('.js-detail-previous-time');

        if (status.toLowerCase() === 'rescheduled') {
          prevDateEl.style.display = 'block';
          prevTimeEl.style.display = 'block';
          prevDateEl.querySelector('span').textContent = previousDate;
          prevTimeEl.querySelector('span').textContent = previousTime;
        } else {
          prevDateEl.style.display = 'none';
          prevTimeEl.style.display = 'none';
        }

        // Debug: Check if elements exist before setting
        
        // Set text content safely
        detailModal.querySelector('.js-detail-service span').textContent = service;
        detailModal.querySelector('.js-detail-doctor span').textContent = doctor;
        detailModal.querySelector('.js-detail-date span').textContent = date;
        detailModal.querySelector('.js-detail-time span').textContent = time;
        detailModal.querySelector('.js-detail-patient span').textContent = patient;
        detailModal.querySelector('.js-detail-status span').textContent = status;
        detailModal.querySelector('.js-detail-cost span').textContent = price;
        detailModal.querySelector('.js-detail-notes span').textContent = notes;

        console.log(button.dataset.id)
        detailModal.classList.add('open');
      });
    });

    document.querySelector('.js-close-details').addEventListener('click', () => {
      detailModal.classList.remove('open');
    });
  });

  const params = new URLSearchParams(window.location.search);

  if (params.has('success')) {
  window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('error')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('cancel')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  const form = document.getElementById('paymentForm');

  form.addEventListener('submit', async (e) => {
    e.preventDefault(); // prevent form default submission

    const formData = new FormData(form);

    const response = await fetch(form.action, {
      method: 'POST',
      body: formData
    });

    const result = await response.json();

    if (result.checkout_url) {
      window.open(result.checkout_url, '_blank');  // open in new tab
    } else {
      alert('Error creating payment link: ' + JSON.stringify(result.error));
    }
  });
  

  const dropdowns = document.querySelectorAll('.js-drp');

  dropdowns.forEach((drp) => {
    const wrapper = drp.nextElementSibling; // assumes .js-drp-wrp is the next sibling

    drp.addEventListener('click', (e) => {
      e.stopPropagation();

      // Close all other dropdowns
      document.querySelectorAll('.js-drp-wrp').forEach((otherWrapper) => {
        if (otherWrapper !== wrapper) {
          otherWrapper.classList.remove('show');
        }
      });

      // Toggle this one
      wrapper.classList.toggle('show');
    });
  });

  // Close any dropdown if click happens outside
  document.addEventListener('click', () => {
    document.querySelectorAll('.js-drp-wrp').forEach((wrapper) => {
      wrapper.classList.remove('show');
    });
  });

</script>

<?php
  include '../includes/dashboard-footer.php';
?>