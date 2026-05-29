<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once '../../config/database.php';
$db = Database::getInstance();
$pdo = $db->getConnection();

// Get school settings
$stmt = $pdo->query("SELECT * FROM school_settings LIMIT 1");
$school = $stmt->fetch(PDO::FETCH_ASSOC);

// Get activity stats
$stmt = $pdo->query("SELECT COUNT(*) as total_students FROM students WHERE status = 'active'");
$total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total_students'];

$stmt = $pdo->query("SELECT COUNT(*) as total_exams FROM exams WHERE status = 'active' AND DATE(start_datetime) = CURDATE()");
$active_exams_today = $stmt->fetch(PDO::FETCH_ASSOC)['total_exams'];

$stmt = $pdo->query("SELECT COUNT(*) as currently_taking FROM exam_sessions WHERE status = 'ongoing'");
$currently_taking = $stmt->fetch(PDO::FETCH_ASSOC)['currently_taking'];

$stmt = $pdo->query("SELECT AVG(score) as avg_score FROM exam_results");
$overall_avg = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0, 1);

$stmt = $pdo->query("SELECT COUNT(*) as completed_this_month FROM exam_results WHERE MONTH(completed_at) = MONTH(CURDATE()) AND YEAR(completed_at) = YEAR(CURDATE())");
$completed_this_month = $stmt->fetch(PDO::FETCH_ASSOC)['completed_this_month'];

$stmt = $pdo->query("SELECT COUNT(*) as total_questions FROM question_bank");
$total_questions = $stmt->fetch(PDO::FETCH_ASSOC)['total_questions'];

// Get last 5 exams for chart
$stmt = $pdo->query("SELECT exam_name, AVG(score) as avg_score FROM exam_results er 
                     JOIN exams e ON er.exam_id = e.id 
                     GROUP BY er.exam_id 
                     ORDER BY MAX(er.completed_at) DESC 
                     LIMIT 5");
$last_exams = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));

// Pass/Fail distribution this month
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM exam_results 
                     WHERE MONTH(completed_at) = MONTH(CURDATE()) 
                     GROUP BY status");
$pass_fail_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pass_count = 0;
$fail_count = 0;
foreach ($pass_fail_data as $pf) {
    if ($pf['status'] === 'pass') $pass_count = $pf['count'];
    else $fail_count = $pf['count'];
}

// Active exams today
$stmt = $pdo->query("SELECT e.*, s.subject_name, c.class_name,
                     (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status = 'ongoing') as currently_taking,
                     (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status = 'completed') as completed,
                     (SELECT COUNT(*) FROM students WHERE class_id = e.class_id) - 
                     (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id) as not_started
                     FROM exams e
                     JOIN subjects s ON e.subject_id = s.id
                     LEFT JOIN classes c ON e.class_id = c.id
                     WHERE e.status = 'active' AND DATE(e.start_datetime) = CURDATE()");
$active_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent results
$stmt = $pdo->query("SELECT er.*, e.exam_name, s.name as student_name, c.class_name 
                     FROM exam_results er
                     JOIN exams e ON er.exam_id = e.id
                     JOIN students s ON er.student_id = s.id
                     LEFT JOIN classes c ON s.class_id = c.id
                     ORDER BY er.completed_at DESC
                     LIMIT 5");
$recent_results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Active announcements
$stmt = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 AND start_date <= CURDATE() AND end_date >= CURDATE() ORDER BY created_at DESC LIMIT 3");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activity log
$stmt = $pdo->query("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 5");
$recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CBT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include 'includes/navbar.php'; ?>
        
        <div class="container-fluid p-4">
            <!-- Row 1: Statistics Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <div class="card stat-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Students</h6>
                                    <h3 class="mb-0"><?= $total_students ?></h3>
                                </div>
                                <i class="fas fa-users fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="card stat-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Exams Today</h6>
                                    <h3 class="mb-0"><?= $active_exams_today ?></h3>
                                </div>
                                <i class="fas fa-file-alt fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="card stat-card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Taking Now</h6>
                                    <h3 class="mb-0" id="live-taking"><?= $currently_taking ?></h3>
                                </div>
                                <i class="fas fa-clock fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="card stat-card bg-purple text-white" style="background: #6f42c1;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Avg Score</h6>
                                    <h3 class="mb-0"><?= $overall_avg ?></h3>
                                </div>
                                <i class="fas fa-chart-line fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="card stat-card bg-teal text-white" style="background: #20c997;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Completed (Month)</h6>
                                    <h3 class="mb-0"><?= $completed_this_month ?></h3>
                                </div>
                                <i class="fas fa-check-circle fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="card stat-card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Question Bank</h6>
                                    <h3 class="mb-0"><?= $total_questions ?></h3>
                                </div>
                                <i class="fas fa-database fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 2: Charts -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-dark text-white">
                            <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Average Score - Last 5 Exams</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="examChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-dark text-white">
                            <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Pass/Fail Distribution (This Month)</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="passFailChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 3: Active Exams -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Active Exams Today</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($active_exams)): ?>
                            <p class="text-muted mb-0">No active exams today.</p>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Exam Name</th>
                                            <th>Subject</th>
                                            <th>Class</th>
                                            <th>Taking</th>
                                            <th>Completed</th>
                                            <th>Not Started</th>
                                            <th>Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($active_exams as $exam): 
                                            $total = $exam['currently_taking'] + $exam['completed'] + $exam['not_started'];
                                            $progress = $total > 0 ? round((($exam['currently_taking'] + $exam['completed']) / $total) * 100) : 0;
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($exam['exam_name']) ?></td>
                                            <td><?= htmlspecialchars($exam['subject_name']) ?></td>
                                            <td><?= htmlspecialchars($exam['class_name'] ?? 'All') ?></td>
                                            <td><span class="badge bg-warning"><?= $exam['currently_taking'] ?></span></td>
                                            <td><span class="badge bg-success"><?= $exam['completed'] ?></span></td>
                                            <td><span class="badge bg-secondary"><?= $exam['not_started'] ?></span></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar" role="progressbar" style="width: <?= $progress ?>%"><?= $progress ?>%</div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 4: Recent Results & Announcements -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Recent Results</h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_results)): ?>
                            <p class="text-muted mb-0">No recent results.</p>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Exam</th>
                                            <th>Score</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_results as $rr): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($rr['student_name']) ?></td>
                                            <td><?= htmlspecialchars($rr['exam_name']) ?></td>
                                            <td><strong><?= number_format($rr['score'], 1) ?></strong></td>
                                            <td>
                                                <?php if ($rr['status'] === 'pass'): ?>
                                                    <span class="badge bg-success">Pass</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Fail</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card shadow-sm mb-3">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Active Announcements</h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($announcements)): ?>
                            <p class="text-muted mb-0">No active announcements.</p>
                            <?php else: ?>
                            <?php foreach ($announcements as $ann): ?>
                            <div class="alert alert-info py-2 mb-2">
                                <strong><?= htmlspecialchars($ann['title']) ?></strong>
                                <small class="d-block text-muted"><?= substr($ann['content'], 0, 100) ?>...</small>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card shadow-sm">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_activity)): ?>
                            <p class="text-muted mb-0">No recent activity.</p>
                            <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($recent_activity as $log): ?>
                                <li class="py-2 border-bottom">
                                    <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small><br>
                                    <strong><?= htmlspecialchars($log['activity']) ?></strong> - <?= htmlspecialchars($log['description']) ?>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 5: Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-2">
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="kelola_ujian.php?action=add" class="btn btn-outline-primary w-100 py-3">
                                        <i class="fas fa-plus-circle fa-lg d-block mb-1"></i>
                                        <small>Create Exam</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="question_bank/" class="btn btn-outline-success w-100 py-3">
                                        <i class="fas fa-edit fa-lg d-block mb-1"></i>
                                        <small>Add Question</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="kelola_siswa.php?action=add" class="btn btn-outline-info w-100 py-3">
                                        <i class="fas fa-user-plus fa-lg d-block mb-1"></i>
                                        <small>Add Student</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="exam_card/" class="btn btn-outline-warning w-100 py-3">
                                        <i class="fas fa-id-card fa-lg d-block mb-1"></i>
                                        <small>Print Cards</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="attendance/" class="btn btn-outline-secondary w-100 py-3">
                                        <i class="fas fa-clipboard-check fa-lg d-block mb-1"></i>
                                        <small>Attendance</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="laporan.php" class="btn btn-outline-danger w-100 py-3">
                                        <i class="fas fa-file-alt fa-lg d-block mb-1"></i>
                                        <small>Reports</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="settings/backup_db.php" class="btn btn-outline-dark w-100 py-3">
                                        <i class="fas fa-database fa-lg d-block mb-1"></i>
                                        <small>Backup DB</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3 col-lg-1">
                                    <a href="announcement/" class="btn btn-outline-primary w-100 py-3">
                                        <i class="fas fa-bullhorn fa-lg d-block mb-1"></i>
                                        <small>Announce</small>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Exam Chart
        const examCtx = document.getElementById('examChart').getContext('2d');
        new Chart(examCtx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($last_exams as $e): ?>"<?= addslashes($e['exam_name']) ?>",<?php endforeach; ?>],
                datasets: [{
                    label: 'Average Score',
                    data: [<?php foreach ($last_exams as $e): ?><?= $e['avg_score'] ?>,<?php endforeach; ?>],
                    backgroundColor: 'rgba(13, 110, 253, 0.7)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, max: 100 }
                }
            }
        });
        
        // Pass/Fail Chart
        const pfCtx = document.getElementById('passFailChart').getContext('2d');
        new Chart(pfCtx, {
            type: 'pie',
            data: {
                labels: ['Pass', 'Fail'],
                datasets: [{
                    data: [<?= $pass_count ?>, <?= $fail_count ?>],
                    backgroundColor: ['#198754', '#dc3545']
                }]
            },
            options: {
                responsive: true
            }
        });
        
        // Live update every 30 seconds
        setInterval(function() {
            $.get('../admin/ajax/get_statistics.php', function(data) {
                $('#live-taking').text(data.currently_taking);
            }, 'json');
        }, 30000);
    </script>
</body>
</html>
