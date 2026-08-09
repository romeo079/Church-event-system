<?php
/**
 * Member QR Code Page - View and Download QR Code for Event
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

// Require member access
requireMember();

/** @var int $registrationId Registration ID */
$registrationId = getGetValue('reg_id', 'int', 0);
/** @var int $eventId Event ID */
$eventId = getGetValue('event_id', 'int', 0);

if ($registrationId <= 0 && $eventId <= 0) {
    header("Location: my_events.php");
    exit();
}

// Get registration details
if ($registrationId > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT r.*, e.title, e.event_date, e.event_time, e.venue, e.id as event_id
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE r.id = ? AND r.user_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $registrationId, $_SESSION['user_id']);
} else {
    $stmt = mysqli_prepare($conn, "
        SELECT r.*, e.title, e.event_date, e.event_time, e.venue, e.id as event_id
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        WHERE e.id = ? AND r.user_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $eventId, $_SESSION['user_id']);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$registration = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$registration) {
    header("Location: my_events.php");
    exit();
}

// Generate QR code data
$qrData = base64_encode(json_encode([
    'registration_id' => $registration['id'],
    'event_id' => $registration['event_id'],
    'user_id' => $_SESSION['user_id'],
    'timestamp' => time()
]));

// QR code URL (larger for printing)
$qrImageUrl = 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=' . urlencode($qrData) . '&choe=UTF-8';
$qrImageSmall = 'https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=' . urlencode($qrData) . '&choe=UTF-8';

// Check if event is upcoming or today
$eventDate = strtotime($registration['event_date']);
$today = strtotime(date('Y-m-d'));
$isUpcoming = $eventDate >= $today;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My QR Code - <?php echo htmlspecialchars($registration['title']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .qr-container {
            max-width: 500px;
            margin: 30px auto;
        }
        .qr-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .event-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }
        .event-info p {
            margin: 8px 0;
        }
        .qr-code {
            margin: 20px 0;
            padding: 20px;
            background: white;
        }
        .qr-code img {
            max-width: 250px;
            height: auto;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .btn-download {
            background: #4CAF50;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-download:hover {
            background: #45a049;
        }
        .btn-print {
            background: #2196F3;
            color: white;
        }
        .btn-print:hover {
            background: #1976D2;
        }
        .btn-back {
            background: #666;
            color: white;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-upcoming {
            background: #2196F3;
            color: white;
        }
        .status-today {
            background: #ff9800;
            color: white;
        }
        .status-past {
            background: #999;
            color: white;
        }
        .instruction {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            text-align: left;
        }
        .instruction h4 {
            margin-bottom: 10px;
            color: #1976D2;
        }
        .instruction ul {
            margin-left: 20px;
        }
        .instruction li {
            margin: 5px 0;
        }
        @media print {
            .btn-group, .sidebar, .top-bar, .instruction, .no-print {
                display: none;
            }
            .qr-container {
                margin: 0 auto;
            }
            .qr-card {
                box-shadow: none;
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<div class="member-container">
    <aside class="sidebar no-print">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Member Portal</p>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
            <a href="events.php" class="nav-item">📅 Browse Events</a>
            <a href="my_events.php" class="nav-item">📋 My Events</a>
            <a href="view_qr.php" class="nav-item active">📱 My QR Code</a>
            <a href="../profile.php" class="nav-item">👤 My Profile</a>
            <a href="../logout.php" class="nav-item">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar no-print">
            <div class="welcome">
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
            <div class="date">
                <?php echo date('l, F j, Y'); ?>
            </div>
        </div>
        
        <div class="qr-container">
            <div class="qr-card">
                <h2><?php echo htmlspecialchars($registration['title']); ?></h2>
                
                <?php
                // Determine status badge
                if ($eventDate == $today) {
                    echo '<p><span class="status-badge status-today">🎉 TODAY - Event Day!</span></p>';
                } elseif ($isUpcoming) {
                    echo '<p><span class="status-badge status-upcoming">📅 Upcoming Event</span></p>';
                } else {
                    echo '<p><span class="status-badge status-past">📅 Past Event</span></p>';
                }
                ?>
                
                <div class="event-info">
                    <p><strong>📅 Date:</strong> <?php echo date('l, F j, Y', strtotime($registration['event_date'])); ?></p>
                    <p><strong>⏰ Time:</strong> <?php echo date('g:i A', strtotime($registration['event_time'])); ?></p>
                    <p><strong>📍 Venue:</strong> <?php echo htmlspecialchars($registration['venue'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>🎟️ Registered on:</strong> <?php echo date('M j, Y', strtotime($registration['registration_date'])); ?></p>
                </div>
                
                <div class="instruction no-print">
                    <h4>📖 How to use this QR Code</h4>
                    <ul>
                        <li>Save this QR code to your phone or print it out</li>
                        <li>Bring it to the event check-in desk</li>
                        <li>Staff will scan your QR code to mark attendance</li>
                        <li>Each QR code is unique and can only be used once</li>
                    </ul>
                </div>
                
                <div class="qr-code">
                    <img id="qrImage" src="<?php echo $qrImageUrl; ?>" alt="QR Code">
                </div>
                
                <div class="btn-group no-print">
                    <button onclick="downloadQRCode()" class="btn-download">📱 Download QR Code</button>
                    <button onclick="window.print()" class="btn-download btn-print">🖨️ Print QR Code</button>
                    <a href="my_events.php" class="btn-download btn-back">← Back to My Events</a>
                </div>
                
                <div class="instruction" style="background: #e8f5e9; border-left-color: #4CAF50;">
                    <h4>✅ Check-in Instructions</h4>
                    <ul>
                        <li>Arrive 15 minutes before the event starts</li>
                        <li>Have your QR code ready (on phone or printed)</li>
                        <li>Present it at the registration desk</li>
                        <li>You'll be marked as attended once scanned</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function downloadQRCode() {
    /** @type {HTMLImageElement} imgElement */
    const imgElement = document.getElementById('qrImage');
    /** @type {string} imgUrl */
    const imgUrl = imgElement.src;
    
    /** @type {HTMLAnchorElement} link */
    const link = document.createElement('a');
    link.href = imgUrl;
    link.download = 'event_qrcode_<?php echo $registration['id']; ?>.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

</body>
</html>