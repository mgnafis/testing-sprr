<?php
/**
 * Top Navbar Component
 * Reusable navbar for all admin pages
 */

// Get current user info
$user_name = $_SESSION['user_name'] ?? 'Admin';
$user_role = $_SESSION['user_role'] ?? 'admin';
$user_avatar = $_SESSION['user_avatar'] ?? null;
?>

<nav class="top-navbar">
    <div class="d-flex align-items-center">
        <button class="navbar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h5 class="mb-0 ms-3 text-primary"><?= htmlspecialchars($page_title ?? 'Admin Panel') ?></h5>
    </div>
    
    <div class="user-menu">
        <!-- Notifications -->
        <div class="dropdown">
            <button class="btn btn-link text-muted position-relative" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-bell fa-lg"></i>
                <?php
                // Count unread notifications (active exams, etc.)
                try {
                    $db = getDB();
                    $stmt = $db->query("SELECT COUNT(*) as count FROM exams WHERE status = 'active' AND exam_date = CURDATE()");
                    $notif_count = $stmt->fetch()['count'];
                    if ($notif_count > 0):
                ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= $notif_count ?>
                </span>
                <?php endif; } catch(Exception $e) {} ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><h6 class="dropdown-header">Notifikasi</h6></li>
                <?php
                try {
                    $stmt = $db->query("SELECT exam_name, exam_date FROM exams WHERE status = 'active' AND exam_date = CURDATE() LIMIT 5");
                    $notifications = $stmt->fetchAll();
                    if (count($notifications) > 0):
                        foreach ($notifications as $notif):
                ?>
                <li>
                    <a class="dropdown-item" href="kelola_ujian.php">
                        <small><?= htmlspecialchars($notif['exam_name']) ?></small>
                        <br><span class="text-muted small"><?= date('d/m/Y', strtotime($notif['exam_date'])) ?></span>
                    </a>
                </li>
                <?php 
                        endforeach;
                    else:
                ?>
                <li><span class="dropdown-item text-muted">Tidak ada notifikasi baru</span></li>
                <?php 
                    endif;
                } catch(Exception $e) {}
                ?>
            </ul>
        </div>
        
        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                <?php if ($user_avatar): ?>
                    <img src="../<?= htmlspecialchars($user_avatar) ?>" alt="Avatar" class="user-avatar me-2">
                <?php else: ?>
                    <div class="user-avatar me-2 bg-primary text-white d-flex align-items-center justify-content-center rounded-circle" style="width: 40px; height: 40px;">
                        <?= strtoupper(substr($user_name, 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <div class="user-info text-end d-none d-md-block">
                    <div class="user-name"><?= htmlspecialchars($user_name) ?></div>
                    <div class="user-role"><?= ucfirst($user_role) ?></div>
                </div>
                <i class="fas fa-chevron-down ms-2 text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li>
                    <a class="dropdown-item" href="account/profile.php">
                        <i class="fas fa-user-circle me-2"></i> Profil Saya
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="account/profile.php#change-password">
                        <i class="fas fa-key me-2"></i> Ganti Password
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item text-danger" href="../student/logout.php" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
// Sidebar toggle
document.getElementById('sidebarToggle').addEventListener('click', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('expanded');
});
</script>
