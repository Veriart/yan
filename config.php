<?php
// config.php
// Database configuration and auto-initialization script

// Load optional .env file without overriding existing environment variables
$envFilePath = __DIR__ . '/.env';
if (is_file($envFilePath) && is_readable($envFilePath)) {
    $envLines = file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($envLines !== false) {
        foreach ($envLines as $envLine) {
            $trimmedLine = trim($envLine);
            if ($trimmedLine === '' || $trimmedLine[0] === '#' || strpos($trimmedLine, '=') === false) {
                continue;
            }
            list($envKey, $envVal) = explode('=', $trimmedLine, 2);
            $envKey = trim($envKey);
            $envVal = trim($envVal);
            if (
                strlen($envVal) >= 2 &&
                (($envVal[0] === '"' && $envVal[strlen($envVal) - 1] === '"') ||
                 ($envVal[0] === "'" && $envVal[strlen($envVal) - 1] === "'"))
            ) {
                $envVal = substr($envVal, 1, -1);
            }
            if ($envKey !== '' && getenv($envKey) === false) {
                putenv("$envKey=$envVal");
                $_ENV[$envKey] = $envVal;
            }
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbname = getenv('DB_NAME') ?: 'yuvaabhipraya';

date_default_timezone_set('Asia/Jakarta');

try {
    $pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    try {
        // 1. Connect directly to target database (works for non-root Docker/VPS DB users)
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $pdoOptions);
    } catch (PDOException $e) {
        $mysqlErrNo = $e->errorInfo[1] ?? (int)$e->getCode();
        if ((int)$mysqlErrNo === 1049) {
            // 2. Fallback for local setup: create database if it does not exist yet
            $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, $pdoOptions);
            $safeDbName = str_replace('`', '``', $dbname);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$safeDbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $pdoOptions);
        } else {
            throw $e;
        }
    }

} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Koneksi database bermasalah. Silakan coba beberapa saat lagi.");
}

// 3. Create tables if they do not exist
try {
    // Students table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `students` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `code` VARCHAR(50) NOT NULL UNIQUE,
        `name` VARCHAR(100) NOT NULL,
        `classroom` VARCHAR(50) NOT NULL,
        `whatsapp` VARCHAR(20) DEFAULT NULL,
        `rsvp_status` VARCHAR(20) DEFAULT 'Pending',
        `companion_type` VARCHAR(50) DEFAULT 'none',
        `message` TEXT DEFAULT NULL,
        `checked_in` TINYINT(1) DEFAULT 0,
        `checked_in_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Auto-migrate students table if columns do not exist
    $existingStudentCols = $pdo->query("SHOW COLUMNS FROM `students`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('message', $existingStudentCols)) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `message` TEXT DEFAULT NULL AFTER `companion_type`");
    }
    if (!in_array('message_visible', $existingStudentCols)) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `message_visible` TINYINT(1) DEFAULT 1 AFTER `message`");
    }

    // Users table for Admin and Wali Kelas
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `name` VARCHAR(100) DEFAULT NULL,
        `role` VARCHAR(20) DEFAULT 'admin',
        `classroom` VARCHAR(50) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Auto-migrate users table if columns do not exist
    $existingColumns = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('name', $existingColumns)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `name` VARCHAR(100) DEFAULT NULL AFTER `password`");
    }
    if (!in_array('role', $existingColumns)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `role` VARCHAR(20) DEFAULT 'admin' AFTER `name`");
    }
    if (!in_array('classroom', $existingColumns)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `classroom` VARCHAR(50) DEFAULT NULL AFTER `role`");
    }

    // Settings table for site configuration
    $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
        `key` VARCHAR(100) NOT NULL PRIMARY KEY,
        `value` TEXT DEFAULT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Gallery items table for last year's gallery
    $pdo->exec("CREATE TABLE IF NOT EXISTS `gallery_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(150) NOT NULL,
        `description` VARCHAR(255) DEFAULT NULL,
        `year_label` VARCHAR(50) DEFAULT NULL,
        `image_path` VARCHAR(255) NOT NULL,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default settings if not exists
    $pdo->exec("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES ('show_kesan_pesan', '1')");
    $pdo->exec("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES ('event_start_datetime', '2026-12-22 08:00:00')");
    $pdo->exec("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES ('event_end_time', '12:00')");
    $pdo->exec("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES ('event_venue', 'SMK Pariwisata Metland School')");

} catch (PDOException $e) {
    die("Failed to create tables: " . $e->getMessage());
}

// 3b. Helper: get a setting value
if (!function_exists('getSetting')) {
    function getSetting($pdo, $key, $default = null) {
        $stmt = $pdo->prepare("SELECT `value` FROM `settings` WHERE `key` = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row !== false) ? $row['value'] : $default;
    }
}

// 3c. Helper: set a setting value
if (!function_exists('setSetting')) {
    function setSetting($pdo, $key, $value) {
        $stmt = $pdo->prepare("INSERT INTO `settings` (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
        $stmt->execute([$key, $value, $value]);
    }
}

// 3d. Helper: format date in Indonesian without intl dependency
if (!function_exists('formatIndonesianDate')) {
    function formatIndonesianDate($datetimeStr) {
        $timestamp = strtotime($datetimeStr);
        if (!$timestamp) {
            return $datetimeStr;
        }
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $dayName = $days[(int)date('w', $timestamp)];
        $dayNum = date('d', $timestamp);
        $monthName = $months[(int)date('n', $timestamp)];
        $year = date('Y', $timestamp);
        return "$dayName, $dayNum $monthName $year";
    }
}

// 3e. Helper: format event time range in WIB
if (!function_exists('formatEventTime')) {
    function formatEventTime($startDatetimeStr, $endTimeStr = '') {
        $timestamp = strtotime($startDatetimeStr);
        if (!$timestamp) {
            return '';
        }
        $startTime = date('H:i', $timestamp);
        $endClean = trim((string)$endTimeStr);
        if ($endClean !== '') {
            return "$startTime - $endClean WIB";
        }
        return "$startTime WIB";
    }
}

// 4. Helper function to generate unique codes
if (!function_exists('generateUniqueCode')) {
    function generateUniqueCode($pdo) {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Avoid confusing characters like I, O, 0, 1
    do {
        $code = 'YAN-';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE code = ?");
        $stmt->execute([$code]);
        $exists = $stmt->fetchColumn() > 0;
    } while ($exists);
    return $code;
}
}

// 5. Seed default admin if table is empty
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
if ($stmt->fetchColumn() == 0) {
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $insertAdmin = $pdo->prepare("INSERT INTO users (username, password, name, role) VALUES (?, ?, ?, ?)");
    $insertAdmin->execute(['admin', $hashedPassword, 'Administrator', 'admin']);
}