<?php
include '../config/db.php';
$page_title = "Records";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}

$user = $_SESSION['user'];
$user_role = $_SESSION['user_role'];

// Fetch patient list if not a patient
if ($user_role !== 'patient') {
  $queryStmt = $conn->prepare("SELECT user_id, CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name FROM patients ORDER BY first_name ASC");
  $queryStmt->execute();
  $query = $queryStmt->get_result();
}
?>

<div class="records">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">My Medical Records</h2>
        <p class="text text--left">View and manage your health records, test results, and medical documents</p>
      </div>
      <?php if ($user_role !== 'patient'): ?>
      <div class="dashboard__wrap">
        <div class="button js-modal-button">+ New Result</div>
      </div>
      <?php endif; ?>
    </div>

    <div class="record__patient">
      <select class="record__select" name="patient_id" id="patientSelect">
        <option value="">Select Patient</option>
        <?php
        if ($user_role == 'patient') {
          $stmt = $conn->prepare("SELECT user_id, CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name FROM patients WHERE user_id = ?");
          $stmt->bind_param("i", $user);
          $stmt->execute();
          $result = $stmt->get_result();
          if ($row = $result->fetch_assoc()) {
            echo "<option value='{$row['user_id']}' selected>" . htmlspecialchars($row['full_name']) . "</option>";
          }
        } else {
          while($row = $query->fetch_assoc()) {
            echo "<option value='{$row['user_id']}'>" . htmlspecialchars($row['full_name']) . "</option>";
          }
        }
        ?>
      </select>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
      <p class="form__alert show" id="successMessage">Test Result added Successfully.</p>
    <?php endif; ?>

    <div class="records__wrap">
      <h2 class="title title--left title--small">Lab Results</h2>
      <div class="records__table-wrap">
        <table class="records__table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Date</th>
              <th>Provider</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="bloodTableBody">
            <tr><td colspan="5">Select a patient to view results</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="records__wrap">
      <h2 class="title title--left title--small">Imaging Results</h2>
      <div class="records__table-wrap">
        <table class="records__table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Date</th>
              <th>Provider</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="imagingTableBody">
            <tr><td colspan="5">Select a patient to view results</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="records__wrap">
      <h2 class="title title--left title--small">Prescription</h2>
      <div class="records__table-wrap">
        <table class="records__table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Date</th>
              <th>Provider</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="medicationTableBody">
            <tr><td colspan="5">Select a patient to view results</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/result-modal.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const select = document.getElementById('patientSelect');
  const role = "<?= $user_role ?>";
  let rowsCache = [];

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function fetchPatientRecords(patientId) {
    fetch(`../config/fetch-records.php?patient_id=${patientId}`)
      .then(res => res.json())
      .then(data => {
        rowsCache = Array.isArray(data) ? data : [];
        document.getElementById('bloodTableBody').innerHTML = '';
        document.getElementById('imagingTableBody').innerHTML = '';
        document.getElementById('medicationTableBody').innerHTML = '';

        if (!rowsCache.length) {
          document.getElementById('bloodTableBody').innerHTML = '<tr><td colspan="5">No result found</td></tr>';
          document.getElementById('imagingTableBody').innerHTML = '<tr><td colspan="5">No result found</td></tr>';
          document.getElementById('medicationTableBody').innerHTML = '<tr><td colspan="5">No result found</td></tr>';
          return;
        }

        rowsCache.forEach((row, index) => {
          const status = row.status || row.test_status;
          const html = `
            <tr>
              <td>
                <span>${escapeHtml(row.blood_test_name || row.findings_name || row.medication_name)}</span><br>
                <span>${escapeHtml(row.test_type)}</span>
              </td>
              <td>${escapeHtml(row.test_date)}</td>
              <td>Dr. Nely Esguerra Cuenca</td>
              <td>${escapeHtml(status)}</td>
              <td><button class="button view-details-button" data-index="${index}">View Details</button></td>
            </tr>
          `;

          if (row.test_type === 'Blood Test') {
            document.getElementById('bloodTableBody').innerHTML += html;
          } else if (row.test_type === 'Imaging') {
            document.getElementById('imagingTableBody').innerHTML += html;
          } else if (row.test_type === 'Medication') {
            document.getElementById('medicationTableBody').innerHTML += html;
          }
        });

        document.querySelectorAll('.view-details-button').forEach(button => {
          button.addEventListener('click', function () {
            const row = rowsCache[Number(this.dataset.index)];
            if (!row) {
              return;
            }
            let modalHtml = '';

            if (row.test_type === 'Blood Test') {
              modalHtml = `
                <h2 class="title title--small title--left">${escapeHtml(row.blood_test_name)}</h2>
                <p class="text text--left">Your test result.</p>
                <div style="overflow-x: auto;">
                  <table class="records__table records__table--4">
                    <thead>
                      <tr>
                        <th>Test</th>
                        <th>Result</th>
                        <th>Reference Range</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>${escapeHtml(row.blood_test_name)}</td>
                        <td>${escapeHtml(row.result)}</td>
                        <td>${escapeHtml(row.range)}</td>
                        <td>${escapeHtml(row.status)}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div class="appointment__details-text">
                  <p>Notes: ${escapeHtml(row.notes || '')}</p>
                </div>`;
            } else if (row.test_type === 'Imaging') {
              modalHtml = `
                <h2 class="title title--small title--left">${escapeHtml(row.findings_name)}</h2>
                <p class="text text--left">Your test result.</p>
                <div class="appointment__details-text">
                  <p>Findings: ${escapeHtml(row.findings || '')}</p>
                </div>`;
            } else if (row.test_type === 'Medication') {
              modalHtml = `
                <h2 class="title title--small title--left">${escapeHtml(row.medication_name)}</h2>
                <p class="text text--left">Your test result.</p>
                <div class="appointment__details-text">
                  <p>Dosage: ${escapeHtml(row.dosage)}</p>
                  <p>Refills: ${escapeHtml(row.refills)}</p>
                  <p>Duration: ${escapeHtml(row.duration)}</p>
                </div>`;
            }

            const modal = document.createElement('div');
            modal.className = 'modal open';
            modal.innerHTML = `
              <div class="container modal__container">
                <div class="form__content">
                  <div class="form__close">X</div>
                  ${modalHtml}
                </div>
              </div>`;
            document.body.appendChild(modal);

            modal.querySelector('.form__close').addEventListener('click', () => {
              modal.remove();
            });
          });
        });
      });
  }

  select.addEventListener('change', function () {
    const patientId = this.value;
    if (patientId) fetchPatientRecords(patientId);
  });

  // Auto-load for patient role
  if (role === 'patient' && select.value) {
    fetchPatientRecords(select.value);
  }

  const params = new URLSearchParams(window.location.search);

  if (params.has('success')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }
});
</script>
