<?php
// db.php


// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection details for localhost (XAMPP, WAMP, etc.)
$host = 'localhost';
$username = 'root';      // Default for local server
$password = '';          // Default for local server
$database = 'commerce1';  // Your local database name

// Create a new MySQLi connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if the user is logged in.
 * Redirects to the login page if the user is not authenticated.
 */
function check_auth() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "You must log in to access this page.";
        header("Location: login.php");
        exit();
    }
}

/**
 * Sanitize input to prevent XSS attacks.
 * @param string $data The input data to sanitize.
 * @return string The sanitized data.
 */
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>