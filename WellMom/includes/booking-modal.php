<?php

// Include the database connection
include '../config/db.php';

// Fetch services from the database
$services = [];
$service_query = "SELECT id, name, price FROM services ORDER BY name ASC";
$service_stmt = $conn->prepare($service_query);
$service_stmt->execute();
$service_result = $service_stmt->get_result();
if ($service_result && $service_result->num_rows > 0) {
    while ($row = $service_result->fetch_assoc()) {
        $services[] = $row;
    }
}

// Determine user role
$user_role = $_SESSION['user_role'] ?? '';

// If user is not a patient, fetch patients for selection
$patients = [];
if ($user_role !== 'patient') {
    $patient_query = "
        SELECT 
            user_id, 
            CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name 
        FROM patients 
        ORDER BY full_name ASC";
        
    $patient_stmt = $conn->prepare($patient_query);
    $patient_stmt->execute();
    $patient_result = $patient_stmt->get_result();
    if ($patient_result && $patient_result->num_rows > 0) {
        while ($row = $patient_result->fetch_assoc()) {
            $patients[] = $row;
        }
    }
}
?>
<!-- Appointment Booking Modal -->
<div class="modal js-modal">
  <div class="container modal__container">
    <div class="form__content">
      <div class="form__close js-modal-close">X</div>
      <h2 class="title">Book an Appointment</h2>
      <p class="text">Fill up the form</p>
      <form class="form__form" action="../config/booking-appointment.php" method="POST">
        <?= \WellMom\Security\CSRF::field() ?>
        <!-- Service Selection -->
        <div class="form__item">
          <label class="form__label form__label--required" for="services">Appointment Type</label>
          <select name="services" required>
            <option value="">Select appointment type</option>
            <?php foreach ($services as $service): ?>
              <option value="<?= htmlspecialchars($service['id']) ?>"><?= htmlspecialchars($service['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="hidden" name="service_price" id="servicePrice" value="">
        </div>

        <!-- Doctor Selection -->
        <div class="form__item">
          <label class="form__label form__label--required" for="doctor_name">Select Doctor</label>
          <select name="doctor_name" required>
            <option value="">Select a doctor</option>
            <option value="Dr. Nely Esguerra Cuenca">Dr. Nely Esguerra Cuenca</option>
          </select>
        </div>

        <!-- Patient Selection -->
        <?php if ($user_role !== 'patient'): ?>
          <div class="form__item">
            <label class="form__label form__label--required" for="patient_id">Select Patient</label>
            <select name="patient_id" required>
              <option value="">Select a patient</option>
              <?php foreach ($patients as $patient): ?>
                <option value="<?= htmlspecialchars($patient['user_id']) ?>"><?= htmlspecialchars($patient['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php else: ?>
          <input type="hidden" name="patient_id" value="<?= htmlspecialchars($_SESSION['user']) ?>">
        <?php endif; ?>

        <!-- Date Selection -->
        <div class="form__item">
          <label class="form__label form__label--required" for="appointmentDate">Date</label>
          <input class="form__input" type="text" name="date" id="appointmentDate" placeholder="Select Date" required>
        </div>

        <!-- Time Selection -->
        <div class="form__item">
          <label class="form__label form__label--required" for="appointmentTime">Time</label>
          <select class="js-time" name="time" id="appointmentTime" required>
            <option value="">Select a time</option>
          </select>
        </div>

        <!-- Notes -->
        <div class="form__item">
          <label class="form__label" for="notes">Notes</label>
          <textarea name="notes" rows="3"></textarea>
        </div>

        <button type="submit" class="button button--100">Book Appointment</button>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const modal = document.querySelector('.js-modal');
  const buttons = document.querySelectorAll('.js-modal-button');
  const closeModal = document.querySelector('.js-modal-close');
  const timeSelect = document.querySelector('.js-time');

  const timeOptions = [
    { value: "09:00", label: "09:00 AM" },
    { value: "10:00", label: "10:00 AM" },
    { value: "11:00", label: "11:00 AM" },
    { value: "14:00", label: "02:00 PM" },
    { value: "15:00", label: "03:00 PM" }
  ];

  let bookedAppointments = {};
  let closureDates = [];

  function formatDateLocal(date) {
    const year = date.getFullYear();
    const month = ('0' + (date.getMonth() + 1)).slice(-2);
    const day = ('0' + date.getDate()).slice(-2);
    return `${year}-${month}-${day}`;
  }
  // Fetch closures and booked appointments
  fetch("../config/get-appointments-and-closures.php")
    .then(res => res.json())
    .then(data => {
      bookedAppointments = data.appointments;
      closureDates = data.closures.map(d => d.trim());

    flatpickr("#appointmentDate", {
      minDate: "today",
      dateFormat: "Y-m-d",
      disable: [
        function(date) {
          const day = date.getDay();
          const formatted = formatDateLocal(date);
          return day === 0 || day === 6 || closureDates.includes(formatted);
        }
      ],
      onChange: function (selectedDates, dateStr) {
        handleDateChange(dateStr);
      }
    });
  });

  function handleDateChange(selectedDate) {
    const timeSelect = document.querySelector('.js-time');
    const timeOptions = [
      { value: "09:00", label: "09:00 AM" },
      { value: "10:00", label: "10:00 AM" },
      { value: "11:00", label: "11:00 AM" },
      { value: "14:00", label: "02:00 PM" },
      { value: "15:00", label: "03:00 PM" }
    ];

    timeSelect.innerHTML = '<option value="">Select a time</option>';
    timeSelect.disabled = false;

    const bookedTimes = bookedAppointments[selectedDate] || [];

    if (bookedTimes.length >= timeOptions.length) {
      // All slots are booked
      alert("All time slots for this date are fully booked.");
      timeSelect.disabled = true;
      return;
    }

    timeOptions.forEach(opt => {
      const option = document.createElement('option');
      option.value = opt.value;
      option.textContent = opt.label;
      if (bookedTimes.includes(opt.value)) {
        option.disabled = true;
      }
      timeSelect.appendChild(option);
    });
  }

  // Modal logic
  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      modal.classList.add('open');
    });
  });

  closeModal.addEventListener('click', () => {
    modal.classList.remove('open');
  });

  const serviceSelect = document.querySelector('select[name="services"]');
  const servicePriceInput = document.getElementById('servicePrice');

  serviceSelect.addEventListener('change', () => {
    const selectedOption = serviceSelect.selectedOptions[0];
    const price = selectedOption.getAttribute('data-price') || '';
    servicePriceInput.value = price;
  });
});
</script>
