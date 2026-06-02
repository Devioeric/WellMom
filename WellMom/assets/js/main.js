// /** Appointment Booking Modal */

// document.addEventListener('DOMContentLoaded', function () {
//   setupEventListeners();
// });

// function setupEventListeners() {
//   const bookAppointmentBtn = document.getElementById('book-appointment-btn');
//   const bookNowButtons = document.querySelectorAll('.book-now-btn');

//   if (bookAppointmentBtn) {
//     bookAppointmentBtn.addEventListener('click', openAppointmentModal);
//   }

//   bookNowButtons.forEach(btn => {
//     btn.addEventListener('click', openAppointmentModal);
//   });

//   const appointmentDate = document.getElementById('appointment-date');
//   if (appointmentDate) {
//     appointmentDate.addEventListener('change', function () {
//       populateTimeSlots(this.value);
//     });
//   }

//   const submitAppointment = document.getElementById('submit-appointment');
//   if (submitAppointment) {
//     submitAppointment.addEventListener('click', handleAppointmentSubmission);
//   }
// }

// function openAppointmentModal() {
//   const appointmentModal = new bootstrap.Modal(document.getElementById('appointmentModal'));
//   appointmentModal.show();

//   const appointmentDate = document.getElementById('appointment-date');
//   const today = new Date().toISOString().split('T')[0];
//   appointmentDate.setAttribute('min', today);
// }

// // Placeholder for time slot population
// function populateTimeSlots(date) {
//   const timeSelect = document.getElementById('appointment-time');
//   timeSelect.innerHTML = `
//     <option value="">Select a time</option>
//     <option value="09:00">09:00 AM</option>
//     <option value="10:00">10:00 AM</option>
//     <option value="11:00">11:00 AM</option>
//     <option value="14:00">02:00 PM</option>
//     <option value="15:00">03:00 PM</option>
//   `;
// }

// // Placeholder for appointment form submission
// function handleAppointmentSubmission() {
//   const form = document.getElementById('appointment-form');
//   if (!form.checkValidity()) {
//     form.reportValidity();
//     return;
//   }

//   // Example only – add actual form submission logic here
//   alert('Appointment booked successfully!');
//   bootstrap.Modal.getInstance(document.getElementById('appointmentModal')).hide();
// }

/** Navigation */
document.addEventListener('DOMContentLoaded', function () {
  const nav = document.querySelector('.js-nav');

  if (nav) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 10) {
        nav.classList.add('scrolled');
      } else {
        nav.classList.remove('scrolled');
      }
    });
  }
});
