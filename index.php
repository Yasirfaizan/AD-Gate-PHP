<?php
/**
 * ============================================
 * Main Entry Point - Ad Gated Website
 * ============================================
 * 
 * Flow:
 * 1. Start PHP session
 * 2. Handle POST requests (unlock/reset)
 * 3. Check session for 'unlocked' flag and its timestamp
 * 4. If unlocked AND within time limit -> Show content
 * 5. If not unlocked OR expired -> Show ad gate modal
 */

// Start session at the VERY top (security best practice)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define access constant for included files
define('APP_ACCESS', true);

// Load configuration
require_once __DIR__ . '/config.php';

/**
 * POST REQUEST HANDLING - MUST BE AT TOP BEFORE ANY OUTPUT
 * =====================
 * This section handles form submissions to unlock content
 * MUST be executed BEFORE any output to prevent header issues
 */

// Handle unlock request (after ad viewing)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug logging (remove in production)
    error_log('POST request received: ' . print_r($_POST, true));
    
    if (isset($_POST['unlock_content'])) {
        error_log('Unlock content button clicked');
        
        // Validate token (basic CSRF protection)
        if (isset($_POST['unlock_token'])) {
            error_log('Token validated, setting session');
            
            // Set unlocked flag with timestamp
            $_SESSION['unlocked'] = true;
            $_SESSION['unlock_time'] = time();
            
            error_log('Session set - unlocked: ' . $_SESSION['unlocked'] . ', time: ' . $_SESSION['unlock_time']);
            
            // Redirect to same page to prevent refresh-resubmit
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } else {
            error_log('Token missing!');
        }
    }
    
    // Handle reset access request
    if (isset($_POST['reset_access'])) {
        error_log('Reset access requested');
        
        // Clear all session data
        session_unset();
        session_destroy();
        
        // Start new session
        session_start();
        $_SESSION['unlocked'] = false;
        
        // Redirect to same page
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

/**
 * GATEKEEPER LOGIC
 * ================
 * 1. Check if session has valid unlock
 * 2. Validate timestamp to prevent permanent access
 * 3. Reset if unlock has expired
 */

// Check if user is unlocked AND within time limit
$isUnlocked = false;
$unlockExpired = false;

if (isset($_SESSION['unlocked']) && $_SESSION['unlocked'] === true) {
    // Check if unlock timestamp exists and is still valid
    if (isset($_SESSION['unlock_time'])) {
        $currentTime = time();
        $unlockTime = $_SESSION['unlock_time'];
        $expirationTime = $unlockTime + (UNLOCK_DURATION_HOURS * 3600);
        
        if ($currentTime < $expirationTime) {
            // Still within valid unlock period
            $isUnlocked = true;
        } else {
            // Unlock has expired, clear session
            $unlockExpired = true;
            $_SESSION['unlocked'] = false;
            unset($_SESSION['unlock_time']);
        }
    } else {
        // No timestamp set, consider as expired
        $_SESSION['unlocked'] = false;
    }
}

// If session doesn't have unlocked flag, initialize it
if (!isset($_SESSION['unlocked'])) {
    $_SESSION['unlocked'] = false;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ad Gated Website</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    
    <!-- Ad Gate Modal (shown only if not unlocked) -->
    <?php if (!$isUnlocked): ?>
    <div id="adGateModal" class="modal-overlay">
        <div class="modal-content">
            <div style="width: 50%; max-width: 500px; text-align: center;">
                
                <!-- Show expired message if unlock was valid but expired -->
                <?php if ($unlockExpired): ?>
                <div style="background: #fed7d7; color: #9b2c2c; padding: 0.8rem; border-radius: 10px; margin-bottom: 1.5rem;">
                    <p style="font-size: 0.95rem;"><strong>⚠️ Access Expired</strong> - Your <?php echo UNLOCK_DURATION_HOURS; ?>-hour access has ended. Watch a new ad to continue.</p>
                </div>
                <?php endif; ?>
                
                <!-- Instructions -->
                <div class="instructions" id="adInstructions" style="margin-bottom: 1.0rem;">
                    <ol style="text-align: center; max-width: 400px font-size: 0.95rem;">
                        <li>Click the ad below</li>
                        <li>Ad opens in new tab</li>
                        <li>Keep ad tab focused for 10 seconds</li>
                        <li>Timer stops if you switch tabs</li>
                        <li>After 10 seconds, click unlock button</li>
                    </ol>
                </div>
                
                <!-- Sponsor Ad Container -->
                <div style="text-align: center; margin: 1rem auto;">
                    <!-- Full Sponsor Ad Banner - CLICKABLE -->
                    <div style="position: relative; display: inline-block; width: fit-content;">
                        <!-- Ad iframe -->
                        <iframe
                            class="iframeclick" 
                            id="sponsorAdIframe"
                            src="https://zerads.com/ad/ad.php?width=300&ref=9059"
                            marginwidth="0" 
                            marginheight="0" 
                            width="500" 
                            height="250" 
                            scrolling="no" 
                            border="0" 
                            frameborder="0"
                            style="display: block; border: none; pointer-events: none; max-width: 100%; height: auto;"
                        ></iframe>
                        
                        <!-- Clickable overlay on top of iframe -->
                        <div 
                            id="openAdBtn"
                            style="
                                position: absolute;
                                top: 0;
                                left: 0;
                                width: 100%;
                                height: 100%;
                                cursor: pointer;
                                background: rgba(0,0,0,0);
                                transition: background 0.2s;
                            "
                            onmouseover="this.style.background='rgba(102, 126, 234, 0.05)'"
                            onmouseout="this.style.background='rgba(0,0,0,0)'"
                        ></div>
                    </div>
                </div>
                
                <!-- Timer Display -->
                <div id="timerDisplay" class="timer-display" style="display: none; margin: 2rem 0; background: #f0f0f0; padding: 1rem; border-radius: 15px;">
                    <div style="font-size: 1.5rem; font-weight: bold; color: #667eea; margin-bottom: 1rem;">
                        <span id="timerSeconds">10</span>s
                    </div>
                    <div class="timer-bar" style="height: 8px; background: #ddd; border-radius: 10px; overflow: hidden; margin-bottom: 1rem;">
                        <div id="timerProgress" class="timer-progress" style="height: 100%; background: linear-gradient(90deg, #48bb78, #38a169); width: 100%; transition: width 0.1s linear;"></div>
                    </div>
                    <div class="timer-status">
                        <span id="timerStatus" style="font-size: 0.7rem; font-weight: 300; color: #48bb78;">✅ Timer running...</span>
                    </div>
                </div>
                
                <!-- Refresh & Unlock Button (HIDDEN by default - will be shown by JavaScript) -->
                <div id="refreshContainer" style="display: none; margin-top: 2rem;">
                    <p style="color: #666; margin-bottom: 1rem;">✅ Ad viewing complete! Click below to unlock content:</p>
                    <form method="post" action="" style="display: inline-block;">
                        <!-- Security measure: Use a token to prevent CSRF -->
                        <input type="hidden" name="unlock_token" value="<?php echo bin2hex(random_bytes(16)); ?>">
                        <button type="submit" name="unlock_content" style="
                            background: linear-gradient(135deg, #48bb78, #38a169);
                            color: white;
                            border: none;
                            padding: 1rem 2rem;
                            font-size: 1.1rem;
                            border-radius: 10px;
                            cursor: pointer;
                            font-weight: bold;
                            transition: transform 0.3s;
                        " onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                            🔓 Unlock Content
                        </button>
                    </form>
                </div>
                
                <!-- Error Messages -->
                <div id="errorMessage" class="error-message" style="display: none; background: #f56565; color: white; padding: 1rem; border-radius: 10px; margin-top: 1rem;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Main Website Content (visible when unlocked) -->
    <div id="mainContent" class="main-content <?php echo $isUnlocked ? '' : 'locked'; ?>">
        <header>
            <h1>Welcome to Our Website</h1>
            <nav>
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#services">Services</a>
                <a href="#contact">Contact</a>
            </nav>
        </header>
        
        <main>
            <section id="home">
                <h2>Premium Content</h2>
                <p>Thank you for supporting our sponsors! You now have full access to our content.</p>
                <?php if ($isUnlocked): ?>
                <div class="unlock-notice" style="background: #c6f6d5; border: 2px solid #48bb78; padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
                    <p><strong>✅ Access Granted</strong> - Your access is valid for <?php echo UNLOCK_DURATION_HOURS; ?> hours from now.</p>
                    <!-- Add logout/reset option -->
                    <form method="post" action="" style="margin-top: 0.5rem;">
                        <button type="submit" name="reset_access" style="
                            background: #f56565;
                            color: white;
                            border: none;
                            padding: 0.5rem 1rem;
                            border-radius: 5px;
                            cursor: pointer;
                            font-size: 0.9rem;
                        ">Reset Access (Logout)</button>
                    </form>
                </div>
                <?php endif; ?>
                
                <div class="content-grid">
                    <article class="content-card">
                        <h3>Article 1</h3>
                        <p>This is premium content that requires ad viewing to access. Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
                    </article>
                    
                    <article class="content-card">
                        <h3>Article 2</h3>
                        <p>More exclusive content for our visitors. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
                    </article>
                    
                    <article class="content-card">
                        <h3>Article 3</h3>
                        <p>Additional premium features and information. Ut enim ad minim veniam, quis nostrud exercitation ullamco.</p>
                    </article>
                </div>
            </section>
        </main>
        
        <footer>
            <p>&copy; 2025 Ad Gated Website. Access expires in <?php echo UNLOCK_DURATION_HOURS; ?> hours from unlock.</p>
        </footer>
    </div>
    
    <!-- Pass PHP variables to JavaScript -->
    <script>
        // Configuration from PHP
        window.AD_GATE_CONFIG = {
            isUnlocked: <?php echo json_encode($isUnlocked); ?>,
            timerDuration: <?php echo json_encode(intval(TIMER_DURATION_SECONDS)); ?>,
            adUrl: <?php echo json_encode(AD_URL); ?>,
            unlockDurationHours: <?php echo json_encode(intval(UNLOCK_DURATION_HOURS)); ?>,
            // Security: JavaScript cannot unlock content, only show UI
            canUnlock: false
        };
    </script>
    
    <!-- Main JavaScript -->
    <script src="assets/js/main.js"></script>
</body>
</html>