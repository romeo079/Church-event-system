<?php
/**
 * Email Templates
 * @package ChurchEventSystem
 */

/**
 * Get verification email CSS styles
 *
 * @return string
 */
function getVerificationEmailStyles()
{
    return '
    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: #f4f7fc;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 580px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            border: 1px solid #e8ecf0;
        }
        .header {
            background: linear-gradient(135deg, #2c3e50, #4CAF50);
            padding: 30px 40px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            font-size: 22px;
            font-weight: 600;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .header h1 span {
            font-weight: 300;
        }
        .content {
            padding: 40px 40px 30px 40px;
        }
        .greeting {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .greeting span {
            color: #4CAF50;
        }
        .message {
            color: #555555;
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 25px;
        }
        .message strong {
            color: #2c3e50;
        }
        .button-container {
            text-align: center;
            margin: 30px 0 25px 0;
        }
        .btn-verify {
            display: inline-block;
            padding: 14px 45px;
            background: linear-gradient(135deg, #4CAF50, #43a047);
            color: #ffffff !important;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.35);
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }
        .btn-verify:hover {
            background: linear-gradient(135deg, #43a047, #388E3C);
            box-shadow: 0 6px 25px rgba(76, 175, 80, 0.45);
            transform: translateY(-2px);
        }
        .link-container {
            background: #f8fafc;
            border: 1px solid #e8ecf0;
            border-radius: 8px;
            padding: 15px 20px;
            margin: 20px 0;
            word-break: break-all;
        }
        .link-container p {
            margin: 0 0 8px 0;
            font-size: 13px;
            color: #888888;
        }
        .link-container a {
            color: #4CAF50;
            font-size: 13px;
            text-decoration: none;
            word-break: break-all;
        }
        .link-container a:hover {
            text-decoration: underline;
        }
        .expiry-note {
            font-size: 13px;
            color: #999999;
            text-align: center;
            margin: 15px 0 0 0;
        }
        .footer {
            background: #f8fafc;
            padding: 20px 40px;
            text-align: center;
            border-top: 1px solid #e8ecf0;
        }
        .footer p {
            margin: 0;
            font-size: 13px;
            color: #999999;
        }
        .footer .copyright {
            margin-top: 5px;
            font-size: 12px;
            color: #bbbbbb;
        }
        @media (max-width: 600px) {
            .container { margin: 20px 15px; }
            .content { padding: 25px 20px 20px 20px; }
            .header { padding: 20px; }
            .header h1 { font-size: 18px; }
            .btn-verify { padding: 12px 30px; font-size: 14px; }
            .link-container { padding: 12px 15px; }
            .link-container a { font-size: 12px; }
        }
    </style>';
}

/**
 * Get verification email header
 *
 * @return string
 */
function getVerificationEmailHeader()
{
    return '
    <div class="header">
        <h1>⛪ <span>Church Event</span> Management System</h1>
    </div>';
}

/**
 * Get verification email body
 *
 * @param string $safeName Sanitized user name
 * @param string $safeLink Sanitized verification link
 * @return string
 */
function getVerificationEmailBody($safeName, $safeLink)
{
    return '
    <div class="content">
        <div class="greeting">Hello <span>' . $safeName . '</span>,</div>
        
        <div class="message">
            Thank you for registering at <strong>Church Event Management System</strong> as a <strong>member</strong>.
            <br><br>
            Please confirm your email by clicking the button below:
        </div>
        
        <div class="button-container">
            <a href="' . $safeLink . '" class="btn-verify">✅ Verify Email</a>
        </div>
        
        <div class="link-container">
            <p>🔗 If the button above doesn\'t work, copy and paste the following link into your browser:</p>
            <a href="' . $safeLink . '">' . $safeLink . '</a>
        </div>
        
        <div class="expiry-note">
            ⏰ This link will expire in <strong>24 hours</strong>.
        </div>
    </div>';
}

/**
 * Get verification email footer
 *
 * @param string $currentYear Current year
 * @return string
 */
function getVerificationEmailFooter($currentYear)
{
    return '
    <div class="footer">
        <p>&copy; ' . $currentYear . ' Church Event Management System. All rights reserved.</p>
        <p class="copyright">This is an automated message, please do not reply.</p>
    </div>';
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
    
    $styles = getVerificationEmailStyles();
    $header = getVerificationEmailHeader();
    $body = getVerificationEmailBody($safeName, $safeLink);
    $footer = getVerificationEmailFooter($currentYear);
    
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
        <div class="container">
            ' . $header . '
            ' . $body . '
            ' . $footer . '
        </div>
    </body>
    </html>';
}