<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

echo "<h2>Test Registration</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    echo "<h3>Form Submitted!</h3>";
    
    // Get form data
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $surname = isset($_POST['surname']) ? trim($_POST['surname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    echo "Fullname: " . $fullname . "<br>";
    echo "Surname: " . $surname . "<br>";
    echo "Email: " . $email . "<br>";
    echo "Phone: " . $phone . "<br>";
    echo "Password length: " . strlen($password) . "<br>";
    
    // Check if email exists
    $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    if ($checkStmt) {
        mysqli_stmt_bind_param($checkStmt, "s", $email);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);
        $emailExists = mysqli_stmt_num_rows($checkStmt);
        mysqli_stmt_close($checkStmt);
        
        if ($emailExists > 0) {
            echo "❌ Email already exists!<br>";
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Simple insert
            $sql = "INSERT INTO users (fullname, surname, email, phone, password, role, created_at) 
                    VALUES ('$fullname', '$surname', '$email', '$phone', '$hashedPassword', 'member', NOW())";
            
            echo "SQL: " . $sql . "<br>";
            
            if (mysqli_query($conn, $sql)) {
                echo "✅ User inserted successfully!<br>";
                echo "User ID: " . mysqli_insert_id($conn) . "<br>";
            } else {
                echo "❌ Insert failed: " . mysqli_error($conn) . "<br>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Registration</title>
</head>
<body>
    <h2>Test Registration Form</h2>
    <form method="POST" action="">
        <input type="text" name="fullname" placeholder="Full Name" required><br>
        <input type="text" name="surname" placeholder="Surname" required><br>
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="text" name="phone" placeholder="Phone"><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required><br>
        <button type="submit" name="register">Register</button>
    </form>
</body>
</html>