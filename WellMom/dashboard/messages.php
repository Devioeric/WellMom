<?php
include '../config/db.php';
$page_title = "Messages";
include '../includes/dashboard-header.php';
include '../includes/dashboard-navigation.php';

$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ./login.php"); // Or wherever your login page is
  exit();
}
?>

<div class="messages">
  <div class="container">
    <div class="messages__content">
      <div class="messages__wrap">
        <h2 class="title">Users</h2>
        <ul class="messages__users" id="userList">
          
        </ul>
      </div>
      <div class="messages__window">
        <div class="messages__message" id="chatMessages"></div>
        <div class="messages__inputs">
          <input class="messages__input" type="text" id="messageInput" placeholder="Type your message...">
          <button class="button" id="sendMessageBtn">Send</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  const CURRENT_USER_ID = <?= json_encode($user_id ?? 0) ?>;
  const CSRF_TOKEN = <?= json_encode(\WellMom\Security\CSRF::generate()) ?>;
  let selectedUserId = null;

  // Fetch users
  fetch('../config/get_users.php')
    .then(res => res.json())
    .then(users => {
      const userList = document.getElementById('userList');
      userList.innerHTML = ''; // Clear existing

      users.forEach(user => {
        const div = document.createElement('div');
        div.classList.add('messages__user');
        div.dataset.id = user.id;
        div.style.cursor = "pointer";

        div.innerHTML = `
          ${user.fullName} (${user.role})
          ${user.unread_count > 0 ? `<span class="notif-dot">${user.unread_count}</span>` : ''}
        `;

        div.addEventListener('click', () => {
          // Remove highlight from all
          document.querySelectorAll('.messages__user').forEach(el => el.classList.remove('active'));
          // Add highlight to selected
          div.classList.add('active');
          selectedUserId = user.id;
          loadMessages();
          // Remove notification dot
          div.querySelector('.notif-dot')?.remove();
        });

        userList.appendChild(div);
      });
    });

  // Load chat messages
  function loadMessages() {
    fetch('../config/get_messages.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'receiver_id=' + encodeURIComponent(selectedUserId) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(res => res.json())
    .then(messages => {
      const chatMessages = document.getElementById('chatMessages');
      chatMessages.innerHTML = '';
      messages.forEach(msg => {
        const div = document.createElement('div');
        div.classList.add('messages__chat');
        div.classList.add(msg.sender_id == CURRENT_USER_ID ? 'you' : 'other');

        const messageText = document.createElement('div');
        messageText.textContent = msg.message;

        const timestamp = document.createElement('div');
        const time = new Date(msg.timestamp);
        const hours = time.getHours() % 12 || 12;
        const minutes = time.getMinutes().toString().padStart(2, '0');
        const ampm = time.getHours() >= 12 ? 'PM' : 'AM';
        timestamp.textContent = `${hours}:${minutes} ${ampm}`;
        timestamp.classList.add('messages__timestamp');

        div.appendChild(messageText);
        div.appendChild(timestamp);
        chatMessages.appendChild(div);
      });
      chatMessages.scrollTop = chatMessages.scrollHeight;
    });
  }

  // Send message
  document.getElementById('sendMessageBtn').addEventListener('click', () => {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    if (!message || !selectedUserId) return;

    fetch('../config/send_messages.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'receiver_id=' + encodeURIComponent(selectedUserId) + '&message=' + encodeURIComponent(message) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(res => res.json())
    .then(() => {
      input.value = '';
      loadMessages();
    });
  });
</script>
