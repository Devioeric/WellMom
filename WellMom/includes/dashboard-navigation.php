<?php 
include '../config/db.php';
$current_page = basename($_SERVER['PHP_SELF']); 
$is_logged_in = isset($_SESSION['user']);
$is_role = $_SESSION['user_role'] ?? '';

$has_unread_messages = false;

if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user'];
    $sql = "SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $has_unread_messages = $result['unread_count'] > 0;
}

// Count unseen announcements
$announce = "SELECT COUNT(*) AS unseen_count
        FROM announcements a
        WHERE a.is_published = 1
          AND (a.expiry_date IS NULL OR a.expiry_date >= NOW())
          AND NOT EXISTS (
            SELECT 1 FROM user_announcement_views uav
            WHERE uav.announcement_id = a.id AND uav.user_id = ?
        )";
$stmt = $conn->prepare($announce);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$unseen = $result->fetch_assoc();
$has_unseen_announcements = $unseen['unseen_count'] > 0;
?>

<nav class="navigation js-nav">
  <div class="navigation__container">
    <a class="navigation__logo" href="../">Santa Matilda</a>
    <div class="navigation__links">
      <a class="navigation__link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="./">Dashboard</a>
      <a class="navigation__link <?php echo $current_page === 'announcements.php' ? 'active' : ''; ?> <?php echo $has_unseen_announcements ? 'has-unread' : ''; ?>" href="./announcements.php">Announcements</a>
      <a class="navigation__link <?php echo $current_page === 'calendar.php' ? 'active' : ''; ?>" href="./calendar.php">Calendar</a>
      <a class="navigation__link <?php echo $current_page === 'messages.php' ? 'active' : ''; ?> <?php echo $has_unread_messages ? 'has-unread' : ''; ?>" href="./messages.php">Messages</a>
      <a class="navigation__link <?php echo $current_page === 'appointments.php' ? 'active' : ''; ?>" href="./appointments.php">Appointments</a>
      <a class="navigation__link <?php echo $current_page === 'payments.php' ? 'active' : ''; ?>" href="./payments.php">Payments</a>
      <a class="navigation__link <?php echo $current_page === 'pregnancy.php' ? 'active' : ''; ?>" href="./pregnancy.php">Pregnancy</a>
      
      <?php if ($is_role !== 'patient'): ?>
        <div class="navigation__drop-down">
          <span class="navigation__link <?php echo $current_page === 'records.php' ? 'active' : ''; ?> <?php echo $current_page === 'reports.php' ? 'active' : ''; ?> <?php echo $current_page === 'patients.php' ? 'active' : ''; ?> js-drp" style="cursor: pointer;">Clinic Reports</span>
          <div class="navigation__drop-down-content js-drp-wrp">
            <a class="navigation__link <?php echo $current_page === 'records.php' ? 'active' : ''; ?>" href="./records.php">Records</a>
            <a class="navigation__link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>" href="./reports.php">Reports</a>
            <a class="navigation__link <?php echo $current_page === 'patients.php' ? 'active' : ''; ?>" href="./patients.php">Patients</a>
          </div>
        </div>
      <?php endif; ?>
      <div class="navigation__drop-down">
        <span class="navigation__link <?php echo $current_page === 'user-management.php' ? 'active' : ''; ?> <?php echo $current_page === 'profile.php' ? 'active' : ''; ?> <?php echo $current_page === 'backup-restore.php' ? 'active' : ''; ?> js-drp" style="cursor: pointer;">Settings</span>
        <div class="navigation__drop-down-content js-drp-wrp">
          <?php if ($is_role == 'admin'): ?>
            <a class="navigation__link <?php echo $current_page === 'user-management.php' ? 'active' : ''; ?>" href="./user-management.php">User</a>
          <?php endif; ?>
          <a class="navigation__link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" href="./profile.php">Profile</a>
          <?php if ($is_role == 'admin'): ?>
            <a class="navigation__link" href="./backup-restore.php">Backup & Restore</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="navigation__buttons">
      <a class="button" href="../config/logout.php">Logout</a>
    </div>
    <div class="navigation__menubar">
        <div class="navigation__menubar-line"></div>
    </div>
  </div>
</nav>
<nav class="navigation__menu">
  <div class="container">
    <a class="navigation__link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="index.php">Dashboard</a>
    <a class="navigation__link <?php echo $current_page === 'announcements.php' ? 'active' : ''; ?>" href="./announcements.php">Announcements</a>
      <a class="navigation__link <?php echo $current_page === 'calendar.php' ? 'active' : ''; ?>" href="./calendar.php">Calendar</a>
    <a class="navigation__link <?php echo $current_page === 'messages.php' ? 'active' : ''; ?>" href="./messages.php">Messages</a>
    <?php if ($is_role !== 'patient'): ?>
      <a class="navigation__link <?php echo $current_page === 'patients.php' ? 'active' : ''; ?>" href="./patients.php">Patients</a>
    <?php endif; ?>
    <a class="navigation__link <?php echo $current_page === 'appointments.php' ? 'active' : ''; ?>" href="./appointments.php">Appointments</a>
    <a class="navigation__link <?php echo $current_page === 'records.php' ? 'active' : ''; ?>" href="./records.php">Records</a>
    <?php if ($is_role !== 'patient'): ?>
      <a class="navigation__link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>" href="./reports.php">Reports</a>
    <?php endif; ?>
    <a class="navigation__link <?php echo $current_page === 'payments.php' ? 'active' : ''; ?>" href="./payments.php">Payments</a>
    <a class="navigation__link <?php echo $current_page === 'pregnancy.php' ? 'active' : ''; ?>" href="./pregnancy.php">Pregnancy</a>
    <?php if ($is_role == 'admin'): ?>
      <a class="navigation__link <?php echo $current_page === 'user-management.php' ? 'active' : ''; ?>" href="./user-management.php">User</a>
    <?php endif; ?>  
    <a class="navigation__link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" href="./profile.php">Profile</a>
    <div class="navigation__menu-btns">
      <a class="button" href="../config/logout.php">Logout</a>
    </div>
  </div>
</nav>

<script>
    document.addEventListener("DOMContentLoaded", function () {
      const menubar = document.querySelector(".navigation__menubar");
      const menu = document.querySelector(".navigation__menu");
      if (menubar) {
        menubar.addEventListener('click', ()=> {
          menubar.classList.toggle('toggle');
          menu.classList.toggle('menutoggle');
        });
      }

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

      const dropdowns = document.querySelectorAll('.js-drp');

      dropdowns.forEach((drp) => {
        const wrapper = drp.nextElementSibling; // assumes .js-drp-wrp is the next sibling

        drp.addEventListener('click', (e) => {
          e.stopPropagation();

          // Close all other dropdowns
          document.querySelectorAll('.js-drp-wrp').forEach((otherWrapper) => {
            if (otherWrapper !== wrapper) {
              otherWrapper.classList.remove('show');
            }
          });

          // Toggle this one
          wrapper.classList.toggle('show');
        });
      });

      // Close any dropdown if click happens outside
      document.addEventListener('click', () => {
        document.querySelectorAll('.js-drp-wrp').forEach((wrapper) => {
          wrapper.classList.remove('show');
        });
      });
    });
</script>