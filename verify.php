<?php
/**
 * Email Verification Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/security.php';

/** @var string $token Verification token from URL */
$token = getGetValue('token', 'string', '');

if (empty($token)) {
    header("Location: login.php");
    exit();
}

// Find user with this token
$stmt = mysqli_prepare($conn, "
    SELECT id, email, fullname, verification_token, token_expires 
    FROM users 
    WHERE verification_token = ? AND email_verified = 0
");

mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

/** @var string $message Status message */
$message = '';

if ($user) {
    // Check if token expired
    $currentTime = date('Y-m-d H:i:s');
    
    if ($user['token_expires'] > $currentTime) {
        // Update user as verified
        $updateStmt = mysqli_prepare($conn, "
            UPDATE users 
            SET email_verified = 1, verification_token = NULL, token_expires = NULL 
            WHERE id = ?
        ");
        
        mysqli_stmt_bind_param($updateStmt, "i", $user['id']);
        
        if (mysqli_stmt_execute($updateStmt)) {
            // Redirect to login with success message
            header("Location: login.php?verified=1");
            exit();
        } else {
            $message = "Verification failed. Please try again.";
        }
        mysqli_stmt_close($updateStmt);
    } else {
        $message = "expired";
    }
} else {
    $message = "invalid";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - Church Event System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .verification-container {
            max-width: 500px;
            margin: 50px auto;
            text-align: center;
        }
        .verification-container .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .verification-container h2 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .verification-container p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #45a049;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<div class="container">
    <div class="verification-container">
        <?php if ($message === 'invalid'): ?>
            <div class="card">
                <div class="icon">❌</div>
                <h2>Invalid Verification Link</h2>
                <p>The verification link is invalid or has already been used.</p>
                <a href="login.php" class="btn">Back to Login</a>
            </div>
            
        <?php elseif ($message === 'expired'): ?>
            <div class="card">
                <div class="icon">⏰</div>
                <h2>Verification Link Expired</h2>
                <p>The verification link has expired (valid for 24 hours).</p>
                <p>Please contact support or register again.</p>
                <a href="register.php" class="btn">Register Again</a>
            </div>
            
        <?php elseif ($message === 'Verification failed. Please try again.'): ?>
            <div class="card">
                <div class="icon">⚠️</div>
                <h2>Verification Error</h2>
                <p><?php echo $message; ?></p>
                <a href="login.php" class="btn">Back to Login</a>
            </div>
            
        <?php else: ?>
            <div class="card">
                <div class="icon">🔄</div>
                <h2>Verifying...</h2>
                <p>Please wait while we verify your account.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>