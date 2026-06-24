<?php
/**
 * config/database.php
 * Establishes a PDO connection to MySQL.
 * Uses prepared statements throughout the app (set via ATTR_EMULATE_PREPARES = false)
 * to protect against SQL injection.
 *
 * XAMPP defaults: host=localhost, user=root, password='' (empty)
 * Edit the four constants below if your local MySQL differs.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'food_ordering');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default root password is empty

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never leak DB credentials or raw exception details to the browser.
            error_log('DB Connection Error: ' . $e->getMessage());
            die('Database connection failed. Please check your MySQL settings in config/database.php and ensure the "food_ordering" database has been imported.');
        }
    }

    return $pdo;
}
