<?php
include '../config/db.php';
include '../includes/dashboard-header.php';
$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
$page_title = "Dashboard";
include '../includes/dashboard-navigation.php';

if (!isset($_SESSION['user'])) {
  header("Location: ../login.php");
  exit();
}
?>

<div class="user">
  <div class="container">
    <div class="user__content">
      <h2 class="title title--small title--left">
        Backup
      </h2>
      <p class="text text--left">Backup</p>
      <div style="display: block; margin-top: 30px;">
        <a style="display: block; width: max-content;" href="../config/backup.php" class="button">Backup Database</a>
      </div>
    </div>
    <div class="user__content">
      <h2 class="title title--small title--left">
        Restore
      </h2>
      <p class="text text--left">Restore Data</p>
      <div style="display: block; margin-top: 30px;">
        <div class="">
          <form style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;" action="../config/restore.php" method="post" enctype="multipart/form-data">
            <label class="custom-file-upload">
              <input type="file" name="sql_file" accept=".sql" required id="fileInput">
              Choose File
            </label>
            <span id="fileName">No file chosen</span>
            <button class="button" type="submit">Restore</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>