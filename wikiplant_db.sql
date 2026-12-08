-- Create the database first 
CREATE DATABASE IF NOT EXISTS `wikiplant_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; 
USE `wikiplant_db`; 


-- Shared initialization history
CREATE TABLE IF NOT EXISTS `wikiplant_seed_history` (
    `seed_key` VARCHAR(64) PRIMARY KEY,
    `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Admin table 
CREATE TABLE IF NOT EXISTS `admin` ( 
    `admin_id` INT AUTO_INCREMENT PRIMARY KEY, 
    `username` VARCHAR(50) NOT NULL UNIQUE, 
    `password` VARCHAR(255) NOT NULL, 
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
) ENGINE=InnoDB; 

-- Default administrator. Existing passwords are preserved.
-- First-run PHP initialization reads this seed when needed.
INSERT INTO `admin` (`username`, `password`) 
VALUES ('Admin', '$2y$10$EcelRsvVdi1uRmmyRrJnSOB31e2bFB0Wg50WhQZmqMrGfgPCk3nJe')
ON DUPLICATE KEY UPDATE `username` = `username`;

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
    `observation_location` VARCHAR(150) DEFAULT NULL,
    `photo_path` VARCHAR(255) NOT NULL,
    `comments` VARCHAR(500) NOT NULL,
    `accuracy` VARCHAR(20) NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'removed') DEFAULT 'pending',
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
    `user_id` INT DEFAULT NULL,
    `first_name` VARCHAR(25) NOT NULL, 
    `last_name` VARCHAR(25) NOT NULL, 
    `email` VARCHAR(100) NOT NULL, 
    `phone_number` VARCHAR(15) NOT NULL, 
    `category` VARCHAR(50) NOT NULL, 
    `comments` TEXT NOT NULL, 
    `status` ENUM('pending', 'responded', 'closed') DEFAULT 'pending', 
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_enquiry_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB; 

-- Community comment records
CREATE TABLE IF NOT EXISTS `comment` (
    `comment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `contribute_id` INT DEFAULT NULL,
    `user_id` INT DEFAULT NULL,
    `observation_name` VARCHAR(120) NOT NULL,
    `commenter_name` VARCHAR(80) NOT NULL,
    `comment_text` VARCHAR(500) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `moderation_status` ENUM('private','pending','approved','rejected','removed') NOT NULL DEFAULT 'private',
    KEY `idx_comment_contribute` (`contribute_id`),
    CONSTRAINT `fk_comment_contribute`
        FOREIGN KEY (`contribute_id`)
        REFERENCES `contribute` (`contribute_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Administrator replies are intentionally separate from the original visitor records.
CREATE TABLE IF NOT EXISTS `enquiry_reply` (
    `enquiry_reply_id` INT AUTO_INCREMENT PRIMARY KEY,
    `enquiry_id` INT NOT NULL,
    `admin_id` INT NOT NULL,
    `reply_text` VARCHAR(1000) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_enquiry_reply_enquiry` (`enquiry_id`),
    CONSTRAINT `fk_enquiry_reply_enquiry`
        FOREIGN KEY (`enquiry_id`) REFERENCES `enquiry` (`enquiry_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_enquiry_reply_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `comment_reply` (
    `comment_reply_id` INT AUTO_INCREMENT PRIMARY KEY,
    `comment_id` INT NOT NULL,
    `admin_id` INT NOT NULL,
    `reply_text` VARCHAR(1000) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    KEY `idx_comment_reply_comment` (`comment_id`),
    CONSTRAINT `fk_comment_reply_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `comment` (`comment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_reply_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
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
    `observation_location` VARCHAR(150) DEFAULT NULL,
    `native_range` VARCHAR(150) DEFAULT NULL,
    `photo_path` VARCHAR(255) DEFAULT NULL,
    `source_contribute_id` INT DEFAULT NULL,
    UNIQUE KEY `uq_plant_source_contribute` (`source_contribute_id`),
    CONSTRAINT `fk_plant_source_contribute`
        FOREIGN KEY (`source_contribute_id`)
        REFERENCES `contribute` (`contribute_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Initialize the 16 built-in website species once for the Explorer pages and Plants Management
-- Shared seed history prevents deleted plants from returning on re-import.
START TRANSACTION;

INSERT IGNORE INTO `wikiplant_seed_history` (`seed_key`)
VALUES ('website_catalog_v1');

SET @wikiplant_catalog_seed = ROW_COUNT();

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Monstera deliciosa', 'Swiss Cheese Plant', 'Araceae', 'Monstera',
    'Wide, glossy leaves that develop fenestrations as the plant matures and climbs by aerial roots in its native range.',
    'Swiss Cheese Plant', 'Species', 'images/monstera-deliciosa-flickr.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Monstera deliciosa');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Monstera acuminata', 'Shingle Plant', 'Araceae', 'Monstera',
    'A tropical climbing vine native to Central America and Mexico, recognised for its shingle growth habit and perforated leaves.',
    'Shingle Plant', 'Species', 'images/monstera-acuminata.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Monstera acuminata');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Spathiphyllum wallisii', 'Peace Lily', 'Araceae', 'Spathiphyllum',
    'Dark lance-shaped leaves and a white spathe curling around a pale spadix, well suited to low-light indoor spaces.',
    'Peace Lily', 'Species', 'images/spathiphyllum-wallisii.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Spathiphyllum wallisii');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Spathiphyllum cannifolium', 'Canna-leaf Peace Lily', 'Araceae', 'Spathiphyllum',
    'A tropical evergreen perennial with broad, upright leaves and fragrant white spathes.',
    'Canna-leaf Peace Lily', 'Species', 'images/spathiphyllum-cannifolium.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Spathiphyllum cannifolium');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Rosa canina', 'Dog Rose', 'Rosaceae', 'Rosa',
    'A hardy scrambling wild rose with pale pink flowers, hooked thorns and red hips found along hedgerows and woodland edges.',
    'Dog Rose', 'Species', 'images/rosa-canina.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Rosa canina');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Rosa banksiae', 'Lady Banks'' Rose', 'Rosaceae', 'Rosa',
    'A fast-growing, nearly thornless climbing shrub bearing dense clusters of small yellow flowers.',
    'Lady Banks'' Rose', 'Species', 'images/rosa-banksiae.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Rosa banksiae');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Fragaria vesca', 'Wild Strawberry', 'Rosaceae', 'Fragaria',
    'A low-growing wild strawberry with trifoliate leaves, small white flowers and sweet aromatic berries.',
    'Wild Strawberry', 'Species', 'images/fragaria-vesca.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Fragaria vesca');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Fragaria moschata', 'Musk Strawberry', 'Rosaceae', 'Fragaria',
    'A European wild strawberry species prized for its intensely aromatic, uniquely flavoured fruit.',
    'Musk Strawberry', 'Species', 'images/fragaria-moschata.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Fragaria moschata');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Lathyrus oleraceus', 'Garden Pea', 'Fabaceae', 'Lathyrus',
    'A cool-season annual legume traditionally known as Pisum sativum, grown for its edible seeds and pods.',
    'Garden Pea', 'Species', 'images/pisum-sativum.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Lathyrus oleraceus');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Lathyrus fulvus', 'Tawny Pea', 'Fabaceae', 'Lathyrus',
    'A slender wild pea native to the eastern Mediterranean, traditionally known as Pisum fulvum.',
    'Tawny Pea', 'Species', 'images/pisum-fulvum.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Lathyrus fulvus');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Trifolium pratense', 'Red Clover', 'Fabaceae', 'Trifolium',
    'A forage legume with three-part leaves, rounded pink-red flower heads and nitrogen-fixing roots.',
    'Red Clover', 'Species', 'images/trifolium-pratense.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Trifolium pratense');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Trifolium repens', 'White Clover', 'Fabaceae', 'Trifolium',
    'A low-growing perennial clover with creeping stems, three leaflets and rounded white flower heads.',
    'White Clover', 'Species', 'images/trifolium-repens.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Trifolium repens');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Dracaena trifasciata', 'Snake Plant', 'Asparagaceae', 'Dracaena',
    'An evergreen houseplant with upright, sword-shaped leaves banded in mottled green.',
    'Snake Plant', 'Species', 'images/dracaena-trifasciata.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Dracaena trifasciata');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Dracaena cinnabari', 'Dragon Blood Tree', 'Asparagaceae', 'Dracaena',
    'An iconic evergreen tree from the Socotra Archipelago with an umbrella-shaped canopy and crimson resin.',
    'Dragon Blood Tree', 'Species', 'images/dracaena-cinnabari.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Dracaena cinnabari');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Chlorophytum comosum', 'Spider Plant', 'Asparagaceae', 'Chlorophytum',
    'Arching grass-like leaves that send out long runners tipped with small plantlets.',
    'Spider Plant', 'Species', 'images/chlorophytum-comosum.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Chlorophytum comosum');

INSERT INTO `plant`
    (`scientific_name`, `common_name`, `family`, `genus`, `description`,
     `plant_name`, `plant_category`, `photo_path`)
SELECT
    'Chlorophytum tuberosum', 'Musli', 'Asparagaceae', 'Chlorophytum',
    'A small tuberous perennial herb in the asparagus family adapted to seasonal drought.',
    'Musli', 'Species', 'images/chlorophytum-tuberosum.jpg'
WHERE @wikiplant_catalog_seed = 1 AND NOT EXISTS (SELECT 1 FROM `plant` WHERE `scientific_name` = 'Chlorophytum tuberosum');
COMMIT;
SET @wikiplant_catalog_seed = NULL;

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
