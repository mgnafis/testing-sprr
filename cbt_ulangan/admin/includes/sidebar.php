<?php
/**
 * Sidebar Navigation Component
 * Reusable sidebar for all admin pages
 */

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$parent_folder = basename(dirname($_SERVER['PHP_SELF']));
?>

<div class="sidebar" id="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <?php 
        $logo_path = '../assets/uploads/logo/' . ($school['logo'] ?? 'default_logo.png');
        if (file_exists('../' . $logo_path)):
        ?>
            <img src="../<?= htmlspecialchars($logo_path) ?>" alt="Logo">
        <?php else: ?>
            <i class="fas fa-graduation-cap fa-2x me-2"></i>
        <?php endif; ?>
        <span>CBT Admin</span>
    </a>
    
    <div class="sidebar-menu">
        <!-- Dashboard -->
        <a href="dashboard.php" class="menu-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        
        <!-- Master Data -->
        <div class="menu-category">Master Data</div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-users"></i> Kelola Siswa
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="kelola_siswa.php" class="menu-item">Daftar Siswa</a>
            <a href="kelola_siswa.php?action=add" class="menu-item">Tambah Siswa</a>
            <a href="kelola_siswa.php?action=import" class="menu-item">Import Siswa</a>
        </div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-chalkboard"></i> Kelola Kelas
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="settings/manage_classes.php" class="menu-item">Daftar Kelas</a>
            <a href="settings/manage_classes.php?action=add" class="menu-item">Tambah Kelas</a>
        </div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-book"></i> Kelola Mapel
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="settings/manage_subjects.php" class="menu-item">Daftar Mapel</a>
            <a href="settings/manage_subjects.php?action=add" class="menu-item">Tambah Mapel</a>
        </div>
        
        <!-- Exam Management -->
        <div class="menu-category">Manajemen Ujian</div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-file-alt"></i> Kelola Ujian
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="kelola_ujian.php" class="menu-item">Daftar Ujian</a>
            <a href="kelola_ujian.php?action=add" class="menu-item">Buat Ujian Baru</a>
        </div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-question-circle"></i> Bank Soal
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="question_bank/" class="menu-item">Lihat Bank Soal</a>
            <a href="question_bank/import_questions.php" class="menu-item">Import Soal</a>
            <a href="question_bank/export_questions.php" class="menu-item">Export Soal</a>
        </div>
        
        <!-- Exam Execution -->
        <div class="menu-category">Pelaksanaan Ujian</div>
        
        <a href="monitor_exam.php" class="menu-item">
            <i class="fas fa-desktop"></i> Monitor Ujian
        </a>
        
        <a href="attendance/" class="menu-item">
            <i class="fas fa-clipboard-list"></i> Daftar Hadir
        </a>
        
        <!-- Print & Cards -->
        <div class="menu-category">Cetak & Kartu</div>
        
        <a href="exam_card/" class="menu-item">
            <i class="fas fa-id-card"></i> Kartu Ujian
        </a>
        
        <a href="attendance/print_attendance.php" class="menu-item">
            <i class="fas fa-print"></i> Daftar Hadir
        </a>
        
        <!-- Reports & Analysis -->
        <div class="menu-category">Laporan & Analisis</div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-file-excel"></i> Laporan Nilai
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="laporan.php?tab=scores" class="menu-item">Rekap per Ujian</a>
            <a href="laporan.php?tab=student" class="menu-item">Rekap per Siswa</a>
            <a href="laporan.php?tab=class" class="menu-item">Rekap per Kelas</a>
        </div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-chart-pie"></i> Analisis
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="analysis/exam_statistics.php" class="menu-item">Statistik Ujian</a>
            <a href="analysis/class_comparison.php" class="menu-item">Perbandingan Kelas</a>
            <a href="hasil_ujian.php" class="menu-item">Hasil Ujian</a>
        </div>
        
        <!-- Announcements -->
        <div class="menu-category">Informasi</div>
        
        <a href="announcement/" class="menu-item">
            <i class="fas fa-bullhorn"></i> Pengumuman
        </a>
        
        <!-- Settings -->
        <div class="menu-category">Pengaturan</div>
        
        <a href="#" class="menu-item has-submenu">
            <i class="fas fa-cog"></i> Pengaturan
            <i class="fas fa-chevron-down float-end mt-1"></i>
        </a>
        <div class="submenu">
            <a href="settings/school_profile.php" class="menu-item">Profil Sekolah</a>
            <a href="settings/academic_year.php" class="menu-item">Tahun Ajaran</a>
            <a href="account/manage_admins.php" class="menu-item">Kelola Admin</a>
            <a href="activity_log.php" class="menu-item">Log Aktivitas</a>
            <a href="settings/backup_db.php" class="menu-item">Backup Database</a>
        </div>
        
        <!-- Profile & Logout -->
        <div class="menu-category">Akun</div>
        
        <a href="account/profile.php" class="menu-item">
            <i class="fas fa-user-circle"></i> Profil Saya
        </a>
        
        <a href="../student/logout.php" class="menu-item text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<script>
// Toggle submenu
document.querySelectorAll('.has-submenu').forEach(item => {
    item.addEventListener('click', function(e) {
        e.preventDefault();
        const submenu = this.nextElementSibling;
        if (submenu && submenu.classList.contains('submenu')) {
            submenu.classList.toggle('show');
        }
    });
});
</script>
