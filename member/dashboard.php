<?php
/**
 * Member Dashboard
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require member access
requireMember();

/** @var array|null $currentUser Current user data */
$currentUser = getCurrentUser($conn);

// Get upcoming events
/** @var mysqli_result $upcomingEvents */
$upcomingEvents = mysqli_query($conn, "
    SELECT * FROM events 
    WHERE event_date >= CURDATE() AND status != 'cancelled'
    ORDER BY event_date ASC
    LIMIT 5
");

// Get user's registered events
/** @var mysqli_stmt $myEventsStmt */
$myEventsStmt = mysqli_prepare($conn, "
    SELECT e.*, r.registration_date, r.attendance_status, r.qr_code
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE r.user_id = ?
    ORDER BY e.event_date DESC
    LIMIT 5
");

mysqli_stmt_bind_param($myEventsStmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($myEventsStmt);
/** @var mysqli_result $myEvents */
$myEvents = mysqli_stmt_get_result($myEventsStmt);
mysqli_stmt_close($myEventsStmt);

// Get statistics
/** @var int $totalRegistered */
$totalRegisteredStmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM registrations WHERE user_id = ?");
mysqli_stmt_bind_param($totalRegisteredStmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($totalRegisteredStmt);
$totalRegisteredResult = mysqli_stmt_get_result($totalRegisteredStmt);
$totalRegistered = mysqli_fetch_assoc($totalRegisteredResult)['total'];
mysqli_stmt_close($totalRegisteredStmt);

/** @var int $attendedCount */
$attendedCountStmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM registrations WHERE user_id = ? AND attendance_status = 'attended'");
mysqli_stmt_bind_param($attendedCountStmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($attendedCountStmt);
$attendedCountResult = mysqli_stmt_get_result($attendedCountStmt);
$attendedCount = mysqli_fetch_assoc($attendedCountResult)['total'];
mysqli_stmt_close($attendedCountStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="member-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Member Portal</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                📊 Dashboard
            </a>
            <a href="events.php" class="nav-item">
                📅 Browse Events
            </a>
            <a href="my_events.php" class="nav-item">
                📋 My Events
            </a>
            <a href="../profile.php" class="nav-item">
                👤 My Profile
            </a>
            <a href="../logout.php" class="nav-item">
                🚪 Logout
            </a>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="top-bar">
            <div class="welcome">
                Welcome back, <strong><?php echo htmlspecialchars($currentUser['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong>!
            </div>
            <div class="date">
                <?php echo date('l, F j, Y'); ?>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3><?php echo $totalRegistered; ?></h3>
                    <p>Events Registered</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $attendedCount; ?></h3>
                    <p>Events Attended</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-info">
                    <h3><?php echo mysqli_num_rows($upcomingEvents); ?></h3>
                    <p>Upcoming Events</p>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Events Section -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>🎯 Upcoming Events</h3>
                    <a href="events.php">View All →</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($upcomingEvents) > 0): ?>
                        <?php while ($event = mysqli_fetch_assoc($upcomingEvents)): ?>
                            <div class="event-item">
                                <div class="event-date">
                                    <span class="date-day"><?php echo date('d', strtotime($event['event_date'])); ?></span>
                                    <span class="date-month"><?php echo date('M', strtotime($event['event_date'])); ?></span>
                                </div>
                                <div class="event-info">
                                    <h4><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                    <p>📍 <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                    <p>👥 <?php echo $event['registered_count']; ?> / <?php echo $event['capacity']; ?> registered</p>
                                </div>
                                <div class="event-actions">
                                    <a href="register_event.php?id=<?php echo $event['id']; ?>" class="btn-small">Register</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-data">No upcoming events at this time.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- My Recent Events -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>📋 My Recent Events</h3>
                    <a href="my_events.php">View All →</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($myEvents) > 0): ?>
                        <?php while ($event = mysqli_fetch_assoc($myEvents)): ?>
                            <div class="event-item">
                                <div class="event-date">
                                    <span class="date-day"><?php echo date('d', strtotime($event['event_date'])); ?></span>
                                    <span class="date-month"><?php echo date('M', strtotime($event['event_date'])); ?></span>
                                </div>
                                <div class="event-info">
                                    <h4><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                    <p>📍 <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p>
                                        <span class="status-badge status-<?php echo $event['attendance_status']; ?>">
                                            <?php echo ucfirst($event['attendance_status']); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="event-actions">
                                    <?php if ($event['attendance_status'] === 'pending' && strtotime($event['event_date']) >= strtotime(date('Y-m-d'))): ?>
                                        <a href="cancel_registration.php?id=<?php echo $event['id']; ?>" 
                                           class="btn-small btn-danger" 
                                           onclick="return confirm('Cancel registration?')">Cancel</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-data">You haven't registered for any events yet.</p>
                        <a href="events.php" class="btn btn-primary">Browse Events</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>