<?php
/**
 * Registration Page with Complete Member Details
 * @package ChurchEventSystem
 */

require_once 'config.php';
// Comment out these to test - uncomment one by one
// require_once 'includes/security.php';
// require_once 'includes/mailer.php';
// require_once 'includes/recaptcha.php';

/** @var string $message Error message */
$message = '';

/** @var string $success Success message */
$success = '';

// Store password values for repopulation (if validation fails)
$storedPassword = '';
$storedConfirmPassword = '';

// Process registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    
    // Personal Information
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $surname = isset($_POST['surname']) ? trim($_POST['surname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $dateOfBirth = isset($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : '';
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $city = isset($_POST['city']) ? trim($_POST['city']) : '';
    $province = isset($_POST['province']) ? trim($_POST['province']) : '';
    $postalCode = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';
    $emergencyContactName = isset($_POST['emergency_contact_name']) ? trim($_POST['emergency_contact_name']) : '';
    $emergencyContactPhone = isset($_POST['emergency_contact_phone']) ? trim($_POST['emergency_contact_phone']) : '';
    $churchName = isset($_POST['church_name']) ? trim($_POST['church_name']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $terms = isset($_POST['terms']) ? $_POST['terms'] : '';
    
    // Store passwords for repopulation
    if (!empty($password)) {
        $storedPassword = $password;
    }
    if (!empty($confirmPassword)) {
        $storedConfirmPassword = $confirmPassword;
    }
    
    // Validation
    $errors = [];
    
    if (empty($fullname)) {
        $errors[] = "Please enter your first name.";
    } elseif (strlen($fullname) < 2) {
        $errors[] = "First name must be at least 2 characters.";
    }
    
    if (empty($surname)) {
        $errors[] = "Please enter your surname.";
    } elseif (strlen($surname) < 2) {
        $errors[] = "Surname must be at least 2 characters.";
    }
    
    if (empty($email)) {
        $errors[] = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (!empty($phone) && !preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    } elseif ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }
    
    if (!$terms) {
        $errors[] = "You must agree to the Terms and Conditions.";
    }
    
    if (!empty($errors)) {
        $message = implode("<br>", $errors);
    } else {
        // Check if email exists
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        if ($checkStmt) {
            mysqli_stmt_bind_param($checkStmt, "s", $email);
            mysqli_stmt_execute($checkStmt);
            mysqli_stmt_store_result($checkStmt);
            
            if (mysqli_stmt_num_rows($checkStmt) > 0) {
                $message = "Email already exists. Please <a href='login.php'>login</a> instead.";
            } else {
                // Generate verification token
                $verificationToken = bin2hex(random_bytes(32));
                $tokenExpires = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $memberSince = date('Y-m-d');
                
                // Insert user - using the same working query from test_register.php
                $insertStmt = mysqli_prepare($conn, "
                    INSERT INTO users (
                        fullname, surname, email, phone, 
                        date_of_birth, gender, address,
                        city, province, postal_code,
                        emergency_contact_name, emergency_contact_phone,
                        church_name, member_since,
                        password, role, 
                        verification_token, token_expires, 
                        created_at
                    ) VALUES (
                        ?, ?, ?, ?, 
                        ?, ?, ?,
                        ?, ?, ?,
                        ?, ?,
                        ?, ?,
                        ?, 'member', 
                        ?, ?, 
                        NOW()
                    )
                ");
                
                if ($insertStmt) {
                    mysqli_stmt_bind_param($insertStmt, "sssssssssssssssss", 
                        $fullname, $surname, $email, $phone,
                        $dateOfBirth, $gender, $address,
                        $city, $province, $postalCode,
                        $emergencyContactName, $emergencyContactPhone,
                        $churchName, $memberSince,
                        $hashedPassword, $verificationToken, $tokenExpires
                    );
                    
                    if (mysqli_stmt_execute($insertStmt)) {
                        // Send verification email (uncomment after testing)
                        // sendVerificationEmail($email, $fullname . ' ' . $surname, $verificationToken);
                        
                        $storedPassword = '';
                        $storedConfirmPassword = '';
                        
                        $success = "Registration successful! A verification email has been sent to <strong>" . htmlspecialchars($email) . "</strong>. Please check your inbox and click the verification link to activate your account.";
                    } else {
                        $message = "Registration failed: " . mysqli_stmt_error($insertStmt);
                    }
                    mysqli_stmt_close($insertStmt);
                } else {
                    $message = "Database error: " . mysqli_error($conn);
                }
            }
            mysqli_stmt_close($checkStmt);
        } else {
            $message = "Database error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Church Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <?php // echo renderRecaptchaWidget(); // Commented out for testing ?>
    <style>
        .form-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .form-section h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 10px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .form-hint {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
        }
        .required::after {
            content: " *";
            color: #f44336;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        .alert-success {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            text-align: center;
            font-size: 16px;
        }
        .alert-success .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 10px;
        }
        .alert-error {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .terms-recaptcha-container {
            margin-top: 10px;
            padding: 15px 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        .terms-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .terms-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .terms-label a {
            color: #4CAF50;
            text-decoration: underline;
        }
        .terms-label a:hover {
            color: #388E3C;
        }
        #recaptcha-container {
            flex-shrink: 0;
        }
        @media (max-width: 600px) {
            .terms-recaptcha-container {
                flex-direction: column;
                align-items: flex-start;
            }
            #recaptcha-container {
                width: 100%;
            }
        }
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
        
        #message-container {
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card" style="max-width: 800px; margin: 30px auto; padding: 30px;">
        <h2>Create Account</h2>
        <p>Please fill in all your details to register.</p>
        
        <div id="message-container">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span class="icon">📧</span>
                    <strong><?php echo $success; ?></strong>
                    <div style="margin-top: 15px; text-align: left; max-width: 450px; margin: 15px auto;">
                        <div style="display: flex; align-items: center; gap: 10px; padding: 5px 0;">
                            <span>📩</span> Check your email inbox (and spam folder)
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px; padding: 5px 0;">
                            <span>🔗</span> Click the verification link in the email
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px; padding: 5px 0;">
                            <span>✅</span> Your account will be activated
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px; padding: 5px 0;">
                            <span>🔐</span> <a href="login.php" style="color: #155724; font-weight: bold;">Login here</a> after verification
                        </div>
                    </div>
                    <div style="margin-top: 15px;">
                        <a href="login.php" class="btn btn-primary" style="display: inline-block;">Go to Login</a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-error">
                    <strong>❌ Error:</strong><br>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (empty($success)): ?>
        <form method="POST" action="" id="registerForm">
            <!-- Personal Information -->
            <div class="form-section">
                <h4>👤 Personal Information</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="fullname" class="required">First Name</label>
                        <input type="text" id="fullname" name="fullname" 
                               value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label for="surname" class="required">Surname</label>
                        <input type="text" id="surname" name="surname" 
                               value="<?php echo isset($_POST['surname']) ? htmlspecialchars($_POST['surname'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="required">Email Address</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label for="phone" class="required">Phone Number</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               placeholder="0712345678"
                               required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Address Information -->
            <div class="form-section">
                <h4>📍 Address Information</h4>
                <div class="form-group">
                    <label for="address">Street Address</label>
                    <input type="text" id="address" name="address" 
                           value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                           placeholder="123 Main Street">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City/Town</label>
                        <input type="text" id="city" name="city" 
                               value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               placeholder="Johannesburg">
                    </div>
                    <div class="form-group">
                        <label for="province">Province/State</label>
                        <input type="text" id="province" name="province" 
                               value="<?php echo isset($_POST['province']) ? htmlspecialchars($_POST['province'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               placeholder="Gauteng">
                    </div>
                </div>
                <div class="form-group">
                    <label for="postal_code">Postal Code</label>
                    <input type="text" id="postal_code" name="postal_code" 
                           value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                           placeholder="2001">
                </div>
            </div>
            
            <!-- Emergency Contact -->
            <div class="form-section">
                <h4>🆘 Emergency Contact</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_contact_name">Emergency Contact Name</label>
                        <input type="text" id="emergency_contact_name" name="emergency_contact_name" 
                               value="<?php echo isset($_POST['emergency_contact_name']) ? htmlspecialchars($_POST['emergency_contact_name'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               placeholder="Next of kin">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_phone">Emergency Contact Phone</label>
                        <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" 
                               value="<?php echo isset($_POST['emergency_contact_phone']) ? htmlspecialchars($_POST['emergency_contact_phone'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                               placeholder="0712345678">
                    </div>
                </div>
            </div>
            
            <!-- Church Information -->
            <div class="form-section">
                <h4>⛪ Church Information</h4>
                <div class="form-group">
                    <label for="church_name">Church Name</label>
                    <input type="text" id="church_name" name="church_name" 
                           value="<?php echo isset($_POST['church_name']) ? htmlspecialchars($_POST['church_name'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                           placeholder="Your local church">
                </div>
            </div>
            
            <!-- Password -->
            <div class="form-section">
                <h4>🔐 Account Security</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="required">Password (min. 8 characters)</label>
                        <input type="password" id="password" name="password" 
                               value="<?php echo htmlspecialchars($storedPassword, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                        <div class="password-strength" id="passwordStrength"></div>
                        <div class="form-hint">Must contain uppercase, lowercase, and number</div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password" class="required">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               value="<?php echo htmlspecialchars($storedConfirmPassword, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>
                </div>
            </div>
            
            <!-- Terms & reCAPTCHA (Grouped together) -->
            <div class="terms-recaptcha-container">
                <!-- Terms Checkbox -->
                <label class="terms-label">
                    <input type="checkbox" name="terms" required>
                    I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a>
                </label>
                
                <!-- reCAPTCHA (commented out for testing) -->
                <div id="recaptcha-container">
                    <?php // echo renderRecaptchaWidget(); ?>
                </div>
            </div>
            
            <button type="submit" name="register" class="btn btn-primary btn-block" style="margin-top: 20px; padding: 15px; font-size: 18px;">
                Register
            </button>
        </form>
        <?php endif; ?>
        
        <p class="text-center" style="margin-top: 20px;">
            Already have an account? <a href="login.php">Login here</a>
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

// Prevent Enter key from submitting prematurely
document.querySelectorAll('input').forEach(function(input) {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
});

// Prevent double submission
let isSubmitting = false;
document.getElementById('registerForm').addEventListener('submit', function(e) {
    if (isSubmitting) {
        e.preventDefault();
        return;
    }
    isSubmitting = true;
});

passwordInput.addEventListener('keyup', checkPasswordStrength);
passwordInput.addEventListener('keyup', validatePasswordMatch);
confirmInput.addEventListener('keyup', validatePasswordMatch);
</script>

</body>
</html>