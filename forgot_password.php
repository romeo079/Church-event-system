<?php
/**
 * Forgot Password Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/security.php';
require_once 'includes/mailer.php';
require_once 'includes/recaptcha.php';

/** @var string $message Error message */
$message = '';

/** @var string $success Success message */
$success = '';

// Process forgot password request
if (isPostRequest() && isSubmitted('request_reset')) {
    
    /** @var string $email */
    $email = getSanitizedPost('email', 'email', '');
    
    /** @var string $recaptchaToken */
    $recaptchaToken = getSanitizedPost('recaptcha_token', 'string', '');
    
    // Verify reCAPTCHA
    $secretKey = getRecaptchaSecretKey();
    if (!empty($secretKey) && !verifyRecaptcha($recaptchaToken, $secretKey)) {
        $message = "Security verification failed. Please try again.";
    } elseif (empty($email)) {
        $message = "Please enter your email address.";
    } else {
        // Check if user exists
        $stmt = mysqli_prepare($conn, "SELECT id, fullname, email FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Delete any existing tokens for this email
            $deleteStmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE email = ?");
            mysqli_stmt_bind_param($deleteStmt, "s", $email);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            
            // Insert new token
            $insertStmt = mysqli_prepare($conn, "
                INSERT INTO password_resets (email, token, expires_at, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            mysqli_stmt_bind_param($insertStmt, "sss", $email, $token, $expires);
            
            if (mysqli_stmt_execute($insertStmt)) {
                // Send password reset email
                if (sendPasswordResetEmail($email, $user['fullname'], $token)) {
                    $success = "Password reset instructions have been sent to your email address.";
                    logSystemAction($conn, null, 'password_reset_requested', "Email: {$email}", getClientIP());
                } else {
                    $message = "Failed to send reset email. Please try again later.";
                }
            } else {
                $message = "System error. Please try again.";
            }
            mysqli_stmt_close($insertStmt);
        } else {
            // Don't reveal that email doesn't exist for security
            $success = "If an account exists with that email, you will receive reset instructions.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Church Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <?php echo renderRecaptchaWidget(); ?>
</head>
<body>

<div class="container">
    <div class="card" style="max-width: 450px; margin: 50px auto;">
        <h2>Forgot Password?</h2>
        
        <p>Enter your email address and we'll send you a link to reset your password.</p>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="resetForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       value="<?php echo htmlspecialchars(getSanitizedPost('email', 'string', ''), ENT_QUOTES, 'UTF-8'); ?>" 
                       required>
            </div>
            
            <button type="submit" name="request_reset" class="btn btn-primary btn-block">
                Send Reset Link
            </button>
        </form>
        
        <p class="text-center" style="margin-top: 20px;">
            <a href="login.php">Back to Login</a>
        </p>
        
        <p class="text-center">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </div>
</div>

</body>
</html>