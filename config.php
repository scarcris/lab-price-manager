<?php
// config.php - Configuración de base de datos

$host = '127.0.0.1';
$db   = 'precios_laboratorio';
$user = 'your_username';
$pass = 'your_password';
$charset = 'utf8';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("❌ Connection error:: " . $e->getMessage());
}
?>