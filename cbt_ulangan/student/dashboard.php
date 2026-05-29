<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

require_once '../../config/database.php';
$db = Database::getInstance();
$pdo = $db->getConnection();

$student_id = $_SESSION['user_id'];

// Get student info
$stmt = $pdo->prepare("SELECT s.*, c.class_name FROM students s 
                       LEFT JOIN classes c ON s.class_id = c.id 
                       WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get active announcements
$stmt = $pdo->prepare("SELECT * FROM announcements 
                       WHERE is_active = 1 
                       AND (target = 'all' OR target_class = ?)
                       AND start_date <= CURDATE() 
                       AND end_date >= CURDATE()
                       ORDER BY created_at DESC");
$stmt->execute([$student['class_id'] ?? null]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming/active exams for this student
$stmt = $pdo->prepare("SELECT e.*, s.subject_name, 
                       CASE 
                           WHEN er.id IS NOT NULL THEN 'completed'
                           WHEN es.student_id IS NOT NULL THEN 'ongoing'
                           ELSE 'available'
                       END as status
                       FROM exams e
                       JOIN subjects s ON e.subject_id = s.id
                       LEFT JOIN exam_results er ON e.id = er.exam_id AND er.student_id = ?
                       LEFT JOIN exam_sessions es ON e.id = es.exam_id AND es.student_id = ? AND es.status = 'ongoing'
                       WHERE e.status = 'active'
                       AND e.start_datetime <= NOW()
                       AND e.end_datetime >= NOW()
                       AND (e.class_id = ? OR e.class_id IS NULL)
                       ORDER BY e.start_datetime DESC");
$stmt->execute([$student_id, $student_id, $student['class_id'] ?? null]);
$active_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed exams
$stmt = $pdo->prepare("SELECT e.*, s.subject_name, er.score, er.status as result_status, er.completed_at
                       FROM exams e
                       JOIN subjects s ON e.subject_id = s.id
                       JOIN exam_results er ON e.id = er.exam_id AND er.student_id = ?
                       WHERE e.status = 'active' OR e.status = 'completed'
                       ORDER BY er.completed_at DESC
                       LIMIT 5");
$stmt->execute([$student_id]);
$completed_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CBT Ulangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap me-2"></i>CBT Student
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text text-white me-3">
                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($student['name']) ?> | <?= htmlspecialchars($student['class_name'] ?? '-') ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- Announcements -->
        <?php if (!empty($announcements)): ?>
        <div id="announcementCarousel" class="carousel slide mb-4" data-bs-ride="carousel">
            <div class="carousel-inner">
                <?php foreach ($announcements as $idx => $ann): ?>
                <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <h5 class="alert-heading"><i class="fas fa-bullhorn me-2"></i><?= htmlspecialchars($ann['title']) ?></h5>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($announcements) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#announcementCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#announcementCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Active Exams -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Available Exams</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($active_exams)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>No active exams at the moment.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Exam Name</th>
                                        <th>Subject</th>
                                        <th>Duration</th>
                                        <th>Questions</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($active_exams as $exam): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($exam['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($exam['subject_name']) ?></td>
                                        <td><?= $exam['duration'] ?> min</td>
                                        <td><?= $exam['total_questions'] ?></td>
                                        <td>
                                            <?php if ($exam['status'] === 'completed'): ?>
                                                <span class="badge bg-primary">Completed</span>
                                            <?php elseif ($exam['status'] === 'ongoing'): ?>
                                                <span class="badge bg-warning text-dark">In Progress</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Available</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($exam['status'] === 'ongoing'): ?>
                                                <a href="exam.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-warning">Continue</a>
                                            <?php elseif ($exam['status'] === 'available'): ?>
                                                <a href="exam.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-success">Start Exam</a>
                                            <?php else: ?>
                                                <a href="result.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-info">View Result</a>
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

                <!-- Completed Exams -->
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Recent Results</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($completed_exams)): ?>
                        <div class="alert alert-secondary">
                            <i class="fas fa-info-circle me-2"></i>No completed exams yet.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Subject</th>
                                        <th>Date</th>
                                        <th>Score</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($completed_exams as $exam): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($exam['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($exam['subject_name']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($exam['completed_at'])) ?></td>
                                        <td><strong class="<?= $exam['score'] >= ($exam['passing_grade'] ?? 70) ? 'text-success' : 'text-danger' ?>"><?= number_format($exam['score'], 1) ?></strong></td>
                                        <td>
                                            <?php if ($exam['score'] >= ($exam['passing_grade'] ?? 70)): ?>
                                                <span class="badge bg-success">Pass</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Fail</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="result.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-outline-primary">Details</a>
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

            <!-- Sidebar Info -->
            <div class="col-md-4">
                <!-- Student Profile Card -->
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>My Profile</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <div class="avatar-circle mx-auto" style="width: 80px; height: 80px; background: #0d6efd; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: bold;">
                                <?= strtoupper(substr($student['name'], 0, 1)) ?>
                            </div>
                        </div>
                        <h5><?= htmlspecialchars($student['name']) ?></h5>
                        <p class="text-muted mb-1"><?= htmlspecialchars($student['nisn'] ?? '-') ?></p>
                        <p class="text-muted"><?= htmlspecialchars($student['class_name'] ?? 'No Class') ?></p>
                        <hr>
                        <div class="text-start">
                            <small class="text-muted">Username: <?= htmlspecialchars($student['username']) ?></small><br>
                            <small class="text-muted">Email: <?= htmlspecialchars($student['email'] ?? '-') ?></small>
                        </div>
                    </div>
                </div>

                <!-- Exam Statistics -->
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>My Statistics</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total, AVG(score) as avg_score, MAX(score) as highest, MIN(score) as lowest
                                               FROM exam_results WHERE student_id = ?");
                        $stmt->execute([$student_id]);
                        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <h4 class="text-primary"><?= $stats['total'] ?? 0 ?></h4>
                                <small class="text-muted">Exams Taken</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h4 class="text-success"><?= number_format($stats['avg_score'] ?? 0, 1) ?></h4>
                                <small class="text-muted">Average Score</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-info"><?= number_format($stats['highest'] ?? 0, 1) ?></h4>
                                <small class="text-muted">Highest Score</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-danger"><?= number_format($stats['lowest'] ?? 0, 1) ?></h4>
                                <small class="text-muted">Lowest Score</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>
