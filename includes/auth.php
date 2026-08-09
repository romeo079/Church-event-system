<?php
/**
 * Authentication Functions
 * @package ChurchEventSystem
 */

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    /** @var bool $isLoggedIn Session login status */
    $isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['logged_in']);
    return $isLoggedIn === true;
}

/**
 * Check if user is admin
 * 
 * @return bool
 */
function isAdmin() {
    /** @var bool $isAdmin User role check */
    $isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    return $isAdmin && isLoggedIn();
}

/**
 * Check if user is member
 * 
 * @return bool
 */
function isMember() {
    /** @var bool $isMember User role check */
    $isMember = isset($_SESSION['role']) && $_SESSION['role'] === 'member';
    return $isMember && isLoggedIn();
}

/**
 * Require login - redirect if not logged in
 * 
 * @param string $redirectUrl URL to redirect to
 * @return void
 */
function requireLogin($redirectUrl = 'login.php') {
    if (!isLoggedIn()) {
        header("Location: " . $redirectUrl);
        exit();
    }
}

/**
 * Require admin access - redirect if not admin
 * 
 * @param string $redirectUrl URL to redirect to
 * @return void
 */
function requireAdmin($redirectUrl = 'login.php') {
    if (!isAdmin()) {
        header("Location: " . $redirectUrl);
        exit();
    }
}

/**
 * Require member access - redirect if not member
 * 
 * @param string $redirectUrl URL to redirect to
 * @return void
 */
function requireMember($redirectUrl = 'login.php') {
    if (!isMember()) {
        header("Location: " . $redirectUrl);
        exit();
    }
}

/**
 * Get current user data
 * 
 * @param mysqli $conn Database connection
 * @return array|false User data or false
 */
function getCurrentUser($conn) {
    if (!isLoggedIn()) {
        return false;
    }
    
    /** @var int $userId Current user ID */
    $userId = $_SESSION['user_id'];
    
    /** @var mysqli_stmt $stmt Prepared statement */
    $stmt = mysqli_prepare($conn, "SELECT id, fullname, email, phone, role, created_at FROM users WHERE id = ?");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        /** @var mysqli_result $result Query result */
        $result = mysqli_stmt_get_result($stmt);
        /** @var array|false $user User data */
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        return $user;
    }
    
    return false;
}

/**
 * Logout user
 * 
 * @return void
 */
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
}