<?php
/**
 * Enhanced Email Functions
 * @package ChurchEventSystem
 */

require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Configure SMTP settings
 *
 * @param PHPMailer $mail
 * @param string $username
 * @param string $password
 * @return void
 */
function configureSMTP($mail, $username, $password)
{
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->setFrom($username, 'Church Event Management System');
    $mail->isHTML(true);
}

/**
 * Add attachments to email
 *
 * @param PHPMailer $mail
 * @param array $attachments
 * @return void
 */
function addEmailAttachments($mail, $attachments)
{
    if (empty($attachments)) {
        return;
    }
    
    foreach ($attachments as $attachment) {
        $hasPath = isset($attachment['path']);
        $fileExists = $hasPath && file_exists($attachment['path']);
        
        if ($fileExists) {
            $fileName = $attachment['name'] ?? basename($attachment['path']);
            $mail->addAttachment($attachment['path'], $fileName);
        }
    }
}

/**
 * Prepare email headers and body
 *
 * @param PHPMailer $mail
 * @param string $to
 * @param string $recipientName
 * @param string $subject
 * @param string $message
 * @return void
 */
function prepareEmailContent($mail, $to, $recipientName, $subject, $message)
{
    $mail->addAddress($to, $recipientName);
    $mail->Subject = $subject;
    $mail->Body = $message;
    $mail->AltBody = strip_tags($message);
}

/**
 * Send email using SMTP
 *
 * @param string $to Recipient email
 * @param string $recipientName Recipient name
 * @param string $subject Email subject
 * @param string $message HTML message body
 * @param array $attachments Optional attachments
 * @return bool
 */
function sendEmail($to, $recipientName, $subject, $message, $attachments = [])
{
    $mail = new PHPMailer(true);
    $smtpUsername = 'chaukeromeo01@gmail.com';
    $smtpPassword = 'lknklkfchkgtrxwu';

    try {
        configureSMTP($mail, $smtpUsername, $smtpPassword);
        prepareEmailContent($mail, $to, $recipientName, $subject, $message);
        addEmailAttachments($mail, $attachments);
        $mail->send();
        return true;
    } catch (Exception $error) {
        error_log("Email Error: " . $mail->ErrorInfo . " - " . $error->getMessage());
        return false;
    }
}

/**
 * Get verification email body styles
 *
 * @return string
 */
function getBodyStyles()
{
    return 'body { font-family: "Segoe UI", Arial, sans-serif; background-color: #f4f7fc; margin: 0; padding: 0; }';
}

/**
 * Get verification email responsive styles
 *
 * @return string
 */
function getResponsiveStyles()
{
    return '
        @media (max-width: 600px) {
            .container { margin: 20px 15px; }
            .content { padding: 25px 20px 20px 20px; }
            .header { padding: 20px; }
            .header h1 { font-size: 18px; }
            .btn-verify { padding: 12px 30px; font-size: 14px; }
            .link-container { padding: 12px 15px; }
            .link-container a { font-size: 12px; }
        }';
}

/**
 * Get verification email header styles
 *
 * @return string
 */
function getHeaderStyles()
{
    return '
        .header { background: linear-gradient(135deg, #2c3e50, #4CAF50); padding: 30px 40px; text-align: center; }
        .header h1 { color: #ffffff; font-size: 22px; font-weight: 600; margin: 0; letter-spacing: 0.5px; }
        .header h1 span { font-weight: 300; }';
}

/**
 * Get verification email content styles
 *
 * @return string
 */
function getContentStyles()
{
    return '
        .content { padding: 40px 40px 30px 40px; }
        .greeting { font-size: 18px; color: #2c3e50; margin-bottom: 20px; font-weight: 600; }
        .greeting span { color: #4CAF50; }
        .message { color: #555555; font-size: 15px; line-height: 1.8; margin-bottom: 25px; }
        .message strong { color: #2c3e50; }
        .button-container { text-align: center; margin: 30px 0 25px 0; }
        .btn-verify { display: inline-block; padding: 14px 45px; background: linear-gradient(135deg, #4CAF50, #43a047); color: #ffffff !important; font-size: 16px; font-weight: 600; text-decoration: none; border-radius: 50px; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.35); transition: all 0.3s ease; letter-spacing: 0.5px; }
        .btn-verify:hover { background: linear-gradient(135deg, #43a047, #388E3C); box-shadow: 0 6px 25px rgba(76, 175, 80, 0.45); transform: translateY(-2px); }';
}

/**
 * Get verification email link styles
 *
 * @return string
 */
function getLinkStyles()
{
    return '
        .link-container { background: #f8fafc; border: 1px solid #e8ecf0; border-radius: 8px; padding: 15px 20px; margin: 20px 0; word-break: break-all; }
        .link-container p { margin: 0 0 8px 0; font-size: 13px; color: #888888; }
        .link-container a { color: #4CAF50; font-size: 13px; text-decoration: none; word-break: break-all; }
        .link-container a:hover { text-decoration: underline; }
        .expiry-note { font-size: 13px; color: #999999; text-align: center; margin: 15px 0 0 0; }';
}

/**
 * Get verification email footer styles
 *
 * @return string
 */
function getEmailFooterStyles()
{
    return '
        .footer { background: #f8fafc; padding: 20px 40px; text-align: center; border-top: 1px solid #e8ecf0; }
        .footer p { margin: 0; font-size: 13px; color: #999999; }
        .footer .copyright { margin-top: 5px; font-size: 12px; color: #bbbbbb; }';
}

/**
 * Get verification email container styles
 *
 * @return string
 */
function getContainerStyles()
{
    $container = '.container { max-width: 580px; margin: 40px auto; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #e8ecf0; }';
    $header = getHeaderStyles();
    $content = getContentStyles();
    $links = getLinkStyles();
    $footer = getEmailFooterStyles();
    
    return $container . $header . $content . $links . $footer;
}

/**
 * Get verification email CSS styles
 *
 * @return string
 */
function getVerificationStyles()
{
    $body = getBodyStyles();
    $container = getContainerStyles();
    $responsive = getResponsiveStyles();
    
    return '<style>' . $body . $container . $responsive . '</style>';
}

/**
 * Get verification email header
 *
 * @return string
 */
function getVerificationHeader()
{
    return '<div class="header"><h1>⛪ <span>Church Event</span> Management System</h1></div>';
}

/**
 * Get verification email greeting section
 *
 * @param string $safeName Sanitized user name
 * @return string
 */
function getVerificationGreeting($safeName)
{
    return '<div class="greeting">Hello <span>' . $safeName . '</span>,</div>';
}

/**
 * Get verification email message section
 *
 * @return string
 */
function getVerificationMessageSection()
{
    return '
    <div class="message">
        Thank you for registering at <strong>Church Event Management System</strong> as a <strong>member</strong>.
        <br><br>
        Please confirm your email by clicking the button below:
    </div>';
}

/**
 * Get verification email button section
 *
 * @param string $safeLink Sanitized verification link
 * @return string
 */
function getVerificationButtonSection($safeLink)
{
    return '
    <div class="button-container">
        <a href="' . $safeLink . '" class="btn-verify">✅ Verify Email</a>
    </div>';
}

/**
 * Get verification email link section
 *
 * @param string $safeLink Sanitized verification link
 * @return string
 */
function getVerificationLinkSection($safeLink)
{
    return '
    <div class="link-container">
        <p>🔗 If the button above doesn\'t work, copy and paste the following link into your browser:</p>
        <a href="' . $safeLink . '">' . $safeLink . '</a>
    </div>';
}

/**
 * Get verification email expiry note
 *
 * @return string
 */
function getVerificationExpiryNote()
{
    return '<div class="expiry-note">⏰ This link will expire in <strong>24 hours</strong>.</div>';
}

/**
 * Get verification email body content
 *
 * @param string $safeName Sanitized user name
 * @param string $safeLink Sanitized verification link
 * @return string
 */
function getVerificationBody($safeName, $safeLink)
{
    $greeting = getVerificationGreeting($safeName);
    $message = getVerificationMessageSection();
    $button = getVerificationButtonSection($safeLink);
    $linkSection = getVerificationLinkSection($safeLink);
    $expiry = getVerificationExpiryNote();
    
    return '
    <div class="content">
        ' . $greeting . '
        ' . $message . '
        ' . $button . '
        ' . $linkSection . '
        ' . $expiry . '
    </div>';
}

/**
 * Get verification email footer
 *
 * @param string $currentYear Current year
 * @return string
 */
function getVerificationFooter($currentYear)
{
    return '
    <div class="footer">
        <p>&copy; ' . $currentYear . ' Church Event Management System. All rights reserved.</p>
        <p class="copyright">This is an automated message, please do not reply.</p>
    </div>';
}

/**
 * Build email HTML structure header
 *
 * @param string $styles CSS styles
 * @return string
 */
function buildEmailHtmlHeader($styles)
{
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Verify Your Email</title>
        ' . $styles . '
    </head>
    <body>
        <div class="container">';
}

/**
 * Build email HTML structure footer
 *
 * @return string
 */
function buildEmailHtmlFooter()
{
    return '
        </div>
    </body>
    </html>';
}

/**
 * Build professional verification email template
 *
 * @param string $name User name
 * @param string $link Verification link
 * @return string
 */
function buildVerificationEmailTemplate($name, $link)
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $currentYear = date('Y');
    
    $styles = getVerificationStyles();
    $header = getVerificationHeader();
    $body = getVerificationBody($safeName, $safeLink);
    $footer = getVerificationFooter($currentYear);
    
    $htmlHeader = buildEmailHtmlHeader($styles);
    $htmlFooter = buildEmailHtmlFooter();
    
    return $htmlHeader . $header . $body . $footer . $htmlFooter;
}

/**
 * Send verification email
 *
 * @param string $email User email
 * @param string $name User name
 * @param string $token Verification token
 * @return bool
 */
function sendVerificationEmail($email, $name, $token)
{
    $subject = "Verify Your Email - Church Event Management System";
    $host = getServerHost(); // This comes from security.php
    $link = "http://" . $host . "/church-event-system/verify.php?token=" . urlencode($token);
    
    $message = buildVerificationEmailTemplate($name, $link);
    
    return sendEmail($email, $name, $subject, $message);
}

/**
 * Send password reset email
 *
 * @param string $email User email
 * @param string $name User name
 * @param string $token Reset token
 * @return bool
 */
function sendPasswordResetEmail($email, $name, $token)
{
    $subject = "Password Reset Request - Church Event System";
    $host = getServerHost(); // This comes from security.php
    $link = "http://" . $host . "/church-event-system/reset_password.php?token=" . urlencode($token);
    
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    
    $message = "<h2>Password Reset</h2>
                <p>Dear {$safeName},</p>
                <p>Click to reset: <a href='{$safeLink}'>Reset Password</a></p>
                <p>Link: {$safeLink}</p>
                <p>Expires in 1 hour.</p>";
    
    return sendEmail($email, $name, $subject, $message);
}

/**
 * Send event reminder email
 *
 * @param string $email User email
 * @param string $name User name
 * @param array $event Event details
 * @return bool
 */
function sendEventReminder($email, $name, $event)
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8');
    $safeVenue = htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8');
    $date = date('l, F j, Y', strtotime($event['event_date']));
    $time = date('g:i A', strtotime($event['event_time']));
    
    $subject = "Reminder: " . $safeTitle;
    
    $message = "<h2>Event Reminder</h2>
                <p>Dear {$safeName},</p>
                <p><strong>{$safeTitle}</strong></p>
                <p>Date: {$date}<br>
                Time: {$time}<br>
                Venue: {$safeVenue}</p>
                <p>Please bring your QR code for check-in.</p>";
    
    return sendEmail($email, $name, $subject, $message);
}
?>