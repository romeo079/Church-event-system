<?php
/**
 * Reports Page for Admin
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require admin access
requireAdmin();

/** @var array|null $currentUser Current user data */
$currentUser = getCurrentUser($conn);

/** @var string $reportType Type of report to generate */
$reportType = getGetValue('type', 'string', 'events');

/** @var string $startDate Start date for report */
$startDate = getGetValue('start_date', 'string', date('Y-m-d', strtotime('-30 days')));

/** @var string $endDate End date for report */
$endDate = getGetValue('end_date', 'string', date('Y-m-d'));

/** @var int $eventId Specific event ID for report */
$eventId = getGetValue('event_id', 'int', 0);

/** @var string $format Export format */
$format = getGetValue('format', 'string', 'html');

// Get all events for dropdown
$allEvents = mysqli_query($conn, "
    SELECT id, title, event_date 
    FROM events 
    ORDER BY event_date DESC
");

/**
 * Get total events count
 */
function getTotalEvents($conn, $startDate, $endDate, $eventId = 0)
{
    $sql = "SELECT COUNT(*) as total FROM events WHERE created_at BETWEEN '$startDate' AND '$endDate'";
    if ($eventId > 0) {
        $sql .= " AND id = $eventId";
    }
    $query = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($query);
    return $row['total'];
}

/**
 * Get events by status
 */
function getEventsByStatus($conn, $eventId = 0)
{
    $sql = "SELECT status, COUNT(*) as count FROM events";
    if ($eventId > 0) {
        $sql .= " WHERE id = $eventId";
    }
    $sql .= " GROUP BY status";
    $query = mysqli_query($conn, $sql);
    $results = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $results[$row['status']] = $row['count'];
    }
    return $results;
}

/**
 * Get total registrations count
 */
function getTotalRegistrations($conn, $startDate, $endDate, $eventId = 0)
{
    $sql = "
        SELECT COUNT(*) as total 
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE e.created_at BETWEEN '$startDate' AND '$endDate'
    ";
    if ($eventId > 0) {
        $sql .= " AND e.id = $eventId";
    }
    $query = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($query);
    return $row['total'];
}

/**
 * Get attendance rate
 */
function getAttendanceRate($conn, $startDate, $endDate, $eventId = 0)
{
    $sql = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'attended' THEN 1 ELSE 0 END) as attended
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE e.created_at BETWEEN '$startDate' AND '$endDate'
    ";
    if ($eventId > 0) {
        $sql .= " AND e.id = $eventId";
    }
    $query = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($query);
    
    if ($row['total'] > 0) {
        return round(($row['attended'] / $row['total']) * 100, 2);
    }
    return 0;
}

/**
 * Get popular events
 */
function getPopularEvents($conn, $startDate, $endDate, $eventId = 0)
{
    $sql = "
        SELECT e.title, COUNT(r.id) as registrations
        FROM events e
        LEFT JOIN registrations r ON e.id = r.event_id
        WHERE e.created_at BETWEEN '$startDate' AND '$endDate'
    ";
    if ($eventId > 0) {
        $sql .= " AND e.id = $eventId";
    }
    $sql .= " GROUP BY e.id ORDER BY registrations DESC LIMIT 5";
    
    $query = mysqli_query($conn, $sql);
    $results = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $results[] = $row;
    }
    return $results;
}

/**
 * Get member growth data
 */
function getMemberGrowth($conn, $startDate, $endDate, $eventId = 0)
{
    $query = mysqli_query($conn, "
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as new_members
        FROM users
        WHERE role = 'member' AND created_at BETWEEN '$startDate' AND '$endDate'
        GROUP BY DATE(created_at)
        ORDER BY date DESC
        LIMIT 10
    ");
    
    $results = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $results[] = $row;
    }
    return $results;
}

/**
 * Get event details for export
 */
function buildEventDetailsQuery($startDate, $endDate, $eventId = 0)
{
    $sql = "
        SELECT 
            e.id,
            e.title,
            e.event_date,
            e.venue,
            e.capacity,
            e.registered_count,
            e.status,
            COUNT(r.id) as actual_registrations,
            SUM(CASE WHEN r.attendance_status = 'attended' THEN 1 ELSE 0 END) as attended_count
        FROM events e
        LEFT JOIN registrations r ON e.id = r.event_id
        WHERE e.created_at BETWEEN '$startDate' AND '$endDate'
    ";
    if ($eventId > 0) {
        $sql .= " AND e.id = $eventId";
    }
    $sql .= " GROUP BY e.id ORDER BY e.event_date DESC";
    return $sql;
}

/**
 * Get event details for export
 */
function getEventDetails($conn, $startDate, $endDate, $eventId = 0)
{
    $sqlQuery = buildEventDetailsQuery($startDate, $endDate, $eventId);
    $queryResult = mysqli_query($conn, $sqlQuery);
    $eventList = [];
    while ($row = mysqli_fetch_assoc($queryResult)) {
        $eventList[] = $row;
    }
    return $eventList;
}

/**
 * Get specific event registrations with member details
 */
function getEventRegistrationsReport($conn, $eventId)
{
    $query = mysqli_query($conn, "
        SELECT 
            r.id as registration_id,
            r.registration_date,
            r.attendance_status,
            r.checked_in_at,
            u.fullname,
            u.surname,
            u.email,
            u.phone,
            u.city,
            u.church_name,
            e.title as event_title,
            e.event_date,
            e.event_time,
            e.venue
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        WHERE r.event_id = $eventId
        ORDER BY u.fullname ASC
    ");
    
    $registrations = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $registrations[] = $row;
    }
    return $registrations;
}

/**
 * Export to CSV
 */
function exportToCSV($data, $filename)
{
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
    exit();
}

// Get report data
$totalEvents = getTotalEvents($conn, $startDate, $endDate, $eventId);
$eventsByStatus = getEventsByStatus($conn, $eventId);
$totalRegistrations = getTotalRegistrations($conn, $startDate, $endDate, $eventId);
$attendanceRate = getAttendanceRate($conn, $startDate, $endDate, $eventId);
$popularEvents = getPopularEvents($conn, $startDate, $endDate, $eventId);
$memberGrowth = getMemberGrowth($conn, $startDate, $endDate, $eventId);
$eventsList = getEventDetails($conn, $startDate, $endDate, $eventId);

// Get specific event registrations if event is selected
$eventRegistrations = [];
$selectedEventDetails = null;
if ($eventId > 0) {
    $eventRegistrations = getEventRegistrationsReport($conn, $eventId);
    // Get event details
    $eventQuery = mysqli_query($conn, "SELECT * FROM events WHERE id = $eventId");
    $selectedEventDetails = mysqli_fetch_assoc($eventQuery);
}

// Handle CSV export
if ($format === 'csv') {
    if ($eventId > 0 && !empty($eventRegistrations)) {
        exportToCSV($eventRegistrations, 'event_registrations_report');
    } else {
        exportToCSV($eventsList, 'event_report');
    }
}

// Status colors for display
$statusColors = [
    'upcoming' => '#2196F3',
    'ongoing' => '#FF9800',
    'completed' => '#4CAF50',
    'cancelled' => '#F44336'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .report-filters { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-number { font-size: 36px; font-weight: bold; color: #4CAF50; }
        .stat-label { color: #666; margin-top: 5px; }
        .chart-container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .progress-bar { background: #e0e0e0; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 30px; line-height: 30px; color: white; text-align: center; border-radius: 10px; }
        .export-buttons { display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .btn-export { background: #2196F3; }
        .btn-export:hover { background: #1976D2; }
        .event-summary { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .event-summary h3 { margin-bottom: 10px; color: #2c3e50; }
        .event-summary .details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; }
        .event-summary .details span { font-size: 14px; }
        .registrations-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .registrations-table th, .registrations-table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        .registrations-table th { background: #f8f9fa; font-weight: 600; }
        .registrations-table tr:hover { background: #f8f9fa; }
        .status-attended { color: #4CAF50; font-weight: 600; }
        .status-pending { color: #FF9800; font-weight: 600; }
        .status-absent { color: #f44336; font-weight: 600; }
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
            <a href="view_registrations.php" class="nav-item">📋 Registrations</a>
            <a href="attendance.php" class="nav-item">✅ Check-in</a>
            <a href="reports.php" class="nav-item active">📈 Reports</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>Reports & Analytics</h2>
        </div>
        
        <!-- Filter Form -->
        <div class="report-filters">
            <form method="GET" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="event_id">Select Event (Optional)</label>
                        <select id="event_id" name="event_id" class="form-control">
                            <option value="0">-- All Events --</option>
                            <?php while ($event = mysqli_fetch_assoc($allEvents)): ?>
                                <option value="<?php echo $event['id']; ?>" 
                                    <?php echo ($eventId == $event['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?> 
                                    (<?php echo date('M j, Y', strtotime($event['event_date'])); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                    </div>
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                        <?php if ($eventId > 0 || !empty($startDate) || !empty($endDate)): ?>
                            <a href="reports.php" class="btn btn-secondary">Clear Filters</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if ($eventId > 0 && $selectedEventDetails): ?>
            <!-- Event Summary -->
            <div class="event-summary">
                <h3>📌 Event Report: <?php echo htmlspecialchars($selectedEventDetails['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <div class="details">
                    <span>📅 Date: <?php echo date('l, F j, Y', strtotime($selectedEventDetails['event_date'])); ?></span>
                    <span>⏰ Time: <?php echo date('g:i A', strtotime($selectedEventDetails['event_time'])); ?></span>
                    <span>📍 Venue: <?php echo htmlspecialchars($selectedEventDetails['venue'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>👥 Capacity: <?php echo $selectedEventDetails['capacity']; ?></span>
                    <span>📝 Registered: <?php echo $selectedEventDetails['registered_count']; ?></span>
                    <span>✅ Attended: <?php echo $totalRegistrations; ?></span>
                    <span>📊 Attendance Rate: <?php echo $attendanceRate; ?>%</span>
                </div>
            </div>
            
            <!-- Registrations List for this event -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>📋 Registrations for this Event</h3>
                    <div class="export-buttons">
                        <a href="?event_id=<?php echo $eventId; ?>&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>&format=csv" class="btn btn-export btn-small">📥 Export to CSV</a>
                        <button onclick="window.print()" class="btn btn-secondary btn-small">🖨️ Print Report</button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($eventRegistrations)): ?>
                        <div class="table-responsive">
                            <table class="registrations-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Full Name</th>
                                        <th>Surname</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>City</th>
                                        <th>Church</th>
                                        <th>Registration Date</th>
                                        <th>Attendance Status</th>
                                        <th>Check-in Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $count = 1; ?>
                                    <?php foreach ($eventRegistrations as $reg): ?>
                                        <tr>
                                            <td><?php echo $count++; ?></td>
                                            <td><?php echo htmlspecialchars($reg['fullname'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($reg['surname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($reg['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($reg['phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($reg['city'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($reg['church_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($reg['registration_date'])); ?></td>
                                            <td>
                                                <span class="status-<?php echo $reg['attendance_status']; ?>">
                                                    <?php echo ucfirst($reg['attendance_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($reg['checked_in_at']): ?>
                                                    <?php echo date('g:i A', strtotime($reg['checked_in_at'])); ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="no-data">No registrations found for this event.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards (Summary) -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalEvents; ?></div>
                <div class="stat-label">Total Events</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalRegistrations; ?></div>
                <div class="stat-label">Total Registrations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $attendanceRate; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($memberGrowth); ?></div>
                <div class="stat-label">New Members (30 days)</div>
            </div>
        </div>
        
        <!-- Events by Status -->
        <div class="chart-container">
            <h3>Events by Status</h3>
            <?php if (!empty($eventsByStatus)): ?>
                <?php $totalEventsStatus = max(1, array_sum($eventsByStatus)); ?>
                <?php foreach ($eventsByStatus as $status => $count): ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span><?php echo ucfirst($status); ?></span>
                            <span><?php echo $count; ?> events</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo ($count / $totalEventsStatus) * 100; ?>%; background: <?php echo $statusColors[$status] ?? '#999'; ?>;">
                                <?php echo round(($count / $totalEventsStatus) * 100); ?>%
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No events found.</p>
            <?php endif; ?>
        </div>
        
        <!-- Popular Events -->
        <div class="chart-container">
            <h3>Popular Events (Top 5)</h3>
            <?php if (!empty($popularEvents)): ?>
                <table class="data-table">
                    <thead>
                        <tr><th>Event Title</th><th>Registrations</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($popularEvents as $event): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $event['registrations']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No events found.</p>
            <?php endif; ?>
        </div>
        
        <!-- Event Details Table -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Event Details</h3>
                <div class="export-buttons">
                    <a href="?start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>&format=csv" class="btn btn-export btn-small">📥 Export to CSV</a>
                    <button onclick="window.print()" class="btn btn-secondary btn-small">🖨️ Print Report</button>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($eventsList)): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Event Title</th><th>Date</th><th>Venue</th><th>Capacity</th><th>Registered</th><th>Attended</th><th>Fill Rate</th><th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventsList as $event): ?>
                                    <?php
                                    $fillRate = $event['capacity'] > 0 ? round(($event['actual_registrations'] / $event['capacity']) * 100) : 0;
                                    $fillColor = $fillRate >= 90 ? '#f44336' : ($fillRate >= 70 ? '#ff9800' : '#4CAF50');
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo $event['capacity']; ?></td>
                                        <td><?php echo $event['actual_registrations']; ?></td>
                                        <td><?php echo $event['attended_count']; ?></td>
                                        <td>
                                            <div class="progress-bar" style="width: 100px;">
                                                <div class="progress-fill" style="width: <?php echo $fillRate; ?>%; background: <?php echo $fillColor; ?>; height: 20px; line-height: 20px; font-size: 11px;">
                                                    <?php echo $fillRate; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="status-badge status-<?php echo $event['status']; ?>"><?php echo ucfirst($event['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="no-data">No events found for the selected period.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

</body>
</html>