<?php
/**
 * WikiPlant Database Connection
 *
 * Establishes the MySQL database connection using mysqli
 * and handles database connection failures.
 */

require_once __DIR__ . '/status_page.inc';
// XAMPP MySQL Configuration
require __DIR__ . '/db_config.inc';

// Establish and initialise the database connection.
try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass);

    if (!$conn) {
        throw new mysqli_sql_exception(mysqli_connect_error());
    }

    // Create the database if it does not exist.
    $sql_create_db = "CREATE DATABASE IF NOT EXISTS `$db_name`
                      DEFAULT CHARACTER SET utf8mb4
                      COLLATE utf8mb4_unicode_ci";

    if (!mysqli_query($conn, $sql_create_db) ||
        !mysqli_select_db($conn, $db_name) ||
        !mysqli_set_charset($conn, "utf8mb4")) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Database initialisation failed: ' . $exception->getMessage());

    renderSiteStatusPage(
        500,
        'Database temporarily unavailable',
        'Please try again later.',
        'index.php',
        'Back to Home'
    );
}

if (!function_exists('db_add_missing_columns')) {
    /** Adds any missing columns from a column-name => SQL-definition map. */
    function db_add_missing_columns(mysqli $conn, string $table, array $columns): void
    {
        foreach ($columns as $columnName => $columnDefinition) {
            $columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$columnName}'");
            if ($columnCheck) {
                $columnMissing = mysqli_num_rows($columnCheck) === 0;
                mysqli_free_result($columnCheck);
                if (
                    $columnMissing &&
                    !mysqli_query($conn, "ALTER TABLE `{$table}` ADD COLUMN `{$columnName}` {$columnDefinition}")
                ) {
                    error_log("Failed to add {$table}.{$columnName}: " . mysqli_error($conn));
                }
            }
        }
    }
}

// Auto-create tables

// Table: admin
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `admin` (
    `admin_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;");

// The default administrator is initialized once from wikiplant_db.sql.
// Authentication reads credentials from the database.

// Table: user
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `user` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(25) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(15) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `profile_picture` VARCHAR(255) DEFAULT 'images/default-avatar.svg',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;");

// Migration: replace the retired JPEG default avatar in existing databases.
$profilePictureColumn = mysqli_query($conn, "SHOW COLUMNS FROM `user` LIKE 'profile_picture'");
if ($profilePictureColumn && ($profilePictureColumnDetails = mysqli_fetch_assoc($profilePictureColumn))) {
    if (($profilePictureColumnDetails['Default'] ?? null) === 'images/default-avatar.jpg') {
        mysqli_query(
            $conn,
            "ALTER TABLE `user` MODIFY `profile_picture` VARCHAR(255) DEFAULT 'images/default-avatar.svg'"
        );
    }
}

// Table: register
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `register` (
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
) ENGINE=InnoDB;");

// Migration: retain profile picture information for registrations in existing databases.
$registerProfileColumn = mysqli_query($conn, "SHOW COLUMNS FROM `register` LIKE 'profile_picture'");
if ($registerProfileColumn && mysqli_num_rows($registerProfileColumn) === 0) {
    mysqli_query(
        $conn,
        "ALTER TABLE `register` ADD `profile_picture` VARCHAR(255) DEFAULT 'images/default-avatar.svg' AFTER `postcode`"
    );
}

// Table: contribute
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `contribute` (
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
) ENGINE=InnoDB;");

// Migration: Add missing columns to existing contribute table
$check = mysqli_query($conn, "SHOW COLUMNS FROM `contribute` LIKE 'other_category'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE `contribute` ADD `other_category` VARCHAR(25) DEFAULT NULL");
}

$check = mysqli_query($conn, "SHOW COLUMNS FROM `contribute` LIKE 'accuracy'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE `contribute` ADD `accuracy` VARCHAR(20) DEFAULT NULL");
}

$check = mysqli_query($conn, "SHOW COLUMNS FROM `contribute` LIKE 'user_id'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE `contribute` ADD `user_id` INT DEFAULT NULL AFTER `contribute_id`");
}

db_add_missing_columns($conn, 'contribute', [
    'scientific_name' => 'VARCHAR(100) DEFAULT NULL AFTER `other_category`',
    'family' => 'VARCHAR(50) DEFAULT NULL AFTER `scientific_name`',
    'genus' => 'VARCHAR(50) DEFAULT NULL AFTER `family`',
    'observation_location' => 'VARCHAR(150) DEFAULT NULL AFTER `genus`',
]);

// A removed contribution remains available to administrators as an audit record,
// but it is no longer shown on the public Contributor page.
$contributeStatusColumn = mysqli_query($conn, "SHOW COLUMNS FROM `contribute` LIKE 'status'");
if ($contributeStatusColumn) {
    $contributeStatusDefinition = mysqli_fetch_assoc($contributeStatusColumn);
    if (
        $contributeStatusDefinition &&
        strpos(strtolower((string) $contributeStatusDefinition['Type']), "'removed'") === false
    ) {
        mysqli_query(
            $conn,
            "ALTER TABLE `contribute`
             MODIFY `status` ENUM('pending', 'approved', 'rejected', 'removed') DEFAULT 'pending'"
        );
    }
    mysqli_free_result($contributeStatusColumn);
}

// Migration: Standardise contribute columns only when definitions differ
$check = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS mismatch_count
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'contribute'
       AND (
           (`COLUMN_NAME` = 'plant_category' AND (`DATA_TYPE` <> 'varchar' OR `CHARACTER_MAXIMUM_LENGTH` <> 20 OR `IS_NULLABLE` <> 'NO'))
        OR (`COLUMN_NAME` = 'photo_path' AND (`DATA_TYPE` <> 'varchar' OR `CHARACTER_MAXIMUM_LENGTH` <> 255 OR `IS_NULLABLE` <> 'NO'))
        OR (`COLUMN_NAME` = 'comments' AND (`DATA_TYPE` <> 'varchar' OR `CHARACTER_MAXIMUM_LENGTH` <> 500 OR `IS_NULLABLE` <> 'NO'))
        OR (`COLUMN_NAME` = 'accuracy' AND (`DATA_TYPE` <> 'varchar' OR `CHARACTER_MAXIMUM_LENGTH` <> 20 OR `IS_NULLABLE` <> 'NO'))
       )"
);

if ($check) {
    $row = mysqli_fetch_assoc($check);

    if ((int)$row['mismatch_count'] > 0) {
        $dataCheck = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS invalid_rows
             FROM `contribute`
             WHERE `plant_category` IS NULL
                OR CHAR_LENGTH(`plant_category`) > 20
                OR `photo_path` IS NULL
                OR `comments` IS NULL
                OR CHAR_LENGTH(`comments`) > 500
                OR `accuracy` IS NULL
                OR CHAR_LENGTH(`accuracy`) > 20"
        );

        if ($dataCheck) {
            $dataRow = mysqli_fetch_assoc($dataCheck);

            if ((int)$dataRow['invalid_rows'] === 0) {
                mysqli_query($conn, "ALTER TABLE `contribute`
                    MODIFY `plant_category` VARCHAR(20) NOT NULL,
                    MODIFY `photo_path` VARCHAR(255) NOT NULL,
                    MODIFY `comments` VARCHAR(500) NOT NULL,
                    MODIFY `accuracy` VARCHAR(20) NOT NULL");
            }
        }
    }
}

// Migration: Add user foreign key only when it is missing and all references are valid
$check = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS fk_count
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'contribute'
       AND COLUMN_NAME = 'user_id'
       AND REFERENCED_TABLE_NAME = 'user'
       AND REFERENCED_COLUMN_NAME = 'user_id'"
);

if ($check) {
    $row = mysqli_fetch_assoc($check);

    if ((int)$row['fk_count'] === 0) {
        $orphanCheck = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS orphan_count
             FROM `contribute` c
             LEFT JOIN `user` u ON c.user_id = u.user_id
             WHERE c.user_id IS NOT NULL
               AND u.user_id IS NULL"
        );

        if ($orphanCheck) {
            $orphanRow = mysqli_fetch_assoc($orphanCheck);

            if ((int)$orphanRow['orphan_count'] === 0) {
                mysqli_query($conn, "ALTER TABLE `contribute`
                    ADD CONSTRAINT `fk_contribute_user`
                    FOREIGN KEY (`user_id`)
                    REFERENCES `user` (`user_id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE");
            }
        }
    }
}

// Table: enquiry
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `enquiry` (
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
) ENGINE=InnoDB;");

// Logged-in enquiries are linked to their owner; older visitor enquiries remain anonymous.
$check = mysqli_query($conn, "SHOW COLUMNS FROM `enquiry` LIKE 'user_id'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE `enquiry` ADD `user_id` INT DEFAULT NULL AFTER `enquiry_id`");
}

$check = mysqli_query($conn, "SELECT COUNT(*) AS fk_count FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enquiry' AND COLUMN_NAME = 'user_id'
      AND REFERENCED_TABLE_NAME = 'user' AND REFERENCED_COLUMN_NAME = 'user_id'");
if ($check && (int) (mysqli_fetch_assoc($check)['fk_count'] ?? 0) === 0) {
    mysqli_query($conn, "ALTER TABLE `enquiry` ADD CONSTRAINT `fk_enquiry_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE");
}

// Table: comment (community comments on featured observations)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `comment` (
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
) ENGINE=InnoDB;");

// Community comments may be anonymous, but logged-in submissions are private to the owner in My Messages.
$check = mysqli_query($conn, "SHOW COLUMNS FROM `comment` LIKE 'user_id'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE `comment` ADD `user_id` INT DEFAULT NULL AFTER `contribute_id`");
}

$check = mysqli_query($conn, "SELECT COUNT(*) AS fk_count FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comment' AND COLUMN_NAME = 'user_id'
      AND REFERENCED_TABLE_NAME = 'user' AND REFERENCED_COLUMN_NAME = 'user_id'");
if ($check && (int) (mysqli_fetch_assoc($check)['fk_count'] ?? 0) === 0) {
    mysqli_query($conn, "ALTER TABLE `comment` ADD CONSTRAINT `fk_comment_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE");
}

// Reply history is admin-authored only; original anonymous submissions stay unchanged.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `enquiry_reply` (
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
) ENGINE=InnoDB;");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `comment_reply` (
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
) ENGINE=InnoDB;");

// Table: plant
// Table: enquiry_rate_limit
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `enquiry_rate_limit` (
    `rate_limit_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_hash` CHAR(64) NOT NULL UNIQUE,
    `window_started_at` DATETIME NOT NULL,
    `attempt_count` INT NOT NULL DEFAULT 0,
    `blocked_until` DATETIME DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `plant` (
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
) ENGINE=InnoDB;");


// Migration: Add missing columns to existing plant table.
db_add_missing_columns($conn, 'plant', [
    'plant_name' => 'VARCHAR(100) DEFAULT NULL AFTER `description`',
    'plant_category' => 'VARCHAR(30) DEFAULT NULL AFTER `plant_name`',
    'other_category' => 'VARCHAR(25) DEFAULT NULL AFTER `plant_category`',
    'comments' => 'TEXT DEFAULT NULL AFTER `other_category`',
    'observation_location' => 'VARCHAR(150) DEFAULT NULL AFTER `comments`',
    'native_range' => 'VARCHAR(150) DEFAULT NULL AFTER `observation_location`',
    'source_contribute_id' => 'INT DEFAULT NULL AFTER `photo_path`',
]);

// Link plants created by contribution approval to their exact source record.
// Existing records intentionally remain NULL: guessing matches from names/photos
// could connect unrelated records.
$sourceIndexCheck = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS index_count
     FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'plant'
       AND INDEX_NAME = 'uq_plant_source_contribute'"
);
if ($sourceIndexCheck && (int) (mysqli_fetch_assoc($sourceIndexCheck)['index_count'] ?? 0) === 0) {
    mysqli_query($conn, 'ALTER TABLE `plant` ADD UNIQUE KEY `uq_plant_source_contribute` (`source_contribute_id`)');
}

$sourceFkCheck = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS fk_count
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'plant'
       AND COLUMN_NAME = 'source_contribute_id'
       AND REFERENCED_TABLE_NAME = 'contribute'
       AND REFERENCED_COLUMN_NAME = 'contribute_id'"
);
if ($sourceFkCheck && (int) (mysqli_fetch_assoc($sourceFkCheck)['fk_count'] ?? 0) === 0) {
    mysqli_query(
        $conn,
        "ALTER TABLE `plant`
         ADD CONSTRAINT `fk_plant_source_contribute`
         FOREIGN KEY (`source_contribute_id`)
         REFERENCES `contribute` (`contribute_id`)
         ON DELETE SET NULL
         ON UPDATE CASCADE"
    );
}

// Migration: Ensure plant_name supports 100 characters.
$plantNameColumnResult = mysqli_query(
    $conn,
    "SHOW COLUMNS FROM `plant` LIKE 'plant_name'"
);

if ($plantNameColumnResult) {

    $plantNameColumn = mysqli_fetch_assoc($plantNameColumnResult);

    if ($plantNameColumn) {

        $columnType = strtolower($plantNameColumn['Type']);

        if (
            preg_match('/^varchar\((\d+)\)$/', $columnType, $matches) &&
            (int)$matches[1] < 100
        ) {
            if (!mysqli_query(
                $conn,
                "ALTER TABLE `plant`
                 MODIFY `plant_name` VARCHAR(100) DEFAULT NULL"
            )) {
                error_log(
                    'Failed to migrate plant.plant_name: ' .
                    mysqli_error($conn)
                );
            }
        }
    }

    mysqli_free_result($plantNameColumnResult);
}

// Run the catalog migration once per database.
if (!function_exists('db_seed_website_plants')) {
    function db_seed_website_plants(mysqli $conn): void
    {
        if (!mysqli_query($conn, "CREATE TABLE IF NOT EXISTS wikiplant_seed_history (
            seed_key VARCHAR(64) PRIMARY KEY,
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB")) {
            throw new RuntimeException('Cannot initialize seed history.');
        }

        if (!mysqli_begin_transaction($conn)) {
            throw new RuntimeException('Cannot start catalog migration.');
        }

        try {
            if (!mysqli_query($conn, "INSERT IGNORE INTO wikiplant_seed_history
                (seed_key) VALUES ('website_catalog_v1')")) {
                throw new RuntimeException('Cannot register catalog migration.');
            }

            if (mysqli_affected_rows($conn) === 1) {

        $catalogPlants = [
            ['Monstera deliciosa', 'Swiss Cheese Plant', 'Araceae', 'Monstera', 'Wide, glossy leaves that develop fenestrations as the plant matures and climbs by aerial roots in its native range.', 'images/monstera-deliciosa-flickr.jpg'],
            ['Monstera acuminata', 'Shingle Plant', 'Araceae', 'Monstera', 'A tropical climbing vine native to Central America and Mexico, recognised for its shingle growth habit and perforated leaves.', 'images/monstera-acuminata.jpg'],
            ['Spathiphyllum wallisii', 'Peace Lily', 'Araceae', 'Spathiphyllum', 'Dark lance-shaped leaves and a white spathe curling around a pale spadix, well suited to low-light indoor spaces.', 'images/spathiphyllum-wallisii.jpg'],
            ['Spathiphyllum cannifolium', 'Canna-leaf Peace Lily', 'Araceae', 'Spathiphyllum', 'A tropical evergreen perennial with broad, upright leaves and fragrant white spathes.', 'images/spathiphyllum-cannifolium.jpg'],
            ['Rosa canina', 'Dog Rose', 'Rosaceae', 'Rosa', 'A hardy scrambling wild rose with pale pink flowers, hooked thorns and red hips found along hedgerows and woodland edges.', 'images/rosa-canina.jpg'],
            ['Rosa banksiae', "Lady Banks' Rose", 'Rosaceae', 'Rosa', 'A fast-growing, nearly thornless climbing shrub bearing dense clusters of small yellow flowers.', 'images/rosa-banksiae.jpg'],
            ['Fragaria vesca', 'Wild Strawberry', 'Rosaceae', 'Fragaria', 'A low-growing wild strawberry with trifoliate leaves, small white flowers and sweet aromatic berries.', 'images/fragaria-vesca.jpg'],
            ['Fragaria moschata', 'Musk Strawberry', 'Rosaceae', 'Fragaria', 'A European wild strawberry species prized for its intensely aromatic, uniquely flavoured fruit.', 'images/fragaria-moschata.jpg'],
            ['Lathyrus oleraceus', 'Garden Pea', 'Fabaceae', 'Lathyrus', 'A cool-season annual legume traditionally known as Pisum sativum, grown for its edible seeds and pods.', 'images/pisum-sativum.jpg'],
            ['Lathyrus fulvus', 'Tawny Pea', 'Fabaceae', 'Lathyrus', 'A slender wild pea native to the eastern Mediterranean, traditionally known as Pisum fulvum.', 'images/pisum-fulvum.jpg'],
            ['Trifolium pratense', 'Red Clover', 'Fabaceae', 'Trifolium', 'A forage legume with three-part leaves, rounded pink-red flower heads and nitrogen-fixing roots.', 'images/trifolium-pratense.jpg'],
            ['Trifolium repens', 'White Clover', 'Fabaceae', 'Trifolium', 'A low-growing perennial clover with creeping stems, three leaflets and rounded white flower heads.', 'images/trifolium-repens.jpg'],
            ['Dracaena trifasciata', 'Snake Plant', 'Asparagaceae', 'Dracaena', 'An evergreen houseplant with upright, sword-shaped leaves banded in mottled green.', 'images/dracaena-trifasciata.jpg'],
            ['Dracaena cinnabari', 'Dragon Blood Tree', 'Asparagaceae', 'Dracaena', 'An iconic evergreen tree from the Socotra Archipelago with an umbrella-shaped canopy and crimson resin.', 'images/dracaena-cinnabari.jpg'],
            ['Chlorophytum comosum', 'Spider Plant', 'Asparagaceae', 'Chlorophytum', 'Arching grass-like leaves that send out long runners tipped with small plantlets.', 'images/chlorophytum-comosum.jpg'],
            ['Chlorophytum tuberosum', 'Musli', 'Asparagaceae', 'Chlorophytum', 'A small tuberous perennial herb in the asparagus family adapted to seasonal drought.', 'images/chlorophytum-tuberosum.jpg'],
        ];

                $stmt = mysqli_prepare($conn, "INSERT INTO plant
                    (scientific_name, common_name, family, genus,
                     description, plant_name, plant_category, photo_path)
                    SELECT ?, ?, ?, ?, ?, ?, ?, ?
                    WHERE NOT EXISTS (
                        SELECT 1 FROM plant WHERE scientific_name = ?
                    )");

                if (!$stmt) {
                    throw new RuntimeException('Cannot prepare catalog seed.');
                }

                $category = 'Species';

                foreach ($catalogPlants as [$scientific, $common, $family, $genus, $description, $photo]) {
                    if (!mysqli_stmt_bind_param(
                        $stmt, 'sssssssss',
                        $scientific, $common, $family, $genus,
                        $description, $common, $category,
                        $photo, $scientific
                    ) || !mysqli_stmt_execute($stmt)) {
                        throw new RuntimeException('Catalog seed failed.');
                    }
                }

                mysqli_stmt_close($stmt);
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Catalog commit failed.');
            }
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        }
    }
}

db_seed_website_plants($conn);

// Initialize the default administrator once.
if (!function_exists('db_seed_default_admin')) {
    function db_seed_default_admin(mysqli $conn): void
    {
        if (!mysqli_begin_transaction($conn)) {
            throw new RuntimeException('Cannot start admin initialization.');
        }

        try {
            if (!mysqli_query($conn, "INSERT IGNORE INTO wikiplant_seed_history
                (seed_key) VALUES ('default_admin_v1')")) {
                throw new RuntimeException('Cannot register admin initialization.');
            }

            if (mysqli_affected_rows($conn) === 1) {

                $result = mysqli_query($conn, 'SELECT 1 FROM `admin` LIMIT 1');

                if (!$result) {
                    throw new RuntimeException('Cannot check administrators.');
                }

                $hasAdmin = mysqli_num_rows($result) > 0;
                mysqli_free_result($result);

                if (!$hasAdmin) {

                    $setup = file_get_contents(__DIR__ . '/../wikiplant_db.sql');

                    $pattern = <<<'REGEX'
~INSERT\s+INTO\s+`admin`\s*\(\s*`username`\s*,\s*`password`\s*\)\s*VALUES\s*\(\s*'([A-Za-z0-9_]{1,50})'\s*,\s*'(\$2[aby]\$\d{2}\$[./A-Za-z0-9]{53})'\s*\)~i
REGEX;

                    if ($setup === false || preg_match_all($pattern, $setup, $account, PREG_SET_ORDER) !== 1) {
                        throw new RuntimeException('Invalid administrator seed.');
                    }

                    $username = $account[0][1];
                    $passwordHash = $account[0][2];

                    $stmt = mysqli_prepare($conn, 'INSERT INTO `admin` (`username`, `password`)
                        SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM `admin`)
                        ON DUPLICATE KEY UPDATE `username` = `username`');

                    if (!$stmt) {
                        throw new RuntimeException('Cannot prepare admin initialization.');
                    }

                    try {
                        if (!mysqli_stmt_bind_param($stmt, 'ss', $username, $passwordHash) ||
                            !mysqli_stmt_execute($stmt)) {
                            throw new RuntimeException('Cannot initialize administrator.');
                        }
                    } finally {
                        mysqli_stmt_close($stmt);
                    }
                }
            }

            if (!mysqli_commit($conn)) {
                throw new RuntimeException('Cannot commit admin initialization.');
            }

        } catch (Throwable $exception) {
            mysqli_rollback($conn);
            throw $exception;
        }
    }
}

db_seed_default_admin($conn);

// Table: plant_management_log
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `plant_management_log` (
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
) ENGINE=InnoDB;");
// Table: admin_activity_log
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `admin_activity_log` (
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
) ENGINE=InnoDB;");
?>
