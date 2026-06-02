<?php
include '../config/db.php';
$page_title = "Patients";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';
$user_role = $_SESSION['user_role'] ?? '';
// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ./login.php"); // Or wherever your login page is
  exit();
}

// Redirect to dashboard if the user role is patient
if ($user_role === 'patient') {
  header("Location: ../dashboard/"); // Adjust path as needed
  exit();
}
?>

<div class="patients">
  <div class="container">
    <h2 class="title title--left title--mid">Patients</h2>
    <p class="text text--left">List of your Patients</p>
    <div class="appointment__filter">
      <div class="appointment__filter-wrap">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/>
          <path d="m21 21-4.3-4.3"/>
        </svg>
        <input class="form__input js-filter-search" type="text" placeholder="Search patients">
      </div>
    </div>
    <div class="patients__content" style="overflow-y: auto;">
      <table class="patients__table" style="min-width: 850px;">
        <thead>
          <tr>
            <th>Patient Name</th>
            <th>Status</th>
            <th>Last Visit</th>
            <th>Next Appointment</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $sql = "SELECT * FROM patients";
            $stmtPatients = $conn->prepare($sql);
            $stmtPatients->execute();
            $result = $stmtPatients->get_result();

            if ($result->num_rows > 0):
              while ($row = $result->fetch_assoc()):
                $patient_id = $row['user_id'];

                // Get last visit (max date <= today)
                $sql_last_visit = "SELECT MAX(date) AS last_visit FROM appointments WHERE patient_id = ? AND date <= CURDATE()";
                $stmt_last = $conn->prepare($sql_last_visit);
                $stmt_last->bind_param("i", $patient_id);
                $stmt_last->execute();
                $result_last = $stmt_last->get_result();
                $last_visit = $result_last->fetch_assoc()['last_visit'] ?? 'N/A';

                // Get next appointment (min date > today)
                $sql_next_appointment = "SELECT MIN(date) AS next_appointment FROM appointments WHERE patient_id = ? AND date > CURDATE()";
                $stmt_next = $conn->prepare($sql_next_appointment);
                $stmt_next->bind_param("i", $patient_id);
                $stmt_next->execute();
                $result_next = $stmt_next->get_result();
                $next_appointment = $result_next->fetch_assoc()['next_appointment'] ?? 'N/A';
          ?>
            <tr>
            <td>
              <?= htmlspecialchars($row['first_name']) ?>
              <?= !empty($row['middle_name']) ? htmlspecialchars(strtoupper($row['middle_name'][0]) . '.') : '' ?>
              <?= htmlspecialchars($row['last_name']) ?>
            </td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><?= $last_visit !== null ? htmlspecialchars($last_visit) : 'N/A' ?></td>
            <td><?= $next_appointment !== null ? htmlspecialchars($next_appointment) : 'N/A' ?></td>
            <td><button class="button js-open-modal" data-patient-id="<?= $row['user_id'] ?>">View Details</button></td>
            </tr>
          <?php
              endwhile;
            endif;
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- My Next Appointment Appointment -->
<div class="modal">
  <div class="container modal__container">
    <div class="form__content">
      <div class="modal__header">
        <h2 class="title">Patient Details</h2>
        <button class="form__close js-close-modal">X</button>
      </div>
      <div class="appointment__details-text">
        <p>Name: <!-- full_name --></p>
        <p>Age: <!-- Age (Compute with current and date_of_birth) --></p>
        <p>Email: <!-- email --></p>
        <p>Phone number: <!-- phone --></p>
        <p>Last Visit: <!-- Last Completed Appointment Date --></p>
      </div>
      <a class="button button--100" href="./messages.php">Message</a>
    </div>
  </div>
</div>

<script>
function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

document.querySelectorAll('.js-open-modal').forEach(btn => {
  btn.addEventListener('click', () => {
    console.log('clicked')
    const patientId = btn.dataset.patientId;

    fetch(`../config/patient-details.php?user_id=${patientId}`)
      .then(response => response.json())
      .then(data => {
        document.querySelector('.modal .appointment__details-text').innerHTML = `
          <p>Name: ${escapeHtml(data.first_name)} ${escapeHtml(data.middle_name)} ${escapeHtml(data.last_name)}</p>
          <p>Age: ${escapeHtml(data.age)}</p>
          <p>Email: ${escapeHtml(data.email)}</p>
          <p>Phone number: ${escapeHtml(data.phone)}</p>
          <p>Last Visit: ${escapeHtml(data.last_visit)}</p>
        `;
        document.querySelector('.modal').classList.add('open');
      });
  });
});

// Close modal
document.querySelector('.js-close-modal').addEventListener('click', () => {
  document.querySelector('.modal').classList.remove('open');
});

document.querySelector('.js-filter-search').addEventListener('input', function () {
  const query = this.value.toLowerCase();
  document.querySelectorAll('.patients__table tbody tr').forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(query) ? '' : 'none';
  });
});

</script>
