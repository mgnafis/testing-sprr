<?php
/**
 * Main Index Page
 * Redirects to appropriate login page
 */

session_start();

// Check if user is already logged in
if (isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'superadmin') {
        header('Location: admin/dashboard.php');
        exit;
    } elseif ($_SESSION['user_role'] === 'student') {
        header('Location: student/dashboard.php');
        exit;
    }
}

// Default redirect to student login
header('Location: student/login.php');
exit;
