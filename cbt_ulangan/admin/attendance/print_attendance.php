<?php
/**
 * Print Attendance Sheet
 * Printable attendance sheet for exams
 */

session_start();
require_once '../../config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../student/login.php');
    exit;
}

$db = getDB();

// Get parameters
$exam_id = $_GET['exam_id'] ?? 0;
$class_id = $_GET['class_id'] ?? 0;

try {
    // Get exam details
    $stmt = $db->prepare("SELECT e.*, s.subject_name, c.class_name 
                          FROM exams e
                          LEFT JOIN subjects s ON e.subject_id = s.id
                          LEFT JOIN classes c ON e.class_id = c.id
                          WHERE e.id = ?");
    $stmt->execute([$exam_id]);
    $exam = $stmt->fetch();
    
    if (!$exam) {
        die("Ujian tidak ditemukan!");
    }
    
    // Get students for this class/exam
    $query = "SELECT st.*, c.class_name,
              ea.check_in_time, ea.status, ea.notes,
              er.score
              FROM students st
              JOIN classes c ON st.class_id = c.id
              LEFT JOIN exam_attendance ea ON st.id = ea.student_id AND ea.exam_id = ?
              LEFT JOIN exam_results er ON st.id = er.student_id AND er.exam_id = ?";
    
    $params = [$exam_id, $exam_id];
    
    if ($class_id) {
        $query .= " WHERE st.class_id = ?";
        $params[] = $class_id;
    }
    
    $query .= " ORDER BY c.class_name, st.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
    
    // Get school settings
    $stmt = $db->query("SELECT * FROM school_settings LIMIT 1");
    $school = $stmt->fetch();
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir Ujian - <?= htmlspecialchars($exam['exam_name']) ?></title>
    <link href="../../assets/css/print.css" rel="stylesheet">
    <style>
        body { font-family: 'Times New Roman', Times, serif; }
        .attendance-header { text-align: center; margin-bottom: 2rem; }
        .exam-info { margin-bottom: 1.5rem; }
        .exam-info table { width: 100%; border: none; }
        .exam-info td { padding: 0.3rem; border: none; }
        .signature-table { margin-top: 2rem; width: 100%; border: none; }
        .signature-table td { border: none; vertical-align: top; }
        .signature-box { text-align: center; width: 50%; }
        .signature-line { margin-top: 5rem; border-top: 1px solid black; padding-top: 0.3rem; }
        .page-number { position: fixed; bottom: 0; right: 0; font-size: 9pt; }
    </style>
</head>
<body onload="window.print()">
    <!-- Letterhead -->
    <div class="letterhead">
        <?php 
        $logo_path = '../../assets/uploads/logo/' . ($school['logo'] ?? 'default_logo.png');
        if (file_exists($logo_path)):
        ?>
            <img src="<?= htmlspecialchars($logo_path) ?>" alt="Logo" class="letterhead-logo">
        <?php endif; ?>
        <div class="letterhead-text">
            <h1 class="school-name"><?= htmlspecialchars($school['school_name'] ?? 'SEKOLAH CONTOH') ?></h1>
            <p class="school-address">
                <?= htmlspecialchars($school['address'] ?? '') ?>, <?= htmlspecialchars($school['city'] ?? '') ?>
                <?= htmlspecialchars($school['province'] ?? '') ?><br>
                Telp: <?= htmlspecialchars($school['phone'] ?? '') ?> | Email: <?= htmlspecialchars($school['email'] ?? '') ?>
            </p>
        </div>
    </div>
    
    <!-- Document Title -->
    <h2 class="document-title">DAFTAR HADIR UJIAN</h2>
    <p class="document-subtitle"><?= htmlspecialchars($exam['exam_name']) ?></p>
    
    <!-- Exam Info -->
    <div class="exam-info">
        <table>
            <tr>
                <td width="15%"><strong>Mata Pelajaran</strong></td>
                <td width="35%">: <?= htmlspecialchars($exam['subject_name'] ?? '-') ?></td>
                <td width="15%"><strong>Kelas</strong></td>
                <td width="35%">: <?= htmlspecialchars($exam['class_name'] ?? 'Semua Kelas') ?></td>
            </tr>
            <tr>
                <td><strong>Tanggal</strong></td>
                <td>: <?= date('d F Y', strtotime($exam['exam_date'])) ?></td>
                <td><strong>Waktu</strong></td>
                <td>: <?= date('H:i', strtotime($exam['start_time'])) ?> - <?= date('H:i', strtotime($exam['end_time'])) ?> WIB</td>
            </tr>
            <tr>
                <td><strong>Durasi</strong></td>
                <td>: <?= $exam['duration_minutes'] ?> menit</td>
                <td><strong>Jumlah Soal</strong></td>
                <td>: <?= $exam['total_questions'] ?> soal</td>
            </tr>
            <tr>
                <td><strong>KKM</strong></td>
                <td>: <?= $exam['passing_grade'] ?></td>
                <td><strong>Peserta</strong></td>
                <td>: <?= count($students) ?> siswa</td>
            </tr>
        </table>
    </div>
    
    <!-- Attendance Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NIS</th>
                <th width="35%">Nama Siswa</th>
                <th width="15%">Kelas</th>
                <th width="15%">Tanda Tangan</th>
                <th width="15%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $perPage = 20;
            $page = 1;
            $totalPages = ceil(count($students) / $perPage);
            
            foreach ($students as $index => $student):
                // Page break every 20 students
                if ($index > 0 && $index % $perPage === 0):
                    $page++;
            ?>
        </tbody>
    </table>
    <div class="page-break"></div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NIS</th>
                <th width="35%">Nama Siswa</th>
                <th width="15%">Kelas</th>
                <th width="15%">Tanda Tangan</th>
                <th width="15%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php endif; ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($student['student_id']) ?></td>
                <td><?= htmlspecialchars($student['name']) ?></td>
                <td><?= htmlspecialchars($student['class_name']) ?></td>
                <td style="height: 40px;"></td>
                <td>
                    <?php if ($student['status'] === 'present'): ?>
                        Hadir
                    <?php elseif ($student['status'] === 'late'): ?>
                        Terlambat
                    <?php elseif ($student['status'] === 'absent'): ?>
                        Tidak Hadir
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php
            // Fill empty rows if needed
            $remaining = $perPage - (count($students) % $perPage);
            if ($remaining < $perPage && count($students) > 0):
                for ($i = 0; $i < $remaining; $i++):
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td></td>
                <td></td>
                <td></td>
                <td style="height: 40px;"></td>
                <td></td>
            </tr>
            <?php 
                endfor;
            endif;
            ?>
        </tbody>
    </table>
    
    <!-- Signature Section -->
    <table class="signature-table">
        <tr>
            <td class="signature-box">
                <p>Mengetahui,<br>Kepala Sekolah</p>
                <div class="signature-line">
                    <?= htmlspecialchars($school['principal_name'] ?? '........................') ?><br>
                    NIP. <?= htmlspecialchars($school['principal_nip'] ?? '........................') ?>
                </div>
            </td>
            <td class="signature-box">
                <p><?= htmlspecialchars($school['city'] ?? 'Kota') ?>, <?= date('d F Y') ?><br>Guru Pengampu</p>
                <div class="signature-line">
                    <?= htmlspecialchars($exam['homeroom_teacher'] ?? '........................') ?><br>
                    NIP. ........................
                </div>
            </td>
        </tr>
    </table>
    
    <!-- Footer -->
    <div class="print-footer">
        Dicetak pada: <?= date('d/m/Y H:i:s') ?> | Halaman <?= $page ?> dari <?= $totalPages ?>
    </div>
    
    <div class="page-number">Halaman <?= $page ?> dari <?= $totalPages ?></div>
    
    <script>
        // Auto-print on load
        window.onload = function() {
            // Optional: Wait a moment for styles to load
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
