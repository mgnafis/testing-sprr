<?php
/**
 * Export Attendance to Excel/CSV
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
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="daftar_hadir_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $exam['exam_name']) . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Write header
fputcsv($output, [
    'DAFTAR HADIR UJIAN',
    $exam['exam_name']
]);

fputcsv($output, []);

fputcsv($output, [
    'Mata Pelajaran',
    $exam['subject_name'] ?? '-'
]);

fputcsv($output, [
    'Kelas',
    $exam['class_name'] ?? 'Semua Kelas'
]);

fputcsv($output, [
    'Tanggal',
    date('d F Y', strtotime($exam['exam_date']))
]);

fputcsv($output, [
    'Waktu',
    date('H:i', strtotime($exam['start_time'])) . ' - ' . date('H:i', strtotime($exam['end_time'])) . ' WIB'
]);

fputcsv($output, []);

// Write table headers
fputcsv($output, [
    'No',
    'NIS',
    'Nama Siswa',
    'Kelas',
    'Waktu Check-in',
    'Status Kehadiran',
    'Nilai',
    'Keterangan'
]);

// Write data
$no = 1;
foreach ($students as $student) {
    fputcsv($output, [
        $no++,
        $student['student_id'],
        $student['name'],
        $student['class_name'],
        $student['check_in_time'] ? date('d/m/Y H:i', strtotime($student['check_in_time'])) : '-',
        $student['status'] === 'present' ? 'Hadir' : ($student['status'] === 'late' ? 'Terlambat' : 'Tidak Hadir'),
        $student['score'] ?? '-',
        $student['notes'] ?? '-'
    ]);
}

// Write summary
fputcsv($output, []);
fputcsv($output, ['Total Peserta', count($students)]);
fputcsv($output, ['Hadir', count(array_filter($students, fn($s) => $s['status'] === 'present'))]);
fputcsv($output, ['Terlambat', count(array_filter($students, fn($s) => $s['status'] === 'late'))]);
fputcsv($output, ['Tidak Hadir', count(array_filter($students, fn($s) => $s['status'] === 'absent'))]);

fclose($output);
exit;
