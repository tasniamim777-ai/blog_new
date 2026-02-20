<?php
$host = 'localhost';
$dbname = 'blog_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ফাংশন ফাইল অন্তর্ভুক্ত করা
require_once 'functions.php';
?>