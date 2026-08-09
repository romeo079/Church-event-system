<?php
/**
 * Events Management Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var string $message Status message */
$message = '';

/** @var string $success Success message */
$success = '';

// Handle delete action
/** @var int $deleteId Delete action ID */
$deleteId = getGetValue('delete', 'int', 0);

if ($deleteId > 0) {
    /** @var mysqli_stmt $deleteStmt */
    $deleteStmt = mysqli_prepare($conn, "DELETE FROM events WHERE id = ?");
    
    if ($deleteStmt) {
        mysqli_stmt_bind_param($deleteStmt, "i", $deleteId);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            $success = "Event deleted successfully!";
        } else {
            $message = "Failed to delete event.";
        }
        mysqli_stmt_close($deleteStmt);
    }
}

// Get filter parameters
/** @var string $search Search term */
$search = getGetValue('search', 'string', '');

/** @var string $statusFilter Status filter */
$statusFilter = getGetValue('status', 'string', '');

// Build query
/** @var string $sql Base SQL query */
$sql = "SELECT * FROM events WHERE 1=1";
/** @var array $params Query parameters */
$params = array();
/** @var string $types Parameter types */
$types = "";

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR venue LIKE ? OR description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "sss";
}

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql .= " ORDER BY event_date DESC";

// Execute query
if (!empty($params)) {
    /** @var mysqli_stmt $stmt */
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    /** @var mysqli_result $events */
    $events = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
} else {
    /** @var mysqli_result $events */
    $events = mysqli_query($conn, $sql);
}

/** @var int $deleted Check if deletion occurred */
$deleted = getGetValue('deleted', 'int', 0);
if ($deleted === 1) {
    $success = "Event deleted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .filters-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .status-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .status-filter a {
            padding: 6px 12px;
            background: #f0f0f0;
            border-radius: 20px;
            text-decoration: none;
            color: #333;
            font-size: 13px;
        }
        
        .status-filter a.active {
            background: #4CAF50;
            color: white;
        }
        
        .status-filter a:hover {
            background: #ddd;
        }
        
        .event-image-small {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .btn-icon {
            padding: 4px 8px;
            font-size: 12px;
        }
        
        .capacity-bar {
            width: 100%;
            height: 6px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .capacity-fill {
            height: 100%;
            background: #4CAF50;
            border-radius: 3px;
            transition: width 0.3s;
        }
        
        .capacity-fill.warning {
            background: #ff9800;
        }
        
        .capacity-fill.danger {
            background: #f44336;
        }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
            <a href="events.php" class="nav-item active">📅 Events</a>
            <a href="create_event.php" class="nav-item">➕ Create Event</a>
            <a href="view_registrations.php" class="nav-item">📋 Registrations</a>
            <a href="attendance.php" class="nav-item">✅ Check-in</a>
            <a href="reports.php" class="nav-item active">📈 Reports</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Manage Events</h2>
            <a href="create_event.php" class="btn btn-primary">+ Create New Event</a>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <!-- Filters Bar -->
        <div class="filters-bar">
            <div class="status-filter">
                <a href="events.php" class="<?php echo empty($statusFilter) ? 'active' : ''; ?>">All Events</a>
                <a href="?status=upcoming" class="<?php echo $statusFilter === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
                <a href="?status=ongoing" class="<?php echo $statusFilter === 'ongoing' ? 'active' : ''; ?>">Ongoing</a>
                <a href="?status=completed" class="<?php echo $statusFilter === 'completed' ? 'active' : ''; ?>">Completed</a>
                <a href="?status=cancelled" class="<?php echo $statusFilter === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
            </div>
            
            <form method="GET" action="" class="search-form">
                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <input type="text" 
                               name="search" 
                               placeholder="Search events by title, venue or description..."
                               value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if (!empty($statusFilter)): ?>
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if (!empty($search) || !empty($statusFilter)): ?>
                            <a href="events.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Events Table -->
        <div class="dashboard-card">
            <div class="card-body">
                <?php if (mysqli_num_rows($events) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Title</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Venue</th>
                                    <th>Capacity</th>
                                    <th>Registered</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($event = mysqli_fetch_assoc($events)): ?>
                                    <?php
                                    /** @var int $percentage Capacity percentage */
                                    $percentage = ($event['capacity'] > 0) ? ($event['registered_count'] / $event['capacity']) * 100 : 0;
                                    /** @var string $fillClass CSS class for capacity bar */
                                    $fillClass = '';
                                    if ($percentage >= 90) {
                                        $fillClass = 'danger';
                                    } elseif ($percentage >= 70) {
                                        $fillClass = 'warning';
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo $event['id']; ?></td>
                                        <td>
                                            <?php if (!empty($event['image'])): ?>
                                                <img src="../<?php echo htmlspecialchars($event['image'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                     class="event-image-small"
                                                     alt="<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php else: ?>
                                                <div class="event-image-small" style="background: #eee; display: flex; align-items: center; justify-content: center;">
                                                    📷
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if (!empty($event['description'])): ?>
                                                <br><small><?php echo htmlspecialchars(substr($event['description'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($event['event_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?php echo $event['capacity']; ?>
                                            <div class="capacity-bar">
                                                <div class="capacity-fill <?php echo $fillClass; ?>" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo $event['registered_count']; ?>
                                            <small>(<?php echo round($percentage); ?>%)</small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $event['status']; ?>">
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" 
                                               class="btn-small btn-primary">Edit</a>
                                            <a href="view_registrations.php?event_id=<?php echo $event['id']; ?>" 
                                               class="btn-small">Regs</a>
                                            <a href="delete_event.php?id=<?php echo $event['id']; ?>" 
                                               class="btn-small btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this event? This will also delete all registrations.')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Statistics Summary -->
                    <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <strong>Summary:</strong> 
                        Total Events: <?php echo mysqli_num_rows($events); ?> | 
                        <?php
                        /** @var int $totalCapacity Total capacity */
                        $totalCapacity = 0;
                        /** @var int $totalRegistered Total registered */
                        $totalRegistered = 0;
                        mysqli_data_seek($events, 0);
                        while ($event = mysqli_fetch_assoc($events)) {
                            $totalCapacity += $event['capacity'];
                            $totalRegistered += $event['registered_count'];
                        }
                        ?>
                        Total Capacity: <?php echo $totalCapacity; ?> | 
                        Total Registrations: <?php echo $totalRegistered; ?> |
                        Overall Fill Rate: <?php echo ($totalCapacity > 0) ? round(($totalRegistered / $totalCapacity) * 100) : 0; ?>%
                    </div>
                    
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📅</div>
                        <h3>No Events Found</h3>
                        <p>Create your first event to get started.</p>
                        <a href="create_event.php" class="btn btn-primary">Create Event</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

</body>
</html>