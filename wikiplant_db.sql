-- Create the database first 
CREATE DATABASE IF NOT EXISTS `wikiplant_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; 
USE `wikiplant_db`; 

-- Admin table 
CREATE TABLE IF NOT EXISTS `admin` ( 
    `admin_id` INT AUTO_INCREMENT PRIMARY KEY, 
    `username` VARCHAR(50) NOT NULL UNIQUE, 
    `password` VARCHAR(255) NOT NULL, 
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
) ENGINE=InnoDB; 

-- Assignment-required default administrator. Import this setup file before
-- running the website; login.php reads this row from the database.
INSERT INTO `admin` (`username`, `password`) 
VALUES ('Admin', '$2y$10$EcelRsvVdi1uRmmyRrJnSOB31e2bFB0Wg50WhQZmqMrGfgPCk3nJe')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`);

-- User table 
CREATE TABLE IF NOT EXISTS `user` ( 
    `user_id` INT AUTO_INCREMENT PRIMARY KEY, 
    `username` VARCHAR(25) NOT NULL UNIQUE, 
    `password` VARCHAR(255) NOT NULL, 
    `email` VARCHAR(100) NOT NULL UNIQUE, 
    `phone` VARCHAR(15) DEFAULT NULL, 
    `address` TEXT DEFAULT NULL, 
    `profile_picture` VARCHAR(255) DEFAULT 'images/default-avatar.svg',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
) ENGINE=InnoDB; 

-- Register form table 
CREATE TABLE IF NOT EXISTS `register` ( 
    `register_id` INT AUTO_INCREMENT PRIMARY KEY, 
    `first_name` VARCHAR(25) NOT NULL, 
    `last_name` VARCHAR(25) NOT NULL, 
    `username` VARCHAR(25) NOT NULL, 
    `email` VARCHAR(100) NOT NULL, 
    `phone_number` VARCHAR(15) NOT NULL, 
    `street_address` VARCHAR(40) NOT NULL, 
    `city_town` VARCHAR(20) NOT NULL, 
    `state` VARCHAR(30) NOT NULL, 
    `postcode` VARCHAR(5) NOT NULL, 
    `profile_picture` VARCHAR(255) DEFAULT 'images/default-avatar.svg',
    `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
) ENGINE=InnoDB; 

-- Contribution form table 
CREATE TABLE IF NOT EXISTS `contribute` (
    `contribute_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `contributor_name` VARCHAR(50) NOT NULL,
    `plant_name` VARCHAR(50) NOT NULL,
    `plant_category` VARCHAR(20) NOT NULL,
    `other_category` VARCHAR(25) DEFAULT NULL,
    `scientific_name` VARCHAR(100) DEFAULT NULL,
    `family` VARCHAR(50) DEFAULT NULL,
    `genus` VARCHAR(50) DEFAULT NULL,
    `photo_path` VARCHAR(255) NOT NULL,
    `comments` VARCHAR(500) NOT NULL,
    `accuracy` VARCHAR(20) NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_contribute_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `user` (`user_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB; 

-- Enquiry Form table 
CREATE TABLE IF NOT EXISTS `enquiry` ( 
    `enquiry_id` INT AUTO_INCREMENT PRIMARY KEY, 
    `first_name` VARCHAR(25) NOT NULL, 
    `last_name` VARCHAR(25) NOT NULL, 
    `email` VARCHAR(100) NOT NULL, 
    `phone_number` VARCHAR(15) NOT NULL, 
    `category` VARCHAR(50) NOT NULL, 
    `comments` TEXT NOT NULL, 
    `status` ENUM('pending', 'responded', 'closed') DEFAULT 'pending', 
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
) ENGINE=InnoDB; 

-- Community comment records
CREATE TABLE IF NOT EXISTS `comment` (
    `comment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `contribute_id` INT DEFAULT NULL,
    `observation_name` VARCHAR(120) NOT NULL,
    `commenter_name` VARCHAR(80) NOT NULL,
    `comment_text` VARCHAR(500) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_comment_contribute` (`contribute_id`),
    CONSTRAINT `fk_comment_contribute`
        FOREIGN KEY (`contribute_id`)
        REFERENCES `contribute` (`contribute_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Plants table
CREATE TABLE IF NOT EXISTS `plant` (
    `plant_id` INT AUTO_INCREMENT PRIMARY KEY,
    `scientific_name` VARCHAR(100) DEFAULT NULL,
    `common_name` VARCHAR(100) NOT NULL,
    `family` VARCHAR(50) DEFAULT NULL,
    `genus` VARCHAR(50) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `plant_name` VARCHAR(100) DEFAULT NULL,
    `plant_category` VARCHAR(30) DEFAULT NULL,
    `other_category` VARCHAR(25) DEFAULT NULL,
    `comments` TEXT DEFAULT NULL,
    `photo_path` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- Seed records make the database-driven Explorer and Identify search usable
-- immediately after a fresh import. The NOT EXISTS guards keep re-imports safe.
INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Dracaena trifasciata', 'Snake Plant', 'Asparagaceae', 'Dracaena',
    'An evergreen houseplant with upright, sword-shaped leaves and distinctive green striping.',
    'Snake Plant', 'Species', 'images/dracaena-trifasciata.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `plant` WHERE `common_name` = 'Snake Plant');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Monstera deliciosa', 'Swiss Cheese Plant', 'Araceae', 'Monstera',
    'A tropical climbing plant recognised by its large glossy leaves with natural splits and holes.',
    'Swiss Cheese Plant', 'Species', 'images/Monstera_deliciosa.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `plant` WHERE `common_name` = 'Swiss Cheese Plant');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Rosa canina', 'Dog Rose', 'Rosaceae', 'Rosa',
    'A hardy wild rose with pale pink flowers and red hips, commonly found in hedgerows and woodland edges.',
    'Dog Rose', 'Species', 'images/rosa-canina.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `plant` WHERE `common_name` = 'Dog Rose');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Trifolium repens', 'White Clover', 'Fabaceae', 'Trifolium',
    'A low-growing perennial legume with three leaflets and rounded white flower heads.',
    'White Clover', 'Species', 'images/trifolium-repens.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `plant` WHERE `common_name` = 'White Clover');
-- Enquiry Anti-Spam Rate Limit Table
CREATE TABLE IF NOT EXISTS `enquiry_rate_limit` (
    `rate_limit_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_hash` CHAR(64) NOT NULL UNIQUE,
    `window_started_at` DATETIME NOT NULL,
    `attempt_count` INT NOT NULL DEFAULT 0,
    `blocked_until` DATETIME DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Plant Management Activity Log
CREATE TABLE IF NOT EXISTS `plant_management_log` (
    `log_id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT NOT NULL,
    `plant_id` INT DEFAULT NULL,
    `action` ENUM('CREATE', 'UPDATE', 'DELETE') NOT NULL,
    `plant_name` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_plant_management_log_admin`
        FOREIGN KEY (`admin_id`)
        REFERENCES `admin` (`admin_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Admin Activity Log
CREATE TABLE IF NOT EXISTS `admin_activity_log` (
    `log_id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT DEFAULT NULL,
    `admin_username` VARCHAR(50) NOT NULL,
    `module` VARCHAR(40) NOT NULL,
    `action` VARCHAR(40) NOT NULL,
    `target_type` VARCHAR(40) DEFAULT NULL,
    `target_id` INT DEFAULT NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_activity_admin` (`admin_id`),
    KEY `idx_activity_module` (`module`),
    KEY `idx_activity_action` (`action`),
    KEY `idx_activity_created` (`created_at`),
    CONSTRAINT `fk_admin_activity_log_admin`
        FOREIGN KEY (`admin_id`)
        REFERENCES `admin` (`admin_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;
