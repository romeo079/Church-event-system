<?php
/**
 * Sanitize and validate input data
 * 
 * @param string $input The input data to sanitize
 * @param string $type The type of data (email, string, int, etc.)
 * @return mixed Sanitized data or false if invalid
 */
function sanitizeInput($input, $type = 'string') {
    /** @var string|int|false $sanitized Sanitized value */
    $sanitized = false;
    
    switch ($type) {
        case 'email':
            $sanitized = filter_var(trim($input), FILTER_SANITIZE_EMAIL);
            if (!filter_var($sanitized, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            break;
            
        case 'int':
            $sanitized = filter_var($input, FILTER_VALIDATE_INT);
            break;
            
        case 'string':
            $sanitized = htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
            break;
            
        default:
            $sanitized = htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    return $sanitized;
}

/**
 * Get POST data safely
 * 
 * @param string $key The POST key to retrieve
 * @param string $type The data type
 * @param mixed $default Default value if not found
 * @return mixed Sanitized value or default
 */
function getPost($key, $type = 'string', $default = null) {
    /** @var mixed $value Value from POST or default */
    $value = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW);
    
    if ($value === null || $value === false) {
        return $default;
    }
    
    return sanitizeInput($value, $type);
}

/**
 * Get GET data safely
 * 
 * @param string $key The GET key to retrieve
 * @param string $type The data type
 * @param mixed $default Default value if not found
 * @return mixed Sanitized value or default
 */
function getGet($key, $type = 'string', $default = null) {
    /** @var mixed $value Value from GET or default */
    $value = filter_input(INPUT_GET, $key, FILTER_UNSAFE_RAW);
    
    if ($value === null || $value === false) {
        return $default;
    }
    
    return sanitizeInput($value, $type);
}

/**
 * Validate login credentials
 * 
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @param string $password User password
 * @return array|false User data or false if invalid
 */
function validateLogin($conn, $email, $password) {
    /** @var mysqli_stmt $stmt Prepared statement */
    $stmt = mysqli_prepare($conn, "SELECT id, fullname, email, password, role FROM users WHERE email = ?");
    
    if (!$stmt) {
        return false;
    }
    
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    
    /** @var mysqli_result $result Query result */
    $result = mysqli_stmt_get_result($stmt);
    
    /** @var array|false $user User data */
    $user = mysqli_fetch_assoc($result);
    
    mysqli_stmt_close($stmt);
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}
?>