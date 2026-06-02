<?php
include '../config/db.php';
$page_title = "Records";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';

$user = $_SESSION['user'];
$user_role = $_SESSION['user_role'];

if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}

if ($user_role === 'patient') {
  header("Location: ../dashboard/");
  exit();
}
?>

<?php
// Fetch year-to-date total revenue (Paid invoices only)
$year = date('Y');
$stmt = $conn->prepare("SELECT SUM(amount) AS total_revenue FROM invoices WHERE status = 'paid' AND year = ?");
$stmt->bind_param("s", $year);
$stmt->execute();
$result = $stmt->get_result();
$ytd_revenue = $result->fetch_assoc()['total_revenue'] ?? 0;

// Fetch average revenue per visit (Monthly average for paid invoices)
$stmt = $conn->prepare("SELECT AVG(monthly_sum) AS avg_monthly FROM (
  SELECT SUM(amount) AS monthly_sum FROM invoices 
  WHERE status = 'paid' AND year = ? 
  GROUP BY MONTH(date_created)
) AS monthly_totals");
$stmt->bind_param("s", $year);
$stmt->execute();
$result = $stmt->get_result();
$avg_revenue = $result->fetch_assoc()['avg_monthly'] ?? 0;

// Fetch total unpaid invoices
$stmt = $conn->prepare("SELECT SUM(amount) AS outstanding FROM invoices WHERE status = 'unpaid' AND year = ?");
$stmt->bind_param("s", $year);
$stmt->execute();
$result = $stmt->get_result();
$outstanding = $result->fetch_assoc()['outstanding'] ?? 0;

// Monthly revenue for chart
$stmt = $conn->prepare("
  SELECT MONTH(date_created) AS month, SUM(amount) AS total 
  FROM invoices 
  WHERE status = 'paid' AND year = ? 
  GROUP BY MONTH(date_created)
");
$stmt->bind_param("s", $year);
$stmt->execute();
$monthly_data = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $monthly_data[(int)$row['month']] = (float)$row['total'];
}

// Fill missing months with 0
$monthly_revenue = [];
for ($i = 1; $i <= 12; $i++) {
  $monthly_revenue[] = $monthly_data[$i] ?? 0;
}

// Fetch last year's total revenue
$last_year = date('Y') - 1;
$stmt = $conn->prepare("SELECT SUM(amount) AS total_revenue FROM invoices WHERE status = 'paid' AND year = ?");
$stmt->bind_param("s", $last_year);
$stmt->execute();
$result = $stmt->get_result();
$last_year_revenue = $result->fetch_assoc()['total_revenue'] ?? 0;

// Calculate revenue change %
$ytd_revenue_change = $last_year_revenue > 0
  ? (($ytd_revenue - $last_year_revenue) / $last_year_revenue) * 100
  : 0;

$current_month = date('n');
$previous_month = $current_month - 1;

// Get current month revenue
$stmt = $conn->prepare("SELECT SUM(amount) AS total FROM invoices WHERE status = 'paid' AND year = ? AND MONTH(date_created) = ?");
$stmt->bind_param("si", $year, $current_month);
$stmt->execute();
$current_month_total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Get previous month revenue
$stmt = $conn->prepare("SELECT SUM(amount) AS total FROM invoices WHERE status = 'paid' AND year = ? AND MONTH(date_created) = ?");
$stmt->bind_param("si", $year, $previous_month);
$stmt->execute();
$previous_month_total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

$monthly_change = $previous_month_total > 0
  ? (($current_month_total - $previous_month_total) / $previous_month_total) * 100
  : 0;

$stmt = $conn->prepare("SELECT COUNT(DISTINCT patient_id) AS unpaid_count FROM invoices WHERE status = 'unpaid' AND year = ?");
$stmt->bind_param("s", $year);
$stmt->execute();
$result = $stmt->get_result();
$unpaid_patients = $result->fetch_assoc()['unpaid_count'] ?? 0;
?>

<?php
// Total patients (all-time or currently active)
$stmt = $conn->prepare("SELECT COUNT(*) AS total_patients FROM patients WHERE status = 'active'");
$stmt->execute();
$result = $stmt->get_result();
$total_patients = $result->fetch_assoc()['total_patients'] ?? 0;

// Patients count exactly 1 year ago
$last_year = date('Y') - 1;
$stmt = $conn->prepare("SELECT COUNT(*) AS total_last_year FROM patients WHERE status = 'active' AND YEAR(date_of_birth) <= ?");
$stmt->bind_param("s", $last_year);
$stmt->execute();
$result = $stmt->get_result();
$total_last_year = $result->fetch_assoc()['total_last_year'] ?? 0;

// New patients in the last 30 days
$stmt = $conn->prepare("SELECT COUNT(*) AS new_patients FROM patients WHERE status = 'active' AND DATE(date_of_birth) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute();
$result = $stmt->get_result();
$new_patients = $result->fetch_assoc()['new_patients'] ?? 0;

// Previous 30 days (to compare growth)
$stmt = $conn->prepare("SELECT COUNT(*) AS prev_patients FROM patients WHERE status = 'active' AND DATE(date_of_birth) BETWEEN DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE_SUB(CURDATE(), INTERVAL 31 DAY)");
$stmt->execute();
$result = $stmt->get_result();
$prev_patients = $result->fetch_assoc()['prev_patients'] ?? 1;

// Avoid division by zero
if ($total_last_year > 0) {
  $total_growth = (($total_patients - $total_last_year) / $total_last_year) * 100;
} else {
  $total_growth = 0;
}

if ($prev_patients > 0) {
  $growth = (($new_patients - $prev_patients) / $prev_patients) * 100;
} else {
  $growth = 0; // or null, or a message like 'N/A'
}
?>

<?php
// Monthly new patients (last 12 months)
$monthly_patients_data = [];
$stmt = $conn->prepare("
  SELECT MONTH(created_at) AS month, COUNT(*) AS total 
  FROM patients 
  WHERE status = 'active' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
  GROUP BY MONTH(created_at)
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $monthly_patients_data[(int)$row['month']] = (int)$row['total'];
}

// Fill missing months with 0
$monthly_patients = [];
for ($i = 1; $i <= 12; $i++) {
  $monthly_patients[] = $monthly_patients_data[$i] ?? 0;
}
?>

<?php
 
  // === TIME SETUP ===
  $current_year = date('Y');
  $last_year = $current_year - 1;
  $current_month = date('n');
  $previous_month = $current_month - 1;

  // === YEARLY COMPLETED ===
  $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointments WHERE role = 'completed' AND YEAR(date) = ?");
  $stmt->bind_param("s", $current_year);
  $stmt->execute();
  $result = $stmt->get_result();
  $current_yearly = $result->fetch_assoc()['count'] ?? 0;

  $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointments WHERE role = 'completed' AND YEAR(date) = ?");
  $stmt->bind_param("s", $last_year);
  $stmt->execute();
  $result = $stmt->get_result();
  $last_yearly = $result->fetch_assoc()['count'] ?? 0;

  $yearly_diff = $last_yearly > 0 ? $current_yearly - $last_yearly : $current_yearly;

  // === MONTHLY COMPLETED ===
  $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointments WHERE role = 'completed' AND YEAR(date) = ? AND MONTH(date) = ?");
  $stmt->bind_param("si", $current_year, $current_month);
  $stmt->execute();
  $result = $stmt->get_result();
  $current_monthly = $result->fetch_assoc()['count'] ?? 0;

  $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointments WHERE role = 'completed' AND YEAR(date) = ? AND MONTH(date) = ?");
  $stmt->bind_param("si", $current_year, $previous_month);
  $stmt->execute();
  $result = $stmt->get_result();
  $last_monthly = $result->fetch_assoc()['count'] ?? 0;

  $monthly_diff = $last_monthly > 0 ? $current_monthly - $last_monthly : $current_monthly;

  // === GET ALL SERVICES ===
  $service_counts = [];
  $service_labels = [];
  $service_data = [];

  $stmt = $conn->prepare("
    SELECT s.name AS service_name, COUNT(a.id) AS count
    FROM services s
    LEFT JOIN appointments a ON a.service_id = s.id AND a.role = 'completed'
    GROUP BY s.id
  ");
  $stmt->execute();
  $result = $stmt->get_result();

  while ($row = $result->fetch_assoc()) {
    $service_counts[$row['service_name']] = (int)$row['count'];
  }

  $service_labels = array_keys($service_counts);
  $service_data = array_values($service_counts);
?>



<div class="report">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">Reports</h2>
        <p class="text text--left">View and analyze data to make informed decisions</p>
      </div>
      <?php if ($user_role !== 'patient'): ?>
      <div class="dashboard__wrap">
      </div>
      <?php endif; ?>
    </div>
    <div class="report__tabs">
      <div class="report__tab active">Financial</div>
      <div class="report__tab">Patients</div>
      <div class="report__tab">Operational</div>
    </div>
    <!-- Financial tab-->
    <div class="report__wrap active">
      <div class="report__cards">
        <div class="report__info">
          <h2 class="report__title">Total Revenue</h2>
          <p class="report__sub">Year-to-date revenue</p>
          <p class="report__num">₱<?= number_format($ytd_revenue, 2) ?></p>
          <p class="report__compare <?= $ytd_revenue_change < 0 ? 'text--danger' : 'text--success' ?>">
            <?= $ytd_revenue_change >= 0 ? '+' : '' ?><?= round($ytd_revenue_change, 2) ?>% from last year
          </p>
        </div>

        <div class="report__info">
          <h2 class="report__title">Average Revenue per Visit</h2>
          <p class="report__sub">Monthly Revenue</p>
          <p class="report__num">₱<?= number_format($avg_revenue, 2) ?></p>
          <p class="report__compare <?= $monthly_change < 0 ? 'text--danger' : 'text--success' ?>">
            <?= $monthly_change >= 0 ? '+' : '' ?><?= round($monthly_change, 2) ?>% from previous month
          </p>
        </div>

        <div class="report__info">
          <h2 class="report__title">Outstanding Invoices</h2>
          <p class="report__sub">Unpaid patient bills</p>
          <p class="report__num">₱<?= number_format($outstanding, 2) ?></p>
          <p class="report__compare"><?= $unpaid_patients ?> patient<?= $unpaid_patients != 1 ? 's' : '' ?> with unpaid balance</p>
        </div>
      </div>
      <div class="report__chart">
        <canvas id="monthlyRevenueChart"></canvas>
      </div>
      <div style="display: flex; justify-content: center; margin-top: 40px;">
        <button class="button js-print-report">Print Financial Report</button>
      </div>
    </div>

    <!-- Patients tab-->
    <div class="report__wrap">
      <div class="report__cards report__cards--patient">
        <div class="report__info">
          <h2 class="report__title">Total Patients</h2>
          <p class="report__sub">Active patient count</p>
          <p class="report__num"><?= number_format($total_patients) ?></p>
          <p class="report__compare <?= $total_growth < 0 ? 'negative' : 'positive' ?>">
            <?= ($total_growth >= 0 ? '+' : '') . round($total_growth, 1) ?>% from last year
          </p>
        </div>

        <div class="report__info">
          <h2 class="report__title">Total Patients</h2>
          <p class="report__sub">Active patient count</p>
          <p class="report__num"><?= number_format($total_patients) ?></p>
          <p class="report__compare <?= $growth < 0 ? 'negative' : 'positive' ?>">
            <?= ($growth >= 0 ? '+' : '') . round($growth, 1) ?>% from previous month
          </p>
        </div>
      </div>

      <div class="report__chart">
        <canvas id="monthlyPatientChart"></canvas>
      </div>
      <div style="display: flex; justify-content: center; margin-top: 40px;">
        <button class="button js-print-report">Print Patients Report</button>
      </div>
    </div>

    <!-- Operational tab -->
    <div class="report__wrap">
      <div class="report__cards report__cards--patient">
        <div class="report__info">
          <h2 class="report__title">Total Appointments</h2>
          <p class="report__sub">Number of Yearly Appointments Completed</p>
          <p class="report__num"><?= $current_yearly ?></p>
          <p class="report__compare <?= $yearly_diff < 0 ? 'negative' : 'positive' ?>">
            <?= $yearly_diff >= 0 ? '+' : '' ?><?= $yearly_diff ?> More Active than last year
          </p>
        </div>

        <div class="report__info">
          <h2 class="report__title">Monthly Appointments</h2>
          <p class="report__sub">Number of Monthly Appointments Completed</p>
          <p class="report__num"><?= $current_monthly ?></p>
          <p class="report__compare <?= $monthly_diff < 0 ? 'negative' : 'positive' ?>">
            <?= $monthly_diff >= 0 ? '+' : '' ?><?= $monthly_diff ?> More Active than last month
          </p>
        </div>
      </div>

      <div class="report__chart">
        <canvas id="servicePieChart"></canvas>
      </div>
      <div style="display: flex; justify-content: center; margin-top: 40px;">
        <button class="button js-print-report">Print Appointments Report</button>
      </div>
    </div>
  </div>
</div>


<script>
const ctx = document.getElementById('monthlyRevenueChart').getContext('2d');
const patientCtx = document.getElementById('monthlyPatientChart').getContext('2d');
new Chart(patientCtx, {
  type: 'bar',
  data: {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    datasets: [{
      label: 'Monthly New Patients',
      data: <?= json_encode($monthly_patients) ?>,
      backgroundColor: 'rgba(76, 175, 80, 0.6)',
      borderColor: 'rgba(76, 175, 80, 1)',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          stepSize: 1
        }
      }
    }
  }
});

new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    datasets: [{
      label: 'Monthly Revenue (₱)',
      data: <?= json_encode($monthly_revenue) ?>,
      backgroundColor: 'rgba(33, 150, 243, 0.6)',
      borderColor: 'rgba(33, 150, 243, 1)',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: function(value) {
            const allowedTicks = [0, 1000, 10000, 30000, 50000, 65000];
            return allowedTicks.includes(value) ? value.toLocaleString() : '';
          },
          stepSize: 1000 // optional, helps with scale calculation
        },
        suggestedMax: 65000,
        grid: {
          drawTicks: true,
          drawOnChartArea: true,
          drawBorder: true
        }
      },
      x: {
        grid: {
          drawOnChartArea: false,
          drawTicks: true,
          drawBorder: true
        }
      }
    }
  }
});

const items = document.querySelectorAll('.report__wrap');
const tabs = document.querySelectorAll('.report__tab');
if (tabs.length && items.length) {
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => {
      // Remove active class from all tabs and content
      tabs.forEach(t => t.classList.remove('active'));
      items.forEach(item => item.classList.remove('active'));

      // Add active class to the clicked tab and corresponding content
      tab.classList.add('active');
      items[index].classList.add('active');
    });
  });
}

const pieCtx = document.getElementById('servicePieChart').getContext('2d');

new Chart(pieCtx, {
  type: 'pie',
  data: {
    labels: <?= json_encode($service_labels) ?>,
    datasets: [{
      label: 'Completed Appointments by Service',
      data: <?= json_encode($service_data) ?>,
      backgroundColor: [
        '#4CAF50', '#FF9800', '#2196F3', '#9C27B0', '#E91E63'
      ],
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        position: 'bottom'
      },
      tooltip: {
        callbacks: {
          label: function(context) {
            const value = context.raw;
            return `${context.label}: ${value} completed`;
          }
        }
      }
    }
  }
});

document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll('.js-print-report').forEach(button => {
    button.addEventListener('click', function () {
      const activeReport = document.querySelector('.report__wrap.active');
      if (!activeReport) {
        alert("No active report section found to print.");
        return;
      }

      // Clone the active report so we can modify it without affecting the original
      const clone = activeReport.cloneNode(true);

      // Remove any print buttons in the cloned content
      clone.querySelectorAll('button').forEach(btn => btn.remove());

      // Convert canvas to image (if any)
      const canvas = activeReport.querySelector('canvas');
      if (canvas) {
        const image = new Image();
        image.src = canvas.toDataURL("image/png");
        image.style.maxWidth = "100%";
        image.style.marginTop = "20px";

        const clonedCanvasWrapper = clone.querySelector('canvas')?.parentNode;
        if (clonedCanvasWrapper) {
          clonedCanvasWrapper.innerHTML = ''; // Clear canvas
          clonedCanvasWrapper.appendChild(image); // Insert image
        }
      }

      // Open print window
      const printWindow = window.open('', '', 'height=800,width=1000');
      printWindow.document.write(`
        <html>
          <head>
            <title>Print Financial Report</title>
            <style>
              body { font-family: Arial, sans-serif; padding: 20px; }
              .report__info { margin-bottom: 20px; }
              .report__title { font-size: 18px; font-weight: bold; }
              .report__num { font-size: 22px; color: #222; }
              .report__compare { font-size: 14px; }
              img { display: block; margin-top: 20px; }
            </style>
          </head>
          <body>
            ${clone.innerHTML}
          </body>
        </html>
      `);
      printWindow.document.close();
      printWindow.focus();
      setTimeout(() => {
        printWindow.print();
        printWindow.close();
      }, 500);
    });
  });
});

</script>
