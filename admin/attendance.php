<?php
/**
 * Event Check-in Dashboard with Full Member Details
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

/** @var int $eventId Selected event ID */
$eventId = getGetValue('event_id', 'int', 0);

/** @var int $manualCheckin Manual check-in flag */
$manualCheckin = getGetValue('manual', 'int', 0);

/** @var int $registrationId Registration ID for manual check-in */
$registrationId = getGetValue('reg_id', 'int', 0);

// Get all events for dropdown
$events = mysqli_query($conn, "
    SELECT id, title, event_date, registered_count, capacity
    FROM events 
    WHERE event_date >= CURDATE() - INTERVAL 7 DAY
    ORDER BY event_date ASC
");

// Process manual check-in
if (isPostRequest() && isSubmitted('manual_checkin')) {
    $searchEmail = getSanitizedPost('search_email', 'string', '');
    $searchName = getSanitizedPost('search_name', 'string', '');
    
    if (!empty($searchEmail) || !empty($searchName)) {
        $sql = "SELECT r.id, r.attendance_status, u.fullname, u.surname, u.email, u.phone, u.city
                FROM registrations r
                JOIN users u ON r.user_id = u.id
                WHERE r.event_id = ? AND (1=1)";
        
        if (!empty($searchEmail)) {
            $sql .= " AND u.email = ?";
        }
        if (!empty($searchName)) {
            $sql .= " AND u.fullname LIKE ?";
        }
        
        $stmt = mysqli_prepare($conn, $sql);
        
        if (!empty($searchEmail) && !empty($searchName)) {
            $searchParam = "%{$searchName}%";
            mysqli_stmt_bind_param($stmt, "iss", $eventId, $searchEmail, $searchParam);
        } elseif (!empty($searchEmail)) {
            mysqli_stmt_bind_param($stmt, "is", $eventId, $searchEmail);
        } elseif (!empty($searchName)) {
            $searchParam = "%{$searchName}%";
            mysqli_stmt_bind_param($stmt, "is", $eventId, $searchParam);
        }
        
        mysqli_stmt_execute($stmt);
        $searchResult = mysqli_stmt_get_result($stmt);
        $foundUser = mysqli_fetch_assoc($searchResult);
        mysqli_stmt_close($stmt);
        
        if ($foundUser) {
            if ($foundUser['attendance_status'] === 'attended') {
                $message = "⚠️ Already checked in: " . htmlspecialchars($foundUser['fullname'] . ' ' . $foundUser['surname']);
            } else {
                $updateStmt = mysqli_prepare($conn, "
                    UPDATE registrations 
                    SET attendance_status = 'attended', checked_in_at = NOW() 
                    WHERE id = ?
                ");
                mysqli_stmt_bind_param($updateStmt, "i", $foundUser['id']);
                
                if (mysqli_stmt_execute($updateStmt)) {
                    $success = "✅ Checked In: " . htmlspecialchars($foundUser['fullname'] . ' ' . $foundUser['surname']);
                    logSystemAction($conn, null, 'manual_checkin', "User: {$foundUser['fullname']} manually checked in", getClientIP());
                } else {
                    $message = "Failed to update attendance.";
                }
                mysqli_stmt_close($updateStmt);
            }
        } else {
            $message = "❌ No registration found for this member.";
        }
    } else {
        $message = "Please enter email or name to search.";
    }
}

// Handle single check-in from list
if ($manualCheckin === 1 && $registrationId > 0) {
    $checkStmt = mysqli_prepare($conn, "
        SELECT r.id, r.attendance_status, u.fullname, u.surname
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ? AND r.event_id = ?
    ");
    mysqli_stmt_bind_param($checkStmt, "ii", $registrationId, $eventId);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    $foundUser = mysqli_fetch_assoc($checkResult);
    mysqli_stmt_close($checkStmt);
    
    if ($foundUser && $foundUser['attendance_status'] !== 'attended') {
        $updateStmt = mysqli_prepare($conn, "
            UPDATE registrations 
            SET attendance_status = 'attended', checked_in_at = NOW() 
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($updateStmt, "i", $registrationId);
        
        if (mysqli_stmt_execute($updateStmt)) {
            $success = "✅ Checked In: " . htmlspecialchars($foundUser['fullname'] . ' ' . $foundUser['surname']);
            logSystemAction($conn, null, 'manual_checkin', "User: {$foundUser['fullname']} checked in", getClientIP());
        } else {
            $message = "Failed to update attendance.";
        }
        mysqli_stmt_close($updateStmt);
    } elseif ($foundUser && $foundUser['attendance_status'] === 'attended') {
        $message = "⚠️ Already checked in: " . htmlspecialchars($foundUser['fullname'] . ' ' . $foundUser['surname']);
    } else {
        $message = "❌ Registration not found.";
    }
}

// Get registrations for selected event with member details
$registrations = array();
$eventDetails = null;

if ($eventId > 0) {
    $eventStmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
    mysqli_stmt_bind_param($eventStmt, "i", $eventId);
    mysqli_stmt_execute($eventStmt);
    $eventResult = mysqli_stmt_get_result($eventStmt);
    $eventDetails = mysqli_fetch_assoc($eventResult);
    mysqli_stmt_close($eventStmt);
    
    // Get registrations with member details
    $regStmt = mysqli_prepare($conn, "
        SELECT r.*, 
               u.fullname, u.surname, u.email, u.phone, 
               u.city,
               u.id as user_id
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE r.event_id = ?
        ORDER BY u.fullname ASC
    ");
    mysqli_stmt_bind_param($regStmt, "i", $eventId);
    mysqli_stmt_execute($regStmt);
    $regResult = mysqli_stmt_get_result($regStmt);
    
    while ($row = mysqli_fetch_assoc($regResult)) {
        $registrations[] = $row;
    }
    mysqli_stmt_close($regStmt);
}

// Get statistics
$totalCheckedIn = 0;
foreach ($registrations as $reg) {
    if ($reg['attendance_status'] === 'attended') {
        $totalCheckedIn++;
    }
}
$totalRegistered = count($registrations);
$checkinPercentage = $totalRegistered > 0 ? round(($totalCheckedIn / $totalRegistered) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Check-in Dashboard - Church Event Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-card .number {
            font-size: 42px;
            font-weight: bold;
        }
        .stat-card .label {
            color: #666;
            margin-top: 5px;
            font-size: 14px;
        }
        .stat-card .progress {
            margin-top: 10px;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }
        .stat-card .progress .fill {
            height: 100%;
            border-radius: 4px;
            transition: width 1s ease;
        }
        .stat-card.green .number { color: #4CAF50; }
        .stat-card.blue .number { color: #2196F3; }
        .stat-card.orange .number { color: #FF9800; }
        .stat-card.purple .number { color: #9C27B0; }
        
        .search-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .search-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        .search-section .form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }
        .search-section .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        .search-section .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            font-size: 13px;
            color: #555;
        }
        .search-section .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .search-section .form-group input:focus {
            border-color: #4CAF50;
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        .btn-success {
            background: #28a745;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
        }
        .btn-success:hover {
            background: #218838;
        }
        
        .registrations-list {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .registrations-list .header {
            padding: 18px 20px;
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .registrations-list .header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 18px;
        }
        .registrations-list .header .stats {
            color: #666;
            font-size: 14px;
        }
        .registrations-list .header .stats strong {
            color: #2c3e50;
        }
        .registrations-list table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .registrations-list table th,
        .registrations-list table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .registrations-list table th {
            background: #fafafa;
            font-weight: 600;
            color: #555;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .registrations-list table tr:hover {
            background: #f8f9fa;
        }
        .registrations-list table tr.attended {
            background: #f0faf0;
        }
        .registrations-list table tr.attended:hover {
            background: #e8f5e9;
        }
        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-sm-checkin {
            background: #28a745;
            color: white;
        }
        .btn-sm-checkin:hover {
            background: #218838;
        }
        .btn-sm-checkin:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        .checkin-time {
            font-size: 12px;
            color: #666;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .empty-state .icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .search-section .form-row {
                flex-direction: column;
            }
            .search-section .form-group {
                width: 100%;
            }
            .registrations-list table {
                font-size: 12px;
            }
            .registrations-list table th,
            .registrations-list table td {
                padding: 6px 8px;
            }
        }
        @media (max-width: 576px) {
            .dashboard-stats {
                grid-template-columns: 1fr 1fr;
            }
            .registrations-list table {
                font-size: 11px;
            }
            .registrations-list table th,
            .registrations-list table td {
                padding: 4px 6px;
            }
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
            <a href="view_registrations.php" class="nav-item">📋 Registrations</a>
            <a href="attendance.php" class="nav-item active">✅ Check-in</a>
            <a href="reports.php" class="nav-item">📈 Reports</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar">
            <h2>✅ Event Check-in Dashboard</h2>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success" style="padding: 15px; border-radius: 8px; margin-bottom: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; text-align: center; font-size: 18px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-error" style="padding: 15px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Event Selection -->
        <div class="dashboard-card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h3>Select Event for Check-in</h3>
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
                                        - <?php echo $event['registered_count']; ?>/<?php echo $event['capacity']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Open Check-in</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($eventId > 0 && $eventDetails): ?>
            <!-- Statistics Dashboard -->
            <div class="dashboard-stats">
                <div class="stat-card green">
                    <div class="number"><?php echo $totalCheckedIn; ?></div>
                    <div class="label">✅ Checked In</div>
                    <div class="progress">
                        <div class="fill" style="width: <?php echo $checkinPercentage; ?>%; background: #4CAF50;"></div>
                    </div>
                </div>
                <div class="stat-card blue">
                    <div class="number"><?php echo $totalRegistered; ?></div>
                    <div class="label">📝 Total Registered</div>
                    <div class="progress">
                        <div class="fill" style="width: 100%; background: #2196F3;"></div>
                    </div>
                </div>
                <div class="stat-card orange">
                    <div class="number"><?php echo $totalRegistered - $totalCheckedIn; ?></div>
                    <div class="label">⏳ Pending Check-in</div>
                    <div class="progress">
                        <div class="fill" style="width: <?php echo $totalRegistered > 0 ? (($totalRegistered - $totalCheckedIn) / $totalRegistered) * 100 : 0; ?>%; background: #FF9800;"></div>
                    </div>
                </div>
                <div class="stat-card purple">
                    <div class="number"><?php echo $checkinPercentage; ?>%</div>
                    <div class="label">📊 Check-in Rate</div>
                    <div class="progress">
                        <div class="fill" style="width: <?php echo $checkinPercentage; ?>%; background: #9C27B0;"></div>
                    </div>
                </div>
            </div>
            
            <!-- Search Section -->
            <div class="search-section">
                <h3>🔍 Manual Check-in</h3>
                <p style="color: #666; margin-bottom: 15px; font-size: 14px;">Search for a member by name or email and mark them as attended.</p>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="search_name">Full Name</label>
                            <input type="text" id="search_name" name="search_name" placeholder="Enter full name..." value="<?php echo htmlspecialchars(getSanitizedPost('search_name', 'string', ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="search_email">Email Address</label>
                            <input type="email" id="search_email" name="search_email" placeholder="Enter email address..." value="<?php echo htmlspecialchars(getSanitizedPost('search_email', 'string', ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group" style="flex: 0 0 auto;">
                            <button type="submit" name="manual_checkin" class="btn-success" style="margin-top: 23px;">
                                ✅ Check-in Member
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Registrations List with Member Details -->
            <div class="registrations-list">
                <div class="header">
                    <h3>📋 Registrations List</h3>
                    <div class="stats">
                        <strong><?php echo $totalCheckedIn; ?></strong> checked in of 
                        <strong><?php echo $totalRegistered; ?></strong> total
                        (<?php echo $checkinPercentage; ?>%)
                    </div>
                </div>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>Surname</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>City</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($registrations)): ?>
                                <?php $count = 1; ?>
                                <?php foreach ($registrations as $reg): ?>
                                    <tr class="<?php echo $reg['attendance_status'] === 'attended' ? 'attended' : ''; ?>">
                                        <td><?php echo $count++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($reg['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                        <td><?php echo htmlspecialchars($reg['surname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($reg['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($reg['phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($reg['city'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($reg['registration_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                        <div style="font-size: 36px; margin-bottom: 10px;">📋</div>
                                        No registrations for this event yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <?php elseif ($eventId > 0 && !$eventDetails): ?>
            <div class="dashboard-card">
                <div class="card-body" style="text-align: center; padding: 40px;">
                    <div style="font-size: 48px; margin-bottom: 20px;">❌</div>
                    <h3>Event Not Found</h3>
                    <p>The selected event does not exist. Please select another event.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="dashboard-card">
                <div class="card-body" style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">📋</div>
                    <h3>Select an Event to Start Check-in</h3>
                    <p style="color: #666;">Choose an event from the dropdown above to begin taking attendance.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>