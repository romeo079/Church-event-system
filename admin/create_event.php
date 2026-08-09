<?php
/**
 * Create Event Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var string $message Error message */
$message = '';
/** @var string $success Success message */
$success = '';

/** @var array|null $currentUser Current user data */
$currentUser = getCurrentUser($conn);

// Process form submission
if (isPostRequest() && isSubmitted('create_event')) {
    
    /** @var string $title Event title */
    $title = getSanitizedPost('title', 'string', '');
    
    /** @var string $description Event description */
    $description = getSanitizedPost('description', 'string', '');
    
    /** @var string $eventDate Event date */
    $eventDate = getSanitizedPost('event_date', 'string', '');
    
    /** @var string $eventTime Event time */
    $eventTime = getSanitizedPost('event_time', 'string', '');
    
    /** @var string $venue Event venue */
    $venue = getSanitizedPost('venue', 'string', '');
    
    /** @var int $capacity Event capacity */
    $capacity = getSanitizedPost('capacity', 'int', 0);
    
    /** @var string $status Event status */
    $status = getSanitizedPost('status', 'string', 'upcoming');
    
    // Validation
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Please enter an event title.";
    } elseif (strlen($title) < 5) {
        $errors[] = "Event title must be at least 5 characters.";
    }
    
    if (empty($eventDate)) {
        $errors[] = "Please select an event date.";
    } elseif (strtotime($eventDate) < strtotime(date('Y-m-d'))) {
        $errors[] = "Event date cannot be in the past.";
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
    
    // Handle image upload
    /** @var string $imagePath Event image path */
    $imagePath = '';
    
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
        /** @var array $allowedTypes Allowed image types */
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        /** @var string $fileType File MIME type */
        $fileType = mime_content_type($_FILES['event_image']['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            /** @var string $uploadDir Upload directory */
            $uploadDir = __DIR__ . '/../uploads/events/';
            
            // Create directory if not exists
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            /** @var string $fileName Unique file name */
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['event_image']['name']);
            /** @var string $destination Destination path */
            $destination = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['event_image']['tmp_name'], $destination)) {
                $imagePath = 'uploads/events/' . $fileName;
            } else {
                $errors[] = "Failed to upload image.";
            }
        } else {
            $errors[] = "Invalid image type. Allowed: JPG, PNG, WEBP";
        }
    }
    
    if (empty($errors)) {
        // Insert event into database
        /** @var mysqli_stmt $stmt */
        $stmt = mysqli_prepare($conn, "
            INSERT INTO events (title, description, event_date, event_time, venue, capacity, image, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssssissi", $title, $description, $eventDate, $eventTime, $venue, $capacity, $imagePath, $status, $currentUser['id']);
            
            if (mysqli_stmt_execute($stmt)) {
                /** @var int $eventId New event ID */
                $eventId = mysqli_insert_id($conn);
                $success = "Event created successfully!";
                
                // Clear form
                $title = $description = $eventDate = $eventTime = $venue = '';
                $capacity = 0;
                $imagePath = '';
            } else {
                $message = "Failed to create event. Please try again.";
                error_log("Event creation error: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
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
    <title>Create Event - Church Event Management System</title>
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
            <a href="create_event.php" class="nav-item active">➕ Create Event</a>
            <a href="view_registrations.php" class="nav-item">📋 Registrations</a>
            <a href="attendance.php" class="nav-item">✅ Check-in</a>
            <a href="reports.php" class="nav-item active">📈 Reports</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Create New Event</h2>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Event Title *</label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           value="<?php echo htmlspecialchars($title ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" 
                              name="description" 
                              rows="5"><?php echo htmlspecialchars($description ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="event_date">Event Date *</label>
                        <input type="date" 
                               id="event_date" 
                               name="event_date" 
                               value="<?php echo htmlspecialchars($eventDate ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="event_time">Event Time *</label>
                        <input type="time" 
                               id="event_time" 
                               name="event_time" 
                               value="<?php echo htmlspecialchars($eventTime ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="venue">Venue *</label>
                        <input type="text" 
                               id="venue" 
                               name="venue" 
                               value="<?php echo htmlspecialchars($venue ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacity">Capacity *</label>
                        <input type="number" 
                               id="capacity" 
                               name="capacity" 
                               value="<?php echo htmlspecialchars($capacity ?? 100, ENT_QUOTES, 'UTF-8'); ?>"
                               min="1"
                               required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="event_image">Event Image</label>
                    <input type="file" 
                           id="event_image" 
                           name="event_image" 
                           accept="image/jpeg,image/png,image/webp">
                    <small>Recommended size: 800x400px. Max 2MB.</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="create_event" class="btn btn-primary">Create Event</button>
                    <a href="events.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>4