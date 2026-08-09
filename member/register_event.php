<?php
/**
 * Register for Event Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/mailer.php';

requireMember();

/** @var int $eventId Event ID from GET */
$eventId = getGetValue('id', 'int', 0);

if ($eventId <= 0) {
    header("Location: events.php");
    exit();
}

// Get event details
/** @var mysqli_stmt $eventStmt */
$eventStmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
mysqli_stmt_bind_param($eventStmt, "i", $eventId);
mysqli_stmt_execute($eventStmt);
/** @var mysqli_result $eventResult */
$eventResult = mysqli_stmt_get_result($eventStmt);
/** @var array|false $event */
$event = mysqli_fetch_assoc($eventResult);
mysqli_stmt_close($eventStmt);

if (!$event) {
    header("Location: events.php");
    exit();
}

// Check if already registered
/** @var mysqli_stmt $checkStmt */
$checkStmt = mysqli_prepare($conn, "SELECT id FROM registrations WHERE event_id = ? AND user_id = ?");
mysqli_stmt_bind_param($checkStmt, "ii", $eventId, $_SESSION['user_id']);
mysqli_stmt_execute($checkStmt);
mysqli_stmt_store_result($checkStmt);

if (mysqli_stmt_num_rows($checkStmt) > 0) {
    mysqli_stmt_close($checkStmt);
    header("Location: my_events.php?already_registered=1");
    exit();
}
mysqli_stmt_close($checkStmt);

// Check capacity
if ($event['registered_count'] >= $event['capacity']) {
    header("Location: events.php?full=1");
    exit();
}

/** @var string $message Error message */
$message = '';
/** @var string $success Success message */
$success = '';

// Process registration
if (isPostRequest() && isSubmitted('confirm_registration')) {
    
    // Generate QR code data
    /** @var string $qrData */
    $qrData = base64_encode(json_encode(array(
        'event_id' => $eventId,
        'user_id' => $_SESSION['user_id'],
        'registration_date' => date('Y-m-d H:i:s')
    )));
    
    // Insert registration
    /** @var mysqli_stmt $insertStmt */
    $insertStmt = mysqli_prepare($conn, "
        INSERT INTO registrations (event_id, user_id, qr_code) 
        VALUES (?, ?, ?)
    ");
    
    mysqli_stmt_bind_param($insertStmt, "iis", $eventId, $_SESSION['user_id'], $qrData);
    
    if (mysqli_stmt_execute($insertStmt)) {
        // Update registered count
        /** @var mysqli_stmt $updateStmt */
        $updateStmt = mysqli_prepare($conn, "UPDATE events SET registered_count = registered_count + 1 WHERE id = ?");
        mysqli_stmt_bind_param($updateStmt, "i", $eventId);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
        
        // Send confirmation email
        /** @var string $subject */
        $subject = "Registration Confirmation: " . $event['title'];
        
        /** @var string $emailMessage */
        $emailMessage = "
            <h2>Registration Confirmation</h2>
            <p>Dear {$_SESSION['fullname']},</p>
            <p>You have successfully registered for:</p>
            <h3>{$event['title']}</h3>
            <p><strong>Date:</strong> " . date('l, F j, Y', strtotime($event['event_date'])) . "<br>
            <strong>Time:</strong> " . date('g:i A', strtotime($event['event_time'])) . "<br>
            <strong>Venue:</strong> {$event['venue']}</p>
            <p>Please arrive on time and bring your ID for verification.</p>
            <p>Thank you for registering!</p>
        ";
        
        sendEmail($_SESSION['email'], $_SESSION['fullname'], $subject, $emailMessage);
        
        $success = "Registration successful! You will receive a confirmation email shortly.";
        
        // Redirect after 2 seconds
        header("refresh:2;url=my_events.php");
    } else {
        $message = "Registration failed. Please try again.";
        error_log("Registration error: " . mysqli_stmt_error($insertStmt));
    }
    mysqli_stmt_close($insertStmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register for Event - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="member-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Member Portal</p>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
            <a href="events.php" class="nav-item">📅 Browse Events</a>
            <a href="my_events.php" class="nav-item">📋 My Events</a>
            <a href="../profile.php" class="nav-item">👤 My Profile</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Confirm Registration</h2>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="registration-confirmation">
            <div class="event-summary">
                <h3>Event Details</h3>
                <div class="summary-details">
                    <p><strong>Event:</strong> <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Date:</strong> <?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></p>
                    <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                    <p><strong>Venue:</strong> <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Available Slots:</strong> <?php echo $event['capacity'] - $event['registered_count']; ?> remaining</p>
                </div>
            </div>
            
            <div class="user-summary">
                <h3>Your Information</h3>
                <div class="summary-details">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['fullname'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="form-actions">
                    <button type="submit" name="confirm_registration" class="btn btn-primary">
                        Confirm Registration
                    </button>
                    <a href="events.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>