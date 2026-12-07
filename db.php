<?php
// Database connection (supports Railway environment variables with XAMPP fallback)
$host = getenv('MYSQLHOST') ?: '127.0.0.1';
$port = getenv('MYSQLPORT') ?: '3306';
$db   = getenv('MYSQLDATABASE') ?: 'madayaw_inventory';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $conn = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die("Cannot connect to the database. Verify your MySQL settings or import database.sql.");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Makes text safe to show on the page
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
