<?php
session_start();
require_once 'config/database.php';
include 'includes/header.php'; // আপনার দেওয়া header.php ফাইলটি এখানে লোড হবে

$slug = $_GET['slug'] ?? '';

// ১. ডাটাবেস থেকে ক্যাটাগরি তথ্য আনা
$stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
$category = $stmt->fetch();

if(!$category) {
    echo "<div class='container' style='padding:100px; text-align:center;'><h1>Category Not Found!</h1></div>";
    include 'includes/footer.php';
    exit();
}

// ২. ডাইনামিক ইমেজ লজিক
$cat_bg = "uploads/category/hero-bg.jpg"; // ডিফল্ট
if (!empty($category['image']) && file_exists($category['image'])) {
    $cat_bg = $category['image'];
} else {
    $potential_file = "uploads/category/" . $category['slug'] . ".jpg";
    if (file_exists($potential_file)) {
        $cat_bg = $potential_file;
    }
}

// ৩. এই ক্যাটাগরির পোস্টগুলো আনা
$post_stmt = $pdo->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.category_id = ? AND p.status = 'published' ORDER BY p.created_at DESC");
$post_stmt->execute([$category['id']]);
$posts = $post_stmt->fetchAll();
?>

<div class="category-header" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('<?php echo $cat_bg; ?>?v=<?php echo time(); ?>'); background-size: cover; background-position: center; padding: 100px 20px; color: white; text-align: center; border-radius: 10px; margin-bottom: 30px;">
    <div class="container">
        <h1 style="font-size: 3.5rem; margin-bottom: 10px;"><?php echo htmlspecialchars($category['name']); ?></h1>
        <p style="font-size: 1.2rem; opacity: 0.9;"><?php echo htmlspecialchars($category['description']); ?></p>
        <div style="margin-top: 20px;"><i class="fas fa-newspaper"></i> <?php echo count($posts); ?> Posts Found</div>
    </div>
</div>

<div class="container">
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
        <?php if(empty($posts)): ?>
            <p>No posts found in this category.</p>
        <?php else: ?>
            <?php foreach($posts as $post): ?>
                <div class="post-card" style="background:white; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
                    <img src="uploads/posts/<?php echo $post['image_path']; ?>" style="width:100%; height:200px; object-fit:cover;">
                    <div style="padding:15px;">
                        <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                        <a href="post.php?slug=<?php echo $post['slug']; ?>" style="color:#667eea; text-decoration:none;">Read More...</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>