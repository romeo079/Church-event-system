<?php
/**
 * Logout Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/auth.php';

// Perform logout
logout();

// Redirect to login page
header("Location: login.php?logout=1");
exit();