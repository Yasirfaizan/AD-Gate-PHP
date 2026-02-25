<?php
/**
 * ============================================
 * Database Configuration
 * ============================================
 * 
 * SECURITY NOTE: In production, move these credentials 
 * outside web root or use environment variables
 */

// Prevent direct access to this file
if (!defined('APP_ACCESS')) {
    http_response_code(403);
    die('Direct access forbidden');
}

// Database connection parameters
// UPDATE THESE WITH YOUR ACTUAL DATABASE CREDENTIALS
define('DB_HOST', 'localhost');           // Database server (usually localhost on shared hosting)
define('DB_NAME', 'ad_gate');             // Your database name
define('DB_USER', 'root');                // Database username
define('DB_PASS', '');                    // Database password
define('DB_CHARSET', 'utf8mb4');          // Character set (supports emojis and international chars)

// Ad gate configuration
define('UNLOCK_DURATION_HOURS', 24);      // How long unlock lasts (24 hours)
define('TIMER_DURATION_SECONDS', 10);     // How long user must view ad (10 seconds)

// Ad URL - The advertisement that opens in new tab
// Replace with your actual ad network URL or affiliate link
define('AD_URL', 'ad-page.html');

// Optional: Enable detailed error logging for debugging
// Set to FALSE in production for security
define('DEBUG_MODE', false);

/**
 * Error Reporting Configuration
 * In production, log errors to file instead of displaying them
 */
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/error.log');
    error_reporting(E_ALL & ~E_NOTICE);
}

/**
 * Timezone Configuration
 * Set to your server's timezone for accurate timestamp comparisons
 */
date_default_timezone_set('UTC');

/**
 * Export configuration to JavaScript
 * These values will be accessible in the browser via window.AD_GATE_CONFIG
 */
?>
<script>
window.AD_GATE_CONFIG = {
    AD_URL: <?php echo json_encode(AD_URL); ?>,
    TIMER_DURATION_SECONDS: <?php echo TIMER_DURATION_SECONDS; ?>,
    UNLOCK_DURATION_HOURS: <?php echo UNLOCK_DURATION_HOURS; ?>
};
</script>
<?php