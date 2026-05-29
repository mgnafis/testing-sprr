<?php
/**
 * Admin Dashboard
 * Main dashboard with statistics, charts, and quick actions
 */

session_start();
require_once '../config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../student/login.php');
    exit;
}

$db = getDB();
$admin_id = $_SESSION['user_id'];
$admin_role = $_SESSION['user_role'];

// Fetch statistics
try {
    // Total active students
    $stmt = $db->query("SELECT COUNT(*) as total FROM students WHERE status = 'active'");
    $total_students = $stmt->fetch()['total'];
    
    // Total active exams today
    $stmt = $db->query("SELECT COUNT(*) as total FROM exams WHERE status = 'active' AND exam_date = CURDATE()");
    $active_exams_today = $stmt->fetch()['total'];
    
    // Currently taking exam
    $stmt = $db->query("SELECT COUNT(*) as total FROM exam_results WHERE status = 'in_progress'");
    $currently_taking = $stmt->fetch()['total'];
    
    // Overall average score
    $stmt = $db->query("SELECT AVG(score) as avg_score FROM exam_results WHERE status = 'completed'");
    $result = $stmt->fetch();
    $overall_avg = round($result['avg_score'] ?? 0, 2);
    
    // Exams completed this month
    $stmt = $db->query("SELECT COUNT(*) as total FROM exams WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURDATE())");
    $exams_completed_month = $stmt->fetch()['total'];
    
    // Total questions in question bank
    $stmt = $db->query("SELECT COUNT(*) as total FROM question_bank");
    $total_questions = $stmt->fetch()['total'];
    
    // Get last 5 exams for chart
    $stmt = $db->query("SELECT e.exam_name, AVG(er.score) as avg_score 
                        FROM exams e 
                        LEFT JOIN exam_results er ON e.id = er.exam_id 
                        WHERE e.status = 'completed' 
                        GROUP BY e.id 
                        ORDER BY e.exam_date DESC 
                        LIMIT 5");
    $last_5_exams = $stmt->fetchAll();
    
    // Pass/Fail distribution this month
    $passing_grade = 70;
    $stmt = $db->query("SELECT 
                        SUM(CASE WHEN score >= $passing_grade THEN 1 ELSE 0 END) as passed,
                        SUM(CASE WHEN score < $passing_grade THEN 1 ELSE 0 END) as failed
                        FROM exam_results 
                        WHERE status = 'completed' 
                        AND MONTH(submitted_at) = MONTH(CURDATE())");
    $pass_fail = $stmt->fetch();
    
    // Active exams today
    $stmt = $db->query("SELECT e.*, s.subject_name, c.class_name,
                        (SELECT COUNT(*) FROM exam_results er WHERE er.exam_id = e.id AND er.status = 'in_progress') as currently_taking,
                        (SELECT COUNT(*) FROM exam_results er WHERE er.exam_id = e.id AND er.status = 'completed') as completed,
                        (SELECT COUNT(*) FROM students WHERE class_id = e.class_id) - 
                        (SELECT COUNT(*) FROM exam_results er WHERE er.exam_id = e.id) as not_started
                        FROM exams e
                        LEFT JOIN subjects s ON e.subject_id = s.id
                        LEFT JOIN classes c ON e.class_id = c.id
                        WHERE e.status = 'active' AND e.exam_date = CURDATE()");
    $active_exams = $stmt->fetchAll();
    
    // Recent results
    $stmt = $db->query("SELECT er.*, st.name as student_name, e.exam_name, e.subject_id
                        FROM exam_results er
                        JOIN students st ON er.student_id = st.id
                        JOIN exams e ON er.exam_id = e.id
                        WHERE er.status = 'completed'
                        ORDER BY er.submitted_at DESC
                        LIMIT 5");
    $recent_results = $stmt->fetchAll();
    
    // Active announcements
    $stmt = $db->query("SELECT * FROM announcements 
                        WHERE is_active = TRUE 
                        AND start_date <= CURDATE() 
                        AND end_date >= CURDATE()
                        ORDER BY created_at DESC
                        LIMIT 3");
    $announcements = $stmt->fetchAll();
    
    // Recent activity log
    $stmt = $db->query("SELECT al.*, a.name as user_name 
                        FROM activity_log al
                        LEFT JOIN admins a ON al.user_id = a.id
                        ORDER BY al.created_at DESC
                        LIMIT 5");
    $recent_activity = $stmt->fetchAll();
    
    // School settings
    $stmt = $db->query("SELECT * FROM school_settings LIMIT 1");
    $school = $stmt->fetch();
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

$page_title = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin CBT</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <?php include 'includes/navbar.php'; ?>
        
        <!-- Page Content -->
        <div class="page-content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-chart-line me-2"></i>Dashboard</h1>
                <p class="text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['user_name']) ?></p>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            
            <!-- Row 1: Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card primary">
                        <div class="stat-label">Total Siswa</div>
                        <div class="stat-value"><?= number_format($total_students) ?></div>
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card success">
                        <div class="stat-label">Ujian Aktif Hari Ini</div>
                        <div class="stat-value"><?= number_format($active_exams_today) ?></div>
                        <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                    </div>
                </div>
                
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card warning">
                        <div class="stat-label">Sedang Ujian</div>
                        <div class="stat-value"><?= number_format($currently_taking) ?></div>
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
                
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card info">
                        <div class="stat-label">Rata-rata Nilai</div>
                        <div class="stat-value"><?= $overall_avg ?></div>
                        <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
                    </div>
                </div>
                
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card success">
                        <div class="stat-label">Ujian Bulan Ini</div>
                        <div class="stat-value"><?= number_format($exams_completed_month) ?></div>
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    </div>
                </div>
                
                <div class="col-md-4 col-lg-2">
                    <div class="card stat-card danger">
                        <div class="stat-label">Bank Soal</div>
                        <div class="stat-value"><?= number_format($total_questions) ?></div>
                        <div class="stat-icon"><i class="fas fa-database"></i></div>
                    </div>
                </div>
            </div>
            
            <!-- Row 2: Charts -->
            <div class="row mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-chart-bar me-2"></i>Rata-rata Nilai 5 Ujian Terakhir</span>
                        </div>
                        <div class="card-body">
                            <canvas id="examChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-chart-pie me-2"></i>Distribusi Lulus/Tidak Lulus Bulan Ini</span>
                        </div>
                        <div class="card-body">
                            <canvas id="passFailChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 3: Active Exams Panel -->
            <?php if (count($active_exams) > 0): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-tasks me-2"></i>Ujian yang Sedang Berlangsung</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Nama Ujian</th>
                                            <th>Mata Pelajaran</th>
                                            <th>Kelas</th>
                                            <th>Sedang Mengerjakan</th>
                                            <th>Selesai</th>
                                            <th>Belum Mulai</th>
                                            <th>Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($active_exams as $exam): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($exam['exam_name']) ?></td>
                                            <td><?= htmlspecialchars($exam['subject_name'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($exam['class_name'] ?? '-') ?></td>
                                            <td><span class="badge badge-warning"><?= $exam['currently_taking'] ?></span></td>
                                            <td><span class="badge badge-success"><?= $exam['completed'] ?></span></td>
                                            <td><span class="badge badge-secondary"><?= $exam['not_started'] ?></span></td>
                                            <td>
                                                <?php 
                                                $total = $exam['currently_taking'] + $exam['completed'] + $exam['not_started'];
                                                $progress = $total > 0 ? round((($exam['currently_taking'] + $exam['completed']) / $total) * 100) : 0;
                                                ?>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                                         role="progressbar" 
                                                         style="width: <?= $progress ?>%">
                                                        <?= $progress ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Row 4: Recent Results & Announcements -->
            <div class="row mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-trophy me-2"></i>5 Hasil Ujian Terbaru</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Siswa</th>
                                            <th>Ujian</th>
                                            <th>Nilai</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_results as $result): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($result['student_name']) ?></td>
                                            <td><?= htmlspecialchars($result['exam_name']) ?></td>
                                            <td>
                                                <strong class="<?= $result['score'] >= 70 ? 'text-success' : 'text-danger' ?>">
                                                    <?= number_format($result['score'], 1) ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <?php if ($result['score'] >= 70): ?>
                                                    <span class="badge badge-success">Lulus</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Remedial</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <span><i class="fas fa-bullhorn me-2"></i>Pengumuman Aktif</span>
                        </div>
                        <div class="card-body">
                            <?php if (count($announcements) > 0): ?>
                                <?php foreach ($announcements as $announcement): ?>
                                <div class="alert alert-info mb-3">
                                    <h6 class="alert-heading"><?= htmlspecialchars($announcement['title']) ?></h6>
                                    <p class="mb-0 small"><?= htmlspecialchars(substr($announcement['content'], 0, 150)) ?>...</p>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted text-center">Tidak ada pengumuman aktif</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-history me-2"></i>Aktivitas Terakhir</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Aktivitas</th>
                                            <th>Waktu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_activity as $activity): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($activity['user_name'] ?? 'Unknown') ?></td>
                                            <td><?= htmlspecialchars($activity['activity']) ?></td>
                                            <td class="small"><?= date('d/m H:i', strtotime($activity['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 5: Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <span><i class="fas fa-bolt me-2"></i>Aksi Cepat</span>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="kelola_ujian.php?action=add" class="btn btn-primary btn-block">
                                        <i class="fas fa-plus me-2"></i>Buat Ujian
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="question_bank/" class="btn btn-success btn-block">
                                        <i class="fas fa-plus me-2"></i>Tambah Soal
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="kelola_siswa.php" class="btn btn-info btn-block">
                                        <i class="fas fa-user-plus me-2"></i>Tambah Siswa
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="exam_card/" class="btn btn-warning btn-block">
                                        <i class="fas fa-id-card me-2"></i>Cetak Kartu
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="attendance/" class="btn btn-secondary btn-block">
                                        <i class="fas fa-clipboard-list me-2"></i>Daftar Hadir
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="laporan.php" class="btn btn-primary btn-block">
                                        <i class="fas fa-file-alt me-2"></i>Laporan
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="settings/backup_db.php" class="btn btn-danger btn-block">
                                        <i class="fas fa-database me-2"></i>Backup DB
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="announcement/" class="btn btn-info btn-block">
                                        <i class="fas fa-bullhorn me-2"></i>Pengumuman
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Exam Chart
        const examCtx = document.getElementById('examChart').getContext('2d');
        new Chart(examCtx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($last_5_exams as $exam): ?>'<?= addslashes($exam['exam_name']) ?>',<?php endforeach; ?>],
                datasets: [{
                    label: 'Rata-rata Nilai',
                    data: [<?php foreach ($last_5_exams as $exam): ?><?= round($exam['avg_score'] ?? 0, 1) ?>,<?php endforeach; ?>],
                    backgroundColor: '#4e73df',
                    borderColor: '#4e73df',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
        
        // Pass/Fail Chart
        const passFailCtx = document.getElementById('passFailChart').getContext('2d');
        new Chart(passFailCtx, {
            type: 'pie',
            data: {
                labels: ['Lulus', 'Tidak Lulus'],
                datasets: [{
                    data: [<?= $pass_fail['passed'] ?? 0 ?>, <?= $pass_fail['failed'] ?? 0 ?>],
                    backgroundColor: ['#1cc88a', '#e74a3b']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true
            }
        });
        
        // Auto-refresh every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
