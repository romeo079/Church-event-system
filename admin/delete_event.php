<?php
/**
 * Delete Event Handler
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var int $eventId Event ID from GET */
$eventId = getGetValue('id', 'int', 0);

if ($eventId <= 0) {
    header("Location: events.php");
    exit();
}

/** @var array|null $currentUser Current user data */
$currentUser = getCurrentUser($conn);

// Get event details for confirmation
/** @var mysqli_stmt $stmt */
$stmt = mysqli_prepare($conn, "SELECT title, image FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $eventId);
mysqli_stmt_execute($stmt);
/** @var mysqli_result $result */
$result = mysqli_stmt_get_result($stmt);
/** @var array|false $event */
$event = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$event) {
    header("Location: events.php");
    exit();
}

// Process deletion
if (isPostRequest() && isSubmitted('confirm_delete')) {
    
    // Delete event image if exists
    if (!empty($event['image']) && file_exists(__DIR__ . '/../' . $event['image'])) {
        unlink(__DIR__ . '/../' . $event['image']);
    }
    
    // Delete event (cascading will delete registrations)
    /** @var mysqli_stmt $deleteStmt */
    $deleteStmt = mysqli_prepare($conn, "DELETE FROM events WHERE id = ?");
    mysqli_stmt_bind_param($deleteStmt, "i", $eventId);
    
    if (mysqli_stmt_execute($deleteStmt)) {
        // Log the action
        logSystemAction($conn, $currentUser['id'], 'event_deleted', "Deleted event ID: {$eventId} - {$event['title']}", getClientIP());
        
        header("Location: events.php?deleted=1");
        exit();
    } else {
        $error = "Failed to delete event.";
    }
    mysqli_stmt_close($deleteStmt);
}

if (isPostRequest() && isSubmitted('cancel')) {
    header("Location: events.php");
    exit();
}

/** @var int $registrationCount Count of registrations for this event */
$regCountStmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM registrations WHERE event_id = ?");
mysqli_stmt_bind_param($regCountStmt, "i", $eventId);
mysqli_stmt_execute($regCountStmt);
$regCountResult = mysqli_stmt_get_result($regCountStmt);
$regCount = mysqli_fetch_assoc($regCountResult)['total'];
mysqli_stmt_close($regCountStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Event - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .confirmation-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 80vh;
        }
        
        .confirmation-card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .warning-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .warning-box {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #ffc107;
        }
        
        .event-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        
        .event-details p {
            margin: 10px 0;
        }
        
        .event-details strong {
            color: #333;
        }
        
        .warning-text {
            color: #f44336;
            font-weight: bold;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div class="admin-container">
    <main class="main-content" style="margin-left: 0;">
        <div class="confirmation-container">
            <div class="confirmation-card">
                <div class="warning-icon">⚠️</div>
                <h2>Confirm Deletion</h2>
                
                <div class="warning-box">
                    This action cannot be undone!
                </div>
                
                <div class="event-details">
                    <p><strong>Event:</strong> <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if ($regCount > 0): ?>
                        <p><strong>Registrations:</strong> <?php echo $regCount; ?> member(s) registered</p>
                        <p class="warning-text">⚠️ All registrations for this event will also be deleted!</p>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-actions">
                        <button type="submit" name="confirm_delete" class="btn btn-danger">
                            Yes, Delete Event
                        </button>
                        <button type="submit" name="cancel" class="btn btn-secondary">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>