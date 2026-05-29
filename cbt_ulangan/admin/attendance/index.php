<?php
/**
 * Exam Attendance - Admin Panel
 * View and manage exam attendance records
 */

session_start();
require_once '../../config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../student/login.php');
    exit;
}

$db = getDB();
$admin_id = $_SESSION['user_id'];

// Get filters from URL
$exam_id = $_GET['exam_id'] ?? '';
$class_id = $_GET['class_id'] ?? '';
$status_filter = $_GET['status'] ?? '';

try {
    // Get all exams for dropdown
    $stmt = $db->query("SELECT id, exam_name, exam_date FROM exams WHERE status IN ('active', 'completed') ORDER BY exam_date DESC");
    $exams = $stmt->fetchAll();
    
    // Get all classes for dropdown
    $stmt = $db->query("SELECT id, class_name FROM classes ORDER BY class_name");
    $classes = $stmt->fetchAll();
    
    // Build attendance query with filters
    $query = "SELECT 
                ea.*,
                st.student_id,
                st.name as student_name,
                c.class_name,
                e.exam_name,
                er.score,
                TIMESTAMPDIFF(MINUTE, ea.check_in_time, er.submitted_at) as duration_minutes
              FROM exam_attendance ea
              JOIN students st ON ea.student_id = st.id
              JOIN classes c ON st.class_id = c.id
              JOIN exams e ON ea.exam_id = e.id
              LEFT JOIN exam_results er ON ea.student_id = er.student_id AND ea.exam_id = er.exam_id
              WHERE 1=1";
    
    $params = [];
    
    if ($exam_id) {
        $query .= " AND ea.exam_id = ?";
        $params[] = $exam_id;
    }
    
    if ($class_id) {
        $query .= " AND st.class_id = ?";
        $params[] = $class_id;
    }
    
    if ($status_filter) {
        $query .= " AND ea.status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY ea.exam_id DESC, c.class_name, st.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $attendance_records = $stmt->fetchAll();
    
    // Calculate statistics
    $total_participants = count($attendance_records);
    $present_count = 0;
    $absent_count = 0;
    $late_count = 0;
    
    foreach ($attendance_records as $record) {
        if ($record['status'] === 'present') $present_count++;
        elseif ($record['status'] === 'absent') $absent_count++;
        elseif ($record['status'] === 'late') $late_count++;
    }
    
    // Get school settings
    $stmt = $db->query("SELECT * FROM school_settings LIMIT 1");
    $school = $stmt->fetch();
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

$page_title = 'Daftar Hadir Ujian';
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
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <?php include '../includes/navbar.php'; ?>
        
        <!-- Page Content -->
        <div class="page-content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-clipboard-list me-2"></i>Daftar Hadir Ujian</h1>
                <p class="text-muted">Rekap kehadiran siswa dalam ujian</p>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card primary">
                        <div class="stat-label">Total Peserta</div>
                        <div class="stat-value"><?= number_format($total_participants) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card success">
                        <div class="stat-label">Hadir</div>
                        <div class="stat-value"><?= number_format($present_count) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card warning">
                        <div class="stat-label">Terlambat</div>
                        <div class="stat-value"><?= number_format($late_count) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card danger">
                        <div class="stat-label">Tidak Hadir</div>
                        <div class="stat-value"><?= number_format($absent_count) ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <span><i class="fas fa-filter me-2"></i>Filter</span>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Pilih Ujian</label>
                            <select name="exam_id" class="form-select select2">
                                <option value="">-- Semua Ujian --</option>
                                <?php foreach ($exams as $exam): ?>
                                <option value="<?= $exam['id'] ?>" <?= $exam_id == $exam['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($exam['exam_name']) ?> (<?= date('d/m/Y', strtotime($exam['exam_date'])) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pilih Kelas</label>
                            <select name="class_id" class="form-select select2">
                                <option value="">-- Semua Kelas --</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $class_id == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status Kehadiran</label>
                            <select name="status" class="form-select select2">
                                <option value="">-- Semua Status --</option>
                                <option value="present" <?= $status_filter === 'present' ? 'selected' : '' ?>>Hadir Tepat Waktu</option>
                                <option value="late" <?= $status_filter === 'late' ? 'selected' : '' ?>>Terlambat</option>
                                <option value="absent" <?= $status_filter === 'absent' ? 'selected' : '' ?>>Tidak Hadir</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="mb-3">
                <?php if ($exam_id): ?>
                <a href="print_attendance.php?exam_id=<?= $exam_id ?>&class_id=<?= $class_id ?>" 
                   class="btn btn-success" target="_blank">
                    <i class="fas fa-print me-2"></i>Cetak Daftar Hadir
                </a>
                <a href="export_attendance.php?exam_id=<?= $exam_id ?>&class_id=<?= $class_id ?>" 
                   class="btn btn-info">
                    <i class="fas fa-file-excel me-2"></i>Export Excel
                </a>
                <?php else: ?>
                <div class="alert alert-warning d-inline-block">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Pilih ujian terlebih dahulu untuk mencetak atau export
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Attendance Table -->
            <div class="card">
                <div class="card-header">
                    <span><i class="fas fa-table me-2"></i>Data Kehadiran</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table table-striped" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Ujian</th>
                                    <th>Waktu Check-in</th>
                                    <th>Durasi (menit)</th>
                                    <th>Nilai</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach ($attendance_records as $record): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($record['student_id']) ?></td>
                                    <td><?= htmlspecialchars($record['student_name']) ?></td>
                                    <td><?= htmlspecialchars($record['class_name']) ?></td>
                                    <td><?= htmlspecialchars($record['exam_name']) ?></td>
                                    <td>
                                        <?php if ($record['check_in_time']): ?>
                                            <?= date('d/m/Y H:i', strtotime($record['check_in_time'])) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $record['duration_minutes'] ?? '-' ?></td>
                                    <td>
                                        <?php if ($record['score'] !== null): ?>
                                            <strong class="<?= $record['score'] >= 70 ? 'text-success' : 'text-danger' ?>">
                                                <?= number_format($record['score'], 1) ?>
                                            </strong>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['status'] === 'present'): ?>
                                            <span class="badge badge-success">Tepat Waktu</span>
                                        <?php elseif ($record['status'] === 'late'): ?>
                                            <span class="badge badge-warning">Terlambat</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Tidak Hadir</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($record['notes'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="../../assets/js/main.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                placeholder: 'Pilih...',
                allowClear: true
            });
            
            // Initialize DataTable
            $('#attendanceTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                },
                pageLength: 25,
                order: [[0, 'asc']]
            });
        });
    </script>
</body>
</html>
