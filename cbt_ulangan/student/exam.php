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
$exam_id = $_GET['exam_id'] ?? null;

if (!$exam_id) {
    header('Location: dashboard.php');
    exit;
}

// Get exam details
$stmt = $pdo->prepare("SELECT e.*, s.subject_name, c.class_name 
                       FROM exams e
                       JOIN subjects s ON e.subject_id = s.id
                       LEFT JOIN classes c ON e.class_id = c.id
                       WHERE e.id = ?");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    die('Exam not found');
}

// Check if already completed
$stmt = $pdo->prepare("SELECT * FROM exam_results WHERE exam_id = ? AND student_id = ?");
$stmt->execute([$exam_id, $student_id]);
$existing_result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing_result) {
    header('Location: result.php?exam_id=' . $exam_id);
    exit;
}

// Check or create session
$stmt = $pdo->prepare("SELECT * FROM exam_sessions WHERE exam_id = ? AND student_id = ?");
$stmt->execute([$exam_id, $student_id]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    // Create new session
    $end_time = date('Y-m-d H:i:s', strtotime('+'. $exam['duration'] .' minutes'));
    $stmt = $pdo->prepare("INSERT INTO exam_sessions (exam_id, student_id, start_time, end_time, status) 
                           VALUES (?, ?, NOW(), ?, 'ongoing')");
    $stmt->execute([$exam_id, $student_id, $end_time]);
    $session_id = $pdo->lastInsertId();
    
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, role, activity, description, ip_address) 
                           VALUES (?, 'student', 'start_exam', 'Started exam: " . $exam['exam_name'] . "', ?)");
    $stmt->execute([$student_id, $_SERVER['REMOTE_ADDR']]);
} else {
    $session_id = $session['id'];
    if ($session['status'] === 'completed') {
        header('Location: result.php?exam_id=' . $exam_id);
        exit;
    }
}

// Get questions for this exam
$stmt = $pdo->prepare("SELECT eq.*, qb.question, qb.type, qb.image
                       FROM exam_questions eq
                       JOIN question_bank qb ON eq.question_bank_id = qb.id
                       WHERE eq.exam_id = ?
                       ORDER BY eq.question_number");
$stmt->execute([$exam_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get options for each question
foreach ($questions as &$question) {
    $stmt = $pdo->prepare("SELECT * FROM question_bank_options WHERE question_bank_id = ? ORDER BY letter");
    $stmt->execute([$question['question_bank_id']]);
    $question['options'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($question);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    $answers = $_POST['answer'] ?? [];
    $correct = 0;
    $total = count($questions);
    
    foreach ($questions as $question) {
        $user_answer = $answers[$question['id']] ?? null;
        
        // Save answer
        $stmt = $pdo->prepare("INSERT INTO student_answers (session_id, question_id, answer) 
                               VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE answer = ?");
        $stmt->execute([$session_id, $question['id'], $user_answer, $user_answer]);
        
        // Check if correct
        foreach ($question['options'] as $option) {
            if ($option['is_correct'] && $option['letter'] === $user_answer) {
                $correct++;
                break;
            }
        }
    }
    
    $score = ($correct / $total) * 100;
    $status = $score >= $exam['passing_grade'] ? 'pass' : 'fail';
    
    // Save result
    $stmt = $pdo->prepare("INSERT INTO exam_results (exam_id, student_id, score, status, completed_at) 
                           VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$exam_id, $student_id, $score, $status]);
    
    // Update session
    $stmt = $pdo->prepare("UPDATE exam_sessions SET status = 'completed', submitted_at = NOW() WHERE id = ?");
    $stmt->execute([$session_id]);
    
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, role, activity, description, ip_address) 
                           VALUES (?, 'student', 'submit_exam', 'Submitted exam: " . $exam['exam_name'] . " - Score: " . number_format($score, 1) . "', ?)");
    $stmt->execute([$student_id, $_SERVER['REMOTE_ADDR']]);
    
    header('Location: result.php?exam_id=' . $exam_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($exam['exam_name']) ?> - CBT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .question-card { display: none; }
        .question-card.active { display: block; }
        .option-label { cursor: pointer; padding: 10px; border: 2px solid #dee2e6; border-radius: 5px; margin-bottom: 8px; transition: all 0.2s; }
        .option-label:hover { background: #f8f9fa; }
        .option-label input:checked + span { font-weight: bold; color: #0d6efd; }
        .option-label:has(input:checked) { border-color: #0d6efd; background: #e7f1ff; }
        .timer-box { position: fixed; top: 70px; right: 20px; background: #dc3545; color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; z-index: 1000; }
        .question-nav { display: flex; flex-wrap: wrap; gap: 5px; max-height: 300px; overflow-y: auto; }
        .question-nav-btn { width: 40px; height: 40px; padding: 0; font-size: 14px; }
        .question-nav-btn.answered { background: #198754; color: white; }
        .question-nav-btn.current { border: 3px solid #0d6efd; }
    </style>
</head>
<body class="bg-light">
    <!-- Timer -->
    <div class="timer-box" id="timer">
        <i class="fas fa-clock me-2"></i><span id="time-display">--:--</span>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-file-alt me-2"></i><?= htmlspecialchars($exam['exam_name']) ?>
            </a>
            <span class="navbar-text text-white">
                <?= htmlspecialchars($exam['subject_name']) ?> | <?= htmlspecialchars($exam['class_name'] ?? 'All Classes') ?>
            </span>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Question Area -->
            <div class="col-md-9">
                <form method="POST" id="exam-form">
                    <?php foreach ($questions as $idx => $question): ?>
                    <div class="card shadow-sm question-card <?= $idx === 0 ? 'active' : '' ?>" data-question="<?= $idx ?>">
                        <div class="card-header">
                            <h5 class="mb-0">Question <?= $question['question_number'] ?> of <?= count($questions) ?>
                                <span class="badge bg-info float-end"><?= strtoupper($question['type']) ?></span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($question['image']): ?>
                            <img src="../../<?= htmlspecialchars($question['image']) ?>" alt="Question image" class="img-fluid mb-3" style="max-height: 300px;">
                            <?php endif; ?>
                            
                            <p class="lead"><?= nl2br(htmlspecialchars($question['question'])) ?></p>
                            
                            <div class="mt-4">
                                <?php foreach ($question['options'] as $option): ?>
                                <label class="option-label d-block">
                                    <input type="radio" name="answer[<?= $question['id'] ?>]" value="<?= $option['letter'] ?>" class="d-none">
                                    <span><strong><?= $option['letter'] ?>.</strong> <?= htmlspecialchars($option['option_text']) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn btn-secondary" onclick="prevQuestion()">
                                <i class="fas fa-chevron-left me-1"></i> Previous
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextQuestion()">
                                Next <i class="fas fa-chevron-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="card shadow-sm mt-3">
                        <div class="card-body text-center">
                            <h5>Are you sure you want to submit?</h5>
                            <p class="text-muted">Make sure you have answered all questions.</p>
                            <button type="submit" name="submit_exam" class="btn btn-success btn-lg" onclick="return confirmSubmit()">
                                <i class="fas fa-check-circle me-2"></i>Submit Exam
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Navigation Panel -->
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h6 class="mb-0">Question Navigator</h6>
                    </div>
                    <div class="card-body">
                        <div class="question-nav" id="question-nav">
                            <?php for ($i = 0; $i < count($questions); $i++): ?>
                            <button type="button" class="btn btn-outline-secondary question-nav-btn <?= $i === 0 ? 'current' : '' ?>" 
                                    onclick="goToQuestion(<?= $i ?>)" data-idx="<?= $i ?>">
                                <?= $i + 1 ?>
                            </button>
                            <?php endfor; ?>
                        </div>
                        <hr>
                        <small class="text-muted">
                            <span class="badge bg-success">Answered</span>
                            <span class="badge bg-outline-secondary">Not Answered</span>
                        </small>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-body">
                        <h6>Exam Info</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>Duration:</strong> <?= $exam['duration'] ?> minutes</li>
                            <li><strong>Questions:</strong> <?= count($questions) ?></li>
                            <li><strong>Passing Grade:</strong> <?= $exam['passing_grade'] ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="exam-duration" value="<?= $exam['duration'] ?>">
    <input type="hidden" id="session-end-time" value="<?= $session['end_time'] ?>">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let currentQuestion = 0;
        const totalQuestions = <?= count($questions) ?>;
        
        function showQuestion(idx) {
            $('.question-card').removeClass('active');
            $(`.question-card[data-question="${idx}"]`).addClass('active');
            
            $('.question-nav-btn').removeClass('current');
            $(`.question-nav-btn[data-idx="${idx}"]`).addClass('current');
            
            currentQuestion = idx;
            updateNavButtons();
        }
        
        function nextQuestion() {
            if (currentQuestion < totalQuestions - 1) {
                showQuestion(currentQuestion + 1);
            }
        }
        
        function prevQuestion() {
            if (currentQuestion > 0) {
                showQuestion(currentQuestion - 1);
            }
        }
        
        function goToQuestion(idx) {
            showQuestion(idx);
        }
        
        function updateNavButtons() {
            $('input[type="radio"]:checked').each(function() {
                const questionCard = $(this).closest('.question-card');
                const idx = parseInt(questionCard.data('question'));
                $(`.question-nav-btn[data-idx="${idx}"]`).addClass('answered');
            });
        }
        
        function confirmSubmit() {
            const answered = $('input[type="radio"]:checked').length;
            const unanswered = totalQuestions - answered;
            
            if (unanswered > 0) {
                Swal.fire({
                    title: 'Unanswered Questions',
                    text: `You have ${unanswered} unanswered question(s). Are you sure you want to submit?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Submit',
                    cancelButtonText: 'Continue'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        event.preventDefault();
                    }
                });
            }
            return true;
        }
        
        // Timer
        const endTime = new Date($('#session-end-time').val()).getTime();
        
        function updateTimer() {
            const now = new Date().getTime();
            const distance = endTime - now;
            
            if (distance < 0) {
                $('#time-display').text('TIME\'S UP!');
                Swal.fire({
                    title: 'Time\'s Up!',
                    text: 'Your exam will be submitted automatically.',
                    icon: 'warning'
                }).then(() => {
                    $('#exam-form').submit();
                });
                return;
            }
            
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            $('#time-display').text(`${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`);
            
            if (distance < 300000) { // Less than 5 minutes
                $('.timer-box').addClass('bg-danger').removeClass('bg-warning');
            }
        }
        
        setInterval(updateTimer, 1000);
        updateTimer();
        
        // Auto-save answers
        $('input[type="radio"]').change(updateNavButtons);
        
        // Prevent leaving page
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = '';
        });
    </script>
</body>
</html>
