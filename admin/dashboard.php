<?php
/**
 * Admin Dashboard
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var array|null $currentUser Current user data */
$currentUser = getCurrentUser($conn);

// Get dashboard statistics
/** @var int $totalUsers Total registered users */
$totalUsersResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'member'");
$totalUsers = mysqli_fetch_assoc($totalUsersResult)['total'];

/** @var int $totalEvents Total events */
$totalEventsResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM events");
$totalEvents = mysqli_fetch_assoc($totalEventsResult)['total'];

/** @var int $upcomingEvents Upcoming events */
$upcomingEventsResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM events WHERE event_date >= CURDATE() AND status != 'cancelled'");
$upcomingEvents = mysqli_fetch_assoc($upcomingEventsResult)['total'];

/** @var int $totalRegistrations Total registrations */
$totalRegistrationsResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM registrations");
$totalRegistrations = mysqli_fetch_assoc($totalRegistrationsResult)['total'];

/** @var int $attendeesToday Today's attendees */
$attendeesTodayResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM registrations WHERE DATE(checked_in_at) = CURDATE()");
$attendeesToday = mysqli_fetch_assoc($attendeesTodayResult)['total'];

// Get recent registrations
/** @var mysqli_result $recentRegistrations Recent registrations query */
$recentRegistrations = mysqli_query($conn, "
    SELECT r.*, e.title as event_title, u.fullname as user_name 
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.registration_date DESC
    LIMIT 5
");

// Get upcoming events
/** @var mysqli_result $upcomingEventsList Upcoming events query */
$upcomingEventsList = mysqli_query($conn, "
    SELECT * FROM events 
    WHERE event_date >= CURDATE() AND status != 'cancelled'
    ORDER BY event_date ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="admin-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Admin Panel</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                📊 Dashboard
            </a>
            <a href="events.php" class="nav-item">
                📅 Events
            </a>
            <a href="create_event.php" class="nav-item">
                ➕ Create Event
            </a>
            <a href="view_registrations.php" class="nav-item">
                📋 Registrations
            </a>
            <a href="attendance.php" class="nav-item">
                ✅ Attendance
            </a>
            <a href="reports.php" class="nav-item">
                📈 Reports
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
                Welcome, <strong><?php echo htmlspecialchars($currentUser['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
            <div class="date">
                <?php echo date('l, F j, Y'); ?>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $totalUsers; ?></h3>
                    <p>Total Members</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo $totalEvents; ?></h3>
                    <p>Total Events</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-info">
                    <h3><?php echo $upcomingEvents; ?></h3>
                    <p>Upcoming Events</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3><?php echo $totalRegistrations; ?></h3>
                    <p>Total Registrations</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $attendeesToday; ?></h3>
                    <p>Checked In Today</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity Section -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>📋 Recent Registrations</h3>
                    <a href="view_registrations.php">View All →</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($recentRegistrations) > 0): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($reg = mysqli_fetch_assoc($recentRegistrations)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($reg['user_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($reg['event_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($reg['registration_date'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $reg['attendance_status']; ?>">
                                                <?php echo ucfirst($reg['attendance_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="no-data">No recent registrations.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>🎯 Upcoming Events</h3>
                    <a href="events.php">View All →</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($upcomingEventsList) > 0): ?>
                        <?php while ($event = mysqli_fetch_assoc($upcomingEventsList)): ?>
                            <div class="event-item">
                                <div class="event-date">
                                    <span class="date-day"><?php echo date('d', strtotime($event['event_date'])); ?></span>
                                    <span class="date-month"><?php echo date('M', strtotime($event['event_date'])); ?></span>
                                </div>
                                <div class="event-info">
                                    <h4><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                    <p>📍 <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p>👥 <?php echo $event['registered_count']; ?> / <?php echo $event['capacity']; ?> registered</p>
                                </div>
                                <div class="event-actions">
                                    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn-small">Edit</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-data">No upcoming events.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>