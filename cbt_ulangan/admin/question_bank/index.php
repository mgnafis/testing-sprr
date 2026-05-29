<?php
/**
 * Question Bank - Main Index
 * View and manage question bank per subject
 */

session_start();
require_once '../../config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'teacher', 'superadmin'])) {
    header('Location: ../../student/login.php');
    exit;
}

$db = getDB();
$admin_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get filters
$subject_id = $_GET['subject'] ?? '';
$difficulty = $_GET['difficulty'] ?? '';

try {
    // Get all subjects for dropdown
    $stmt = $db->query("SELECT id, subject_name FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll();
    
    // Build query with filters
    $query = "SELECT qb.*, s.subject_name, a.name as creator_name
              FROM question_bank qb
              LEFT JOIN subjects s ON qb.subject_id = s.id
              LEFT JOIN admins a ON qb.created_by = a.id
              WHERE 1=1";
    
    $params = [];
    
    if ($subject_id) {
        $query .= " AND qb.subject_id = ?";
        $params[] = $subject_id;
    }
    
    if ($difficulty) {
        $query .= " AND qb.difficulty = ?";
        $params[] = $difficulty;
    }
    
    // Teachers can only see their own questions
    if ($user_role === 'teacher') {
        $query .= " AND qb.created_by = ?";
        $params[] = $admin_id;
    }
    
    $query .= " ORDER BY qb.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $questions = $stmt->fetchAll();
    
    // Get statistics
    $stmt = $db->query("SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN difficulty = 'easy' THEN 1 ELSE 0 END) as easy,
                        SUM(CASE WHEN difficulty = 'medium' THEN 1 ELSE 0 END) as medium,
                        SUM(CASE WHEN difficulty = 'hard' THEN 1 ELSE 0 END) as hard
                        FROM question_bank");
    $stats = $stmt->fetch();
    
    // Get school settings
    $stmt = $db->query("SELECT * FROM school_settings LIMIT 1");
    $school = $stmt->fetch();
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

$page_title = 'Bank Soal';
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
            <div class="page-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title"><i class="fas fa-question-circle me-2"></i>Bank Soal</h1>
                    <p class="text-muted">Kelola kumpulan soal untuk berbagai ujian</p>
                </div>
                <div>
                    <a href="import_questions.php" class="btn btn-success">
                        <i class="fas fa-file-import me-2"></i>Import Soal
                    </a>
                    <a href="export_questions.php" class="btn btn-info">
                        <i class="fas fa-file-export me-2"></i>Export Soal
                    </a>
                    <button class="btn btn-primary" onclick="showAddModal()">
                        <i class="fas fa-plus me-2"></i>Tambah Soal
                    </button>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card primary">
                        <div class="stat-label">Total Soal</div>
                        <div class="stat-value"><?= number_format($stats['total']) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card success">
                        <div class="stat-label">Mudah</div>
                        <div class="stat-value"><?= number_format($stats['easy']) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card warning">
                        <div class="stat-label">Sedang</div>
                        <div class="stat-value"><?= number_format($stats['medium']) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card danger">
                        <div class="stat-label">Sulit</div>
                        <div class="stat-value"><?= number_format($stats['hard']) ?></div>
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
                        <div class="col-md-5">
                            <label class="form-label">Mata Pelajaran</label>
                            <select name="subject" class="form-select select2">
                                <option value="">-- Semua Mapel --</option>
                                <?php foreach ($subjects as $subj): ?>
                                <option value="<?= $subj['id'] ?>" <?= $subject_id == $subj['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subj['subject_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Tingkat Kesulitan</label>
                            <select name="difficulty" class="form-select select2">
                                <option value="">-- Semua Tingkat --</option>
                                <option value="easy" <?= $difficulty === 'easy' ? 'selected' : '' ?>>Mudah</option>
                                <option value="medium" <?= $difficulty === 'medium' ? 'selected' : '' ?>>Sedang</option>
                                <option value="hard" <?= $difficulty === 'hard' ? 'selected' : '' ?>>Sulit</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Questions Table -->
            <div class="card">
                <div class="card-header">
                    <span><i class="fas fa-table me-2"></i>Daftar Soal</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table table-striped" id="questionsTable">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="40%">Soal</th>
                                    <th width="15%">Mapel</th>
                                    <th width="10%">Kesulitan</th>
                                    <th width="10%">Tipe</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach ($questions as $question): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars(substr(strip_tags($question['question']), 0, 100)) ?>...</td>
                                    <td><?= htmlspecialchars($question['subject_name'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($question['difficulty'] === 'easy'): ?>
                                            <span class="badge badge-success">Mudah</span>
                                        <?php elseif ($question['difficulty'] === 'medium'): ?>
                                            <span class="badge badge-warning">Sedang</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Sulit</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= ucfirst($question['type']) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" title="Lihat Detail" onclick="viewQuestion(<?= $question['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" title="Gunakan di Ujian" onclick="useInExam(<?= $question['id'] ?>)">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" title="Edit" onclick="editQuestion(<?= $question['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" title="Hapus" data-href="delete_question.php?id=<?= $question['id'] ?>" class="btn-delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
            $('.select2').select2({
                placeholder: 'Pilih...',
                allowClear: true
            });
            
            $('#questionsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                },
                pageLength: 25
            });
        });
        
        function showAddModal() {
            Swal.fire({
                title: 'Tambah Soal',
                text: 'Fitur tambah soal akan segera tersedia',
                icon: 'info'
            });
        }
        
        function viewQuestion(id) {
            // Implement view question modal
            console.log('View question:', id);
        }
        
        function useInExam(id) {
            Swal.fire({
                title: 'Gunakan di Ujian',
                text: 'Pilih ujian untuk menggunakan soal ini',
                input: 'select',
                inputOptions: {
                    '1': 'Ujian 1',
                    '2': 'Ujian 2'
                },
                showCancelButton: true,
                confirmButtonText: 'Gunakan'
            });
        }
        
        function editQuestion(id) {
            window.location.href = 'edit_question.php?id=' + id;
        }
    </script>
</body>
</html>
