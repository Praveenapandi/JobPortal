<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Base URL configuration
define('BASE_URL', 'http://localhost/job_portal');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'job_portal');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if functions are already declared to avoid redeclaration
if (!function_exists('redirect')) {
    // Function to redirect with message
    function redirect($url, $message = null) {
        if ($message) {
            $_SESSION['message'] = $message;
        }
        header("Location: " . $url);
        exit();
    }
}

if (!function_exists('isLoggedIn')) {
    // Check if user is logged in
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('isEmployer')) {
    // Check if user is employer
    function isEmployer() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'employer';
    }
}

if (!function_exists('isJobSeeker')) {
    // Check if user is job seeker
    function isJobSeeker() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'job_seeker';
    }
}

if (!function_exists('isAdmin')) {
    // Check if user is admin
    function isAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }
}
?>