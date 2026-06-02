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
    <p class="form__alert" id="successMessage">Email Sent Successfully.</p>
    <div class="form__content">
      <h2 class="title title--left">Reset Password</h2>
      <p class="text text--left">Enter your email address and we'll send you a link to reset your password.</p>
      <form class="form__form" id="" action="./config/forgot-password.php" method="POST">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item">
          <label class="form__label" for="email">Email</label>
          <input class="form__input" type="email" name="email" required>
        </div>
        <button type="submit" class="button button--100 button--m10">Send Reset Link</button>
      </form>
      <a class="button button--white button--100" href="./login.php">Back to Login</a>
    </div>
  </div>
</div>

<script>
  const params = new URLSearchParams(window.location.search);
  const successMessage = document.getElementById('successMessage');

  if (params.has(['success'])) {
    successMessage.classList.add('show');
    // clean up the URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }
</script>
