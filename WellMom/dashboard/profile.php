<?php
include '../config/db.php';
include '../includes/dashboard-header.php';
$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
$page_title = "My Profile";
include '../includes/dashboard-navigation.php';

if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}

$user_id = $_SESSION['user'];

// Fetch patient data
if ($user_role === 'patient') {
  $stmt = $conn->prepare("SELECT * FROM patients WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $info = $result->fetch_assoc();
}
if ($user_role === 'doctors') {
  $stmt = $conn->prepare("SELECT * FROM doctors WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $info = $result->fetch_assoc();
}
if ($user_role === 'admin') {
  $stmt = $conn->prepare("SELECT * FROM admin WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $info = $result->fetch_assoc();
}
if ($user_role === 'secretary') {
  $stmt = $conn->prepare("SELECT * FROM secretary WHERE user_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $info = $result->fetch_assoc();
}
?>

<div class="profile">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">My Profile</h2>
        <p class="text text--left">Manage your profile information</p>
      </div>
      <div class="dashboard__wrap">
        <div class="button js-button">+ Edit Profile</div>
      </div>
    </div>
    <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
      <p class="form__alert show">Profile is now updated.</p>
    <?php endif; ?>
    <?php if (isset($_GET['password']) && $_GET['password'] == 'verification_sent'): ?>
      <p class="form__alert show">Check you email to verify you account for changing password.</p>
    <?php endif; ?>
    <?php if (isset($_GET['verify']) && $_GET['verify'] == 'success'): ?>
      <p class="form__alert show" id="emailverification" data-aos="fade-up" data-aos-delay="0">Email is now verified!</p>
    <?php endif; ?>
    <?php if (isset($_GET['emailverification']) && $_GET['emailverification'] == 'sent'): ?>
      <p class="form__alert show" data-aos="fade-up" data-aos-delay="0">Email Verification Sent!</p>
    <?php endif; ?>
    <?php if (isset($_GET['password']) && $_GET['password'] == 'changed_success'): ?>
      <p class="form__alert form__alert--success show">Password Changed Successfully.</p>
    <?php endif; ?>
    <?php if (isset($_GET['password']) && $_GET['password'] == 'invalid_token'): ?>
      <p class="form__alert form__alert--success show">Failed! Please try again!</p>
    <?php endif; ?>
    <?php if (isset($_GET['password']) && $_GET['password'] == 'invalid_format'): ?>
      <p class="form__alert form__alert--error show">Invalid password!</p>
    <?php endif; ?>
    <div class="profile__content">
      <div class="profile__wrap">
        <h2 class="title title--left">Personal Information</h2>
        <ul class="profile__list">
        <li class="profile__item">
          <span class="profile__label">Name:</span>
          <p class="profile__text">
            <?php
              $firstName = htmlspecialchars($info['first_name'] ?? '');
              $middleName = $info['middle_name'] ?? '';
              $middleInitial = $middleName ? strtoupper($middleName[0]) . '.' : '';
              $lastName = htmlspecialchars($info['last_name'] ?? '');

              echo "{$firstName} {$middleInitial} {$lastName}";
            ?>
          </p>
        </li>
          <li class="profile__item">
            <span class="profile__label">Email:</span>
            <p class="profile__text"><?= htmlspecialchars($info['email']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Phone Number:</span>
            <p class="profile__text"><?= htmlspecialchars($info['phone']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Date Of birth:</span>
            <p class="profile__text"><?= htmlspecialchars($info['date_of_birth']) ?? '' ?></p>
          </li>
        </ul>
      </div>
      <div class="profile__wrap">
        <h2 class="title title--left">Change Password</h2>
        <p class="text text--left">you can manage your account password</p>
        <div class="profile__button">
          <div class="button" id="changePasswordBtn">Change Password</div>
        </div>
        <!-- Email Form -->


        <!-- Password Form -->
        <form class="form__form" id="passwordForm" action="../config/change-password.php" method="POST" style="display: none;">
          <?= \WellMom\Security\CSRF::field() ?>
          <div class="form__item">
            <label class="form__label form__label--required" for="password">New Password</label>
            <input class="form__input" type="password" name="password" >
          </div>
          <input type="hidden" value="<?php echo $user_id?>" name="id" required>
          <p style="font-size: 1rem; margin-bottom: 10px;">Password must be at least 8 characters with atleast One Uppercase, Symbol & Number.</p>
          <button class="button button--100" type="submit">Submit</button>
        </form>
      </div>
      <div class="profile__wrap">
        <h2 class="title title--left">Address Information</h2>
        <ul class="profile__list">
          <li class="profile__item">
            <span class="profile__label">City:</span>
            <p class="profile__text"><?= htmlspecialchars($info['city']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Barangay:</span>
            <p class="profile__text"><?= htmlspecialchars($info['barangay']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Street:</span>
            <p class="profile__text"><?= htmlspecialchars($info['street']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Zip Code:</span>
            <p class="profile__text"><?= htmlspecialchars($info['zip_code']) ?? '' ?></p>
          </li>
        </ul>
      </div>
      <div class="profile__wrap">
        <h2 class="title title--left">Emergency Contact Information</h2>
        <ul class="profile__list">
          <li class="profile__item">
            <span class="profile__label">Emergency Contact Name:</span>
            <p class="profile__text"><?= htmlspecialchars($info['emergency_contact_name']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Emergency Contact Number:</span>
            <p class="profile__text"><?= htmlspecialchars($info['emergency_contact_phone']) ?? '' ?></p>
          </li>
          <li class="profile__item">
            <span class="profile__label">Status:</span>
            <p class="profile__text"><?= htmlspecialchars($info['status']) ?? '' ?></p>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="modal js-modal">
  <div class="container">
    <div class="form__content">
      <div class="form__close js-modal-close">X</div>
      <h2 class="title">Edit Profile</h2>
      <p class="text">Manage Your Profile</p>
      <form class="form__form form__form--grid" action="../config/edit-profile.php" method="POST">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__wrap">
          <div class="form__item">
            <label class="form__label form__label--required" for="full_name">Full name:</label>
            <div class="form__input-flex">
              <input class="form__input" type="text" name="first_name" value="<?= htmlspecialchars($info['first_name'] ?? '') ?>" placeholder="First name">
              <input class="form__input" type="text" name="middle_name" value="<?= htmlspecialchars($info['middle_name'] ?? '') ?>" placeholder="Middle name">
              <input class="form__input" type="text" name="last_name" value="<?= htmlspecialchars($info['last_name'] ?? '') ?>" placeholder="Last name">
            </div>
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="email">Email:</label>
            <input class="form__input" type="text" name="email" value="<?= htmlspecialchars($info['email']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="phone">Phone number:</label>
            <input class="form__input" type="text" name="phone" value="<?= htmlspecialchars($info['phone']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="date_of_birth">Date Of Birth:</label>
            <input class="form__input" type="date" name="date_of_birth" value="<?= htmlspecialchars($info['date_of_birth']) ?? '' ?>"  id="dobInput" max="">
          </div>
        </div>
        <div class="form__wrap">
          <div class="form__item">
            <label class="form__label form__label--required" for="city">City:</label>
            <input class="form__input" type="text" name="city" value="<?= htmlspecialchars($info['city']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="barangay">Barangay:</label>
            <input class="form__input" type="text" name="barangay" value="<?= htmlspecialchars($info['barangay']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="street">Street:</label>
            <input class="form__input" type="text" name="street" value="<?= htmlspecialchars($info['street']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="zip_code">Zip Code:</label>
            <input class="form__input" type="text" name="zip_code" value="<?= htmlspecialchars($info['zip_code']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="emergency_contact_name">Emergency Contact Name:</label>
            <input class="form__input" type="text" name="emergency_contact_name" value="<?= htmlspecialchars($info['emergency_contact_name']) ?? '' ?>" >
          </div>
          <div class="form__item">
            <label class="form__label form__label--required" for="emergency_contact_phone">Emergency Contact Number:</label>
            <input class="form__input" type="text" name="emergency_contact_phone" value="<?= htmlspecialchars($info['emergency_contact_phone']) ?? '' ?>" >
          </div>
        </div>
        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user']?>">
        <button type="submit" class="button button--100" style="grid-column: span 2 / span 2;">Update profile</button>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    openEditModal();


    document.getElementById('changePasswordBtn').addEventListener('click', function () {
      document.getElementById('passwordForm').style.display = 'block';
      document.getElementById('emailForm').style.display = 'none';
    });

    // const params = new URLSearchParams(window.location.search);
    // const emailChanged = document.getElementById('emailChanged');
    // const passwordChanged = document.getElementById('passwordChanged');
    // const emailexist = document.getElementById('emailexist');
    // const updated = document.getElementById('updated');

    // if (params.has('emailchanged')) {
    //   emailChanged.classList.add('show');
    //   // clean up the URL
    //   window.history.replaceState({}, document.title, window.location.pathname);
    // }

    // if (params.has('exist')) {
    //   emailexist.classList.add('show');
    //   // clean up the URL
    //   window.history.replaceState({}, document.title, window.location.pathname);
    // }

    // if (params.has('passwordChanged')) {
    //   passwordChanged.classList.add('show');
    //   // clean up the URL
    //   window.history.replaceState({}, document.title, window.location.pathname);
    // }

    // if (params.has('updated')) {
    //   updated.classList.add('show');
    //   // clean up the URL
    //   window.history.replaceState({}, document.title, window.location.pathname);
    // }
  });

  function openEditModal() {
    const button = document.querySelector('.js-button');
    const modal = document.querySelector('.js-modal');
    const close = document.querySelector('.js-modal-close');

    if (button) {
      button.addEventListener('click', ()=> {
        modal.classList.add('open')
      });
    }

    if (close) {
      close.addEventListener('click', ()=> {
        modal.classList.remove('open')
      });
    }
  }

  const params = new URLSearchParams(window.location.search);

  if (params.has('updated')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('password')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('emailverification')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('verify')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  // Set max date of birth to today's date
  document.addEventListener("DOMContentLoaded", function () {
    const dobInput = document.getElementById("dobInput");
    const today = new Date().toISOString().split("T")[0];
    dobInput.max = today;
  });
  
</script>
