<?php
include '../config/db.php';
$page_title = "User Management";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';

$user = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}

if ($user_role === 'patient') {
  header("Location: ../dashboard/");
  exit();
}

if ($user_role === 'doctors') {
  header("Location: ../dashboard/");
  exit();
}

if ($user_role === 'secretary') {
  header("Location: ../dashboard/");
  exit();
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
  if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
  }

  $user_id = intval($_POST['delete_user_id']);
  $conn->begin_transaction();

  try {
    $queries = [
      "DELETE FROM appointments WHERE patient_id = ?",
      "DELETE FROM blood_tests WHERE test_result_id = ?",
      "DELETE FROM invoices WHERE patient_id = ?",
      "DELETE FROM pregnancy_journeys WHERE user_id = ?",
      "DELETE FROM test_results WHERE patient_id = ?",
      "DELETE FROM doctors WHERE user_id = ?",
      "DELETE FROM secretary WHERE user_id = ?",
      "DELETE FROM patients WHERE user_id = ?",
      "DELETE FROM users WHERE id = ?",
    ];

    foreach ($queries as $query) {
      $stmtDelete = $conn->prepare($query);
      $stmtDelete->bind_param("i", $user_id);
      $stmtDelete->execute();
      $stmtDelete->close();
    }

    $conn->commit();
    \WellMom\Security\CSRF::rotate();
    header("Location: ../dashboard/user-management.php?deleted=1");
    exit();
  } catch (Throwable $e) {
    $conn->rollback();
    echo "Error deleting user.";
    exit();
  }
}
?>
<!-- Get All users(table) data  -->
<div class="user">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">
          <span>User Management</span>
        </h2>
        <p class="text text--left">Manage patients, doctors, and secretary</p>
      </div>
      <div class="dashboard__wrap">
        <div class="button js-modal-button">+ Add New User</div>
      </div>
    </div>
    <?php if (isset($_GET['restore']) && $_GET['restore'] == 1): ?>
      <p class="form__alert show" id="emailverification" data-aos="fade-up" data-aos-delay="0">Restore data successfully.</p>
    <?php endif; ?>
    <p class="form__alert" id="deletedMessage">Deleted successfully.</p>
    <p class="form__alert form__alert--error" id="errorMessage">Registered unsuccessful.</p>
    <div class="appointment__filter">
      <form method="GET">
        <select class="appointment__select js-filter-select" name="role" onchange="this.form.submit()">
          <option value="">All users</option>
          <option value="doctors" <?= (isset($_GET['role']) && $_GET['role'] === 'doctors') ? 'selected' : '' ?>>Doctors</option>
          <option value="secretary" <?= (isset($_GET['role']) && $_GET['role'] === 'secretary') ? 'selected' : '' ?>>Secretary</option>
          <option value="patient" <?= (isset($_GET['role']) && $_GET['role'] === 'patient') ? 'selected' : '' ?>>Patients</option>
        </select>
      </form>
    </div>
    <!-- Get All Doctor(role) -->
    <div class="user__content">
      <div class="records__wrap">
        <h2 class="title title--left title--small">All Users</h2>
        <p class="text text--left">List of all user accounts</p>
        <div style="overflow-x: auto;">
          <table class="records__table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $roleFilter = $_GET['role'] ?? '';

              if (!empty($roleFilter)) {
                  $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name, email, role FROM users WHERE role = ?");
                  $stmt->bind_param("s", $roleFilter);
              } else {
                  $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name, email, role FROM users");
              }
              $stmt->execute();
              $users = $stmt->get_result();

              while ($row = $users->fetch_assoc()):
                  $fullName = trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']);
              ?>
                <tr>
                  <td><?= htmlspecialchars($fullName) ?></td>
                  <td><?= htmlspecialchars($row['email']) ?></td>
                  <td><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
                  <td>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this user?');" style="display:inline;">
                      <?= \WellMom\Security\CSRF::field() ?>
                      <input type="hidden" name="delete_user_id" value="<?= $row['id'] ?>">
                      <button type="submit" class="button button--center button--white">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>


<!-- Modal Add new User -->
<div class="modal js-modal">
  <div class="container modal__container">
    <form class="form__content form__user-management" action="../config/add-new-user.php" method="POST" onsubmit="return validatePassword()">
      <?= \WellMom\Security\CSRF::field() ?>
      <div class="form__close js-close-details" style="grid-column: span 2 / span 2;">X</div>
      <h2 class="title" style="grid-column: span 2 / span 2;">Add New User</h2>
      <p class="text" style="grid-column: span 2 / span 2;">Create new user</p>
      <div class="form__item">
        <label class="form__label form__label--required">Role:</label>
        <select class="form__select" name="role">
          <option value="">Select Role</option>
          <option value="doctors">Doctor</option>
          <option value="patient">Patient</option>
          <option value="secretary">Secretary</option>
        </select>
        <p class="form__validation" id="roleError"></p>
      </div>

      <div class="form__item">
        <label class="form__label form__label--required">First Name:</label>
        <input class="form__input" type="text" name="first_name">
        <p class="form__validation" id="firstNameError"></p>
      </div>
      <div class="form__item">
        <label class="form__label">Middle Name:</label>
        <input class="form__input" type="text" name="middle_name">
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Last Name:</label>
        <input class="form__input" type="text" name="last_name">
        <p class="form__validation" id="lastnameError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Phone:</label>
        <input class="form__input" type="text" name="phone">
        <p class="form__validation" id="phoneError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Date of Birth:</label>
        <input class="form__input" type="date" name="date_of_birth" id="dobInput" max="">
        <p class="form__validation" id="dobError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">City/Municipality:</label>
        <select id="citySelect" name="city">
          <option value="" disabled selected>Select City/Municipality</option>
          <option value="Angat">Angat</option>
          <option value="Balagtas">Balagtas</option>
          <option value="Baliwag">Baliwag</option>
          <option value="Bocaue">Bocaue</option>
          <option value="Bulacan">Bulacan</option>
          <option value="Calumpit">Calumpit</option>
          <option value="Doña Remedios Trinidad">Doña Remedios Trinidad</option>
          <option value="Guiguinto">Guiguinto</option>
          <option value="Hagonoy">Hagonoy</option>
          <option value="Malolos">Malolos</option>
          <option value="Marilao">Marilao</option>
          <option value="Meycauayan">Meycauayan</option>
          <option value="Norzagaray">Norzagaray</option>
          <option value="Obando">Obando</option>
          <option value="Pandi">Pandi</option>
          <option value="Paombong">Paombong</option>
          <option value="Plaridel">Plaridel</option>
          <option value="San Ildefonso">San Ildefonso</option>
          <option value="San Miguel">San Miguel</option>
          <option value="San Rafael">San Rafael</option>
          <option value="Santa Maria">Santa Maria</option>
        </select>
        <p class="form__validation" id="cityError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Barangay:</label>
        <select class="form__select" name="barangay" id="barangaySelect" disabled>
          <option value="">Select Barangay</option>
        </select>
        <p class="form__validation" id="barangayError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Street:</label>
        <input class="form__input" type="text" name="street">
        <p class="form__validation" id="streetError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Zip Code:</label>
        <input class="form__input" type="text" name="zip_code">
        <p class="form__validation" id="zipError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Emergency Contact Name:</label>
        <input class="form__input" type="text" name="emergency_contact_name">
        <p class="form__validation" id="emergencyNameError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Emergency Contact Phone:</label>
        <input class="form__input" type="text" name="emergency_contact_phone">
        <p class="form__validation" id="emergencyPhoneError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Email:</label>
        <input class="form__input" type="email" name="email">
        <p class="form__validation" id="emailError"></p>
      </div>
      <div class="form__item">
        <label class="form__label form__label--required">Password:</label>
        <input class="form__input" type="password" name="password" id="password">
        <small>Password must be at least 8 characters, contain 1 uppercase, 1 number, and 1 symbol.</small>
        <p class="form__validation" id="passwordError"></p>
      </div>

      <button class="button button--center" type="submit" name="register_user" style="grid-column: span 2 / span 2">Register User</button>
    </form>
  </div>
</div>

<script>
  document.querySelector('.js-modal-button').addEventListener('click', function() {
    document.querySelector('.js-modal').classList.add('open');
  });

  document.querySelector('.js-close-details').addEventListener('click', function() {
    document.querySelector('.js-modal').classList.remove('open');
  });

  const params = new URLSearchParams(window.location.search);
  const errorMessage = document.getElementById('errorMessage');
  const successMessage = document.getElementById('successMessage');
  const deletedMessage = document.getElementById('deletedMessage');
  const restoreMessage = document.getElementById('restoreMessage');

  if (params.has('error')) {
    errorMessage.classList.add('show');
    // clean up the URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has(['success'])) {
    successMessage.classList.add('show');
    // clean up the URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has(['deleted'])) {
    deletedMessage.classList.add('show');
    // clean up the URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has(['restore'])) {
    restoreMessage.classList.add('show');
    // clean up the URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  const fileInput = document.getElementById("fileInput");
  const fileNameDisplay = document.getElementById("fileName");

  if (fileInput) {
    fileInput.addEventListener("change", function () {
      const fileName = this.files[0]?.name || "No file chosen";
      fileNameDisplay.textContent = fileName;
    });
  }

  function validatePassword() {
    let isValid = true;

    // Clear all previous error messages
    document.querySelectorAll('.form__validation').forEach(el => el.textContent = '');

    // Input values
    const role = document.querySelector('[name="role"]').value.trim();
    const fullName = document.querySelector('[name="first_name"]').value.trim();
    const lastName = document.querySelector('[name="last_name"]').value.trim();
    const phone = document.querySelector('[name="phone"]').value.trim();
    const dob = document.querySelector('[name="date_of_birth"]').value;
    const city = document.querySelector('[name="city"]').value.trim();
    const barangay = document.querySelector('[name="barangay"]').value.trim();
    const street = document.querySelector('[name="street"]').value.trim();
    const emergencyName = document.querySelector('[name="emergency_contact_name"]').value.trim();
    const emergencyPhone = document.querySelector('[name="emergency_contact_phone"]').value.trim();
    const email = document.querySelector('[name="email"]').value.trim();
    const password = document.getElementById('password').value.trim();
    const zip = document.querySelector('[name="zip_code"]').value.trim();

    // Name validation
    if (role.length < 2) {
      document.getElementById('roleError').textContent = 'Please enter your role.';
    }

    if (fullName.length < 2) {
      document.getElementById('firstNameError').textContent = 'Please enter your First name.';
      isValid = false;
    }

    if (lastName.length < 2) {
      document.getElementById('lastnameError').textContent = 'Please enter your Last name.';
      isValid = false;
    }

    if (!/^\d{10,11}$/.test(phone)) {
      document.getElementById('phoneError').textContent = 'Enter a valid phone number (10-11 digits).';
      isValid = false;
    }

    if (!dob) {
      document.getElementById('dobError').textContent = 'Please select your birthdate.';
      isValid = false;
    }

    if (barangay.length < 3) {
      document.getElementById('barangayError').textContent = 'barangay is required.';
      isValid = false;
    }

    if (city.length < 2) {
      document.getElementById('cityError').textContent = 'City is required.';
      isValid = false;
    }

    if (street.length < 2) {
      document.getElementById('streetError').textContent = 'Street is required.';
      isValid = false;
    }

    if (emergencyName.length < 2) {
      document.getElementById('emergencyNameError').textContent = 'Enter emergency contact name.';
      isValid = false;
    }

    if (!/^\d{10,11}$/.test(emergencyPhone)) {
      document.getElementById('emergencyPhoneError').textContent = 'Enter a valid emergency phone number.';
      isValid = false;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      document.getElementById('emailError').textContent = 'Enter a valid email address.';
      isValid = false;
    }

    if (!/^\d{4,5}$/.test(zip)) {
      document.getElementById('zipError').textContent = 'Enter a valid 4 or 5-digit ZIP code.';
      isValid = false;
    }

    // Password validation
    if (password.length < 8) {
      document.getElementById('passwordError').textContent = 'Password must be at least 8 characters.';
      isValid = false;
    } else if (!/^[A-Z]/.test(password)) {
      document.getElementById('passwordError').textContent = 'Password must start with an uppercase letter.';
      isValid = false;
    } else if (!/[0-9]/.test(password)) {
      document.getElementById('passwordError').textContent = 'Password must include at least one number.';
      isValid = false;
    } else if (!/[^A-Za-z0-9]/.test(password)) {
      document.getElementById('passwordError').textContent = 'Password must include at least one symbol.';
      isValid = false;
    }

    return isValid;
  }
  
  // Set max date of birth to today's date
  document.addEventListener("DOMContentLoaded", function () {
    const dobInput = document.getElementById("dobInput");
    const today = new Date().toISOString().split("T")[0];
    dobInput.max = today;
  });

  const barangaysByCity = {
    'Angat': [
      'Bagumbayan', 'Baliwag', 'Buenavista', 'Bulihan', 'Dulong Malabon',
      'Garita', 'Magumbali', 'Poblacion', 'San Lorenzo', 'San Miguel',
      'San Rafael', 'San Vicente', 'Santo Niño'
    ],
    'Balagtas': [
      'Bagbaguin', 'Bignay', 'Bustos', 'Mabolo', 'Poblacion I', 'Poblacion II',
      'San Jose', 'San Juan', 'San Miguel', 'San Roque', 'San Sebastian', 'Santa Rita'
    ],
    'Baliwag': [
      'Bagong Nayon', 'Bagong Barrio', 'Bambang', 'Calantipay', 'Concepcion',
      'Dampol 1st', 'Dampol 2nd', 'Makinabang', 'Matangtubig', 'Pagala',
      'Piel', 'Pinagbarilan', 'Poblacion', 'Sabang', 'San Jose', 'San Roque',
      'Santa Barbara', 'Santa Cruz', 'Santo Cristo', 'Santo Niño', 'Sulivan',
      'Tangos', 'Tarcan', 'Tilapayong'
    ],
    'Bocaue': [
      'Antipona', 'Bagumbayan', 'Bambang', 'Batia', 'Biñang 1st', 'Biñang 2nd',
      'Bolacan', 'Bunducan', 'Bunlo', 'Caingin', 'Duhat', 'Igulot', 'Lolomboy',
      'Poblacion', 'Sulucan', 'Taal', 'Tambobong', 'Turo', 'Wakas'
    ],
    'Bulacan': [
      'Balasing', 'Bayan-bayanan', 'Bocaue', 'Camachile', 'Duhat', 'Guinhawa',
      'Loma de Gato', 'Longos', 'Mag-asawang Sapa', 'Matatimbo', 'Pag-asa',
      'Poblacion', 'Pulilan', 'Santo Cristo'
    ],
    'Calumpit': [
      'Bagbaguin', 'Bambang', 'Batangan', 'Dampol 1st', 'Dampol 2nd',
      'Lumbac', 'Matayumtayum', 'Poblacion', 'San Juan', 'San Vicente',
      'Santa Maria', 'Taal'
    ],
    'Doña Remedios Trinidad': [
      'Bulacan', 'Dampol', 'Kaginhawaan', 'Maasim', 'Mapulang Lupa',
      'Manimla', 'Matingkis', 'Pulong San Isidro', 'San Rafael'
    ],
    'Guiguinto': [
      'Bagong Nayon', 'Balasing', 'Balubad', 'Duhat', 'Poblacion I',
      'Poblacion II', 'Poblacion III', 'Poblacion IV', 'San Roque', 'San Vicente'
    ],
    'Hagonoy': [
      'Bagbaguin', 'Balaw-Balaw', 'Baliwag', 'Bubulusan', 'Calicanto',
      'Dampol 1st', 'Dampol 2nd', 'Libas', 'Liozon', 'Poblacion',
      'San Jose', 'San Roque', 'Santa Rita', 'Tibag', 'Tulisan'
    ],
    'Malolos': [
      'Bagna', 'Balayong', 'Bulihan', 'Calero', 'Caingin', 'Dakila',
      'Guinhawa', 'Longos', 'Look 1st', 'Look 2nd', 'Mabolo', 'Matimbo',
      'Maysantol', 'Pamarawan', 'Panginay', 'Pinagbakahan', 'San Agustin',
      'San Gabriel', 'San Juan', 'San Pablo', 'San Pedro',
      'Santisima Trinidad', 'Santo Cristo', 'Santo Niño',
      'Sumapang Bata', 'Sumapang Matanda', 'Taal', 'Tikay', 'Tungkong Mangga'
    ],
    'Marilao': [
      'Bagumbayan', 'Dampol 1st', 'Dampol 2nd', 'Loma de Gato', 'Malanday',
      'Poblacion', 'San Jose', 'San Juan', 'San Miguel', 'San Roque',
      'Santa Rosa', 'Santo Cristo'
    ],
    'Meycauayan': [
      'Bagbaguin', 'Banga', 'Bulaon', 'Calvario', 'Iba', 'Loma de Gato',
      'Poblacion', 'Santa Cruz', 'San Jose', 'San Nicolas', 'San Pablo',
      'San Roque', 'Santa Monica', 'Taal'
    ],
    'Norzagaray': [
      'Bagumbayan', 'Balagtas', 'Bambang', 'Bayan', 'Calabasa', 'Camachile',
      'Dalig', 'Kalawakan', 'Lamesa', 'Mabini', 'Poblacion', 'San Isidro',
      'San Jose', 'San Rafael', 'Santo Niño', 'Tanawan', 'Tangkalan'
    ],
    'Obando': [
      'Balite', 'Binuangan', 'Libo', 'Obando Proper', 'Pulung Buhangin'
    ],
    'Pandi': [
      'Bagong Silang', 'Bubulusan', 'Calumpang', 'Labi', 'Lambakin', 'Mabolo',
      'Manggahan', 'Paligawan', 'Poblacion', 'San Juan', 'San Mateo', 'San Miguel',
      'San Roque', 'Santa Cruz', 'Santa Maria', 'Tibag', 'Tinajeros'
    ],
    'Paombong': [
      'Bagumbayan', 'Banlas', 'Batasan', 'Bulac', 'Isla', 'Poblacion',
      'San Juan', 'San Pedro', 'Santa Cruz', 'Santo Niño'
    ],
    'Plaridel': [
      'Bagong Silang', 'Bambang', 'Caalibangbangan', 'Dulong Bayan', 'Inaas',
      'Palimpe', 'Poblacion', 'San Francisco', 'San Isidro', 'Santa Cecilia',
      'Santa Rita', 'Santa Rosa', 'Santo Niño', 'Tabing Ilog'
    ],
    'San Ildefonso': [
      'Bagbaguin', 'Balaring', 'Banga', 'Bunga', 'Buliran', 'Bungad',
      'Mabini', 'Maysantol', 'Nangka', 'Poblacion', 'San Pedro', 'San Roque',
      'Santa Cruz', 'Santa Maria', 'Santo Niño', 'Tala'
    ],
    'San Miguel': [
      'Bagong Silang', 'Balatong', 'Bambang', 'Bonga Menor', 'Bulac',
      'Bungad', 'Dampol', 'Dulong Malabon', 'Hulo', 'Kalawakan', 'Mabini',
      'Malpoc', 'Manang', 'Poblacion', 'San Jose', 'San Juan', 'San Roque',
      'Santa Cruz', 'Santa Maria', 'Santo Niño'
    ],
    'San Rafael': [
      'Bagumbayan', 'Balimbing', 'Bayanihan', 'Bulac', 'Calabasa', 'Caniogan',
      'Gugo', 'Hulo', 'Lambakin', 'Liyang', 'Mabini', 'Malana', 'Maugat',
      'Poblacion', 'San Juan', 'San Roque', 'San Vicente', 'Santa Lucia',
      'Santa Maria', 'Santo Niño'
    ],
    'Santa Maria': [
      'Bagbaguin', 'Balasing', 'Bulo', 'Bungad', 'Bulusan', 'Calayaan',
      'Caniogan', 'Camachile', 'Duhat', 'Ibayo', 'Loma de Gato', 'Malanday',
      'Poblacion', 'San Jose', 'San Pedro', 'San Roque', 'Santa Rosa',
      'Santo Niño', 'Santo Tomas'
    ]
  };

  const citySelect = document.getElementById('citySelect');
  const barangaySelect = document.getElementById('barangaySelect');

  citySelect.addEventListener('change', function () {
    const selectedCity = this.value;

    // Reset and disable barangay select
    barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
    barangaySelect.disabled = true;

    if (selectedCity && barangaysByCity[selectedCity]) {
      const barangays = barangaysByCity[selectedCity];
      barangays.forEach(function (barangay) {
        const option = document.createElement('option');
        option.value = barangay;
        option.textContent = barangay;
        barangaySelect.appendChild(option);
      });
      barangaySelect.disabled = false;
    }
  });

</script>
