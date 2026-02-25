-- ============================================
-- Ad Gate System - Database Schema
-- ============================================
-- This table stores IP addresses and their unlock timestamps
-- Each IP can unlock content for 24 hours after viewing ad

CREATE TABLE IF NOT EXISTS `ad_unlocks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  
  -- Store IP as VARCHAR to support both IPv4 and IPv6
  -- IPv4: xxx.xxx.xxx.xxx (max 15 chars)
  -- IPv6: xxxx:xxxx:xxxx:xxxx:xxxx:xxxx:xxxx:xxxx (max 45 chars)
  `ip_address` VARCHAR(45) NOT NULL,
  
  -- Timestamp when user successfully viewed ad for 10 seconds
  -- Used to calculate 24-hour expiration
  `unlocked_at` DATETIME NOT NULL,
  
  -- Track when record was created (for analytics/debugging)
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  
  -- Index on ip_address for fast lookups
  -- Most queries will be: "SELECT * FROM ad_unlocks WHERE ip_address = ?"
  INDEX `idx_ip_address` (`ip_address`),
  
  -- Index on unlocked_at to efficiently find expired records
  INDEX `idx_unlocked_at` (`unlocked_at`)
  
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Optional: Cleanup old records periodically
-- ============================================
-- Create an event to delete records older than 30 days
-- This prevents table bloat while keeping recent history

-- First, enable event scheduler (run once manually)
-- SET GLOBAL event_scheduler = ON;

DELIMITER $$

CREATE EVENT IF NOT EXISTS `cleanup_old_unlocks`
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
  -- Delete records older than 30 days
  DELETE FROM `ad_unlocks` 
  WHERE `unlocked_at` < DATE_SUB(NOW(), INTERVAL 30 DAY);
END$$

DELIMITER ;