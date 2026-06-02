<?php 
$page_title = "Login";
include 'includes/header.php';
include 'includes/navigation.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user'])) {
  header("Location: ../dashboard/");
  exit();
}
?>
<div class="form">
  <div class="container form__container">
    <?php if (isset($_GET['verified']) && $_GET['verified'] == 1): ?>
      <p class="form__alert show" id="successMessage" data-aos="fade-up" data-aos-delay="0">Email is now verified. You may log in.</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'verify'): ?>
      <p class="form__alert form__alert--error show">Please verify your email before logging in.</p>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
      <p class="form__alert show" id="successMessage" data-aos="fade-up" data-aos-delay="0">Registered successfully.</p>
    <?php endif; ?>
    <?php if (isset($_GET['reset']) && $_GET['reset'] == 1): ?>
      <p class="form__alert show" id="resetMessage" data-aos="fade-up" data-aos-delay="0">Reset password successfully.</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
      <p class="form__alert form__alert--error show" id="errorMessage" data-aos="fade-up" data-aos-delay="0">Incorrect email or password.</p>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'locked'): ?>
      <p class="form__alert form__alert--error show">Too many failed attempts. Your account is temporarily locked. Please try again later.</p>
    <?php endif; ?>
    <div class="form__content" data-aos="fade-up" data-aos-delay="0">
      <h2 class="title">Welcome Back</h2>
      <p class="text">Sign in to access your account</p>
      <form class="form__form" id="" action="./config/login.php" method="POST" onsubmit="return validation()">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item">
          <label class="form__label" for="email">Email</label>
          <input class="form__input" type="email" name="email" value="<?= isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '' ?>" placeholder="email@example.com">
          <p class="form__validation" id="emailError"></p>
        </div>
        <div class="form__item">
          <label class="form__label" for="password">Password</label>
          <input class="form__input" type="password" name="password" value="<?= isset($_COOKIE['remember_password']) ? htmlspecialchars($_COOKIE['remember_password']) : '' ?>">
          <p class="form__validation" id="passwordError"></p>
          <a href="./forgot-password.php" class="form__link">Forgot password?</a>
        </div>
        <div class="form__item form__item--remember">
          <input type="checkbox" name="remember" id="remember" <?= isset($_COOKIE['remember_email']) ? 'checked' : '' ?>>
          <label class="form__label form__label--nm" for="remember">Remember me</label>
        </div>
        <button type="submit" class="button button--100">Sign In</button>
      </form>
      <div class="form__note">
        <p class="form__note-text">Don't have an account? <a href="./register.php">Sign up</a></p>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    
    if (params.has('verified')) {
    window.history.replaceState({}, document.title, window.location.pathname);
    }

    if (params.has('success')) {
    window.history.replaceState({}, document.title, window.location.pathname);
    }

    if (params.has('reset')) {
      window.history.replaceState({}, document.title, window.location.pathname);
    }

    if (params.has('error')) {
      window.history.replaceState({}, document.title, window.location.pathname);
    }

    window.validation = function () {
      let isValid = true;
      document.querySelectorAll('.form__validation').forEach(el => el.textContent = '');

      const email = document.querySelector('[name="email"]').value.trim();
      const password = document.querySelector('[name="password"]').value.trim();

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        document.getElementById('emailError').textContent = 'Enter a valid email address.';
        isValid = false;
      }

      if (password.length === 0) {
        document.getElementById('passwordError').textContent = 'Please enter your password.';
        isValid = false;
      } else if (password.length < 8) {
        document.getElementById('passwordError').textContent = 'Please enter a valid password.';
        isValid = false;
      }

      return isValid;
    };
  });
</script>

<?php
include 'includes/footer.php';
?>
