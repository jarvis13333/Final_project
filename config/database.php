<?php
/**
 * Database configuration for Flower Stock & Freshness Tracking System
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'flower_stock_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Flower Stock');
define('APP_TAGLINE', 'Freshness Tracking');
define('APP_BASE', '/Final_project');
define('APP_URL', APP_BASE);
define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/flowers/');
define('UPLOAD_URL', APP_BASE . '/uploads/flowers/');

date_default_timezone_set('Asia/Kuala_Lumpur');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB Connection Error: ' . $e->getMessage());
            http_response_code(500);
            die('Unable to connect to the database. Please check configuration.');
        }
    }
    return $pdo;
}
