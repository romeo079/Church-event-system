<?php
/**
 * Bootstrap file - Load all configurations and settings
 */

// Define access constant to prevent direct file access
define('ACCESS_ALLOWED', true);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);  // Set to 0 in production

// Load configuration
require_once __DIR__ . '/../config.php';

// Load functions
require_once __DIR__ . '/functions.php';

// Set default timezone
date_default_timezone_set('Africa/Nairobi'); // Adjust to your timezone
