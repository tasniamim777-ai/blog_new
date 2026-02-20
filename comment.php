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

// Check if it's POST request
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

// Get post data (check both JSON and form data)
$post_id = 0;
$comment_text = '';
$parent_id = null;

// Check if it's JSON request
$content_type = $_SERVER['CONTENT_TYPE'] ?? '';
if(strpos($content_type, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
    $post_id = isset($data['post_id']) ? (int)$data['post_id'] : 0;
    $comment_text = trim($data['comment'] ?? '');
    $parent_id = isset($data['parent_id']) ? (int)$data['parent_id'] : null;
} else {
    // Regular form post
    $post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
    $comment_text = trim($_POST['comment'] ?? '');
    $parent_id = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
}

$user_id = (int)$_SESSION['user_id'];

// Validate inputs
if($post_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid post ID']);
    exit();
}

if(empty($comment_text)) {
    echo json_encode(['success' => false, 'error' => 'Comment cannot be empty']);
    exit();
}

if(strlen($comment_text) > 1000) {
    echo json_encode(['success' => false, 'error' => 'Comment is too long (max 1000 characters)']);
    exit();
}

try {
    // First check if post exists
    $check_post = $pdo->prepare("SELECT id FROM posts WHERE id = ?");
    $check_post->execute([$post_id]);
    if(!$check_post->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Post not found']);
        exit();
    }

    // If parent_id provided, check if parent comment exists
    if($parent_id) {
        $check_parent = $pdo->prepare("SELECT id FROM comments WHERE id = ?");
        $check_parent->execute([$parent_id]);
        if(!$check_parent->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Parent comment not found']);
            exit();
        }
    }

    // Insert comment
    $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, comment, parent_id, created_at) VALUES (?, ?, ?, ?, NOW())");
    
    if($stmt->execute([$post_id, $user_id, $comment_text, $parent_id])) {
        // Get the inserted comment ID
        $comment_id = $pdo->lastInsertId();
        
        // Get user info for the response
        $user_stmt = $pdo->prepare("SELECT username, profile_pic FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        $user = $user_stmt->fetch();
        
        // Get comment count
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
        $count_stmt->execute([$post_id]);
        $total_comments = (int)$count_stmt->fetchColumn();
        
        // Success response with data
        echo json_encode([
            'success' => true,
            'comment_id' => $comment_id,
            'username' => $user['username'],
            'profile_pic' => $user['profile_pic'] ?? 'uploads/default-profile.png',
            'created_at' => date('Y-m-d H:i:s'),
            'total_comments' => $total_comments,
            'message' => 'Comment added successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save comment']);
    }

} catch (PDOException $e) {
    // Log error for debugging
    error_log("Comment Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false, 
        'error' => 'Database error occurred'
    ]);
}
?>