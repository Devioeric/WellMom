<!-- Appointment Booking Modal -->
<div class="modal js-modal">
  <div class="container">
    <div class="form__content">
      <div class="form__close js-modal-close">X</div>
      <h2 class="title title--small title--left">Upload Test Result</h2>
      <p class="text text--left">Upload a new test result for Current Patient</p>
      <form class="form__form form__form--grid" action="../config/record.php" method="POST">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__wrap">
          <div class="form__item">
            <label class="form__label form__label--required" for="patients">Patient</label>
            <select name="patients" required>
              <option value="">Select Patient</option>
              <?php
              $queryStmt = $conn->prepare("SELECT user_id, first_name, middle_name, last_name FROM patients ORDER BY first_name ASC");
              $queryStmt->execute();
              $query = $queryStmt->get_result();
              ?>
              <?php while($row = $query->fetch_assoc()): ?>
                <?php
                  $fullName = trim($row['first_name'] . ' ' . ($row['middle_name'] ? $row['middle_name'] . ' ' : '') . $row['last_name']);
                ?>
                <option value="<?= $row['user_id']; ?>"><?= htmlspecialchars($fullName); ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <!-- Show if Test Type is -> Blood Test -->
          <div class="form__group blood-test-section" style="display:none;">
            <div class="form__item\">
              <label class="form__label form__label--required" for="blood_test_name">Blood Test Name</label>
              <input class="form__input js-blood-test-name" type="text" name="blood_test_name" data-name="blood_test_name">
            </div>
            <label class="form__label">Blood Test Entries</label>
            <div id="bloodTestContainer">
              <!-- Dynamic Blood Test Rows will go here -->
            </div>
            <button class="button" type="button" onclick="addBloodTestRow()">+ Add Blood Test</button>
          </div>

          <!-- Show if Test Type is -> Medication -->
          <div class="form__group medication-section" style="display:none;">
            <div class="form__item">
              <label class="form__label form__label--required" for="medication_name">Medication Name</label>
              <input class="form__input" type="text" name="medication_name" data-name="medication_name">
            </div>
            <div class="form__item">
              <label class="form__label form__label--required" for="dosage">Dosage</label>
              <input class="form__input" type="text" name="dosage" data-name="dosage">
            </div>
            <div class="form__item">
              <label class="form__label form__label--required" for="duration">Duration</label>
              <input class="form__input" type="text" name="duration" data-name="duration">
            </div>
            <div class="form__item">
              <label class="form__label form__label--required" for="Refills">Refills</label>
              <input class="form__input" type="text" name="Refills" data-name="Refills">
            </div>
          </div>

          <!-- Show if Test Type is -> Imaging -->
          <div class="form__group imaging-section" style="display: none;">
            <div class="form__item">
              <label class="form__label form__label--required" for="findings_name">Name</label>
              <input class="form__input js-findings-name" name="findings_name" data-name="findings_name" type="text">
            </div>
            <div class="form__item">
              <label class="form__label form__label--required" for="findings">Findings</label>
              <textarea class="js-findings" name="findings" rows="3" data-name="findings"></textarea>
            </div>
          </div>
        </div>


        <div class="form__wrap">
          <div class="form__item">
            <label class="form__label form__label--required" for="date">Test Date</label>
            <input class="form__input" type="date" name="date" id="" required>
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="test_type">Test Type</label>
            <select name="test_type" id="test_type" required>
              <option value="">Select Test Type</option>
              <option value="Blood Test">Blood Test</option>
              <option value="Imaging">Imaging</option>
              <option value="Medication">Medication</option>
            </select>
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="test_status">Test Status</label>
            <select name="test_status" id="test_status" required>
              <option value="">Select Test Status</option>
              <option value="completed">Completed</option>
              <option value="pending">Pending</option>
              <option value="active">Active</option>
            </select>
          </div>
          <div class="form__item">
            <label class="form__label" for="notes">Notes</label>
            <textarea name="notes" rows="3"></textarea>
          </div>
        </div>
        <button class="button" style="grid-column: span 2 / span 2;">Upload result</button>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    openModal();
  });

  function openModal() {
    const modal = document.querySelector('.js-modal');
    const button = document.querySelectorAll('.js-modal-button');
    const closeModal = document.querySelector('.js-modal-close');

    if (button) {
      button.forEach(b => {
        b.addEventListener('click', ()=> {
          modal.classList.add('open');
        });
      });
    }
    if (closeModal) {
      closeModal.addEventListener('click', ()=> {
        modal.classList.remove('open');
      });
    }
  }

  function addBloodTestRow() {
    const container = document.getElementById('bloodTestContainer');
    const index = container.children.length;

    const row = document.createElement('div');
    row.classList.add('form__item', 'blood-test-row', 'form__item--flex');
    row.innerHTML = `
      <input class="form__input" type="text" name="blood_tests[${index}][test]" placeholder="Test Name" required>
      <input class="form__input" type="text" name="blood_tests[${index}][result]" placeholder="Result" required>
      <input class="form__input" type="text" name="blood_tests[${index}][reference_range]" placeholder="Reference Range">
      <select name="blood_tests[${index}][status]" required>
        <option value="">Status</option>
        <option value="Normal">Normal</option>
        <option value="Abnormal">Abnormal</option>
      </select>
      <button class="button button--white" type="button" onclick="this.parentElement.remove()">Remove</button>
    `;
    container.appendChild(row);
  }

  document.addEventListener('DOMContentLoaded', function () {
    const testTypeSelect = document.getElementById('test_type');

    // Save original names into data-name attributes
    document.querySelectorAll('.medication-section input, .imaging-section textarea').forEach(el => {
      el.setAttribute('data-name', el.getAttribute('name'));
    });

    testTypeSelect.addEventListener('change', function () {
      const selected = this.value;

      // Blood Test Section
      document.querySelector('.blood-test-section').style.display = selected === 'Blood Test' ? 'block' : 'none';

      const bloodTestName = document.querySelector('.js-blood-test-name');
      if (selected === 'Blood Test') {
        bloodTestName.setAttribute('name', bloodTestName.getAttribute('data-name'));
      } else {
        bloodTestName.removeAttribute('name');
      }

      // Medication Section
      const medSection = document.querySelector('.medication-section');
      const medInputs = medSection.querySelectorAll('input');
      if (selected === 'Medication') {
        medSection.style.display = 'block';
        medInputs.forEach(input => {
          input.setAttribute('name', input.getAttribute('data-name'));
        });
      } else {
        medSection.style.display = 'none';
        medInputs.forEach(input => input.removeAttribute('name'));
      }

      // Imaging Section
      const imagingSection = document.querySelector('.imaging-section');
      const findings = imagingSection.querySelector('.js-findings');
      const findingsName = imagingSection.querySelector('.js-findings-name');
      if (selected === 'Imaging') {
        imagingSection.style.display = 'block';
        findings.setAttribute('name', findings.getAttribute('data-name'));
        findingsName.setAttribute('name', findingsName.getAttribute('data-name'));
      } else {
        imagingSection.style.display = 'none';
        findings.removeAttribute('name');
        findingsName.removeAttribute('name');
      }
    });
  });

</script>
