<?php
include '../config/db.php';
include '../includes/dashboard-header.php';
$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
$page_title = "Dashboard";
include '../includes/dashboard-navigation.php';

if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}

if ($user_role == 'patient') {
  $stmt = $conn->prepare("SELECT * FROM patients WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $username = $result->fetch_assoc();
}

if ($user_role == 'doctors') {
  // Fetch doctor data
  $stmt = $conn->prepare("SELECT * FROM doctors WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $username = $result->fetch_assoc();
}
?>

<div class="dashboard">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">
          <span>Welcome</span>
          <?php if (isset($username['first_name']) && !empty($username['first_name'])): ?>
            <span id="patient-name"><?= htmlspecialchars($username['first_name']) ?></span>
          <?php elseif (isset($user_role) && $user_role === 'admin'): ?>
            <span id="patient-name">Admin</span>
          <?php endif; ?>
        </h2>
        <p class="text text--left">Here's an overview of your health information</p>
      </div>
      <div class="dashboard__wrap">
        <div class="button js-modal-button">+ Book New Appointment</div>
      </div>
    </div>
    <ul class="dashboard__list dashboard__list--one">
      <li class="dashboard__item">
        <div class="dashboard__item-header">
          <h2 class="title title--small title--left title--mb">Announcements<br><p class="text regular">List of announcements</p></h2>
          <a class="dashboard__item-link" href="./announcements.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
        </div>
        <?php
          // Fetch the latest published and valid announcement
          $sql = "SELECT * FROM announcements 
          WHERE is_published = 1 
          AND (expiry_date IS NULL OR expiry_date >= NOW()) 
          ORDER BY published_at DESC 
          LIMIT 1";
          $announcementStmt = $conn->prepare($sql);
          $announcementStmt->execute();
          $result = $announcementStmt->get_result();
          $latest_announcement = $result->fetch_assoc();
        ?>
        <div class="dasboard__item-info dashboard__announcements-info">
          <?php if ($latest_announcement): ?>
            <p class="announcements__title dashboard__announcements">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-megaphone h-4 w-4 mr-2 text-muted-foreground"><path d="m3 11 18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
              <strong><?= htmlspecialchars($latest_announcement['title']) ?></strong>
            </p>
            <p class="announcements__content dashboard__announcements-content"><?= htmlspecialchars($latest_announcement['content']) ?></p>
          <?php else: ?>
            <p class="text text--muted">No announcements yet.</p>
          <?php endif; ?>
        </div>
      </li>
    </ul>
    <ul class="dashboard__list dashboard__list--one">
      <li class="dashboard__item">
        <div class="dashboard__item-header">
          <h2 class="title title--small title--left title--mb">Appointments Today<br><p class="text regular">Your upcoming appointments</p></h2>
          <a class="dashboard__item-link" href="./appointments.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
        </div>
        <div class="dasboard__item-info">
          <?php
            date_default_timezone_set('Asia/Manila');
            $userId = $_SESSION['user'];
            $userRole = $_SESSION['user_role'] ?? 'guest';

            // Get today's date
            $today = date('Y-m-d');

            if ($userRole === 'patient') {
              // Patient: all today's appointments for this patient
              $sql = "
                SELECT a.*, s.name AS service_name 
                FROM appointments a
                LEFT JOIN services s ON a.service_id = s.id
                WHERE a.patient_id = ?
                AND a.date = ?
                ORDER BY a.time ASC
              ";
              $stmt = $conn->prepare($sql);
              $stmt->bind_param("is", $userId, $today);
            } else {
              // Admin, doctor, etc.: all today's appointments
              $sql = "
                SELECT a.*, s.name AS service_name 
                FROM appointments a
                LEFT JOIN services s ON a.service_id = s.id
                WHERE a.date = ?
                ORDER BY a.time ASC
              ";
              $stmt = $conn->prepare($sql);
              $stmt->bind_param("s", $today);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $appointments = $result->fetch_all(MYSQLI_ASSOC);
          ?>

          <?php if (!empty($appointments)): ?>
            <?php foreach ($appointments as $appt): ?>
              <div class="dashboard__next-appointment">
                <p class="dashboard__next-label">
                  <?= htmlspecialchars($appt['service_name'] ?? 'Unknown Service') ?>
                </p>
                <p class="dashboard__next-doctor">
                  <span><?= htmlspecialchars($appt['doctor_name'] ?? 'Unknown Doctor') ?></span>
                  <span><?= htmlspecialchars($appt['patient_name'] ?? 'Unknown Doctor') ?></span>
                </p>
                <p class="dashboard__next-sched">
                  <span><?= htmlspecialchars($appt['date']) ?></span>
                  <?php
                    $formattedTime = date('g:ia', strtotime($appt['time'])); // e.g., 10:00am, 1:30pm
                  ?>
                  <span><?= htmlspecialchars($formattedTime) ?></span>
                </p>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dashboard__next-empty">
              <p>No appointments scheduled for today.</p>
            </div>
          <?php endif; ?>
        </div>
      </li>
    </ul>
    <?php
    date_default_timezone_set('Asia/Manila');
    $today = date('Y-m-d');

    // Get total unique patients today
    $stmtPatients = $conn->prepare("SELECT COUNT(DISTINCT patient_id) as total_patients FROM appointments WHERE DATE(date) = ?");
    $stmtPatients->bind_param("s", $today);
    $stmtPatients->execute();
    $patientsToday = $stmtPatients->get_result()->fetch_assoc()['total_patients'];

    // Get total appointments per service
    $stmtServices = $conn->prepare("
        SELECT services.name, COUNT(*) as total 
        FROM appointments 
        JOIN services ON appointments.service_id = services.id 
        WHERE DATE(appointments.date) = ? 
        GROUP BY services.name
    ");
    $stmtServices->bind_param("s", $today);
    $stmtServices->execute();
    $resultServices = $stmtServices->get_result();

    $servicesData = [];
    while ($row = $resultServices->fetch_assoc()) {
        $servicesData[] = $row;
    }

    // Count results
    $row = count($servicesData);
    ?>
    <?php if($user_role !== 'patient'): ?>
      <ul class="dashboard__list dashboard__list--flex">
        <li class="dashboard__item">
          <div class="dashboard__item-header">
            <h2 class="title title--small title--left title--mb">Todays patients<br><p class="text regular">Total number of patients today.</p></h2>
            <a class="dashboard__item-link" href="./pregnancy.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
          </div>
          <div class="dashboard__item-info dashboard__item-info--chart">
            <?php if ($patientsToday > 0): ?>
              <canvas id="patientsChart"></canvas>
            <?php else: ?>
              <p class="text text--center">No patients today.</p>
            <?php endif; ?>
          </div>
        </li>
        <li class="dashboard__item">
          <div class="dashboard__item-header">
            <h2 class="title title--small title--left title--mb">Todays appointment<br><p class="text regular">Total number of appointments today</p></h2>
            <a class="dashboard__item-link" href="./records.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
          </div>
          <div class="dashboard__item-info dashboard__item-info--chart">
            <?php if ($row > 0): ?>
              <canvas id="appointmentsChart"></canvas>
            <?php else: ?>
              <p class="text text--center">No appointments today.</p>
            <?php endif; ?>
          </div>
        </li>
      </ul>
    <?php endif; ?>
    <ul class="dashboard__list dashboard__list--two">
      <li class="dashboard__item">
        <div class="dashboard__item-header">
          <h2 class="title title--small title--left title--mb">Pregnancy Progress<br><p class="text regular">Your pregnancy progress</p></h2>
          <a class="dashboard__item-link" href="./pregnancy.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
        </div>
        <div class="dasboard__item-info">
          <?php if($user_role == 'patient'): ?>
            <?php
              date_default_timezone_set('Asia/Manila');
              $userId = $_SESSION['user'];
              $stmt = $conn->prepare("SELECT start_date FROM pregnancy_journeys WHERE user_id = ? ORDER BY id DESC LIMIT 1");
              $stmt->bind_param("i", $userId);
              $stmt->execute();
              $result = $stmt->get_result();

              if ($row = $result->fetch_assoc()) :
                  $startDate = new DateTime($row['start_date']);
                  $today = new DateTime();
                  $weeks = $startDate->diff($today)->days / 7;
                  $currentWeek = floor($weeks);
                  $progressPercent = min(($currentWeek / 40) * 100, 100);
            ?>
                  <p style="font-size: 1.2rem">You are currently in week <?= $currentWeek ?> of your pregnancy</p>
                  <div class="dashboard__pregnancy-progress" style="background: #eee; width: 100%; border-radius: 5px;">
                    <div class="dashboard__progress-bar" style=" width: <?= $progressPercent ?>%; height: 100%; border-radius: 5px; text-align: center; color: #fff;">
                    </div>
                  </div>
                  <div class="dashboard__progress-button">
                    <a class="button button--white" href="./pregnancy.php">View Pregnancy Details</a>
                  </div>
              <?php else: ?>
                <div class="dashboard__next-empty">
                  <p>No results found.</p>
                </div>
              <?php endif; ?>
          <?php else: ?>
            <a class="button button--white button--center" style="display: block;" href="./pregnancy.php">View More</a>
          <?php endif; ?>
        </div>
      </li>
      <li class="dashboard__item">
        <div class="dashboard__item-header">
          <h2 class="title title--small title--left title--mb">Recent Test Result<br><p class="text regular">Your latest medical tests</p></h2>
        </div>
        <?php if($user_role == "patient"): ?>
          <?php
          $patientId = $_SESSION['user'];

          $sql = "SELECT test, test_type, test_date, test_status 
                  FROM test_results 
                  WHERE patient_id = ?
                  ORDER BY test_date DESC 
                  LIMIT 2";

          $stmt = $conn->prepare($sql);
          $stmt->bind_param("i", $patientId);
          $stmt->execute();
          $result = $stmt->get_result();

          $recentTests = [];
          if ($result && $result->num_rows > 0) {
              while ($row = $result->fetch_assoc()) {
                  $recentTests[] = $row;
              }
          }
          ?>
          <div class="dasboard__item-info">
            <?php if (!empty($recentTests)): ?>
              <?php foreach ($recentTests as $test): ?>
                <div class="dashboard__result">
                  <p class="dashboard__result-name">
                    <span class="dashboard__result-type"><?= htmlspecialchars($test['test_type']) ?></span><br>
                    <?= date('F j, Y', strtotime($test['test_date'])) ?>
                  </p>
                  <p class="dashboard__result-status">
                    <?= htmlspecialchars($test['test_status']) ?>
                  </p>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="dashboard__next-empty">
                <p>No results found.</p>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <a class="button button--white button--center" style="display: block;" href="./records.php">View More</a>
        <?php endif; ?>
      </li>
    </ul>
    <ul class="dashboard__list dashboard__list--one">
      <li class="dashboard__item">
        <div class="dashboard__item-header">
          <h2 class="title title--small title--left title--mb">Payment Overview<br><p class="text regular">Your payment status</p></h2>
          <a class="dashboard__item-link" href="./payments.php"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
        </div>
        <div class="dasboard__item-info">
          <div class="dashboard__next-empty">
          <?php if($user_role == "patient"): ?>
            <?php
              $userId = $_SESSION['user'];

              $stmt = $conn->prepare("SELECT * FROM invoices WHERE patient_id = ? AND status = 'Unpaid' ORDER BY date_created DESC");
              $stmt->bind_param("i", $userId);
              $stmt->execute();
              $result = $stmt->get_result();

              if ($result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
            ?>
              
                  <div class="dashboard__result">
                    <p class="dashboard__result-name">
                      <span class="dashboard__result-type"><?= htmlspecialchars($row['description']) ?></span><br>
                      Due: <?= date('F j, Y', strtotime($row['date_created'])) ?>
                    </p>
                    <div class="dashboard__result-payment">
                      <p class="dashboard__result-amount">P<?= number_format($row['amount'], 2) ?></p>
                      <p class="dashboard__result-status"><?= $row['status'] ?></p>
                      <a class="button" href="./payments.php">View</a>
                    </div>
                  </div>
                  <?php
              endwhile;
            else:
            ?>
              <div class="dashboard__next-empty">
                <p>No unpaid balance</p>
              </div>
            <?php endif; ?>
            <?php else: ?>
              <a class="button button--white button--center" style="display: block;" href="./payments.php">View More</a>
            <?php endif; ?>
          </div>
        </div>
      </li>
    </ul>
  </div>
</div>

<?php
include '../includes/booking-modal.php';
?>

<script>
  // Patients Chart (just a single value)
  const patientsCtx = document.getElementById('patientsChart').getContext('2d');
  new Chart(patientsCtx, {
    type: 'doughnut',
    data: {
      labels: ['Patients Today'],
      datasets: [{
        data: [<?= $patientsToday ?>],
        backgroundColor: ['#4CAF50']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        title: {
          display: true,
          text: 'Total Patients today'
        },
        legend: { display: true }
      }
    }
  });

 const chartEl = document.getElementById('appointmentsChart');
if (chartEl) {
  const appointmentsCtx = chartEl.getContext('2d');
  new Chart(appointmentsCtx, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($servicesData, 'name')) ?>,
      datasets: [{
        label: 'Appointments per Service',
        data: <?= json_encode(array_column($servicesData, 'total')) ?>,
        backgroundColor: '#2196F3',
        borderRadius: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        title: {
          display: true,
          text: 'Appointments by Service'
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          precision: 0,
          ticks: {
            stepSize: 1
          }
        }
      }
    }
  });
}

</script>

<?php
  include '../includes/dashboard-footer.php';
?>
