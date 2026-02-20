<?php
// duplicate-post.php
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || !isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$post_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

require_once 'functions.php';
$new_post_id = duplicatePost($post_id, $user_id);

if($new_post_id) {
    echo json_encode(['success' => true, 'post_id' => $new_post_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'পোস্ট কপি করতে সমস্যা হয়েছে']);
}
?>