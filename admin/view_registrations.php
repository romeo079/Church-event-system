<?php
/**
 * View Registrations Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var int $eventId Selected event ID */
$eventId = getGetValue('event_id', 'int', 0);

/** @var string $message Status message */
$message = '';

/** @var string $success Success message */
$success = '';

// Get all events for dropdown
/** @var mysqli_result $events */
$events = mysqli_query($conn, "SELECT id, title, event_date FROM events ORDER BY event_date DESC");

/**
 * Get event registrations with full member details
 *
 * @param mysqli $conn Database connection
 * @param int $eventId Event ID
 * @return array List of registrations
 */
function getEventRegistrations($conn, $eventId)
{
    $query = "
        SELECT r.*, 
               u.fullname, u.surname, u.email, u.phone, 
               u.city, u.province, u.church_name,
               u.date_of_birth, u.gender, u.address,
               u.emergency_contact_name, u.emergency_contact_phone,
               u.id as user_id,
               e.title as event_title, e.event_date, e.event_time, e.venue
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        WHERE r.event_id = ?
        ORDER BY r.registration_date DESC
    ";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $eventId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $registrations = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $registrations[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    return $registrations;
}

/**
 * Get registration statistics
 *
 * @param array $registrations List of registrations
 * @return array Statistics counts
 */
function getRegistrationStats($registrations)
{
    $stats = array(
        'attended' => 0,
        'absent' => 0,
        'pending' => 0
    );
    
    foreach ($registrations as $reg) {
        $status = $reg['attendance_status'];
        
        if ($status === 'attended') {
            $stats['attended']++;
        } elseif ($status === 'absent') {
            $stats['absent']++;
        } else {
            $stats['pending']++;
        }
    }
    
    return $stats;
}

// Process attendance update
if (isPostRequest() && isSubmitted('update_attendance')) {
    $registrationId = getSanitizedPost('registration_id', 'int', 0);
    $attendanceStatus = getSanitizedPost('attendance_status', 'string', '');
    
    if ($registrationId > 0 && in_array($attendanceStatus, ['attended', 'absent', 'pending'])) {
        $updateStmt = mysqli_prepare($conn, "
            UPDATE registrations 
            SET attendance_status = ?, checked_in_at = CASE WHEN ? = 'attended' THEN NOW() ELSE NULL END
            WHERE id = ?
        ");
        
        mysqli_stmt_bind_param($updateStmt, "ssi", $attendanceStatus, $attendanceStatus, $registrationId);
        
        if (mysqli_stmt_execute($updateStmt)) {
            $success = "Attendance status updated successfully!";
        } else {
            $message = "Failed to update attendance status.";
            error_log("Attendance update error: " . mysqli_stmt_error($updateStmt));
        }
        mysqli_stmt_close($updateStmt);
    }
}

// Get registrations for selected event
$registrations = array();
$eventDetails = null;

if ($eventId > 0) {
    $registrations = getEventRegistrations($conn, $eventId);
    
    // Get event details for summary
    $eventStmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
    mysqli_stmt_bind_param($eventStmt, "i", $eventId);
    mysqli_stmt_execute($eventStmt);
    $eventResult = mysqli_stmt_get_result($eventStmt);
    $eventDetails = mysqli_fetch_assoc($eventResult);
    mysqli_stmt_close($eventStmt);
}

// Export functionality
$export = getGetValue('export', 'int', 0);

if ($export === 1 && $eventId > 0 && !empty($registrations)) {
    $filename = "registrations_event_{$eventId}_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Full Name', 'Surname', 'Email', 'Phone', 'City', 'Church', 'Registration Date', 'Attendance Status', 'Checked In At'));
    
    foreach ($registrations as $reg) {
        fputcsv($output, array(
            $reg['id'],
            $reg['fullname'],
            $reg['surname'] ?? '',
            $reg['email'],
            $reg['phone'],
            $reg['city'] ?? '',
            $reg['church_name'] ?? '',
            $reg['registration_date'],
            $reg['attendance_status'],
            $reg['checked_in_at'] ?? 'Not checked in'
        ));
    }
    
    fclose($output);
    exit();
}

// Get statistics for display
$stats = getRegistrationStats($registrations);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Registrations - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .attendance-select {
            padding: 5px;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        .attendance-select.attended {
            background-color: #d4edda;
            color: #155724;
        }
        .attendance-select.absent {
            background-color: #f8d7da;
            color: #721c24;
        }
        .bulk-actions {
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        .stat-box .number {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-box .label {
            color: #666;
            margin-top: 5px;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .search-box input {
            padding: 8px;
            width: 300px;
            border: 1px solid #ddd;
            border-radius: 4px;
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
            <a href="events.php" class="nav-item">📅 Events</a>
            <a href="create_event.php" class="nav-item">➕ Create Event</a>
            <a href="view_registrations.php" class="nav-item active">📋 Registrations</a>
            <a href="attendance.php" class="nav-item">✅ Check-in</a>
            <a href="reports.php" class="nav-item">📈 Reports</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Event Registrations</h2>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <!-- Event Selection -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Select Event</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <select name="event_id" class="form-control" required>
                                <option value="">-- Select an Event --</option>
                                <?php while ($event = mysqli_fetch_assoc($events)): ?>
                                    <option value="<?php echo $event['id']; ?>" 
                                        <?php echo ($eventId == $event['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?> 
                                        (<?php echo date('M j, Y', strtotime($event['event_date'])); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">View Registrations</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($eventId > 0 && !empty($registrations)): ?>
            <!-- Event Summary -->
            <div class="stats-summary">
                <div class="stat-box">
                    <div class="number"><?php echo count($registrations); ?></div>
                    <div class="label">Total Registrations</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $stats['attended']; ?></div>
                    <div class="label">✅ Attended</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $stats['absent']; ?></div>
                    <div class="label">❌ Absent</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $stats['pending']; ?></div>
                    <div class="label">⏳ Pending</div>
                </div>
            </div>
            
            <!-- Export and Bulk Actions -->
            <div class="bulk-actions">
                <a href="?event_id=<?php echo $eventId; ?>&export=1" class="btn btn-secondary">📥 Export to CSV</a>
                <button type="button" id="markAllAttended" class="btn btn-primary">✅ Mark All as Attended</button>
                <button type="button" id="markAllAbsent" class="btn btn-danger">❌ Mark All as Absent</button>
                <button type="button" id="resetAll" class="btn btn-secondary">🔄 Reset to Pending</button>
            </div>
            
            <!-- Search -->
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search by name, email, city or church...">
            </div>
            
            <!-- Bulk Update Form -->
            <form method="POST" action="" id="bulkForm">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Registrations List</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table" id="registrationsTable">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="selectAll"></th>
                                        <th>#</th>
                                        <th>First Name</th>
                                        <th>Surname</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>City</th>
                                        <th>Church</th>
                                        <th>Registered</th>
                                        <th>Attendance Status</th>
                                        <th>Check-in Time</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($registrations)): ?>
                                        <?php $count = 1; ?>
                                        <?php foreach ($registrations as $reg): ?>
                                            <tr class="registration-row">
                                                <td>
                                                    <input type="checkbox" name="selected_regs[]" value="<?php echo $reg['id']; ?>" class="reg-checkbox">
                                                </td>
                                                <td><?php echo $count++; ?></td>
                                                <td class="member-name"><?php echo htmlspecialchars($reg['fullname'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($reg['surname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td class="member-email"><?php echo htmlspecialchars($reg['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($reg['phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($reg['city'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($reg['church_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($reg['registration_date'])); ?></td>
                                                <td>
                                                    <select name="attendance[<?php echo $reg['id']; ?>]" 
                                                            class="attendance-select <?php echo $reg['attendance_status']; ?>"
                                                            data-id="<?php echo $reg['id']; ?>">
                                                        <option value="pending" <?php echo $reg['attendance_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="attended" <?php echo $reg['attendance_status'] === 'attended' ? 'selected' : ''; ?>>Attended</option>
                                                        <option value="absent" <?php echo $reg['attendance_status'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <?php if ($reg['checked_in_at']): ?>
                                                        <?php echo date('g:i A', strtotime($reg['checked_in_at'])); ?>
                                                    <?php else: ?>
                                                        <span style="color: #999;">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="action-buttons">
                                                    <button type="button" class="btn-sm btn-primary update-single" data-id="<?php echo $reg['id']; ?>">Update</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="12" style="text-align: center; padding: 30px; color: #666;">
                                                No registrations found for this event.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="form-actions" style="margin-top: 20px;">
                            <button type="submit" name="bulk_update" class="btn btn-primary">Update Selected</button>
                        </div>
                    </div>
                </div>
            </form>
        <?php elseif ($eventId > 0 && empty($registrations)): ?>
            <div class="dashboard-card">
                <div class="card-body">
                    <p class="no-data">No registrations found for this event.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
// Search functionality
document.getElementById('searchInput')?.addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#registrationsTable tbody tr');
    
    rows.forEach(function(row) {
        const name = row.querySelector('.member-name')?.textContent.toLowerCase() || '';
        const email = row.querySelector('.member-email')?.textContent.toLowerCase() || '';
        const city = row.querySelectorAll('td')[6]?.textContent.toLowerCase() || '';
        const church = row.querySelectorAll('td')[7]?.textContent.toLowerCase() || '';
        
        if (name.includes(filter) || email.includes(filter) || city.includes(filter) || church.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Select all functionality
document.getElementById('selectAll')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.reg-checkbox');
    checkboxes.forEach(function(checkbox) {
        checkbox.checked = this.checked;
    }.bind(this));
});

// Mark all attended
document.getElementById('markAllAttended')?.addEventListener('click', function() {
    const selects = document.querySelectorAll('.attendance-select');
    selects.forEach(function(select) {
        select.value = 'attended';
        select.className = 'attendance-select attended';
    });
});

// Mark all absent
document.getElementById('markAllAbsent')?.addEventListener('click', function() {
    const selects = document.querySelectorAll('.attendance-select');
    selects.forEach(function(select) {
        select.value = 'absent';
        select.className = 'attendance-select absent';
    });
});

// Reset all to pending
document.getElementById('resetAll')?.addEventListener('click', function() {
    const selects = document.querySelectorAll('.attendance-select');
    selects.forEach(function(select) {
        select.value = 'pending';
        select.className = 'attendance-select pending';
    });
});

// Single update functionality
document.querySelectorAll('.update-single').forEach(function(button) {
    button.addEventListener('click', function() {
        const regId = this.dataset.id;
        const select = document.querySelector('.attendance-select[data-id="' + regId + '"]');
        
        if (select) {
            const status = select.value;
            const formData = new FormData();
            formData.append('update_attendance', '1');
            formData.append('registration_id', regId);
            formData.append('attendance_status', status);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(function(response) {
                if (response.ok) {
                    location.reload();
                } else {
                    alert('Failed to update status. Please try again.');
                }
            }).catch(function(error) {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }
    });
});

// Update select styling on change
document.querySelectorAll('.attendance-select').forEach(function(select) {
    select.addEventListener('change', function() {
        this.className = 'attendance-select ' + this.value;
    });
});
</script>

</body>
</html>