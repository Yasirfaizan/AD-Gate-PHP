<?php
/**
 * ============================================
 * Database Connection Handler
 * ============================================
 * 
 * Provides PDO connection with error handling
 * Uses prepared statements to prevent SQL injection
 */

// Prevent direct access
if (!defined('APP_ACCESS')) {
    http_response_code(403);
    die('Direct access forbidden');
}

/**
 * Get database connection
 * Returns PDO instance with proper error handling
 * 
 * @return PDO Database connection object
 * @throws PDOException if connection fails
 */
function getDBConnection() {
    static $pdo = null;
    
    // Singleton pattern - reuse existing connection
    if ($pdo !== null) {
        return $pdo;
    }
    
    try {
        // Build DSN (Data Source Name)
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );
        
        // PDO options for security and performance
        $options = [
            // Throw exceptions on errors (don't fail silently)
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            
            // Return associative arrays by default
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            
            // Disable emulated prepared statements (use real ones)
            // This prevents some SQL injection attacks
            PDO::ATTR_EMULATE_PREPARES => false,
            
            // Set connection timeout (5 seconds)
            PDO::ATTR_TIMEOUT => 5,
            
            // Set default fetch mode to associative array
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        
        // Create PDO connection
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        return $pdo;
        
    } catch (PDOException $e) {
        // Log error securely without exposing credentials
        error_log('Database connection failed: ' . $e->getMessage());
        
        // In production, show generic error to user
        if (!DEBUG_MODE) {
            http_response_code(500);
            die('Database connection error. Please try again later.');
        }
        
        // In debug mode, show detailed error
        throw $e;
    }
}

/**
 * Get user's IP address securely
 * 
 * IMPORTANT: On shared hosting, ONLY use REMOTE_ADDR
 * Headers like X-Forwarded-For can be spoofed by users
 * 
 * @return string User's IP address (IPv4 or IPv6)
 */
function getUserIP() {
    // REMOTE_ADDR is set by the web server and cannot be spoofed
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    // Validate IP format (both IPv4 and IPv6)
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        error_log('Invalid IP detected: ' . $ip);
        return '0.0.0.0'; // Fallback to default
    }
    
    return $ip;
}

/**
 * Check if IP has valid unlock (within 24 hours)
 * 
 * @param string $ip User's IP address
 * @return bool TRUE if unlocked, FALSE otherwise
 */
function isUnlocked($ip) {
    try {
        $pdo = getDBConnection();
        
        // Calculate cutoff time (exactly 24 hours ago, not 29 hours)
        // Use INTERVAL for precise calculation
        $stmt = $pdo->prepare('
            SELECT COUNT(*) as count 
            FROM ad_unlocks 
            WHERE ip_address = :ip 
            AND unlocked_at > DATE_SUB(NOW(), INTERVAL :hours HOUR)
            LIMIT 1
        ');
        
        $stmt->execute([
            ':ip' => $ip,
            ':hours' => UNLOCK_DURATION_HOURS
        ]);
        
        $result = $stmt->fetch();
        
        // Return true if count > 0
        return $result && $result['count'] > 0;
        
    } catch (PDOException $e) {
        error_log('Database error in isUnlocked(): ' . $e->getMessage());
        
        // Fail-safe: if database error, deny access
        return false;
    }
}

/**
 * Record unlock for IP address
 * 
 * @param string $ip User's IP address
 * @return bool TRUE on success, FALSE on failure
 */
function recordUnlock($ip) {
    try {
        $pdo = getDBConnection();
        
        // Start transaction for data integrity
        $pdo->beginTransaction();
        
        // First, delete any old unlock records for this IP
        // This prevents duplicate entries
        $deleteStmt = $pdo->prepare('
            DELETE FROM ad_unlocks 
            WHERE ip_address = :ip
        ');
        $deleteStmt->execute([':ip' => $ip]);
        
        // Insert new unlock record
        $insertStmt = $pdo->prepare('
            INSERT INTO ad_unlocks (ip_address, unlocked_at) 
            VALUES (:ip, NOW())
        ');
        
        $success = $insertStmt->execute([':ip' => $ip]);
        
        if ($success) {
            // Commit transaction
            $pdo->commit();
            error_log('Unlock recorded for IP: ' . $ip);
            return true;
        } else {
            // Rollback on failure
            $pdo->rollBack();
            return false;
        }
        
    } catch (PDOException $e) {
        // Rollback on exception
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log('Database error in recordUnlock(): ' . $e->getMessage());
        return false;
    }
}

/**
 * Create the ad_unlocks table if it doesn't exist
 * This function can be called during setup or migration
 * 
 * @return bool TRUE on success, FALSE on failure
 */
function createUnlockTable() {
    try {
        $pdo = getDBConnection();
        
        $sql = '
            CREATE TABLE IF NOT EXISTS ad_unlocks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_address (ip_address),
                INDEX idx_unlocked_at (unlocked_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ';
        
        $pdo->exec($sql);
        return true;
        
    } catch (PDOException $e) {
        error_log('Error creating ad_unlocks table: ' . $e->getMessage());
        return false;
    }
}