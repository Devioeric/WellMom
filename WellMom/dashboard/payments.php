<?php
include '../config/db.php';
$page_title = "Payments";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';
// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ../login.php"); // Or wherever your login page is
  exit();
}

$user_role = $_SESSION['user_role'];
?>
<?php
  if ($user_role == 'patient') :
?>
  <?php
  $userId = $_SESSION['user'];
  $stmt = $conn->prepare("SELECT * FROM invoices WHERE patient_id = ? ORDER BY date_created DESC");
  $stmt->bind_param("i", $userId);
  $stmt->execute();
  $result = $stmt->get_result();

  $totalBalance = 0;
  $totalPaid = 0;
  $yearlyTotal = 0;
  $invoiceCount = 0;
  $invoiceRows = "";

  while ($row = $result->fetch_assoc()) {
    $amount = number_format($row['amount'], 2);
    $totalBalance += $row['status'] === 'Unpaid' ? $row['amount'] : 0;
    $totalPaid += $row['status'] === 'Paid' ? $row['amount'] : 0;
    $yearlyTotal += $row['amount'];
    $invoiceCount++;

    $invoiceRows .= "<tr>
      <td>inv-" . str_pad($row['invoice_number'], 3, "0", STR_PAD_LEFT) . "</td>
      <td>" . date('M j, Y', strtotime($row['date_created'])) . "</td>
      <td>" . htmlspecialchars($row['description']) . "</td>
      <td>₱$amount</td>
      <td>" . htmlspecialchars($row['status']) . "</td>
      <td><button class='button js-view-invoice' data-id='{$row['id']}'>View</button></td>
    </tr>";
  }
  ?>
  <div class="payment">
    <div class="container">
      <h2 class="title title--left title--big">Payments & Billing</h2>
      <p class="text text--left">View your invoices and payment history</p>
      <div class="payment__content">
        <h2 class="title title--left title--small">Billing & Payments</h2>
        <p class="text text--left">Review your billing history and payment information</p>
        <div class="payment__content-list">
          <div class="payment__content-item">
            <p class="payment__label">Total Balance</p>
            <p class="payment__number">₱<?= number_format($totalBalance, 2) ?></p>
            <p class="payment__date">As of <?= date('n/j/Y') ?></p>
          </div>
          <div class="payment__content-item">
            <p class="payment__label">Last Payment</p>
            <p class="payment__number">₱<?= number_format($totalPaid, 2) ?></p>
            <p class="payment__date"><?= date('F j, Y') ?></p>
          </div>
          <div class="payment__content-item">
            <p class="payment__label">Year to Date</p>
            <p class="payment__number">₱<?= number_format($yearlyTotal, 2) ?></p>
            <p class="payment__date"><?= $invoiceCount ?> invoices</p>
          </div>
        </div>
        <h2 class="title title--left title--small">Recent Invoices</h2>
        <!-- Invoice Table -->
        <div class="payment__recent">
          <table class="payment__table">
            <thead>
              <tr>
                <th>Invoice #</th>
                <th>Date</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?= $invoiceRows ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal -->
  <div class="modal js-invoice-modal">
    <div class="container modal__container">
      <div class="form__content">
        <div class="modal__header">
          <h2 class="title">Invoice Details</h2>
          <button class="form__close js-close-modal">X</button>
        </div>
        <div class="appointment__details-text" id="invoice-details">
          <!-- Dynamic content loaded via JS -->
        </div>
        <button onclick="window.print()" class="button button--100">Print Receipt</button>
      </div>
    </div>
  </div>
  <!-- View Details -->
  <div class="modal js-view-details">
    <div class="container modal__container">
      <div class="form__content">
        <div class="form__close js-close-details">X</div>
        <h2 class="title">Appointment Details</h2>
        <div class="appointment__details-text">
          <p class="js-detail-service">Service:</p>
          <p class="js-detail-doctor">Doctor:</p>
          <p class="js-detail-datetime">Date & Time:<</p>
          <p class="js-detail-status">Status:</p>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.querySelectorAll('.js-view-invoice').forEach(btn => {
      btn.addEventListener('click', function () {
        const invoiceId = this.dataset.id;
        fetch(`../config/get-invoice.php?id=${invoiceId}`)
          .then(res => res.text())
          .then(html => {
            document.getElementById('invoice-details').innerHTML = html;
            document.querySelector('.js-invoice-modal').classList.add("open");
          });
      });
    });

    document.querySelector('.js-close-modal').addEventListener('click', () => {
      document.querySelector('.js-invoice-modal').classList.remove("open");
    });
  </script>

<?php else: ?>
<!-- Secretary Form Input -->
<div class="payment">
  <div class="container">
    <h2 class="title title--left title--big">Payments & Billing</h2>
    <p class="text text--left">Manage invoices</p>
    <?php if (isset($_GET['success'])): ?>
      <p class="form__alert show" id="successMessage">New invoice successfully added.</p>
    <?php endif; ?>
    <div class="payment__content">
      <h2 class="title title--left title--small">Add Invoice</h2>
      <form class="form__form payment__invoice" method="POST" action="../config/add-invoice.php">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item">
          <label class="form__label">Select Patient:</label>
          <select name="patient_id" required>
            <option value="">-- Select --</option>
            <?php
            $patientsStmt = $conn->prepare("SELECT user_id, first_name, middle_name, last_name FROM patients");
            $patientsStmt->execute();
            $patients = $patientsStmt->get_result();
            while ($p = $patients->fetch_assoc()) {
              // Concatenate and trim to avoid extra spaces if middle_name is empty
              $fullName = trim("{$p['first_name']} {$p['middle_name']} {$p['last_name']}");
              // Escape output for safety
              $safeName = htmlspecialchars($fullName);
              echo "<option value='{$p['user_id']}'>{$safeName}</option>";
            }
            ?>
          </select>
        </div>

        <div class="form__item">
          <label class="form__label">Description:</label>
          <input class="form__input" type="text" name="description" required>
        </div>

        <div class="form__item">
          <label class="form__label">Amount (₱):</label>
          <input class="form__input" type="number" step="0.01" name="amount" required>
        </div>

        <div class="form__item">
          <label class="form__label">Status:</label>
          <select name="status" required>
            <option value="Paid">Paid</option>
            <option value="Unpaid">Unpaid</option>
          </select>
        </div>
        <div class="form__item">
          <label class="form__label">Action:</label>
          <button class="button" type="submit">Submit Invoice</button>
        </div>
      </form>
    </div>
    <?php
      $invoiceStmt = $conn->prepare("
        SELECT invoices.*, patients.first_name, patients.middle_name, patients.last_name 
        FROM invoices 
        JOIN patients ON invoices.patient_id = patients.user_id 
        ORDER BY invoices.date_created DESC
      ");
      $invoiceStmt->execute();
      $result = $invoiceStmt->get_result();
      $invoiceRows = "";
      while ($row = $result->fetch_assoc()) {
        $amount = number_format($row['amount'], 2);

        // Build full name with trimming (to avoid extra spaces if middle name is empty)
        $fullName = trim("{$row['first_name']} {$row['middle_name']} {$row['last_name']}");

        $invoiceRows .= "<tr>
          <td>inv-" . str_pad($row['invoice_number'], 3, "0", STR_PAD_LEFT) . "</td>
          <td>" . date('M j, Y', strtotime($row['date_created'])) . "</td>
          <td>" . htmlspecialchars($row['description']) . "<br>(" . htmlspecialchars($fullName) . ")</td>
          <td>₱$amount</td>
          <td>" . htmlspecialchars($row['status']) . "</td>
          <td><button class='button js-view-invoice' data-id='" . htmlspecialchars($row['id']) . "'>View</button></td>
        </tr>";
      }
    ?>

    <div class="payment__content">
      <h2 class="title title--left title--small">Recent Invoices</h2>
      <div class="payment__recent">
        <table class="payment__table">
          <thead>
            <tr>
              <th>Invoice #</th>
              <th>Date</th>
              <th>Description</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?= $invoiceRows ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('.js-view-invoice').forEach(btn => {
    btn.addEventListener('click', function () {
      const invoiceId = this.dataset.id;
      fetch(`../config/get-invoice.php?id=${invoiceId}`)
        .then(res => res.text())
        .then(html => {
          const modal = document.createElement('div');
          modal.classList.add('modal', 'js-invoice-modal', 'open');
          modal.innerHTML = `
            <div class="container modal__container">
              <div class="form__content">
                <div class="modal__header">
                  <h2 class="title">Invoice Details</h2>
                  <button class="form__close js-close-modal">X</button>
                </div>
                <div class="appointment__details-text" id="invoice-details">${html}</div>
                <button onclick="printInvoice()" class="button button--100">Print Receipt</button>
              </div>
            </div>`;
          document.body.appendChild(modal);

          modal.querySelector('.js-close-modal').addEventListener('click', () => {
            modal.remove();
          });
        });
    });
  });

  const params = new URLSearchParams(window.location.search);

  if (params.has('success')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  function printInvoice() {
    const invoiceContent = document.getElementById('invoice-details').innerHTML;

    const printWindow = window.open('', '', 'width=800,height=600');
    printWindow.document.write(`
      <html>
        <head>
          <title>Print Invoice</title>
          <style>
            body {
              font-family: Arial, sans-serif;
              padding: 20px;
            }

            /* Add only necessary styles for printing */
            table {
              width: 100%;
              border-collapse: collapse;
            }

            table, th, td {
              border: 1px solid #000;
            }

            th, td {
              padding: 8px;
              text-align: left;
            }

            h2, h3 {
              margin-top: 0;
            }

            /* Optional: hide buttons, modal overlays etc. */
            .no-print {
              display: none;
            }
          </style>
        </head>
        <body>
          ${invoiceContent}
        </body>
      </html>
    `);

    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
  }

</script>
<?php endif; ?>
