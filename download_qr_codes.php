<?php
/**
 * Bulk QR Codes Download Page
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/security.php';

requireAdmin();

/** @var int $eventId Event ID */
$eventId = getGetValue('event_id', 'int', 0);

if ($eventId <= 0 || empty($_SESSION['bulk_qr_codes'])) {
    header("Location: view_registrations.php?event_id={$eventId}");
    exit();
}

$qrCodes = $_SESSION['bulk_qr_codes'];
unset($_SESSION['bulk_qr_codes']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download QR Codes - Church Event System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .qr-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .qr-card img {
            width: 150px;
            height: 150px;
        }
        .print-btn {
            margin: 20px 0;
        }
        @media print {
            .sidebar, .top-bar, .print-btn, .no-print {
                display: none;
            }
            .qr-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
            }
            .qr-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar no-print">
        <div class="sidebar-header">
            <h3>Church Events</h3>
            <p>Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
            <a href="view_registrations.php?event_id=<?php echo $eventId; ?>" class="nav-item">← Back to Registrations</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="top-bar no-print">
            <h2>QR Codes for Event</h2>
            <div class="print-btn">
                <button onclick="window.print()" class="btn btn-primary">🖨️ Print All QR Codes</button>
            </div>
        </div>
        
        <div class="qr-grid">
            <?php foreach ($qrCodes as $qr): ?>
                <div class="qr-card">
                    <h4><?php echo htmlspecialchars($qr['fullname'], ENT_QUOTES, 'UTF-8'); ?></h4>
                    <img src="https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=<?php echo urlencode($qr['qr_data']); ?>&choe=UTF-8" alt="QR Code">
                    <p><small><?php echo htmlspecialchars($qr['email'], ENT_QUOTES, 'UTF-8'); ?></small></p>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

</body>
</html>