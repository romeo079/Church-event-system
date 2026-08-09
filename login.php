<?php
/**
 * Login Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/security.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php'));
    exit();
}

/** @var string $message Error message */
$message = '';

// Process login
if (isPostRequest() && isSubmitted('login')) {
    
    /** @var string $email */
    $email = getSanitizedPost('email', 'email', '');
    
    /** @var string $password */
    $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
    
    if (!empty($email) && !empty($password)) {
        // Get user from database
        $stmt = mysqli_prepare($conn, "SELECT id, fullname, email, password, role, email_verified FROM users WHERE email = ?");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            
            if ($user && password_verify($password, $user['password'])) {
                // Check if email is verified
                if ($user['email_verified'] != 1) {
                    $message = "Please verify your email before logging in. Check your inbox for the verification link.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['fullname'] = $user['fullname'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['logged_in'] = true;
                    
                    $redirectUrl = ($user['role'] === 'admin') ? 'admin/dashboard.php' : 'member/dashboard.php';
                    header("Location: " . $redirectUrl);
                    exit();
                }
            } else {
                $message = "Invalid email or password.";
            }
        }
    } elseif (empty($message)) {
        $message = "Please enter both email and password.";
    }
}

$registrationSuccess = getGetValue('success', 'int', 0);
$resetSuccess = getGetValue('reset', 'int', 0);
$verified = getGetValue('verified', 'int', 0);
$sent = getGetValue('sent', 'int', 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Church Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card" style="max-width: 400px; margin: 50px auto;">
        <h2>Login</h2>
        
        <?php if ($verified === 1): ?>
            <div class="alert alert-success">
                ✅ Email verified successfully! You can now login to your account.
            </div>
        <?php endif; ?>
        
        <?php if ($sent === 1): ?>
            <div class="alert alert-info">
                📧 Registration successful! Please check your email and click the verification link.
            </div>
        <?php endif; ?>
        
        <?php if ($registrationSuccess === 1): ?>
            <div class="alert alert-success">
                ✅ Registration successful! Please check your email to verify your account.
            </div>
        <?php endif; ?>
        
        <?php if ($resetSuccess === 1): ?>
            <div class="alert alert-success">
                ✅ Password reset successful! Please login with your new password.
            </div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars(getSanitizedPost('email', 'string', ''), ENT_QUOTES, 'UTF-8'); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" name="login" class="btn btn-primary btn-block">
                Login
            </button>
        </form>
        
        <p class="text-center" style="margin-top: 20px;">
            <a href="forgot_password.php">Forgot Password?</a>
        </p>
        
        <p class="text-center">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </div>
</div>

</body>
</html>