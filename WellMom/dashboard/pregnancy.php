<?php
include '../config/db.php';
$page_title = "Pregnancy Journey";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';
// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ../login.php"); // Or wherever your login page is
  exit();
}

$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];

?>

<div class="pregnancy">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">Pregnancy Tracker
        </h2>
        <p class="text text--left">Follow your pregnancy journey</p>
      </div>
      <?php
        if ($user_role == 'patient'):
      ?>
        <?php
          $userId = $_SESSION['user'];
          $hasJourney = false;

          $checkJourney = $conn->prepare("SELECT id FROM pregnancy_journeys WHERE user_id = ? LIMIT 1");
          $checkJourney->bind_param("i", $userId);
          $checkJourney->execute();
          $checkJourney->store_result();

          if ($checkJourney->num_rows > 0) {
              $hasJourney = true;
          }

          $checkJourney->close();
        ?>
        <?php if (!$hasJourney): ?>
          <div class="dashboard__wrap">
            <div class="button js-modal-button">+ Track Your Journey</div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php if($user_role == 'patient'): ?>
      <div class="pregnancy__content">
        <h2 class="title title--left title--small">Pregnancy Progress</h2>
        <?php
          $userId = $_SESSION['user'];
          $stmt = $conn->prepare("SELECT start_date, baby_size, baby_weight, development_highlights, expectations 
                                  FROM pregnancy_journeys 
                                  WHERE user_id = ? 
                                  ORDER BY id DESC 
                                  LIMIT 1");
          $stmt->bind_param("i", $userId);
          $stmt->execute();
          $result = $stmt->get_result();

          if ($row = $result->fetch_assoc()) :
              $startDate = new DateTime($row['start_date']);
              $today = new DateTime();

              $interval = $startDate->diff($today);
              $daysPregnant = $interval->days;
              $currentWeek = floor($daysPregnant / 7);
              $progressPercent = min(($currentWeek / 40) * 100, 100);

              // Get baby info from current row
              $babySize = $row['baby_size'] ?? 'Not available';
              $babyWeight = $row['baby_weight'] ?? 'Not available';
              $babyHighlights = $row['development_highlights'] ?? 'Not available';
              $babyExpectations = $row['expectations'] ?? 'Not available';
        ?>

          <p class="text text--left">Week <?= $currentWeek ?></p>
          <div class="pregnancy__progress">
            <div class="pregnancy__progress-bar" style="width: <?= $progressPercent ?>%;"></div>
          </div>
          <p class="pregnancy__progress-days">Days Pregnant</p>
          <p class="pregnancy__progress-day"><?= $daysPregnant ?> Days</p>
          <div class="pregnancy__progress-info">
            <h2 class="title title--small title--left">Baby's Development</h2>
            <p class="text text--left">Your Baby This Week <?= $currentWeek ?></p>
            <div class="pregnancy__progress-info-text">
              <p><strong>Size: </strong><?= htmlspecialchars($babySize) ?></p>
              <p><strong>Weight: </strong><?= htmlspecialchars($babyWeight) ?></p>
              <p><strong>Developmental Highlights: </strong><?= htmlspecialchars($babyHighlights) ?></p>
              <p><strong>What to expect: </strong><br><?= htmlspecialchars($babyExpectations) ?></p>
            </div>
          </div>
        <?php else: ?>
          <div class="pregnancy__progress-empty">
            <p class="">You haven't started your pregnancy journey yet.</p>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php
      if ($user_role !== 'patient') :
    ?>
      <!-- For non-patient roles -->
      <?php if ($user_role !== 'patient') : ?>
        <div class="pregnancy__content">
          <h2 class="title title--left title--small">Pregnancy Progress</h2>

          <!-- Patient Selector -->
          <form style="margin-top: 40px;" method="GET">
            <select name="selected_patient" class="record__select" onchange="this.form.submit()">
              <option value="">Select Patient</option>
              <?php
                $patientsStmt = $conn->prepare("SELECT user_id, first_name, middle_name, last_name FROM patients");
                $patientsStmt->execute();
                $patients = $patientsStmt->get_result();
                while ($patient = $patients->fetch_assoc()):
                  $fullName = htmlspecialchars(trim("{$patient['first_name']} {$patient['middle_name']} {$patient['last_name']}"));
              ?>
                <option value="<?= $patient['user_id'] ?>" <?= isset($_GET['selected_patient']) && $_GET['selected_patient'] == $patient['user_id'] ? 'selected' : '' ?>>
                  <?= $fullName ?>
                </option>
              <?php endwhile; ?>

            </select>
          </form>

          <?php
            if (isset($_GET['selected_patient']) && is_numeric($_GET['selected_patient'])):
              $selected_id = intval($_GET['selected_patient']);
              $stmt = $conn->prepare("SELECT * FROM pregnancy_journeys WHERE user_id = ? ORDER BY id DESC LIMIT 1");
              $stmt->bind_param("i", $selected_id);
              $stmt->execute();
              $res = $stmt->get_result();
              if ($row = $res->fetch_assoc()):
                $startDate = new DateTime($row['start_date']);
                $today = new DateTime();
                $interval = $startDate->diff($today);
                $days = $interval->days;
                $week = floor($days / 7);
                $progress = min(($week / 40) * 100, 100);
          ?>
            <div style="margin-top: 40px;">
              <p class="text text--left">Week <?= $week ?></p>
              <div class="pregnancy__progress">
                <div class="pregnancy__progress-bar" style="width: <?= $progress ?>%;"></div>
              </div>
              <p class="pregnancy__progress-days">Days Pregnant</p>
              <p class="pregnancy__progress-day"><?= $days ?> Days</p>
              <div class="pregnancy__progress-info">
                <h2 class="title title--small title--left">Baby's Development</h2>
                <div class="pregnancy__progress-info-text">
                  <p><strong>Size: </strong><?= htmlspecialchars($row['baby_size']) ?></p>
                  <p><strong>Weight: </strong><?= htmlspecialchars($row['baby_weight']) ?></p>
                  <p><strong>Developmental Highlights: </strong><?= htmlspecialchars($row['development_highlights']) ?></p>
                  <p><strong>What to expect: </strong><br><?= htmlspecialchars($row['expectations']) ?></p>
                </div>
              </div>
              <!-- Update Button -->
              <button style="display: block; margin-top: 40px;" class="button button--center" onclick="openUpdateModal()">Update</button>
            </div>
            <!-- Update Modal -->
            <div class="modal" id="updateModal">
              <div class="form__content">
                <h2 class="title">Edit Patient Journey</h2>
                <form method="POST" action="../config/pregnancy-journey.php">
                  <?= \WellMom\Security\CSRF::field() ?>
                  <input type="hidden" name="user_id" value="<?= $selected_id ?>">
                  <div class="form__wrap">
                    <div class="form__item">
                      <label class="form__label">Size:</label>
                      <input class="form__input" type="text" name="baby_size" value="<?= htmlspecialchars($row['baby_size']) ?>" required>
                    </div>
                    <div class="form__item">
                      <label class="form__label" for="">Weight:</label>
                      <input class="form__input" type="text" name="baby_weight" value="<?= htmlspecialchars($row['baby_weight']) ?>" required>
                    </div>
                  </div>
                  <div class="form__wrap">
                    <div class="form__item">
                      <label class="form__label">Development Highlights:</label>
                      <input class="form__input" type="text" name="development_highlights" value="<?= htmlspecialchars($row['development_highlights']) ?>" required>
                    </div>
                    <div class="form__item">
                      <label class="form__label" for="">What to expect:</label>
                      <input class="form__input" type="text" name="expectations" value="<?= htmlspecialchars($row['expectations']) ?>" required>
                    </div>
                  </div>

                  <button class="button" type="submit">Update</button>
                  <button class="button button--white" type="button" onclick="closeUpdateModal()">Cancel</button>
                </form>
              </div>
            </div>

            <script>
              function openUpdateModal() {
                document.getElementById('updateModal').classList.add('open');
              }
              function closeUpdateModal() {
                document.getElementById('updateModal').classList.remove('open');;
              }
            </script>

          <?php else: ?>
            <p class="pregnancy__empty">No pregnancy journey found for this patient.</p>
          <?php endif; endif; ?>
        </div>
      <?php endif; ?>
    <?php
      endif;
    ?>
  </div>
</div>

<!-- Modal -->
<!-- View Details -->
<div class="modal js-modal">
  <div class="container modal__container">
    <div class="form__content">
      <div class="form__close js-close-details">X</div>
      <h2 class="title">Start your Journey</h2>
      <form method="POST" action="../config/pregnancy.php">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item">
          <label class="form__label form__label--required" for="start_date">Enter Start Date of your Pregnancy:</label>
          <input class="form__input" type="date" name="start_date"  id="dobInput" max="" required>
        </div>
        <input type="hidden" name="user_id" value="<?php echo $user_id ?>">
        <button class="button button--100" type="submit">Track Journey</button>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener("DOMContentLoaded", function () {
    const openModalBtn = document.querySelector(".js-modal-button");
    const closeModalBtn = document.querySelector(".js-close-details");
    const modal = document.querySelector(".js-modal");

    openModalBtn.addEventListener("click", () => {
      modal.classList.add("open");
    });

    closeModalBtn.addEventListener("click", () => {
      modal.classList.remove("open");
    });

    // Optional: Close modal when clicking outside the content
    modal.addEventListener("click", (e) => {
      if (e.target === modal) {
        modal.classList.remove("open");
      }
    });
  });

  // Set max date of birth to today's date
  document.addEventListener("DOMContentLoaded", function () {
    const dobInput = document.getElementById("dobInput");
    const today = new Date().toISOString().split("T")[0];
    dobInput.max = today;
  });
</script>
