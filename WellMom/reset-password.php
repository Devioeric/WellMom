<?php

declare(strict_types=1);

$page_title = 'Reset Password';
include 'includes/header.php';
include 'includes/navigation.php';

if (isset($_SESSION['user'])) {
    header('Location: ../dashboard/');
    exit();
}

$token = trim((string)($_GET['token'] ?? ''));
if ($token === '') {
    echo "<p class='form__alert form__alert--error'>Invalid or missing token.</p>";
    exit();
}
?>

<div class="form">
  <div class="container form__container">
    <?php if (isset($_GET['error']) && $_GET['error'] === 'weak'): ?>
      <p class="form__alert form__alert--error show">Password must be at least 8 characters with an uppercase letter, number, and symbol.</p>
    <?php endif; ?>
    <p class="form__alert" id="resetsMessage">Reset your password below.</p>
    <div class="form__content">
      <h2 class="title title--left">Enter New Password</h2>
      <form class="form__form" action="./config/reset-password.php" method="POST">
        <?= \WellMom\Security\CSRF::field() ?>
        <div class="form__item">
          <label class="form__label" for="password">New Password</label>
          <input class="form__input" type="password" name="password" required>
        </div>
        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="button button--100">Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

