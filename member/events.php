<?php
/**
 * Browse Events Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

requireMember();

/** @var int $userId Current user ID */
$userId = $_SESSION['user_id'];

// Get filter parameters
/** @var string $search Search term */
$search = getGetValue('search', 'string', '');

/** @var string $filter Event filter (upcoming, past, all) */
$filter = getGetValue('filter', 'string', 'upcoming');

// Build query based on filters
/** @var string $sql Base SQL query */
$sql = "SELECT e.*, 
        CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END as is_registered
        FROM events e
        LEFT JOIN registrations r ON e.id = r.event_id AND r.user_id = ?
        WHERE 1=1";

/** @var array $params Parameters for binding */
$params = array($userId);
/** @var string $types Parameter types */
$types = "i";

if (!empty($search)) {
    $sql .= " AND (e.title LIKE ? OR e.venue LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ss";
}

if ($filter === 'upcoming') {
    $sql .= " AND e.event_date >= CURDATE() AND e.status != 'cancelled'";
    $sql .= " ORDER BY e.event_date ASC";
} elseif ($filter === 'past') {
    $sql .= " AND e.event_date < CURDATE()";
    $sql .= " ORDER BY e.event_date DESC";
} else {
    $sql .= " ORDER BY e.event_date DESC";
}

/** @var mysqli_stmt $stmt */
$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
/** @var mysqli_result $events */
$events = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events - Church Event Management System</title>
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
            <a href="events.php" class="nav-item active">📅 Browse Events</a>
            <a href="my_events.php" class="nav-item">📋 My Events</a>
            <a href="../profile.php" class="nav-item">👤 My Profile</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Browse Events</h2>
        </div>
        
        <!-- Search and Filter -->
        <div class="filters-bar">
            <form method="GET" action="" class="search-form">
                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <input type="text" 
                               name="search" 
                               placeholder="Search events by title or venue..."
                               value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <select name="filter">
                            <option value="upcoming" <?php echo ($filter === 'upcoming') ? 'selected' : ''; ?>>Upcoming Events</option>
                            <option value="past" <?php echo ($filter === 'past') ? 'selected' : ''; ?>>Past Events</option>
                            <option value="all" <?php echo ($filter === 'all') ? 'selected' : ''; ?>>All Events</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if (!empty($search) || $filter !== 'upcoming'): ?>
                            <a href="events.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Events Grid -->
        <div class="events-grid">
            <?php if (mysqli_num_rows($events) > 0): ?>
                <?php while ($event = mysqli_fetch_assoc($events)): ?>
                    <div class="event-card">
                        <?php if (!empty($event['image'])): ?>
                            <div class="event-image">
                                <img src="../<?php echo htmlspecialchars($event['image'], ENT_QUOTES, 'UTF-8'); ?>" 
                                     alt="<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="event-content">
                            <div class="event-badge">
                                <span class="status-badge status-<?php echo $event['status']; ?>">
                                    <?php echo ucfirst($event['status']); ?>
                                </span>
                                <?php if ($event['is_registered'] == 1): ?>
                                    <span class="status-badge status-attended">Registered</span>
                                <?php endif; ?>
                            </div>
                            
                            <h3><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            
                            <div class="event-details">
                                <p>📅 <?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></p>
                                <p>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                <p>📍 <?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p>👥 <?php echo $event['registered_count']; ?> / <?php echo $event['capacity']; ?> attendees</p>
                            </div>
                            
                            <?php if (!empty($event['description'])): ?>
                                <p class="event-description">
                                    <?php echo htmlspecialchars(substr($event['description'], 0, 150), ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (strlen($event['description']) > 150): ?>...<?php endif; ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="event-actions">
                                <?php if ($event['is_registered'] == 1): ?>
                                    <a href="my_events.php" class="btn btn-secondary">View My Registration</a>
                                <?php elseif ($event['registered_count'] >= $event['capacity']): ?>
                                    <button class="btn btn-disabled" disabled>Fully Booked</button>
                                <?php elseif ($event['status'] === 'cancelled'): ?>
                                    <button class="btn btn-disabled" disabled>Event Cancelled</button>
                                <?php elseif (strtotime($event['event_date']) < strtotime(date('Y-m-d'))): ?>
                                    <button class="btn btn-disabled" disabled>Event Passed</button>
                                <?php else: ?>
                                    <a href="register_event.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">Register Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <p>No events found matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>