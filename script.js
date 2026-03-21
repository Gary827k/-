const bookingForm = document.getElementById('bookingForm');
const formMessage = document.getElementById('formMessage');

bookingForm?.addEventListener('submit', (event) => {
  event.preventDefault();

  const formData = new FormData(bookingForm);
  const name = formData.get('name');
  const date = formData.get('date');
  const guests = formData.get('guests');

  formMessage.textContent = `謝謝您，${name}！已收到 ${date} ${guests} 的訂位需求，我們會盡快與您聯繫確認。`;
  bookingForm.reset();
});
