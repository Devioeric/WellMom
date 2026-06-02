<?php 
$page_title = "Register";
include 'includes/header.php';
include 'includes/navigation.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user'])) {
  header("Location: ../dashboard/");
  exit();
}
?>

<div class="form">
  <div class="container form__container form__register">
    <?php if (isset($_GET['exist'])): ?>
      <p class="form__alert form__alert--error show">This email is already Exist.</p>
    <?php endif; ?>
    <?php if (isset($_GET['sent']) && $_GET['sent'] == 1): ?>
      <p class="form__alert show" id="successMessage">Email has been sent. Verify your email account.</p>
    <?php endif; ?>
    <div class="form__content" data-aos="fade-up" data-aos-delay="0">
      <h2 class="title">Create an account</h2>
      <p class="text">Sign up to access our services</p>
      <form class="form__form form__form--grid form__form-register" id="" action="./config/register.php" method="POST" onsubmit="return validatePassword()">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item" style="grid-column: span 2 / span 2;">
          <label class="form__label form__label--required" for="fullName">Full Name</label>
          <div class="form__input-flex">
            <input class="form__input" type="text" name="first_name" placeholder="First name">
            <input class="form__input" type="text" name="middle_name" placeholder="Middle name">
            <input class="form__input" type="text" name="last_name" placeholder="Last name">
          </div>
          <p class="form__validation" id="fullNameError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="phone">Phone number</label>
          <input class="form__input" type="text" name="phone" placeholder="09123456789">
          <p class="form__validation" id="phoneError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="date_of_birth">Date of birth</label>
          <input class="form__input" type="date" name="date_of_birth" id="dobInput" max="">
          <p class="form__validation" id="dobError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="address">Address</label>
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
          <label class="form__label form__label--required" for="city" style="opacity: 0;">City</label>
          <select class="form__select" name="barangay" id="barangaySelect" disabled>
            <option value="">Select Barangay</option>
          </select>
          <p class="form__validation" id="barangayError"></p>
        </div>
        <div class="form__item">
          <input class="form__input" type="text" name="street" placeholder="Street">
          <p class="form__validation" id="streetError"></p>
        </div>
        <div class="form__item">
          <input class="form__input" type="text" name="zip_code" placeholder="Zip Code">
          <p class="form__validation" id="zipError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="emergency_contact_name">Emergency Contact</label>
          <input class="form__input" type="text" name="emergency_contact_name" placeholder="Emergency Contact Name">
          <p class="form__validation" id="emergencyNameError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="emergency_contact_phone" style="opacity: 0;">Emergency Contact Phone</label>
          <input class="form__input" type="text" name="emergency_contact_phone" placeholder="Emergency Contact Phone">
          <p class="form__validation" id="emergencyPhoneError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="email">Email</label>
          <input class="form__input" type="email" name="email" placeholder="email@example.com">
          <p class="form__validation" id="emailError"></p>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="password">Password</label>
          <input class="form__input" id="password" type="password" name="password"  placeholder="Password must be at least 8 characters with Atleast One Uppercase, Symbol & Number.">
          <p class="form__validation" id="passwordError"></p>
        </div>
        <button style="grid-column: span 2 / span 2;" type="submit" class="button button--100">Sign Up</button>
      </form>
      <div class="form__note">
        <p class="form__note-text">Already have an account? <a href="./login.php">Sign in</a></p>
      </div>
    </div>
  </div>
</div>
<script>
  const params = new URLSearchParams(window.location.search);

  if (params.has('exist')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  function validatePassword() {
    let isValid = true;

    // Clear all previous error messages
    document.querySelectorAll('.form__validation').forEach(el => el.textContent = '');

    // Input values
    const firstName = document.querySelector('[name="first_name"]').value.trim();
    const lastName = document.querySelector('[name="last_name"]').value.trim();
    const phone = document.querySelector('[name="phone"]').value.trim();
    const dob = document.querySelector('[name="date_of_birth"]').value;
    const barangay = document.querySelector('[name="barangay"]').value.trim();
    const city = document.querySelector('[name="city"]').value.trim();
    const street = document.querySelector('[name="street"]').value.trim();
    const emergencyName = document.querySelector('[name="emergency_contact_name"]').value.trim();
    const emergencyPhone = document.querySelector('[name="emergency_contact_phone"]').value.trim();
    const email = document.querySelector('[name="email"]').value.trim();
    const password = document.getElementById('password').value.trim();
    const zip = document.querySelector('[name="zip_code"]').value.trim();

    // Name validation
    if (firstName.length < 2) {
      document.getElementById('fullNameError').textContent = 'First name and Last name is required.';
      isValid = false;
    }

    if (lastName.length < 2) {
      document.getElementById('fullNameError').textContent = 'First name and Last name is required.';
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
      document.getElementById('barangayError').textContent = 'Barangay is required.';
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

  // Set max date of birth to today's date
  document.addEventListener("DOMContentLoaded", function () {
    const dobInput = document.getElementById("dobInput");
    const today = new Date().toISOString().split("T")[0];
    dobInput.max = today;
  });

</script>
<?php
include 'includes/footer.php';
?>