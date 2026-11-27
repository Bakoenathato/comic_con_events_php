<?php
// db.php
$host    = 'localhost';
$port    = '8889';
$db      = 'comic_con_event_booking';
$user    = 'root';
$pass    = 'root';

$dsn = "mysql:host=$host;port=$port;dbname=$db";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    exit('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
