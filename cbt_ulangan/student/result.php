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

// Get result
$stmt = $pdo->prepare("SELECT * FROM exam_results WHERE exam_id = ? AND student_id = ?");
$stmt->execute([$exam_id, $student_id]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    header('Location: dashboard.php');
    exit;
}

// Get user's answers
$stmt = $pdo->prepare("SELECT sa.*, qb.question, qb.type, eq.question_number
                       FROM student_answers sa
                       JOIN exam_questions eq ON sa.question_id = eq.id
                       JOIN question_bank qb ON eq.question_bank_id = qb.id
                       WHERE sa.session_id IN (
                           SELECT id FROM exam_sessions WHERE exam_id = ? AND student_id = ?
                       )
                       ORDER BY eq.question_number");
$stmt->execute([$exam_id, $student_id]);
$user_answers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create answer map
$answer_map = [];
foreach ($user_answers as $ans) {
    $answer_map[$ans['question_id']] = $ans['answer'];
}

// Get correct answers for review (only if show_result is enabled)
$show_correct = false;
if ($exam['show_result']) {
    $stmt = $pdo->prepare("SELECT qb.id as question_id, qbo.letter as correct_letter
                           FROM exam_questions eq
                           JOIN question_bank qb ON eq.question_bank_id = qb.id
                           JOIN question_bank_options qbo ON qb.id = qbo.question_bank_id AND qbo.is_correct = 1
                           WHERE eq.exam_id = ?");
    $stmt->execute([$exam_id]);
    $correct_answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($correct_answers as $ca) {
        $answer_map['correct_' . $ca['question_id']] = $ca['correct_letter'];
    }
    $show_correct = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Result - CBT Ulangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            margin: 0 auto;
        }
        .review-card { border-left: 4px solid #dee2e6; }
        .review-card.correct { border-left-color: #198754; }
        .review-card.incorrect { border-left-color: #dc3545; }
        .your-answer { background: #e7f1ff; padding: 5px 10px; border-radius: 3px; }
        .correct-answer { background: #d1e7dd; padding: 5px 10px; border-radius: 3px; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <!-- Result Header -->
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white text-center">
                <h3><i class="fas fa-trophy me-2"></i>Exam Result</h3>
            </div>
            <div class="card-body text-center">
                <h4><?= htmlspecialchars($exam['exam_name']) ?></h4>
                <p class="text-muted"><?= htmlspecialchars($exam['subject_name']) ?> | <?= date('d/m/Y H:i', strtotime($result['completed_at'])) ?></p>
                
                <div class="score-circle <?= $result['score'] >= $exam['passing_grade'] ? 'bg-success text-white' : 'bg-danger text-white' ?> mb-4">
                    <?= number_format($result['score'], 1) ?>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h5 class="text-primary"><?= $result['status'] === 'pass' ? 'PASSED' : 'FAILED' ?></h5>
                            <small class="text-muted">Status</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h5 class="text-info"><?= $exam['passing_grade'] ?></h5>
                            <small class="text-muted">Passing Grade</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h5 class="text-warning"><?= count($user_answers) ?></h5>
                            <small class="text-muted">Answered</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h5 class="text-success"><?= $result['score'] >= $exam['passing_grade'] ? round($result['score'] / 100 * count($user_answers)) : 0 ?></h5>
                            <small class="text-muted">Correct</small>
                        </div>
                    </div>
                </div>
                
                <?php if ($exam['show_result']): ?>
                <button class="btn btn-outline-primary" onclick="toggleReview()">
                    <i class="fas fa-eye me-2"></i>Show Answer Review
                </button>
                <?php endif; ?>
                
                <hr>
                
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home me-2"></i>Back to Dashboard
                </a>
                <button class="btn btn-secondary" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Print Result
                </button>
            </div>
        </div>
        
        <!-- Answer Review -->
        <?php if ($exam['show_result']): ?>
        <div id="review-section" class="mt-4" style="display: none;">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-list-check me-2"></i>Answer Review</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->prepare("SELECT eq.*, qb.question, qb.type
                                           FROM exam_questions eq
                                           JOIN question_bank qb ON eq.question_bank_id = qb.id
                                           WHERE eq.exam_id = ?
                                           ORDER BY eq.question_number");
                    $stmt->execute([$exam_id]);
                    $all_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($all_questions as $idx => $question): 
                        $user_answer = $answer_map[$question['id']] ?? null;
                        $correct_answer = $answer_map['correct_' . $question['id']] ?? null;
                        $is_correct = ($user_answer === $correct_answer);
                    ?>
                    <div class="card review-card <?= $is_correct ? 'correct' : 'incorrect' ?> mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <strong>Question <?= $question['question_number'] ?></strong>
                                <span class="badge <?= $is_correct ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $is_correct ? 'Correct' : 'Incorrect' ?>
                                </span>
                            </div>
                            <p><?= nl2br(htmlspecialchars($question['question'])) ?></p>
                            
                            <div class="mt-3">
                                <div class="your-answer">
                                    <strong>Your Answer:</strong> 
                                    <?php if ($user_answer): ?>
                                        <?= $user_answer ?>
                                    <?php else: ?>
                                        <em class="text-muted">Not answered</em>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!$is_correct && $correct_answer): ?>
                                <div class="correct-answer mt-2">
                                    <strong>Correct Answer:</strong> <?= $correct_answer ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleReview() {
            const section = document.getElementById('review-section');
            if (section.style.display === 'none') {
                section.style.display = 'block';
                section.scrollIntoView({ behavior: 'smooth' });
            } else {
                section.style.display = 'none';
            }
        }
    </script>
</body>
</html>
