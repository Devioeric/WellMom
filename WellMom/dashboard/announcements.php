<?php
date_default_timezone_set('Asia/Manila');
include '../config/db.php';
include '../includes/dashboard-header.php';
$user_id = $_SESSION['user'];
$user_role = $_SESSION['user_role'];
$page_title = "Announcements";
include '../includes/dashboard-navigation.php';

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
  header("Location: ./login.php"); // Or wherever your login page is
  exit();
}


// Get announcements
$sql = "SELECT * FROM announcements 
        WHERE is_published = 1 
        AND (expiry_date IS NULL OR expiry_date >= NOW()) 
        ORDER BY published_at DESC";
$publishedStmt = $conn->prepare($sql);
$publishedStmt->execute();
$result = $publishedStmt->get_result();
$announcements = $result->fetch_all(MYSQLI_ASSOC);

foreach ($announcements as $announcement) {
  $announcement_id = $announcement['id'];

  // Check if already viewed
  $check = $conn->prepare("SELECT 1 FROM user_announcement_views WHERE user_id = ? AND announcement_id = ?");
  $check->bind_param("ii", $user_id, $announcement_id);
  $check->execute();
  $check_result = $check->get_result();

  if ($check_result->num_rows === 0) {
    // Mark as viewed
    $insert = $conn->prepare("INSERT INTO user_announcement_views (user_id, announcement_id) VALUES (?, ?)");
    $insert->bind_param("ii", $user_id, $announcement_id);
    $insert->execute();
  }
}

foreach ($announcements as $i => $item) {
  $stmt = $conn->prepare("SELECT COUNT(*) AS view_count FROM user_announcement_views WHERE announcement_id = ?");
  $stmt->bind_param("i", $item['id']);
  $stmt->execute();
  $result = $stmt->get_result();
  $view_data = $result->fetch_assoc();
  $announcements[$i]['view_count'] = $view_data['view_count'] ?? 0;
}

$sql_drafts = "SELECT * FROM announcements WHERE is_published = 0 ORDER BY published_at DESC";
$draftStmt = $conn->prepare($sql_drafts);
$draftStmt->execute();
$result_drafts = $draftStmt->get_result();
$drafts = $result_drafts->fetch_all(MYSQLI_ASSOC);
$draft_count = count($drafts);

?>
<div class="announcements">
  <div class="container">
    <div class="dashboard__header">
      <div class="dashboard__wrap">
        <h2 class="title title--mid title--left">Announcements</h2>
        <p class="text text--left">Latest Announcements</p>
      </div>
      <div class="dashboard__wrap">
        <?php if ($user_role !== 'patient'): ?>
          <button id="openModalBtn" class="button">+ Add Announcement</button>
        <?php endif; ?>
      </div>
    </div>
    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
      <p class="form__alert form__alert--success show">Announcement saved successfully!</p>
    <?php endif; ?>
    <?php if (isset($_GET['draft']) && $_GET['draft'] == 1): ?>
      <p class="form__alert form__alert--success show">Announcement save to drafts!</p>
    <?php endif; ?>
    <?php if (isset($_GET['delete']) && $_GET['delete'] == 1): ?>
      <p class="form__alert form__alert--success show">Announcement deleted successfully!</p>
    <?php endif; ?>
    <?php if ($user_role !== 'patient'): ?>
      <div class="announcement__tabs">
        <div class="announcement__tab active" data-tab="published">Published (<?= count($announcements) ?>)</div>
        <div class="announcement__tab" data-tab="drafts">Drafts (<?= $draft_count ?? 0 ?>)</div>
      </div>
    <?php endif; ?>
    <ul class="announcements__list" id="publishedTab">
      <?php foreach ($announcements as $item): ?>
        <li class="announcements__item">
          <div class="announcements__details">
            <p class="announcements__title">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-megaphone h-4 w-4 mr-2 text-muted-foreground"><path d="m3 11 18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
              <?= htmlspecialchars($item['title']) ?>
            </p>
            <p class="announcements__date">Published date: <?= date('M j Y', strtotime($item['published_at'])) ?></p>
            <p class="announcements__content"><?= nl2br(htmlspecialchars($item['content'])) ?></p>
            <div class="announcements__category">
              <span class="announcements__prio <?php echo $item['priority'] === 'Low' ? '' : ''; ?><?php echo $item['priority'] === 'Normal' ? 'announcements__prio--normal' : ''; ?><?php echo $item['priority'] === 'High' ? 'announcements__prio--high' : ''; ?>"><?= $item['priority'] ?></span>
              <?php if (!empty($item['expiry_date'])): ?>
                <span class="announcements__prio"><strong>Expires:</strong> <?= date('M j Y', strtotime($item['expiry_date'])) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <?php if ($user_role !== 'patient'): ?>
            <div class="announcements__buttons">
              <p class="announcements__date">👁 Viewed by <?= $item['view_count'] ?> user<?= $item['view_count'] != 1 ? 's' : '' ?></p>
              <button class="button editBtn" 
                data-id="<?= $item['id'] ?>"
                data-title="<?= htmlspecialchars($item['title']) ?>"
                data-content="<?= htmlspecialchars($item['content']) ?>"
                data-priority="<?= $item['priority'] ?>"
                data-expiry="<?= $item['expiry_date'] ?>"
              >Edit</button>
              <button class="button button--white deleteBtn" data-id="<?= $item['id'] ?>">Delete</button>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <ul class="announcements__list" id="draftsTab" style="display: none;">
      <?php foreach ($drafts as $item): ?>
        <li class="announcements__item">
          <div class="announcements__details">
            <p class="announcements__title">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-megaphone h-4 w-4 mr-2 text-muted-foreground">
                <path d="m3 11 18-5v12L3 14v-3z"></path>
                <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
              </svg>
              <?= htmlspecialchars($item['title']) ?>
            </p>
            <p class="announcements__date">Saved on: <?= date('M j Y', strtotime($item['created_at'])) ?></p>
            <p class="announcements__content"><?= nl2br(htmlspecialchars($item['content'])) ?></p>
            <div class="announcements__category">
              <span class="announcements__prio 
                <?= $item['priority'] === 'Normal' ? 'announcements__prio--normal' : '' ?>
                <?= $item['priority'] === 'High' ? 'announcements__prio--high' : '' ?>">
                <?= $item['priority'] ?>
              </span>
              <?php if (!empty($item['expiry_date']) && $item['expiry_date'] !== '0000-00-00'): ?>
                <span class="announcements__prio"><strong>Expires:</strong> <?= date('M j Y', strtotime($item['expiry_date'])) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="announcements__buttons">
            <button class="button editBtn" 
              data-id="<?= $item['id'] ?>"
              data-title="<?= htmlspecialchars($item['title']) ?>"
              data-content="<?= htmlspecialchars($item['content']) ?>"
              data-priority="<?= $item['priority'] ?>"
              data-expiry="<?= $item['expiry_date'] ?>"
            >Edit</button>
            <button class="button button--white deleteBtn" data-id="<?= $item['id'] ?>">Delete</button>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

  </div>
</div>

<!-- Modal -->
<div id="announcementModal" class="modal announcements__modal">
  <div class="announcements__modal-add">
    <h2 id="modalTitle" class="announcements__modal-title">Add Announcement</h2>
    <form id="announcementForm" class="announcements__modal-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\WellMom\Security\CSRF::generate(), ENT_QUOTES, 'UTF-8') ?>">
      <div class="announcements__modal-item">
        <label class="form__label--required">Title:</label>
        <input type="text" name="title" id="title" required>
      </div>
      <div class="announcements__modal-item">
        <label class="form__label--required">Content:</label>
        <textarea name="content" id="content" required></textarea>
      </div>
      <div class="announcements__modal-item">
        <label class="form__label--required">Priority:</label>
        <select name="priority" id="priority">
          <option>Low</option>
          <option>Normal</option>
          <option>High</option>
        </select>
      </div>
      <div class="announcements__modal-item">
        <label>Expiry Date (optional):</label>
        <input type="date" name="expiry_date" id="expiry_date">
      </div>
      <div class="announcements__modal-delete-button">
        <button class="button" type="submit" name="action" value="publish">Post Now</button>
        <button class="button" type="submit" name="action" value="draft">Save as Draft</button>
        <button class="button button--white" type="button" onclick="closeModal()">Cancel</button>
      </div>
      <input type="hidden" name="id" id="announcementId">
    </form>
  </div>
</div>

<!-- Delete -->
<div id="deleteConfirmModal" class="modal announcements__modal">
  <div class="announcements__modal-delete">
    <p class="announcements__modal-delete-text">Are you sure you want to delete this announcement?</p>
    <div class="announcements__modal-delete-button">
      <button id="confirmDeleteBtn" class="button button--danger">Yes</button>
      <button onclick="closeDeleteModal()" class="button button--white">Cancel</button>
    </div>
  </div>
</div>


<script>
  const csrfToken = <?= json_encode(\WellMom\Security\CSRF::generate()) ?>;
  const modal = document.getElementById('announcementModal');
  const form = document.getElementById('announcementForm');

  document.getElementById('openModalBtn')?.addEventListener('click', () => {
    openModal();
  });

  document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('modalTitle').textContent = 'Edit Announcement';
      document.getElementById('announcementId').value = btn.dataset.id;
      document.getElementById('title').value = btn.dataset.title;
      document.getElementById('content').value = btn.dataset.content;
      document.getElementById('priority').value = btn.dataset.priority;
      document.getElementById('expiry_date').value = btn.dataset.expiry;
      modal.classList.add('open');
    });
  });

  function openModal() {
    form.reset();
    document.getElementById('announcementId').value = '';
    document.getElementById('modalTitle').textContent = 'Add Announcement';
    modal.classList.add('open');
  }

  function closeModal() {
    modal.classList.remove('open');
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    formData.append('action_type', e.submitter.value);

    fetch('../config/save_announcement.php', {
      method: 'POST',
      body: formData
    }).then(res => res.json())
      .then(data => {
        if (data.success) {
          // Redirect instead of just reloading
          window.location.href = "../dashboard/announcements.php?success=1";
        } else {
          alert('Error: ' + data.message);
        }
      });
  });

  let announcementToDeleteId = null;
  const deleteModal = document.getElementById('deleteConfirmModal');
  const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

  function openDeleteModal(id) {
    announcementToDeleteId = id;
    deleteModal.classList.add('open');
  }

  function closeDeleteModal() {
    deleteModal.classList.remove('open');
    announcementToDeleteId = null;
  }

  // Handle delete button click
  document.querySelectorAll('.deleteBtn').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      openDeleteModal(id);
    });
  });

  // Confirm delete
  confirmDeleteBtn.addEventListener('click', () => {
    if (!announcementToDeleteId) return;

    fetch('../config/delete-announcement.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `id=${announcementToDeleteId}&csrf_token=${encodeURIComponent(csrfToken)}`
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          window.location.href = "../dashboard/announcements.php?delete=1";
        } else {
          alert('Error deleting announcement');
        }
      })
      .finally(() => {
        closeDeleteModal();
      });
  });

  const params = new URLSearchParams(window.location.search);

  if (params.has('success')) {
  window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('delete')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  if (params.has('draft')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  document.querySelectorAll('.announcement__tab').forEach(tab => {
    tab.addEventListener('click', function () {
      // Remove active class from all tabs
      document.querySelectorAll('.announcement__tab').forEach(t => t.classList.remove('active'));
      this.classList.add('active');

      // Show corresponding tab content
      const selectedTab = this.dataset.tab;
      document.getElementById('publishedTab').style.display = selectedTab === 'published' ? 'block' : 'none';
      document.getElementById('draftsTab').style.display = selectedTab === 'drafts' ? 'block' : 'none';
    });
  });
</script>


<?php
include '../includes/dashboard-footer.php';
?>
