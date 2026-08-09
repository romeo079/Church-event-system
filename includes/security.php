<?php
/**
 * Security Helper Functions
 * No direct superglobal access - PHP 8.1+ compatible
 * @package ChurchEventSystem
 */

/**
 * Sanitize string input (replaces deprecated FILTER_SANITIZE_STRING)
 *
 * @param string $input The input to sanitize
 * @param bool $preserveNewlines Whether to preserve newlines
 * @return string
 */
function sanitizeString($input, $preserveNewlines = false)
{
    if (!is_string($input)) {
        return '';
    }
    
    $trimmed = trim($input);
    $stripped = strip_tags($trimmed);
    
    if ($preserveNewlines) {
        $escaped = htmlspecialchars($stripped, ENT_QUOTES, 'UTF-8');
    } else {
        $collapsed = preg_replace('/\s+/', ' ', $stripped);
        $escaped = htmlspecialchars($collapsed, ENT_QUOTES, 'UTF-8');
    }
    
    return $escaped;
}

/**
 * Get sanitized POST value with type validation
 *
 * @param string $key POST parameter key
 * @param string $type Expected type (email, string, int, phone)
 * @param mixed $default Default value
 * @return mixed
 */
function getSanitizedPost($key, $type = 'string', $default = null)
{
    $value = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW);
    
    if ($value === null || $value === false) {
        return $default;
    }
    
    $trimmed = trim($value);
    
    switch ($type) {
        case 'email':
            $sanitized = filter_var($trimmed, FILTER_SANITIZE_EMAIL);
            $isValid = filter_var($sanitized, FILTER_VALIDATE_EMAIL);
            return $isValid ? $sanitized : $default;
            
        case 'int':
            $filtered = filter_var($trimmed, FILTER_VALIDATE_INT);
            return $filtered !== false ? $filtered : $default;
            
        case 'phone':
            $cleaned = preg_replace('/[^0-9+]/', '', $trimmed);
            return !empty($cleaned) ? $cleaned : $default;
            
        case 'string':
        default:
            return sanitizeString($trimmed);
    }
}

/**
 * Get sanitized GET value
 *
 * @param string $key GET parameter key
 * @param string $type Expected type
 * @param mixed $default Default value
 * @return mixed
 */
function getGetValue($key, $type = 'string', $default = null)
{
    $value = filter_input(INPUT_GET, $key, FILTER_UNSAFE_RAW);
    
    if ($value === null || $value === false) {
        return $default;
    }
    
    $trimmed = trim($value);
    
    switch ($type) {
        case 'int':
            $filtered = filter_var($trimmed, FILTER_VALIDATE_INT);
            return $filtered !== false ? $filtered : $default;
            
        case 'string':
        default:
            return sanitizeString($trimmed);
    }
}

/**
 * Get sanitized SERVER value
 *
 * @param string $key SERVER parameter key
 * @param string $type Expected type (ip, int, method, url, string)
 * @param mixed $default Default value
 * @return mixed
 */
function getServerValue($key, $type = 'string', $default = null)
{
    $value = filter_input(INPUT_SERVER, $key, FILTER_UNSAFE_RAW);
    
    if ($value === null || $value === false) {
        return $default;
    }
    
    $trimmed = trim($value);
    
    switch ($type) {
        case 'ip':
            return filter_var($trimmed, FILTER_VALIDATE_IP) ?: $default;
        case 'int':
            return filter_var($trimmed, FILTER_VALIDATE_INT) ?: $default;
        case 'method':
            return strtoupper(preg_replace('/[^A-Z]/', '', $trimmed)) ?: $default;
        case 'url':
            return filter_var($trimmed, FILTER_SANITIZE_URL) ?: $default;
        default:
            return sanitizeString($trimmed);
    }
}

/**
 * Check if request is POST
 *
 * @return bool
 */
function isPostRequest()
{
    $method = getServerValue('REQUEST_METHOD', 'method', 'GET');
    return $method === 'POST';
}

/**
 * Check if form field is submitted
 *
 * @param string $fieldName Field name to check
 * @return bool
 */
function isSubmitted($fieldName)
{
    $value = filter_input(INPUT_POST, $fieldName, FILTER_UNSAFE_RAW);
    return $value !== null && $value !== false;
}

/**
 * Get client IP address safely
 *
 * @return string
 */
function getClientIP()
{
    $sources = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    
    foreach ($sources as $source) {
        $ip = filter_input(INPUT_SERVER, $source, FILTER_VALIDATE_IP);
        if ($ip !== false && $ip !== null) {
            return $ip;
        }
    }
    
    return '0.0.0.0';
}

/**
 * Log system action
 *
 * @param mysqli $conn Database connection
 * @param int|null $userId User ID
 * @param string $action Action name
 * @param string $details Action details
 * @param string $ipAddress IP address
 * @return bool
 */
function logSystemAction($conn, $userId, $action, $details, $ipAddress)
{
    $stmt = mysqli_prepare($conn, "
        INSERT INTO system_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isss", $userId, $action, $details, $ipAddress);
        $result = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $result;
    }
    
    return false;
}

/**
 * Get server hostname safely
 *
 * @return string
 */
function getServerHost()
{
    $host = filter_input(INPUT_SERVER, 'HTTP_HOST', FILTER_SANITIZE_URL);
    
    if (empty($host)) {
        $host = filter_input(INPUT_SERVER, 'SERVER_NAME', FILTER_SANITIZE_URL);
    }
    
    if (empty($host)) {
        $host = 'localhost';
    }
    
    $cleanHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)$host);
    
    return $cleanHost ?: 'localhost';
}

/**
 * Get base URL of the application
 *
 * @return string
 */
function getBaseUrl()
{
    $https = filter_input(INPUT_SERVER, 'HTTPS', FILTER_UNSAFE_RAW);
    $protocol = (!empty($https) && $https !== 'off') ? 'https' : 'http';
    $host = getServerHost();
    
    return $protocol . '://' . $host . '/church-event-system';
}

// Include auth functions
require_once __DIR__ . '/auth.php';
?>