<?php
/**
 * Terms and Conditions Page
 * @package ChurchEventSystem
 */

require_once 'config.php';
require_once 'includes/security.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - Church Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .terms-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .terms-container h1 {
            color: #2c3e50;
            border-bottom: 3px solid #4CAF50;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .terms-container h2 {
            color: #2c3e50;
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .terms-container p {
            color: #555;
            line-height: 1.8;
            margin-bottom: 15px;
        }
        .terms-container ul {
            color: #555;
            line-height: 1.8;
            margin-left: 20px;
            margin-bottom: 15px;
        }
        .terms-container ul li {
            margin-bottom: 8px;
        }
        .terms-container .last-updated {
            color: #888;
            font-style: italic;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .terms-container .btn-back {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 30px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .terms-container .btn-back:hover {
            background: #45a049;
        }
        .terms-container .highlight {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
        }
        .terms-container .highlight strong {
            color: #856404;
        }
        @media (max-width: 768px) {
            .terms-container {
                padding: 20px;
                margin: 20px 15px;
            }
            .terms-container h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="terms-container">
        <h1>📋 Terms and Conditions</h1>
        <p class="last-updated">Last Updated: <?php echo date('F j, Y'); ?></p>

        <p>Welcome to the <strong>Church Event Management System</strong>. By registering and using our platform, you agree to comply with and be bound by the following terms and conditions. Please read them carefully.</p>

        <div class="highlight">
            <strong>📌 Important:</strong> By creating an account and registering for events, you accept these terms in full. If you disagree with any part, please do not use our services.
        </div>

        <h2>1. Acceptance of Terms</h2>
        <p>By using the Church Event Management System, you agree to these Terms and Conditions. If you do not agree, you should not register or use the platform.</p>

        <h2>2. User Accounts</h2>
        <ul>
            <li><strong>Registration:</strong> You must provide accurate and complete information when creating an account.</li>
            <li><strong>Account Security:</strong> You are responsible for maintaining the confidentiality of your password and account.</li>
            <li><strong>Account Responsibility:</strong> You are fully responsible for all activities that occur under your account.</li>
            <li><strong>Notification:</strong> You agree to notify us immediately of any unauthorized use of your account.</li>
        </ul>

        <h2>3. Event Registration</h2>
        <ul>
            <li><strong>Accuracy:</strong> You agree to provide accurate information when registering for events.</li>
            <li><strong>Capacity Limits:</strong> Events have limited capacity and registrations are processed on a first-come, first-served basis.</li>
            <li><strong>Confirmation:</strong> A registration confirmation will be sent to your registered email address.</li>
            <li><strong>Cancellation:</strong> You may cancel your registration for future events through your member portal.</li>
        </ul>

        <h2>4. User Conduct</h2>
        <p>You agree to use the platform responsibly and not to:</p>
        <ul>
            <li>Provide false or misleading information</li>
            <li>Attempt to gain unauthorized access to other accounts</li>
            <li>Use the platform for any unlawful purpose</li>
            <li>Harass, abuse, or harm other users</li>
            <li>Upload malicious code or viruses</li>
            <li>Share your account credentials with others</li>
        </ul>

        <h2>5. Privacy and Data Protection</h2>
        <p>We are committed to protecting your privacy. Please review our <a href="privacy.php">Privacy Policy</a> for detailed information on how we collect, use, and protect your personal information.</p>
        <ul>
            <li>Your personal information is used solely for event management and communication purposes.</li>
            <li>We do not share your information with third parties without your explicit consent.</li>
            <li>You may request to update or delete your account at any time.</li>
        </ul>

        <h2>6. Event Attendance and Conduct</h2>
        <ul>
            <li><strong>Check-in:</strong> You must check in using your QR code or provide identification at event entrances.</li>
            <li><strong>Event Rules:</strong> You agree to follow all event-specific rules and guidelines.</li>
            <li><strong>Photography:</strong> Events may be photographed or recorded for promotional purposes.</li>
            <li><strong>Safety:</strong> You acknowledge that you are responsible for your own safety during events.</li>
        </ul>

        <h2>7. QR Code and Check-in</h2>
        <ul>
            <li>Your QR code is unique and should not be shared with others.</li>
            <li>QR codes are scanned for event entry and attendance tracking.</li>
            <li>The QR code is valid only for the specific event you registered for.</li>
            <li>Lost or stolen QR codes should be reported immediately.</li>
        </ul>

        <h2>8. Intellectual Property</h2>
        <ul>
            <li>All content on this platform, including text, graphics, logos, and software, is the property of the Church Event Management System.</li>
            <li>You may not reproduce, distribute, or modify any content without prior written permission.</li>
            <li>Logos and trademarks of associated churches remain their respective property.</li>
        </ul>

        <h2>9. Limitation of Liability</h2>
        <ul>
            <li>The Church Event Management System is provided "as is" without any warranties.</li>
            <li>We are not liable for any damages arising from your use of the platform.</li>
            <li>We are not responsible for the content or conduct of third-party events.</li>
            <li>We reserve the right to cancel events due to unforeseen circumstances.</li>
        </ul>

        <h2>10. Changes to Terms</h2>
        <p>We reserve the right to update these Terms and Conditions at any time. Any changes will be posted on this page, and it is your responsibility to review them periodically. Continued use of the platform after changes constitutes acceptance.</p>

        <h2>11. Termination</h2>
        <p>We reserve the right to suspend or terminate your account at our discretion if you violate these terms. You may also terminate your account by contacting our support team.</p>

        <h2>12. Governing Law</h2>
        <p>These terms are governed by and construed in accordance with the laws of the Republic of South Africa. Any disputes arising from these terms shall be subject to the exclusive jurisdiction of the courts of South Africa.</p>

        <h2>13. Contact Us</h2>
        <p>If you have any questions about these Terms and Conditions, please contact us at:</p>
        <ul>
            <li><strong>Email:</strong> <?php echo isset($smtpUsername) ? htmlspecialchars($smtpUsername) : 'support@church-events.com'; ?></li>
            <li><strong>Phone:</strong> +27 71 234 5678</li>
        </ul>

        <div style="margin-top: 30px; padding: 20px; background: #e8f5e9; border-radius: 8px; border-left: 4px solid #4CAF50;">
            <p style="margin: 0; color: #2e7d32; text-align: center;">
                ✅ By creating an account, you confirm that you have read and agree to these Terms and Conditions.
            </p>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="register.php" class="btn-back">⬅ Back to Registration</a>
        </div>

        <p class="last-updated" style="text-align: center;">
            &copy; <?php echo date('Y'); ?> Church Event Management System. All rights reserved.
        </p>
    </div>
</div>

</body>
</html>