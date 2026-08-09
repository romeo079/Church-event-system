<?php
/**
 * My Registered Events Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

requireMember();

/** @var int $userId Current user ID */
$userId = $_SESSION['user_id'];

// Cancel registration if requested
/** @var int $cancelId */
$cancelId = getGetValue('cancel', 'int', 0);

if ($cancelId > 0) {
    // Check if cancellation is allowed
    /** @var mysqli_stmt $checkStmt */
    $checkStmt = mysqli_prepare($conn, "
        SELECT e.event_date, r.id 
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE r.id = ? AND r.user_id = ? AND e.event_date > CURDATE()
    ");
    
    mysqli_stmt_bind_param($checkStmt, "ii", $cancelId, $userId);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);
    
    if (mysqli_stmt_num_rows($checkStmt) > 0) {
        mysqli_stmt_close($checkStmt);
        
        // Delete registration
        /** @var mysqli_stmt $deleteStmt */
        $deleteStmt = mysqli_prepare($conn, "DELETE FROM registrations WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($deleteStmt, "ii", $cancelId, $userId);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            // Update event registered count
            /** @var mysqli_stmt $updateStmt */
            $updateStmt = mysqli_prepare($conn, "
                UPDATE events e 
                SET e.registered_count = (
                    SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id
                )
                WHERE e.id = (SELECT event_id FROM registrations WHERE id = ?)
            ");
            mysqli_stmt_bind_param($updateStmt, "i", $cancelId);
            mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);
            
            $success = "Registration cancelled successfully.";
        } else {
            $message = "Failed to cancel registration.";
        }
        mysqli_stmt_close($deleteStmt);
    } else {
        mysqli_stmt_close($checkStmt);
        $message = "Cannot cancel this registration. Event may have already passed.";
    }
}

// Get user's registered events
/** @var mysqli_stmt $eventsStmt */
$eventsStmt = mysqli_prepare($conn, "
    SELECT r.*, e.title, e.description, e.event_date, e.event_time, e.venue, e.image,
           e.status as event_status, e.registered_count, e.capacity
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE r.user_id = ?
    ORDER BY e.event_date DESC
");

mysqli_stmt_bind_param($eventsStmt, "i", $userId);
mysqli_stmt_execute($eventsStmt);
/** @var mysqli_result $events */
$events = mysqli_stmt_get_result($eventsStmt);
mysqli_stmt_close($eventsStmt);

/** @var int $alreadyRegistered Flag from redirect */
$alreadyRegistered = getGetValue('already_registered', 'int', 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - Church Event Management System</title>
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
            <a href="my_events.php" class="nav-item active">📋 My Events</a>
            <a href="../profile.php" class="nav-item">👤 My Profile</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>My Registered Events</h2>
        </div>
        
        <?php if ($alreadyRegistered === 1): ?>
            <div class="alert alert-warning">
                You are already registered for this event.
            </div>
        <?php endif; ?>
        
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
        
        <?php if (mysqli_num_rows($events) > 0): ?>
            <div class="events-list">
                <?php while ($event = mysqli_fetch_assoc($events)): ?>
                    <div class="event-card registration-card">
                        <div class="event-status">
                            <?php if (strtotime($event['event_date']) < strtotime(date('Y-m-d'))): ?>
                                <span class="status-badge status-completed">Completed</span>
                            <?php elseif ($event['event_status'] === 'cancelled'): ?>
                                <span class="status-badge status-cancelled">Cancelled</span>
                            <?php elseif (strtotime($event['event_date']) <= strtotime('+1 day')): ?>
                                <span class="status-badge status-upcoming">Upcoming Soon</span>
                            <?php else: ?>
                                <span class="status-badge status-upcoming">Upcoming</span>
                            <?php endif; ?>
                            
                            <span class="status-badge status-<?php echo $event['attendance_status']; ?>">
                                Attendance: <?php echo ucfirst($event['attendance_status']); ?>
                            </span>
                        </div>
                        
                        <div class="event-content">
                            <h3><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            
                            <div class="event-details">
                                <p>📅 <?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></p>
                                <p>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                <p>📍 <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p>🎟️ Registration Date: <?php echo date('M j, Y', strtotime($event['registration_date'])); ?></p>
                            </div>
                            
                            <?php if (!empty($event['qr_code'])): ?>
                                <div class="qr-code">
                                    <h4>Your Check-in QR Code</h4>
                                    <div class="qr-image">
                                        <?php
                                        // Display QR code (you'll need a QR library for this)
                                        echo '<img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($event['qr_code']) . '" alt="QR Code">';
                                        ?>
                                    </div>
                                    <p class="qr-note">Show this QR code at the event check-in desk</p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="event-actions">
                                <?php if (strtotime($event['event_date']) > strtotime(date('Y-m-d')) && $event['event_status'] !== 'cancelled'): ?>
                                    <a href="my_events.php?cancel=<?php echo $event['id']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('Are you sure you want to cancel this registration?')">
                                        Cancel Registration
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($event['description'])): ?>
                                    <button class="btn btn-secondary view-details" onclick="showDetails(<?php echo $event['id']; ?>)">
                                        View Details
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3>No Registrations Yet</h3>
                <p>You haven't registered for any events yet.</p>
                <a href="events.php" class="btn btn-primary">Browse Events</a>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
function showDetails(eventId) {
    // Implement modal or expand functionality
    alert('Event details feature coming soon!');
}
</script>

</body>
</html>