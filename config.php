<?php
/**
 * Database Configuration
 * @package ChurchEventSystem
 */
/** @var string $recaptchaSiteKey Google reCAPTCHA Site Key */
$recaptchaSiteKey = '6LdbeR4tAAAAAJci4OLHJ3W8PMAjhr4XicWZAfhG';  // Add your site key

/** @var string $recaptchaSecretKey Google reCAPTCHA Secret Key */
$recaptchaSecretKey = '6LdbeR4tAAAAADms-hpGLS6sZruFiS5hr8NXGmHh';  // Add your secret key

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
/** @var array $dbConfig Database configuration array */
$dbConfig = [
    'host' => 'localhost',
    'user' => 'root',
    'password' => '',
    'database' => 'church_events',
    'port' => 3306,
    'charset' => 'utf8mb4'
];

// Create connection
/** @var mysqli $conn MySQLi connection */
$conn = new mysqli(
    $dbConfig['host'],
    $dbConfig['user'],
    $dbConfig['password'],
    $dbConfig['database'],
    $dbConfig['port']
);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Unable to connect to database. Please try again later.");
}

// Set charset
$conn->set_charset($dbConfig['charset']);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set timezone
date_default_timezone_set('Africa/Nairobi');