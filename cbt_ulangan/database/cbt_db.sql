-- CBT Ulangan Database Schema
-- Complete database with all features

CREATE DATABASE IF NOT EXISTS cbt_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cbt_db;

-- 1. Table: admins
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('superadmin', 'admin', 'teacher') DEFAULT 'admin',
    profile_photo VARCHAR(255),
    last_login DATETIME,
    last_ip VARCHAR(45),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Table: students
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    class_id INT,
    gender ENUM('male', 'female'),
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Table: subjects
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20),
    teacher_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Table: exams
CREATE TABLE IF NOT EXISTS exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_name VARCHAR(200) NOT NULL,
    subject_id INT,
    class_id INT,
    exam_date DATE,
    start_time TIME,
    end_time TIME,
    duration_minutes INT,
    total_questions INT,
    passing_grade INT DEFAULT 70,
    status ENUM('draft', 'active', 'completed') DEFAULT 'draft',
    show_result BOOLEAN DEFAULT FALSE,
    max_participants INT,
    access_code VARCHAR(50),
    instructions TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- 5. Table: questions
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT,
    question TEXT NOT NULL,
    type ENUM('multiple_choice', 'essay') DEFAULT 'multiple_choice',
    image VARCHAR(255),
    points INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- 6. Table: options
CREATE TABLE IF NOT EXISTS options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT,
    letter ENUM('A', 'B', 'C', 'D', 'E') NOT NULL,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- 7. Table: student_answers
CREATE TABLE IF NOT EXISTS student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    exam_id INT,
    question_id INT,
    answer VARCHAR(10),
    is_correct BOOLEAN,
    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (exam_id) REFERENCES exams(id),
    FOREIGN KEY (question_id) REFERENCES questions(id)
);

-- 8. Table: exam_results
CREATE TABLE IF NOT EXISTS exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    exam_id INT,
    score DECIMAL(5,2),
    correct_count INT,
    wrong_count INT,
    empty_count INT,
    started_at DATETIME,
    submitted_at DATETIME,
    status ENUM('in_progress', 'completed', 'absent') DEFAULT 'in_progress',
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (exam_id) REFERENCES exams(id)
);

-- 9. Table: school_settings
CREATE TABLE IF NOT EXISTS school_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(200) NOT NULL,
    npsn VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    province VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    principal_name VARCHAR(100),
    principal_nip VARCHAR(30),
    logo VARCHAR(255),
    active_academic_year INT,
    active_semester ENUM('1', '2') DEFAULT '1',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 10. Table: academic_year
CREATE TABLE IF NOT EXISTS academic_year (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL,
    semester ENUM('1', '2') NOT NULL,
    start_date DATE,
    end_date DATE,
    is_active BOOLEAN DEFAULT FALSE
);

-- 11. Table: classes
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(20) NOT NULL,
    grade_level VARCHAR(10),
    homeroom_teacher VARCHAR(100),
    academic_year_id INT,
    student_count INT DEFAULT 0,
    FOREIGN KEY (academic_year_id) REFERENCES academic_year(id)
);

-- 12. Table: subject_teachers
CREATE TABLE IF NOT EXISTS subject_teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(30),
    teacher_name VARCHAR(100) NOT NULL,
    subject VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100)
);

-- 13. Table: announcements
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    target ENUM('all', 'specific_class') DEFAULT 'all',
    target_class INT,
    start_date DATE,
    end_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    admin_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);

-- 14. Table: question_bank
CREATE TABLE IF NOT EXISTS question_bank (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT,
    question TEXT NOT NULL,
    type ENUM('multiple_choice', 'essay') DEFAULT 'multiple_choice',
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    image VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- 15. Table: question_bank_options
CREATE TABLE IF NOT EXISTS question_bank_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_bank_id INT,
    letter ENUM('A', 'B', 'C', 'D', 'E') NOT NULL,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_bank_id) REFERENCES question_bank(id) ON DELETE CASCADE
);

-- 16. Table: activity_log
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    role ENUM('admin', 'student', 'teacher') NOT NULL,
    activity VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 17. Table: exam_attendance
CREATE TABLE IF NOT EXISTS exam_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    student_id INT,
    exam_id INT,
    check_in_time DATETIME,
    status ENUM('present', 'absent', 'late') DEFAULT 'present',
    notes TEXT,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (exam_id) REFERENCES exams(id)
);

-- Add FK constraint to students table
ALTER TABLE students ADD CONSTRAINT fk_students_class 
FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL;

-- =====================================================
-- DUMMY DATA
-- =====================================================

-- School Settings
INSERT INTO school_settings (school_name, npsn, address, city, province, phone, email, principal_name, principal_nip, active_academic_year, active_semester) 
VALUES ('SMP Negeri 1 Contoh', '123456789', 'Jl. Pendidikan No. 123', 'Jakarta', 'DKI Jakarta', '021-1234567', 'info@smpn1contoh.sch.id', 'Dr. Budi Santoso, M.Pd', '198501012010011001', 1, '1');

-- Academic Year
INSERT INTO academic_year (name, semester, start_date, end_date, is_active) VALUES 
('2024/2025', '1', '2024-07-01', '2024-12-31', TRUE),
('2024/2025', '2', '2025-01-01', '2025-06-30', FALSE);

-- Classes
INSERT INTO classes (class_name, grade_level, homeroom_teacher, academic_year_id, student_count) VALUES 
('9A', '9', 'Siti Aminah, S.Pd', 1, 10),
('9B', '9', 'Ahmad Fauzi, S.Pd', 1, 10),
('9C', '9', 'Rina Wijaya, S.Pd', 1, 10);

-- Admins (password: admin123 and teacher123 - hashed with PASSWORD_DEFAULT)
INSERT INTO admins (name, username, password, email, phone, role, status) VALUES 
('Super Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@school.com', '08123456789', 'superadmin', 'active'),
('Guru Matematika', 'teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher@school.com', '08123456780', 'teacher', 'active');

-- Subjects
INSERT INTO subjects (subject_name, subject_code, teacher_id) VALUES 
('Matematika', 'MTK', 2),
('IPA', 'IPA', 2),
('Bahasa Indonesia', 'BID', 2);

-- Students (30 students across 3 classes, password: student123)
INSERT INTO students (student_id, name, class_id, gender, password, status) VALUES 
('2024001', 'Ahmad Rizki', 1, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024002', 'Budi Pratama', 1, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024003', 'Citra Dewi', 1, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024004', 'Diana Putri', 1, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024005', 'Eko Saputra', 1, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024006', 'Fani Rahma', 1, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024007', 'Gilang Ramadhan', 1, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024008', 'Hana Pertiwi', 1, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024009', 'Indra Kusuma', 1, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024010', 'Jasmine Ayu', 1, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024011', 'Kevin Alamsyah', 2, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024012', 'Lina Marlina', 2, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024013', 'Muhammad Fikri', 2, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024014', 'Nadia Safitri', 2, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024015', 'Omar Abdullah', 2, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024016', 'Putri Handayani', 2, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024017', 'Qori Azzahra', 2, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024018', 'Rian Setiawan', 2, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024019', 'Sari Indah', 2, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024020', 'Taufik Hidayat', 2, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024021', 'Umar Faruq', 3, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024022', 'Vina Amelia', 3, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024023', 'Wahyu Kurniawan', 3, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024024', 'Xena Patricia', 3, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024025', 'Yoga Prasetyo', 3, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024026', 'Zahra Kamila', 3, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024027', 'Andi Wijaya', 3, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024028', 'Bella Suci', 3, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024029', 'Candra Lim', 3, 'male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
('2024030', 'Dewi Lestari', 3, 'female', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

-- Exams
INSERT INTO exams (exam_name, subject_id, class_id, exam_date, start_time, end_time, duration_minutes, total_questions, passing_grade, status, show_result, access_code, instructions, created_by) VALUES 
('Ujian Tengah Semester Matematika', 1, 1, '2024-10-15', '08:00:00', '10:00:00', 120, 20, 70, 'completed', TRUE, NULL, 'Kerjakan dengan jujur dan teliti. Gunakan kalkulator jika diperlukan.', 1),
('Ujian Harian IPA', 2, 1, NOW(), '07:00:00', '09:00:00', 120, 15, 75, 'active', FALSE, 'IPA2024', 'Baca setiap soal dengan seksama sebelum menjawab.', 1),
('Ujian Susulan Bahasa Indonesia', 3, 2, '2024-11-01', '10:00:00', '12:00:00', 120, 25, 70, 'draft', FALSE, NULL, 'Ujian susulan untuk siswa yang berhalangan hadir.', 1);

-- Question Bank (sample questions for Mathematics)
INSERT INTO question_bank (subject_id, question, type, difficulty, created_by) VALUES 
(1, 'Jika x + 5 = 12, maka nilai x adalah...', 'multiple_choice', 'easy', 2),
(1, 'Hasil dari 2³ × 2² adalah...', 'multiple_choice', 'easy', 2),
(1, 'Sebuah segitiga memiliki alas 10 cm dan tinggi 8 cm. Luasnya adalah...', 'multiple_choice', 'medium', 2),
(1, 'Faktor persekutuan terbesar dari 24 dan 36 adalah...', 'multiple_choice', 'medium', 2),
(1, 'Jika f(x) = 2x + 3, maka f(5) = ...', 'multiple_choice', 'medium', 2),
(1, 'Persamaan garis lurus yang melalui titik (2,3) dan (4,7) adalah...', 'multiple_choice', 'hard', 2),
(1, 'Nilai dari log₂ 32 adalah...', 'multiple_choice', 'medium', 2),
(1, 'Sebuah lingkaran memiliki jari-jari 7 cm. Kelilingnya adalah... (π = 22/7)', 'multiple_choice', 'easy', 2),
(1, 'Jika a : b = 3 : 4 dan a + b = 28, maka nilai a adalah...', 'multiple_choice', 'hard', 2),
(1, 'Hasil dari (5² - 3²) adalah...', 'multiple_choice', 'easy', 2);

-- Question Bank Options for Mathematics
INSERT INTO question_bank_options (question_bank_id, letter, option_text, is_correct) VALUES 
(1, 'A', '5', FALSE), (1, 'B', '6', FALSE), (1, 'C', '7', TRUE), (1, 'D', '8', FALSE),
(2, 'A', '2⁵', FALSE), (2, 'B', '2⁶', FALSE), (2, 'C', '32', TRUE), (2, 'D', '64', FALSE),
(3, 'A', '20 cm²', FALSE), (3, 'B', '30 cm²', FALSE), (3, 'C', '40 cm²', TRUE), (3, 'D', '80 cm²', FALSE),
(4, 'A', '6', FALSE), (4, 'B', '8', FALSE), (4, 'C', '10', FALSE), (4, 'D', '12', TRUE),
(5, 'A', '10', FALSE), (5, 'B', '11', FALSE), (5, 'C', '12', FALSE), (5, 'D', '13', TRUE),
(6, 'A', 'y = 2x - 1', TRUE), (6, 'B', 'y = 2x + 1', FALSE), (6, 'C', 'y = x + 1', FALSE), (6, 'D', 'y = x - 1', FALSE),
(7, 'A', '4', FALSE), (7, 'B', '5', TRUE), (7, 'C', '6', FALSE), (7, 'D', '8', FALSE),
(8, 'A', '22 cm', FALSE), (8, 'B', '44 cm', TRUE), (8, 'C', '88 cm', FALSE), (8, 'D', '154 cm', FALSE),
(9, 'A', '10', FALSE), (9, 'B', '12', TRUE), (9, 'C', '14', FALSE), (9, 'D', '16', FALSE),
(10, 'A', '14', FALSE), (10, 'B', '15', FALSE), (10, 'C', '16', TRUE), (10, 'D', '17', FALSE);

-- Announcements
INSERT INTO announcements (title, content, target, start_date, end_date, is_active, admin_id) VALUES 
('Selamat Datang di Sistem CBT', 'Sistem Computer Based Test telah siap digunakan. Pastikan Anda login dengan kredensial yang benar.', 'all', '2024-10-01', '2024-12-31', TRUE, 1),
('Jadwal Ujian Tengah Semester', 'UTS akan dilaksanakan pada tanggal 15-20 Oktober 2024. Persiapkan diri Anda dengan baik.', 'all', '2024-10-01', '2024-10-20', TRUE, 1),
('Peraturan Ujian', 'Dilarang membawa HP saat ujian. Kerjakan dengan jujur dan tidak menyontek.', 'specific_class', 1, '2024-10-01', '2024-12-31', TRUE, 1);

-- Activity Log (sample entries)
INSERT INTO activity_log (user_id, role, activity, description, ip_address) VALUES 
(1, 'admin', 'Login', 'Admin logged in successfully', '127.0.0.1'),
(1, 'admin', 'Create Exam', 'Created new exam: Ujian Tengah Semester Matematika', '127.0.0.1'),
(1, 'admin', 'Add Student', 'Added new student to database', '127.0.0.1'),
(2, 'teacher', 'Login', 'Teacher logged in successfully', '127.0.0.1'),
(2, 'teacher', 'Add Question', 'Added questions to question bank', '127.0.0.1'),
(1, 'admin', 'Backup Database', 'Database backup performed', '127.0.0.1'),
(1, 'admin', 'Print Cards', 'Printed exam cards for class 9A', '127.0.0.1'),
(1, 'admin', 'View Reports', 'Viewed exam results report', '127.0.0.1'),
(2, 'teacher', 'Edit Question', 'Modified question in question bank', '127.0.0.1'),
(1, 'admin', 'Settings Update', 'Updated school profile settings', '127.0.0.1');

-- Sample exam results for completed exam
INSERT INTO exam_results (student_id, exam_id, score, correct_count, wrong_count, empty_count, started_at, submitted_at, status) VALUES 
(1, 1, 85.00, 17, 3, 0, '2024-10-15 08:05:00', '2024-10-15 09:30:00', 'completed'),
(2, 1, 75.00, 15, 5, 0, '2024-10-15 08:10:00', '2024-10-15 09:45:00', 'completed'),
(3, 1, 90.00, 18, 2, 0, '2024-10-15 08:00:00', '2024-10-15 09:20:00', 'completed'),
(4, 1, 70.00, 14, 6, 0, '2024-10-15 08:15:00', '2024-10-15 09:50:00', 'completed'),
(5, 1, 80.00, 16, 4, 0, '2024-10-15 08:05:00', '2024-10-15 09:35:00', 'completed'),
(6, 1, 65.00, 13, 7, 0, '2024-10-15 08:20:00', '2024-10-15 09:55:00', 'completed'),
(7, 1, 95.00, 19, 1, 0, '2024-10-15 08:00:00', '2024-10-15 09:15:00', 'completed'),
(8, 1, 60.00, 12, 8, 0, '2024-10-15 08:25:00', '2024-10-15 09:58:00', 'completed'),
(9, 1, 88.00, 17, 3, 0, '2024-10-15 08:02:00', '2024-10-15 09:25:00', 'completed'),
(10, 1, 72.00, 14, 6, 0, '2024-10-15 08:12:00', '2024-10-15 09:48:00', 'completed');

-- Sample attendance for completed exam
INSERT INTO exam_attendance (session_id, student_id, exam_id, check_in_time, status, notes) VALUES 
(1, 1, 1, '2024-10-15 08:00:00', 'present', 'On time'),
(1, 2, 1, '2024-10-15 08:10:00', 'late', '10 minutes late'),
(1, 3, 1, '2024-10-15 07:55:00', 'present', 'On time'),
(1, 4, 1, '2024-10-15 08:15:00', 'late', '15 minutes late'),
(1, 5, 1, '2024-10-15 08:05:00', 'present', 'On time'),
(1, 6, 1, '2024-10-15 08:20:00', 'late', '20 minutes late'),
(1, 7, 1, '2024-10-15 07:50:00', 'present', 'On time'),
(1, 8, 1, '2024-10-15 08:25:00', 'late', '25 minutes late'),
(1, 9, 1, '2024-10-15 08:02:00', 'present', 'On time'),
(1, 10, 1, '2024-10-15 08:12:00', 'present', 'On time');
