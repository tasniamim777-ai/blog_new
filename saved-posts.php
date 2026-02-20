<?php
require_once 'config/database.php';
require_once 'functions.php';

if(!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get saved posts - FIXED with ALL named parameters
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.profile_pic,
           s.created_at as saved_at,
           c.name as category_name,
           c.slug as category_slug,
           COUNT(DISTINCT l.id) as like_count,
           COUNT(DISTINCT com.id) as comment_count
    FROM saved_posts s
    JOIN posts p ON s.post_id = p.id
    JOIN users u ON p.user_id = u.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN likes l ON p.id = l.post_id
    LEFT JOIN comments com ON p.id = com.post_id
    WHERE s.user_id = :user_id AND p.status = 'published'
    GROUP BY p.id
    ORDER BY s.created_at DESC
    LIMIT :limit OFFSET :offset
");

$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$saved_posts = $stmt->fetchAll();

// Get total saved posts count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM saved_posts WHERE user_id = :user_id");
$count_stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$count_stmt->execute();
$total_saved = $count_stmt->fetchColumn();
$total_pages = ceil($total_saved / $limit);

$page_title = 'Saved Posts';
include 'includes/header.php';
?>

<div class="saved-posts-page">
    <div class="page-header">
        <h1><i class="fas fa-bookmark"></i> Saved Posts</h1>
        <p class="header-description">Posts you've bookmarked to read later</p>
        <span class="saved-count"><?php echo $total_saved; ?> saved <?php echo $total_saved == 1 ? 'post' : 'posts'; ?></span>
    </div>
    
    <?php if(empty($saved_posts)): ?>
        <div class="empty-saved">
            <div class="empty-state">
                <i class="fas fa-bookmark fa-5x"></i>
                <h2>No saved posts yet</h2>
                <p>When you save posts, they'll appear here for easy access.</p>
                <div class="empty-actions">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-newspaper"></i> Browse Posts
                    </a>
                    <a href="categories.php" class="btn btn-secondary">
                        <i class="fas fa-list"></i> Explore Categories
                    </a>
                </div>
            </div>
            
            <!-- Recommended posts -->
            <div class="recommended-section">
                <h3>Recommended for you</h3>
                <?php
                $rec_stmt = $pdo->query("
                    SELECT p.*, u.username, u.profile_pic,
                           COUNT(l.id) as like_count
                    FROM posts p
                    JOIN users u ON p.user_id = u.id
                    LEFT JOIN likes l ON p.id = l.post_id
                    WHERE p.status = 'published'
                    GROUP BY p.id
                    ORDER BY like_count DESC, p.created_at DESC
                    LIMIT 4
                ");
                $recommended = $rec_stmt->fetchAll();
                ?>
                
                <div class="recommended-grid">
                    <?php foreach($recommended as $post): ?>
                        <div class="recommended-card">
                            <?php if($post['image_path']): ?>
                                <a href="post.php?slug=<?php echo $post['slug']; ?>" class="rec-image">
                                    <img src="<?php echo htmlspecialchars($post['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($post['title']); ?>">
                                </a>
                            <?php endif; ?>
                            <h4>
                                <a href="post.php?slug=<?php echo $post['slug']; ?>">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            </h4>
                            <div class="rec-meta">
                                <span>By <?php echo htmlspecialchars($post['username']); ?></span>
                                <button class="save-btn-small" onclick="savePost(<?php echo $post['id']; ?>, this)">
                                    <i class="far fa-bookmark"></i> Save
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="saved-posts-grid">
            <?php foreach($saved_posts as $post): ?>
                <div class="saved-post-card" id="post-<?php echo $post['id']; ?>">
                    <?php if($post['image_path']): ?>
                        <a href="post.php?slug=<?php echo $post['slug']; ?>" class="card-image">
                            <img src="<?php echo htmlspecialchars($post['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($post['title']); ?>">
                        </a>
                    <?php endif; ?>
                    
                    <div class="card-content">
                        <div class="card-meta">
                            <span class="post-category">
                                <?php if($post['category_name']): ?>
                                    <a href="category.php?slug=<?php echo $post['category_slug']; ?>">
                                        <?php echo $post['category_name']; ?>
                                    </a>
                                <?php endif; ?>
                            </span>
                            <span class="saved-date">
                                <i class="fas fa-clock"></i> Saved <?php echo timeAgo($post['saved_at']); ?>
                            </span>
                        </div>
                        
                        <h3 class="card-title">
                            <a href="post.php?slug=<?php echo $post['slug']; ?>">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </a>
                        </h3>
                        
                        <p class="card-excerpt">
                            <?php 
                            $excerpt = strip_tags($post['content']);
                            echo substr($excerpt, 0, 100) . (strlen($excerpt) > 100 ? '...' : '');
                            ?>
                        </p>
                        
                        <div class="card-footer">
                            <div class="post-author-mini">
                                <img src="<?php echo $post['profile_pic'] ?? 'uploads/default-profile.png'; ?>" 
                                     alt="<?php echo $post['username']; ?>">
                                <a href="profile.php?username=<?php echo urlencode($post['username']); ?>">
                                    <?php echo htmlspecialchars($post['username']); ?>
                                </a>
                            </div>
                            
                            <div class="post-stats-mini">
                                <span title="Likes"><i class="fas fa-heart"></i> <?php echo $post['like_count']; ?></span>
                                <span title="Comments"><i class="fas fa-comment"></i> <?php echo $post['comment_count']; ?></span>
                            </div>
                            
                            <button class="btn-unsave" onclick="unsavePost(<?php echo $post['id']; ?>)" title="Remove from saved">
                                <i class="fas fa-bookmark"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" 
                       class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>" class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function unsavePost(postId) {
    Swal.fire({
        title: 'Remove from saved?',
        text: 'This post will be removed from your saved collection.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, remove it',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('save-post.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ post_id: postId })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    const card = document.getElementById(`post-${postId}`);
                    if(card) {
                        card.style.transition = 'opacity 0.3s, transform 0.3s';
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.9)';
                        
                        setTimeout(() => {
                            card.remove();
                            
                            Swal.fire({
                                title: 'Removed!',
                                text: 'Post removed from saved.',
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            
                            if(document.querySelectorAll('.saved-post-card').length === 0) {
                                setTimeout(() => {
                                    location.reload();
                                }, 500);
                            }
                        }, 300);
                    }
                }
            });
        }
    });
}

function savePost(postId, btn) {
    fetch('save-post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ post_id: postId })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            btn.innerHTML = '<i class="fas fa-bookmark"></i> Saved';
            btn.disabled = true;
            
            Swal.fire({
                title: 'Saved!',
                text: 'Post added to your saved collection.',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}
</script>

<style>
.saved-posts-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h1 {
    font-size: 2.5rem;
    color: #333;
    margin-bottom: 10px;
}

.header-description {
    color: #666;
    font-size: 1.1rem;
    margin-bottom: 10px;
}

.saved-count {
    display: inline-block;
    padding: 5px 15px;
    background: #667eea;
    color: white;
    border-radius: 25px;
    font-size: 0.9rem;
}

.empty-saved {
    max-width: 800px;
    margin: 60px auto;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 20px rgba(0,0,0,0.1);
    margin-bottom: 60px;
}

.empty-state i {
    color: #667eea;
    margin-bottom: 20px;
}

.empty-state h2 {
    color: #333;
    margin-bottom: 10px;
    font-size: 2rem;
}

.empty-state p {
    color: #666;
    margin-bottom: 30px;
}

.empty-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
}

.empty-actions .btn {
    padding: 12px 25px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 500;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-secondary {
    background: #f8f9fa;
    color: #333;
    border: 1px solid #ddd;
}

.recommended-section {
    margin-top: 60px;
}

.recommended-section h3 {
    text-align: center;
    color: #333;
    margin-bottom: 30px;
    font-size: 1.5rem;
}

.recommended-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.recommended-card {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s;
}

.recommended-card:hover {
    transform: translateY(-5px);
}

.rec-image {
    display: block;
    height: 150px;
    overflow: hidden;
}

.rec-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.recommended-card:hover .rec-image img {
    transform: scale(1.05);
}

.recommended-card h4 {
    padding: 15px 15px 5px;
    font-size: 1.1rem;
}

.recommended-card h4 a {
    color: #333;
    text-decoration: none;
}

.recommended-card h4 a:hover {
    color: #667eea;
}

.rec-meta {
    padding: 0 15px 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #666;
    font-size: 0.9rem;
}

.save-btn-small {
    background: none;
    border: 1px solid #667eea;
    color: #667eea;
    padding: 5px 10px;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s;
}

.save-btn-small:hover {
    background: #667eea;
    color: white;
}

.saved-posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 25px;
}

.saved-post-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 15px rgba(0,0,0,0.1);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
}

.saved-post-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 25px rgba(0,0,0,0.15);
}

.card-image {
    display: block;
    height: 200px;
    overflow: hidden;
}

.card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.saved-post-card:hover .card-image img {
    transform: scale(1.05);
}

.card-content {
    padding: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    font-size: 0.9rem;
}

.post-category a {
    color: #667eea;
    text-decoration: none;
}

.saved-date {
    color: #999;
}

.card-title {
    margin-bottom: 10px;
    font-size: 1.3rem;
}

.card-title a {
    color: #333;
    text-decoration: none;
}

.card-title a:hover {
    color: #667eea;
}

.card-excerpt {
    color: #666;
    line-height: 1.6;
    margin-bottom: 15px;
    flex: 1;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #eee;
}

.post-author-mini {
    display: flex;
    align-items: center;
    gap: 8px;
}

.post-author-mini img {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
}

.post-author-mini a {
    color: #333;
    text-decoration: none;
    font-weight: 500;
}

.post-author-mini a:hover {
    color: #667eea;
}

.post-stats-mini {
    display: flex;
    gap: 10px;
    color: #999;
    font-size: 0.9rem;
}

.post-stats-mini span {
    display: flex;
    align-items: center;
    gap: 3px;
}

.btn-unsave {
    background: none;
    border: none;
    color: #667eea;
    cursor: pointer;
    font-size: 1.2rem;
    transition: transform 0.3s;
}

.btn-unsave:hover {
    transform: scale(1.1);
    color: #dc3545;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 40px;
}

.page-link {
    padding: 8px 15px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 5px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s;
}

.page-link:hover {
    background: #f0f0f0;
}

.page-link.active {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .empty-actions {
        flex-direction: column;
    }
    
    .saved-posts-grid {
        grid-template-columns: 1fr;
    }
    
    .recommended-grid {
        grid-template-columns: 1fr;
    }
    
    .card-footer {
        flex-wrap: wrap;
        gap: 10px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>