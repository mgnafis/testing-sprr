<?php
session_start();

// Clear session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 7200)) {
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

// Redirect if already logged in
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student') {
    header('Location: dashboard.php');
    exit;
}

require_once '../../config/database.php';
$db = Database::getInstance();
$pdo = $db->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Rate limiting check
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM login_attempts 
                           WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute([$ip]);
    $attempts = $stmt->fetch(PDO::FETCH_ASSOC)['attempts'];
    
    if ($attempts >= 5) {
        $error = 'Too many failed attempts. Please try again in 5 minutes.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student && password_verify($password, $student['password'])) {
            // Login successful
            $_SESSION['user_id'] = $student['id'];
            $_SESSION['role'] = 'student';
            $_SESSION['name'] = $student['name'];
            
            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, role, activity, description, ip_address) 
                                   VALUES (?, 'student', 'login', 'Student login successful', ?)");
            $stmt->execute([$student['id'], $ip]);
            
            // Clear failed attempts
            $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
            $stmt->execute([$ip]);
            
            header('Location: dashboard.php');
            exit;
        } else {
            // Login failed
            $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, username, attempt_time) VALUES (?, ?, NOW())");
            $stmt->execute([$ip, $username]);
            
            $error = 'Invalid username or password.';
            
            // Log failed attempt
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, role, activity, description, ip_address) 
                                   VALUES (NULL, 'student', 'login_failed', 'Failed login attempt for: ' . ?, ?)");
            $stmt->execute([$username, $ip]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - CBT Ulangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white text-center">
                <h4><i class="fas fa-graduation-cap me-2"></i>Student Login</h4>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['timeout'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-clock me-2"></i>Your session has expired. Please login again.
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username / Student ID</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="username" name="username" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </button>
                </form>
            </div>
            <div class="card-footer text-center text-muted">
                <small>© <?= date('Y') ?> CBT Ulangan System</small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
