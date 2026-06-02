<?php 
$page_title = "Contact Us";
include 'includes/header.php';
include 'includes/navigation.php';
?>
<div class="contact-block">
  <div class="container">
    <div class="contact__section">
      <h2 class="title title--left">Contact Us</h2>
      <p class="text text--left">We're here to help and answer any questions you may have</p>
    </div>
    <p class="form__alert" id="successMessage">Email Sent.</p>
    <p class="form__alert" id="errorMessage">Email Sent Error.</p>
    <div class="contact__container">
      <div class="contact-form">
        <h3 class="title--small title--left">Get in touch</h3>
        <form class="form__form" action="./config/contact-send.php" method="POST">
          <div class="form__item">
            <label class="form__label" for="fullName">Full Name</label>
            <input class="form__input" type="text" name="fullName" value="<?= isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '' ?>" placeholder="Enter your full name" required>
          </div>
          <div class="form__item">
            <label class="form__label" for="email">Email</label>
            <input class="form__input" type="email" name="email" value="<?= isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '' ?>" placeholder="Enter your Email" required>
          </div>
          <div class="form__item">
            <label class="form__label" for="phoneNumber">Phone Number</label>
            <input class="form__input" type="text" name="phoneNumber" value="<?= isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '' ?>" placeholder="Enter your Phone number" required>
          </div>
          <div class="form__item">
            <label class="form__label" for="message">Message</label>
            <input class="form__input" type="textarea" name="message" value="<?= isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '' ?>" placeholder="Enter a message" required>
          </div>
          <button type="submit" class="button button--100">Send Message</button>
        </form>
      </div>
      <div class="clinic__info">
        <div>
          <ul class="contactInfo__list">
            <li class="contactInfo__item">
              <div class=""><img src="" alt=""></div>
              <h3 class="contactInfo__label">Our Location</h3>
              <p class="contactInfo__text">123 Healthcare Blvd, San Jose City, <br>Bulacan, Philippines</p>
            </li>
          </ul>
        </div>
        <div>
          <ul class="contactInfo__list">
            <li class="contactInfo__item">
              <div class=""><img src="" alt=""></div>
              <h3 class="contactInfo__label">Phone Numbers</h3>
              <p class="contactInfo__text">Main Line: +63 (44) 123 4567</p>
              <p class="contactInfo__text">Emergency: +63 (44) 987 6543</p>
            </li>
          </ul>
        </div>
        <div>
          <ul class="contactInfo__list">
            <li class="contactInfo__item">
              <div class=""><img src="" alt=""></div>
              <h3 class="contactInfo__label">Email Addresses</h3>
              <p class="contactInfo__text">General Inquiries: info@santamatilda.ph</p>
              <p class="contactInfo__text">Appointments: appointments@santamatilda.ph</p>
            </li>
          </ul>
        </div>
        <div>
          <ul class="contactInfo__list">
            <li class="contactInfo__item">
              <div class=""><img src="" alt=""></div>
              <h3 class="contactInfo__label">Hours of Operation</h3>
              <p class="contactInfo__text">Monday - Friday: 8:00 AM - 6:00 PM</p>
              <p class="contactInfo__text">Saturday: 8:00 AM - 12:00 PM</p>
              <p class="contactInfo__text">Sunday: Closed</p>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  const params = new URLSearchParams(window.location.search);
  const errorMessage = document.getElementById('errorMessage');
  const successMessage = document.getElementById('successMessage');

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
  
</script>

<!-- Footer Section -->
<?php
include 'includes/footer.php';
?>
