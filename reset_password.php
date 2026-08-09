<?php
/**
 * Reset Password Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/security.php';

/** @var string $token Reset token from URL */
$token = getGetValue('token', 'string', '');

if (empty($token)) {
    header("Location: login.php");
    exit();
}

// Verify token
$stmt = mysqli_prepare($conn, "
    SELECT email, expires_at, created_at 
    FROM password_resets 
    WHERE token = ? AND expires_at > NOW()
");
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$reset = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$reset) {
    header("Location: login.php?expired=1");
    exit();
}

/** @var string $email Email from token */
$email = $reset['email'];

/** @var string $message Error message */
$message = '';

/** @var string $success Success message */
$success = '';

// Process password reset
if (isPostRequest() && isSubmitted('reset_password')) {
    
    /** @var string $password New password */
    $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
    
    /** @var string $confirmPassword Confirm password */
    $confirmPassword = filter_input(INPUT_POST, 'confirm_password', FILTER_UNSAFE_RAW);
    
    // Validation
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($errors)) {
        // Hash new password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user password
        $updateStmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($updateStmt, "ss", $hashedPassword, $email);
        
        if (mysqli_stmt_execute($updateStmt)) {
            // Delete used token
            $deleteStmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE token = ?");
            mysqli_stmt_bind_param($deleteStmt, "s", $token);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            
            // Log the action
            logSystemAction($conn, null, 'password_reset_completed', "Email: {$email}", getClientIP());
            
            $success = "Password reset successful! Redirecting to login...";
            echo '<meta http-equiv="refresh" content="2;url=login.php?reset=1">';
        } else {
            $message = "Failed to reset password. Please try again.";
        }
        mysqli_stmt_close($updateStmt);
    } else {
        $message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Church Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .password-strength {
            height: 4px;
            background: #ddd;
            margin-top: 5px;
            border-radius: 2px;
            transition: width 0.3s;
        }
        .strength-weak { width: 25%; background: #f44336; }
        .strength-fair { width: 50%; background: #ff9800; }
        .strength-good { width: 75%; background: #2196F3; }
        .strength-strong { width: 100%; background: #4CAF50; }
    </style>
</head>
<body>

<div class="container">
    <div class="card" style="max-width: 450px; margin: 50px auto;">
        <h2>Reset Password</h2>
        
        <p>Create a new password for your account.</p>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="password">New Password * (min. 8 characters)</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required>
                <div class="password-strength" id="passwordStrength"></div>
                <small>Must contain uppercase, lowercase, and number</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password *</label>
                <input type="password" 
                       id="confirm_password" 
                       name="confirm_password" 
                       required>
            </div>
            
            <button type="submit" name="reset_password" class="btn btn-primary btn-block">
                Reset Password
            </button>
        </form>
        
        <p class="text-center" style="margin-top: 20px;">
            <a href="login.php">Back to Login</a>
        </p>
    </div>
</div>

<script>
// Password strength meter
const passwordInput = document.getElementById('password');
const confirmInput = document.getElementById('confirm_password');
const strengthBar = document.getElementById('passwordStrength');

function checkPasswordStrength() {
    const password = passwordInput.value;
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    
    strengthBar.className = 'password-strength';
    
    if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
    } else if (strength === 3) {
        strengthBar.classList.add('strength-fair');
    } else if (strength === 4) {
        strengthBar.classList.add('strength-good');
    } else {
        strengthBar.classList.add('strength-strong');
    }
}

function validatePasswordMatch() {
    if (passwordInput.value !== confirmInput.value) {
        confirmInput.setCustomValidity('Passwords do not match');
    } else {
        confirmInput.setCustomValidity('');
    }
}

passwordInput.addEventListener('keyup', checkPasswordStrength);
passwordInput.addEventListener('keyup', validatePasswordMatch);
confirmInput.addEventListener('keyup', validatePasswordMatch);
</script>

</body>
</html>
