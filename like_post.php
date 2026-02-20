<?php
require_once 'config/database.php';
header('Content-Type: application/json');

// সেশন স্টার্ট
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Login required']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$post_id = isset($data['post_id']) ? (int)$data['post_id'] : 0;
$user_id = (int)$_SESSION['user_id'];

// Validate post_id
if($post_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid post ID']);
    exit();
}

try {
    // প্রথমে চেক করুন পোস্টটি বিদ্যমান কিনা
    $check_post = $pdo->prepare("SELECT id FROM posts WHERE id = ?");
    $check_post->execute([$post_id]);
    $post_exists = $check_post->fetch();
    
    if(!$post_exists) {
        echo json_encode([
            'success' => false, 
            'error' => 'Post not found. Valid post IDs: 11'
        ]);
        exit();
    }

    // Check if already liked
    $check = $pdo->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
    $check->execute([$post_id, $user_id]);
    $existing = $check->fetch();
    
    if ($existing) {
        // Unlike - remove like
        $delete = $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
        $delete->execute([$post_id, $user_id]);
        $action = 'unliked';
    } else {
        // Like - add like
        $insert = $pdo->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
        $insert->execute([$post_id, $user_id]);
        $action = 'liked';
    }

    // Get total likes count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
    $count_stmt->execute([$post_id]);
    $total = (int)$count_stmt->fetchColumn();

    // Success response
    echo json_encode([
        'success' => true, 
        'action' => $action, 
        'count' => $total
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>