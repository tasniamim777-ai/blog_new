<?php
require_once 'config/database.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$post_id = $data['post_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Check if already saved
$stmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
$stmt->execute([$user_id, $post_id]);

if($stmt->fetch()) {
    // Remove from saved
    $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$user_id, $post_id]);
    $action = 'unsaved';
} else {
    // Save post
    $stmt = $pdo->prepare("INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $post_id]);
    $action = 'saved';
}

echo json_encode(['success' => true, 'action' => $action]);
?>