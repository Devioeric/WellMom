<!-- Reschedule Appointment Modal -->
<div class="modal js-modal-resched">
  <div class="container modal__container">
    <div class="form__content">
      <div class="form__close js-modal-close-resched">X</div>
      <h2 class="title">Reschedule Appointment</h2>
      <p class="text">Fill up the form</p>
      <form class="form__form" action="../config/reschedule-appointment.php" method="POST">
        <div class="form__item">
          <label class="form__label form__label--required" for="new_date">Date</label>
          <input class="form__input js-date-resched" type="date" name="new_date" required>
        </div>
        <div class="form__item">
          <label class="form__label form__label--required" for="new_time">Time</label>
          <select class="js-time-resched" name="new_time" required>
            <option value="">Select a time</option>
          </select>
        </div>
        <input type="hidden" name="appointment_id" class="js-appointment-id">
        <input type="hidden" name="reschedule_appointment" value="1">
        <button type="submit" class="button button--100">Reschedule Appointment</button>
      </form>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.querySelector('.js-modal-resched');
  const closeModal = document.querySelector('.js-modal-close-resched');
  const appointmentIdField = document.querySelector('.js-appointment-id');
  const dateInput = document.querySelector('.js-date-resched');
  const timeSelect = document.querySelector('.js-time-resched');

  let closureDates = [];
  let appointmentData = {};

  // Set today's date as minimum
  const today = new Date().toISOString().split('T')[0];
  dateInput.setAttribute('min', today);

  // Fetch closure dates + booked appointments once
  fetch('../config/get-appointments-and-closures.php')
    .then(res => res.json())
    .then(data => {
      closureDates = data.closures;
      appointmentData = data.appointments;
    });

  // Open modal with pre-filled data
  document.querySelectorAll('.js-modal-button-resched').forEach(button => {
    button.addEventListener('click', () => {
      const appointmentId = button.dataset.id;
      const appointmentDate = button.dataset.date;
      const appointmentTime = button.dataset.time;

      appointmentIdField.value = appointmentId;
      dateInput.value = appointmentDate;

      populateTimeOptions(appointmentDate, appointmentTime);
      modal.classList.add('open');
    });
  });

  // Close modal
  closeModal.addEventListener('click', () => {
    modal.classList.remove('open');
  });

  // Change time options when date changes
  dateInput.addEventListener('change', () => {
    const selectedDate = dateInput.value;

    if (closureDates.includes(selectedDate)) {
      alert('The clinic is closed on this date.');
      dateInput.value = '';
      timeSelect.innerHTML = '<option value="">Select a time</option>';
      return;
    }

    populateTimeOptions(selectedDate, null);
  });

  function populateTimeOptions(selectedDate, currentTime) {
    const times = ['09:00', '10:00', '11:00', '14:00', '15:00'];
    const booked = appointmentData[selectedDate] || [];

    timeSelect.innerHTML = '<option value="">Select a time</option>';

    times.forEach(time => {
      const option = document.createElement('option');
      option.value = time;
      option.textContent = formatTime(time);

      if (booked.includes(time) && time !== currentTime) {
        option.disabled = true;
      }

      if (time === currentTime) {
        option.selected = true;
      }

      timeSelect.appendChild(option);
    });
  }

  function formatTime(time) {
    const [h, m] = time.split(':').map(Number);
    const suffix = h >= 12 ? 'PM' : 'AM';
    const hour = h % 12 || 12;
    return `${hour}:${m.toString().padStart(2, '0')} ${suffix}`;
  }
});
</script>
