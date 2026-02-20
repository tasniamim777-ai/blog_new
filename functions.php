<?php
/**
 * Core Functions for Blog Application
 */

// ১. ইউজার আইডি দিয়ে ইউজারের তথ্য আনার ফাংশন
function getUserById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

// ২. সব ক্যাটাগরি আনার ফাংশন
function getAllCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ৩. হোম পেজের জন্য সব পাবলিশড পোস্ট আনার ফাংশন
function getAllPosts($limit = 10, $offset = 0) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, u.username, u.profile_pic, c.name as category_name 
            FROM posts p 
            JOIN users u ON p.user_id = u.id 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'published' 
            ORDER BY p.created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ৪. রিলেটেড পোস্ট আনার ফাংশন (SQL Syntax Error ফিক্স করা হয়েছে)
function getRelatedPosts($category_id, $current_post_id, $limit = 3) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM posts 
            WHERE category_id = :cat_id 
            AND id != :post_id 
            AND status = 'published' 
            ORDER BY created_at DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':cat_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':post_id', $current_post_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ৫. লাইক সংখ্যা গণনার ফাংশন
function getLikeCount($post_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        return 0;
    }
}

// ৬. সময় দেখানোর ফাংশন (Time Ago)
function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    
    $minutes = round($time_difference / 60);
    $hours   = round($time_difference / 3600);
    $days    = round($time_difference / 86400);
    
    if($time_difference <= 60) return "Just now";
    else if($minutes <= 60) return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    else if($hours <= 24) return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    else if($days <= 7) return ($days == 1) ? "yesterday" : "$days days ago";
    else return date('M d, Y', $time_ago);
}

// ৭. টেক্সট ছোট করার ফাংশন (Excerpt)
function getExcerpt($content, $limit = 150) {
    $content = strip_tags($content);
    if (strlen($content) > $limit) {
        return substr($content, 0, $limit) . "...";
    }
    return $content;
}
?>