<?php
/**
 * Google reCAPTCHA Helper Functions
 * @package ChurchEventSystem
 */

/**
 * Make HTTP request to Google reCAPTCHA API
 *
 * @param string $token reCAPTCHA token
 * @param string $secretKey Secret key
 * @return array|false
 */
function callRecaptchaApi($token, $secretKey)
{
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = ['secret' => $secretKey, 'response' => $token];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    
    if ($result === false) {
        error_log("reCAPTCHA: API call failed");
        return false;
    }
    
    return json_decode($result, true);
}

/**
 * Check if reCAPTCHA response is valid
 *
 * @param array $response API response
 * @return bool
 */
function isRecaptchaResponseValid($response)
{
    if (!$response) {
        return false;
    }
    
    $success = isset($response['success']) && $response['success'] === true;
    $score = isset($response['score']) ? $response['score'] : 0;
    
    return $success && $score >= 0.5;
}

/**
 * Verify reCAPTCHA token with Google
 *
 * @param string $token reCAPTCHA token
 * @param string $secretKey Secret key
 * @return bool
 */
function verifyRecaptcha($token, $secretKey)
{
    if (empty($token)) {
        error_log("reCAPTCHA: Empty token provided");
        return false;
    }
    
    if (empty($secretKey)) {
        error_log("reCAPTCHA: Secret key not configured");
        return false;
    }
    
    $response = callRecaptchaApi($token, $secretKey);
    return isRecaptchaResponseValid($response);
}

/**
 * Get reCAPTCHA site key
 *
 * @return string
 */
function getRecaptchaSiteKey()
{
    global $recaptchaSiteKey;
    return isset($recaptchaSiteKey) ? $recaptchaSiteKey : '';
}

/**
 * Get reCAPTCHA secret key
 *
 * @return string
 */
function getRecaptchaSecretKey()
{
    global $recaptchaSecretKey;
    return isset($recaptchaSecretKey) ? $recaptchaSecretKey : '';
}

/**
 * Get reCAPTCHA script tag
 *
 * @param string $siteKey Site key
 * @return string
 */
function getRecaptchaScriptTag($siteKey)
{
    $safeKey = htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8');
    return '<script src="https://www.google.com/recaptcha/api.js?render=' . $safeKey . '"></script>';
}

/**
 * Get reCAPTCHA hidden input
 *
 * @return string
 */
function getRecaptchaHiddenInput()
{
    return '<input type="hidden" name="recaptcha_token" id="recaptcha_token">';
}

/**
 * Get reCAPTCHA execute function
 *
 * @param string $siteKey Site key
 * @return string
 */
function getRecaptchaExecuteFunction($siteKey)
{
    $safeKey = htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8');
    
    return 'function executeRecaptcha(action) {
        grecaptcha.ready(function() {
            grecaptcha.execute("' . $safeKey . '", {action: action}).then(function(token) {
                var field = document.getElementById("recaptcha_token");
                if (field) { field.value = token; }
            });
        });
    }';
}

/**
 * Get reCAPTCHA submit handler
 *
 * @return string
 */
function getRecaptchaSubmitHandler()
{
    return 'document.addEventListener("DOMContentLoaded", function() {
        var forms = document.querySelectorAll("form");
        forms.forEach(function(form) {
            form.addEventListener("submit", function(e) {
                var field = document.getElementById("recaptcha_token");
                if (field && !field.value) {
                    e.preventDefault();
                    executeRecaptcha("submit");
                    setTimeout(function() { form.submit(); }, 500);
                }
            });
        });
    });';
}

/**
 * Get reCAPTCHA JavaScript code
 *
 * @param string $siteKey Site key
 * @return string
 */
function getRecaptchaJavaScript($siteKey)
{
    $execute = getRecaptchaExecuteFunction($siteKey);
    $handler = getRecaptchaSubmitHandler();
    
    return '<script>' . $execute . $handler . '</script>';
}

/**
 * Render reCAPTCHA widget
 *
 * @return string
 */
function renderRecaptchaWidget()
{
    $siteKey = getRecaptchaSiteKey();
    
    if (empty($siteKey)) {
        return '<!-- reCAPTCHA not configured -->';
    }
    
    $html = getRecaptchaScriptTag($siteKey);
    $html .= getRecaptchaHiddenInput();
    $html .= getRecaptchaJavaScript($siteKey);
    
    return $html;
}

/**
 * Check if reCAPTCHA is configured
 *
 * @return bool
 */
function isRecaptchaConfigured()
{
    $siteKey = getRecaptchaSiteKey();
    $secretKey = getRecaptchaSecretKey();
    
    $isConfigured = !empty($siteKey) && !empty($secretKey);
    
    return $isConfigured;
}
?>