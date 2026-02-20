<?php
require_once 'config/database.php';
require_once 'functions.php';

$page_title = 'Home';

// Pagination logic
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

// Get all published posts with optimized query
try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.username, u.profile_pic, c.name as category_name, c.slug as category_slug,
               COUNT(DISTINCT l.id) as like_count,
               COUNT(DISTINCT com.id) as comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN likes l ON p.id = l.post_id
        LEFT JOIN comments com ON p.id = com.post_id
        WHERE p.status = 'published'
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
} catch(PDOException $e) {
    $posts = [];
}

// Get total posts count for pagination
$count_stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 'published'");
$total_posts = $count_stmt->fetch()['total'];
$total_pages = ceil($total_posts / $limit);

// Get categories for section
$categories = getAllCategories();

include 'includes/header.php';
?>

<section class="hero-section" style="background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('uploads/category/hero-bg.jpg');">
    <div class="hero-content">
        <h1>Welcome to My Personal Blog</h1>
        <p class="hero-subtitle">Discover stories, ideas, and knowledge from passionate writers</p>
        
        <div class="hero-buttons">
            <?php if(!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn-large">
                    <i class="fas fa-user-plus"></i> Get Started
                </a>
                <a href="#latest-posts" class="btn-large" style="background: transparent; border: 2px solid white; color: white; margin-left: 10px;">
                    <i class="fas fa-arrow-down"></i> Explore Posts
                </a>
            <?php else: ?>
                <a href="create-post.php" class="btn-large">
                    <i class="fas fa-pen-fancy"></i> Write a Post
                </a>
                <a href="#latest-posts" class="btn-large" style="background: transparent; border: 2px solid white; color: white; margin-left: 10px;">
                    <i class="fas fa-book-open"></i> Read Posts
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="hero-stats">
        <div class="stat-item">
            <i class="fas fa-users"></i>
            <span class="stat-number"><?php 
                echo $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            ?></span>
            <span class="stat-label">Writers</span>
        </div>
        <div class="stat-item">
            <i class="fas fa-newspaper"></i>
            <span class="stat-number"><?php echo $total_posts; ?></span>
            <span class="stat-label">Posts</span>
        </div>
        <div class="stat-item">
            <i class="fas fa-comments"></i>
            <span class="stat-number"><?php 
                echo $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
            ?></span>
            <span class="stat-label">Comments</span>
        </div>
    </div>
</section>

<?php if(!empty($categories)): ?>
<section class="container featured-categories">
    <div class="section-header" style="text-align: center; margin-bottom: 40px;">
        <h2>Explore Categories</h2>
        <p>Find posts by your favorite topics</p>
    </div>
    
    <div class="category-grid">
        <?php foreach(array_slice($categories, 0, 6) as $category): ?>
        <?php 
            $cat_slug = $category['slug'];
            $cat_bg = "uploads/category/" . $cat_slug . ".jpg";
            $final_bg = file_exists($cat_bg) ? $cat_bg : "uploads/category/business.jpg";
        ?>
        <a href="category.php?slug=<?php echo $cat_slug; ?>" class="category-card has-bg" 
           style="background-image: url('<?php echo $final_bg; ?>');">
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <p>
                <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE category_id = ? AND status = 'published'");
                    $stmt->execute([$category['id']]);
                    echo $stmt->fetchColumn();
                ?> Posts
            </p>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="container" id="latest-posts">
    <div class="section-header" style="margin-bottom: 30px;">
        <h2>Latest Posts</h2>
        <hr style="width: 50px; border: 2px solid var(--primary-color); margin-top: 10px;">
    </div>
    
    <?php if(empty($posts)): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 10px;">
            <i class="fas fa-pen-fancy fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
            <h3>No posts yet</h3>
            <p>Be the first to share your story!</p>
        </div>
    <?php else: ?>
        <div class="posts-grid">
            <?php foreach($posts as $post): ?>
            <article class="post-card">
                <a href="post.php?slug=<?php echo $post['slug']; ?>" class="post-image-link">
                    <?php 
                        $post_img_name = !empty($post['image_path']) ? $post['image_path'] : 'business.jpg';
                        $post_image = "uploads/category/" . $post_img_name;
                        if(!file_exists($post_image)) $post_image = "uploads/category/business.jpg";
                    ?>
                    <img src="<?php echo $post_image; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="post-image">
                    
                    <?php if($post['category_name']): ?>
                        <span style="position: absolute; top: 15px; left: 15px; background: var(--primary-color); color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem;">
                            <?php echo htmlspecialchars($post['category_name']); ?>
                        </span>
                    <?php endif; ?>
                </a>
                
                <div class="post-content">
                    <div class="post-meta-top">
                        <div class="post-author">
                            <img src="<?php echo !empty($post['profile_pic']) ? $post['profile_pic'] : 'uploads/default-profile.png'; ?>" 
                                 alt="<?php echo $post['username']; ?>" class="author-img">
                            <span style="font-weight: 500; font-size: 0.9rem;"><?php echo htmlspecialchars($post['username']); ?></span>
                        </div>
                        <span class="post-date">
                            <i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($post['created_at'])); ?>
                        </span>
                    </div>
                    
                    <h3 style="margin: 15px 0 10px;">
                        <a href="post.php?slug=<?php echo $post['slug']; ?>" style="color: var(--text-color); text-decoration: none;">
                            <?php echo htmlspecialchars($post['title']); ?>
                        </a>
                    </h3>
                    
                    <p class="post-excerpt">
                        <?php 
                            $excerpt = strip_tags($post['content']);
                            echo mb_substr($excerpt, 0, 100) . '...';
                        ?>
                    </p>
                    
                    <div class="post-meta-bottom">
                        <div class="post-stats">
                            <span><i class="fas fa-heart" style="color: #ff4757;"></i> <?php echo $post['like_count']; ?></span>
                            <span><i class="fas fa-comment" style="color: var(--primary-color);"></i> <?php echo $post['comment_count']; ?></span>
                        </div>
                        <a href="post.php?slug=<?php echo $post['slug']; ?>" style="color: var(--primary-color); text-decoration: none; font-weight: 600; font-size: 0.9rem;">
                            Read More <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'current' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?> 