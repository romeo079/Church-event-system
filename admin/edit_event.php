<?php
/**
 * Edit Event Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

requireAdmin();

/** @var int $eventId Event ID from GET */
$eventId = getGetValue('id', 'int', 0);

if ($eventId <= 0) {
    header("Location: events.php");
    exit();
}

// Get event details
/** @var mysqli_stmt $stmt */
$stmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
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

/** @var string $message Error message */
$message = '';
/** @var string $success Success message */
$success = '';

// Process form submission
if (isPostRequest() && isSubmitted('update_event')) {
    
    /** @var string $title */
    $title = getSanitizedPost('title', 'string', '');
    /** @var string $description */
    $description = getSanitizedPost('description', 'string', '');
    /** @var string $eventDate */
    $eventDate = getSanitizedPost('event_date', 'string', '');
    /** @var string $eventTime */
    $eventTime = getSanitizedPost('event_time', 'string', '');
    /** @var string $venue */
    $venue = getSanitizedPost('venue', 'string', '');
    /** @var int $capacity */
    $capacity = getSanitizedPost('capacity', 'int', 0);
    /** @var string $status */
    $status = getSanitizedPost('status', 'string', 'upcoming');
    
    // Validation
    /** @var array $errors Validation errors array */
    $errors = array();
    
    if (empty($title)) {
        $errors[] = "Please enter an event title.";
    }
    
    if (empty($eventDate)) {
        $errors[] = "Please select an event date.";
    }
    
    if (empty($eventTime)) {
        $errors[] = "Please select an event time.";
    }
    
    if (empty($venue)) {
        $errors[] = "Please enter an event venue.";
    }
    
    if ($capacity < 1) {
        $errors[] = "Capacity must be at least 1.";
    }
    
    // Update event
    if (empty($errors)) {
        /** @var mysqli_stmt $updateStmt */
        $updateStmt = mysqli_prepare($conn, "
            UPDATE events 
            SET title = ?, description = ?, event_date = ?, event_time = ?, venue = ?, capacity = ?, status = ?
            WHERE id = ?
        ");
        
        if ($updateStmt) {
            mysqli_stmt_bind_param($updateStmt, "sssssssi", $title, $description, $eventDate, $eventTime, $venue, $capacity, $status, $eventId);
            
            if (mysqli_stmt_execute($updateStmt)) {
                $success = "Event updated successfully!";
                // Refresh event data
                $event['title'] = $title;
                $event['description'] = $description;
                $event['event_date'] = $eventDate;
                $event['event_time'] = $eventTime;
                $event['venue'] = $venue;
                $event['capacity'] = $capacity;
                $event['status'] = $status;
            } else {
                $message = "Failed to update event.";
            }
            mysqli_stmt_close($updateStmt);
        } else {
            $message = "System error. Please try again.";
        }
    } else {
        $message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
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
            <a href="events.php" class="nav-item">📅 Events</a>
            <a href="create_event.php" class="nav-item">➕ Create Event</a>
            <a href="edit_event.php?id=<?php echo $eventId; ?>" class="nav-item active">✏️ Edit Event</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Edit Event: <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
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
        
        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">Event Title *</label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           value="<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" 
                              name="description" 
                              rows="5"><?php echo htmlspecialchars($event['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="event_date">Event Date *</label>
                        <input type="date" 
                               id="event_date" 
                               name="event_date" 
                               value="<?php echo $event['event_date']; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="event_time">Event Time *</label>
                        <input type="time" 
                               id="event_time" 
                               name="event_time" 
                               value="<?php echo $event['event_time']; ?>" 
                               required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="venue">Venue *</label>
                        <input type="text" 
                               id="venue" 
                               name="venue" 
                               value="<?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacity">Capacity *</label>
                        <input type="number" 
                               id="capacity" 
                               name="capacity" 
                               value="<?php echo $event['capacity']; ?>" 
                               min="1" 
                               required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="upcoming" <?php echo ($event['status'] == 'upcoming') ? 'selected' : ''; ?>>
                            Upcoming
                        </option>
                        <option value="ongoing" <?php echo ($event['status'] == 'ongoing') ? 'selected' : ''; ?>>
                            Ongoing
                        </option>
                        <option value="completed" <?php echo ($event['status'] == 'completed') ? 'selected' : ''; ?>>
                            Completed
                        </option>
                        <option value="cancelled" <?php echo ($event['status'] == 'cancelled') ? 'selected' : ''; ?>>
                            Cancelled
                        </option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_event" class="btn btn-primary">
                        Update Event
                    </button>
                    <a href="events.php" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>