<!-- PHP script to display the homepage -->
<?php 
$page_title = "Home";
include 'includes/header.php';
include 'includes/navigation.php';

$is_logged_in = isset($_SESSION['user']);
?>

<!-- Main View -->
<section class="main-view">
  <div class="container main-view__container">
    <div class="main-view__content">
      <h1 class="main-view__title">Expert Women's Healthcare for Every Stage of Life</h1>
      <p class="main-view__text">Santa Matilda Birthing and Family Planning Clinic provides comprehensive care with compassion, expertise, and a patient-first approach.</p>  
      <div class="main-view__buttons">
        <?php if ($is_logged_in): ?>
          <a class="button" href="./dashboard/" class="btn btn-primary btn-lg px-4 fw-medium">Dashboard</a>
        <?php else: ?>
          <a class="button" href="./register.php" class="btn btn-light btn-lg px-4 fw-medium">Sign Up</a>
        <?php endif; ?>
        <a class="button button--white" href="./contact.php" class="btn btn-outline-light btn-lg px-4">Contact</a>
      </div>         
    </div>
    <div class="main-view__content">
      <div class="main-view__image">
        <img src="./assets/img/santa-matilda-pic.jpg" alt="Women's Healthcare">
      </div>    
    </div>
  </div>
</section>

<!-- Services -->
<section class="services">
  <div class="container">
    <h2 class="title">Our Comprehensive Services</h2>
    <p class="text">Providing specialized care for women and families at every stage of life</p>
    <ul class="services__links">
      <li class="services__link">
        <a href="./services.php#care">
          <div class="services__link-icon">
            <img src="" alt="">
          </div>
          <h4 class="services__link-label">Obstetrics Care</h4>
          <p class="services__link-text">Comprehensive pregnancy care from prenatal to postnatal, ensuring the health of both mother and baby.</p>
          <div class="services__link-more">Learn More</div>
        </a>
      </li>
      <li class="services__link">
        <a href="./services.php#gynecology">
          <div class="services__link-icon">
            <img src="" alt="">
          </div>
          <h4 class="services__link-label">Gynecology Services</h4>
          <p class="services__link-text">Complete healthcare for women of all ages, from adolescence through menopause and beyond.</p>
          <div class="services__link-more">Learn More</div>
        </a>
      </li>
      <li class="services__link">
        <a href="./services.php#family">
          <div class="services__link-icon">
            <img src="" alt="">
          </div>
          <h4 class="services__link-label">Family Planning</h4>
          <p class="services__link-text">Expert guidance on contraception options and reproductive health planning tailored to your needs.</p>
          <div class="services__link-more">Learn More</div>
        </a>
      </li>
    </ul>
    
    <ul class="services__list">
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Safe Normal Delivery</h3>
        <p class="services__text">Expert care for a smooth childbirth experience in a comfortable setting</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Newborn Screening</h3>
        <p class="services__text">Comprehensive testing to detect health conditions early in newborns</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Maternal and Child Health</h3>
        <p class="services__text">Complete healthcare solutions for mothers and their children</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Prenatal Check-up</h3>
        <p class="services__text">Regular monitoring and care throughout your pregnancy journey</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Postnatal Check-up</h3>
        <p class="services__text">Ensuring mother and baby's health and well-being after delivery</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Ear Piercing</h3>
        <p class="services__text">Safe and hygienic ear piercing services for all ages</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Pap Smear</h3>
        <p class="services__text">Essential screening test for early detection of cervical cancer</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Pregnancy Test</h3>
        <p class="services__text">Quick and reliable pregnancy testing with professional guidance</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Family Planning</h3>
        <p class="services__text">Comprehensive counseling on various family planning options</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">IUD Insertion/Removal</h3>
        <p class="services__text">Expert IUD services provided by experienced healthcare professionals</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Pill Dispensing</h3>
        <p class="services__text">Convenient access to oral contraceptives with proper guidance</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Injectables</h3>
        <p class="services__text">Hormonal contraceptive injections administered by trained staff</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Condom</h3>
        <p class="services__text">Access to barrier contraceptives with educational resources</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Norplant</h3>
        <p class="services__text">Long-acting reversible contraceptive implant options</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Referral for BTL</h3>
        <p class="services__text">Information and referral services for Bilateral Tubal Ligation</p>
      </li>
      <li class="services__item">
        <div class=""><img src="" alt=""></div>
        <h3 class="services__label">Backup Physician & Referral</h3>
        <p class="services__text">Access to our network of specialists and partnered hospitals</p>
      </li>
    </ul>
  </div>
</section>
<section class="impact">
  <div class="container">
    <h2 class="title">Our Impact in Numbers</h2>
    <p class="text">For over a decade, we've been committed to providing exceptional care for women at every stage of life.</p>
    <ul class="impact__list">
    <li class="impact__item">
      <span class="impact__number">15+</span>
      <h4 class="impact__label">Years of Experience</h4>
      <p class="impact__text">Providing specialized women's healthcare since 2008</p>
    </li>
    <li class="impact__item">
      <span class="impact__number">5000+</span>
      <h4 class="impact__label">Satisfied Patients</h4>
      <p class="impact__text">Trusted by thousands of women across the region</p>
    </li>
    <li class="impact__item">
      <span class="impact__number">8+</span>
      <h3 class="impact__label">Expert Doctors</h3>
      <p class="impact__text">Board-certified specialists in women's health</p>
    </li>
    <li class="impact__item">
      <span class="impact__number">2500+</span>
      <h3 class="impact__label">Successful Births</h3>
      <p class="impact__text">Bringing new life into the world with care</p>
    </li>
  </ul>
  </div>
</section>
<section class="review">
  <div class="container">
    <h2 class="title">What Our Patients Say</h2>
    <p class="text">Hear from the women and families who have experienced our care</p>
    <ul class="review__list">
      <li class="review__item">
        <p class="review__text">"The care I received during my pregnancy was exceptional. The doctors were attentive, knowledgeable, and made me feel comfortable throughout my journey."</p>
        <p class="review__name">Maria Santos</p>
        <p class="review__label">Mother of two</p>
      </li>
      <li class="review__item">
        <p class="review__text">"Santa Matilda Clinic provided personalized care that made all the difference. Their family planning services helped us prepare for our growing family."</p>
        <p class="review__name">Juan and Ana Reyes</p>
        <p class="review__label">First-time parents</p>
      </li>
      <li class="review__item">
        <p class="review__text">"As someone with complicated gynecological issues, I've never felt more understood and well-cared for than at Santa Matilda. Their expertise is unmatched."</p>
        <p class="review__name">Elena Gonzales</p>
        <p class="review__label">Patient</p>
      </li>
  </ul>
  </div>
</section>
<section class="contact">
  <div class="container contact__container">
    <div class="contact__content">
      <h2 class="title title--left title--white">Ready to Book Your Appointment?</h2>
      <p class="text text--left text--white">Our team of expert doctors is ready to provide you with personalized care tailored to your unique needs. Schedule a consultation today and take the first step towards better health.</p>
      <div class="contact__button">
        <?php if (!isset($_SESSION['user'])) : ?>
          <a class="button button--white" href="./register.php">Book appointment</a>
        <?php endif; ?>
        <a class="button button--white" href="./contact.php">Contact Us</a>
      </div>
      <div class="contact__time">
        <div class="contact__time-wrap">
          <h4 class="contact__time-label">Clinic hours</h4>
          <p class="contact__time-text">Mon-Fri: 8am - 7pm<br>
            Sat: 9am - 5pm<br>
            Sun: Closed
          </p>
        </div>
        <div class="contact__time-wrap">
          <h4 class="contact__time-label">Location</h4>
          <p class="contact__time-text">353, Bunlo, Bocaue,<br>
            Bulacan, Philippines, 301
          </p>
        </div>
      </div>
    </div>
    <div class="contact__content">
      <h3 class="contact__why-title">Why Choose Us?</h3>
      <ul class="contact___why-list">
        <li class="contact__why-item">
          <div class="contact__why-text">
            <h5 class="contact__why-label">Specialized Care</h5>
            <p class="contact__why-text">Our doctors specialize in women's health across all life stages</p>
          </div>
        </li>
        <li class="contact__why-item">
          <div class="contact__why-text">
            <h5 class="contact__why-label">Modern Facilities</h5>
            <p class="contact__why-text">State-of-the-art equipment and comfortable environment</p>
          </div>
        </li>
        <li class="contact__why-item">
          <div class="contact__why-text">
            <h5 class="contact__why-label">Comprehensive Services</h5>
            <p class="contact__why-text">From routine check-ups to specialized treatments</p>
          </div>
        </li>
        <li class="contact__why-item">
          <div class="contact__why-text">
            <h5 class="contact__why-label">Patient-Centered Approach</h5>
            <p class="contact__why-text">We listen to your concerns and involve you in decisions</p>
          </div>
        </li>
      </ul>
    </div>
  </div>
</section>

<?php
include 'includes/footer.php';
?>
