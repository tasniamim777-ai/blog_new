<?php
require_once 'config/database.php';

$slug = $_GET['slug'] ?? '';

// পোস্ট ডিটেইলস নেওয়া
$stmt = $pdo->prepare("SELECT p.*, c.name as cat_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = ?");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if(!$post) {
    die("Post not found!");
}

$post_id = $post['id'];
$category_id = $post['category_id'];

// লাইক কাউন্ট আনা
$stmt_likes = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
$stmt_likes->execute([$post_id]);
$likes_count = $stmt_likes->fetchColumn();

// ইউজার লাইক করেছে কিনা চেক করা
$user_liked = false;
if(isset($_SESSION['user_id'])) {
    $stmt_check = $pdo->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
    $stmt_check->execute([$post_id, $_SESSION['user_id']]);
    $user_liked = $stmt_check->fetch() ? true : false;
}

// রিলেটেড পোস্ট আনা
$related_posts = [];
if($category_id) {
    $stmt_rel = $pdo->prepare("SELECT * FROM posts WHERE category_id = ? AND id != ? AND status = 'published' ORDER BY id DESC LIMIT 3");
    $stmt_rel->execute([$category_id, $post_id]);
    $related_posts = $stmt_rel->fetchAll();
}

// কমেন্টস আনা
$stmt_comments = $pdo->prepare("
    SELECT c.*, u.username, u.profile_pic 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = ? 
    ORDER BY c.created_at DESC
");
$stmt_comments->execute([$post_id]);
$comments = $stmt_comments->fetchAll();

include 'includes/header.php';
?>

<div class="container" style="max-width: 900px; margin: 40px auto;">
    <article class="single-post" style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.1);">
        
        <!-- Post Title -->
        <h1 style="font-size: 2.5rem; color: #333; margin-bottom: 20px;"><?php echo htmlspecialchars($post['title']); ?></h1>
        
        <!-- Post Meta -->
        <div style="display: flex; gap: 20px; color: #666; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?></span>
            <span><i class="far fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
            <span><i class="fas fa-folder"></i> <?php echo htmlspecialchars($post['cat_name'] ?? 'Uncategorized'); ?></span>
            <span><i class="fas fa-eye"></i> <?php echo $post['views']; ?> views</span>
        </div>
        
        <!-- Featured Image -->
        <?php if(!empty($post['image_path'])): ?>
            <div style="margin: 30px 0;">
                <img src="<?php echo $post['image_path']; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="width:100%; max-height:500px; object-fit:cover; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
            </div>
        <?php endif; ?>

        <!-- Post Content -->
        <div class="content" style="font-size: 1.1rem; line-height: 1.8; color: #444; margin: 30px 0;">
            <?php echo nl2br(htmlspecialchars($post['content'])); ?>
        </div>

        <!-- Like Button Section -->
        <div style="margin: 40px 0; padding: 30px 0; border-top: 2px solid #eee; border-bottom: 2px solid #eee; text-align: center;">
            <?php if(isset($_SESSION['user_id'])): ?>
                <button class="like-btn" 
                        data-post-id="<?php echo $post_id; ?>"
                        style="background: <?php echo $user_liked ? '#ff4757' : '#667eea'; ?>; 
                               color: white; 
                               border: none; 
                               padding: 12px 35px; 
                               border-radius: 30px; 
                               cursor: pointer; 
                               font-size: 1.2rem; 
                               display: inline-flex; 
                               align-items: center; 
                               gap: 10px;
                               transition: all 0.3s;
                               box-shadow: 0 2px 10px rgba(102,126,234,0.3);">
                    <i class="<?php echo $user_liked ? 'fas' : 'far'; ?> fa-heart"></i>
                    <span class="btn-text"><?php echo $user_liked ? 'Liked' : 'Like'; ?></span>
                    <span style="background: rgba(255,255,255,0.2); padding: 2px 10px; border-radius: 20px;">
                        <span id="like-count-value"><?php echo $likes_count; ?></span>
                    </span>
                </button>
            <?php else: ?>
                <a href="login.php" style="background: #667eea; color: white; padding: 12px 35px; border-radius: 30px; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-size: 1.2rem;">
                    <i class="far fa-heart"></i> Login to Like 
                    <span style="background: rgba(255,255,255,0.2); padding: 2px 10px; border-radius: 20px;"><?php echo $likes_count; ?></span>
                </a>
            <?php endif; ?>
        </div>

        <!-- Comments Section -->
        <div class="comments-section" style="margin-top: 50px;">
            <h3 style="font-size: 1.8rem; color: #333; margin-bottom: 30px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-comments" style="color: #667eea;"></i> 
                Comments (<?php echo count($comments); ?>)
            </h3>
            
            <!-- Comment Form -->
            <?php if(isset($_SESSION['user_id'])): ?>
                <form id="comment-form" style="margin: 30px 0; background: #f9f9f9; padding: 30px; border-radius: 12px;">
                    <div style="display: flex; gap: 20px;">
                        <img src="<?php echo $_SESSION['profile_pic'] ?? 'uploads/default-profile.png'; ?>" 
                             style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid #667eea;">
                        <div style="flex: 1;">
                            <textarea name="comment" placeholder="Write your comment..." required
                                      style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 8px; resize: vertical; font-size: 1rem;"></textarea>
                        </div>
                    </div>
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <div style="text-align: right; margin-top: 15px;">
                        <button type="submit" class="comment-submit" style="background: #667eea; color: white; border: none; padding: 12px 30px; border-radius: 25px; cursor: pointer; font-size: 1rem; font-weight: 600;">
                            <i class="fas fa-paper-plane"></i> Post Comment
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div style="background: #f9f9f9; padding: 30px; border-radius: 12px; text-align: center; margin: 30px 0;">
                    <p style="margin-bottom: 15px;">Please login to post comments.</p>
                    <a href="login.php" style="background: #667eea; color: white; padding: 10px 25px; border-radius: 25px; text-decoration: none;">Login</a>
                </div>
            <?php endif; ?>
            
            <!-- Comments List -->
            <div class="comments-list" id="comments-list">
                <?php foreach($comments as $comment): ?>
                    <div class="comment" style="background: #f9f9f9; padding: 25px; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid #667eea;">
                        <div style="display: flex; gap: 20px;">
                            <img src="<?php echo $comment['profile_pic'] ?? 'uploads/default-profile.png'; ?>" 
                                 style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                    <strong style="color: #333; font-size: 1.1rem;"><?php echo htmlspecialchars($comment['username']); ?></strong>
                                    <span style="color: #999; font-size: 0.9rem;">
                                        <i class="far fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                    </span>
                                </div>
                                <p style="margin: 0; line-height: 1.8; color: #444;"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($comments)): ?>
                    <div style="text-align: center; color: #999; padding: 50px; background: #f9f9f9; border-radius: 12px;">
                        <i class="fas fa-comment-slash fa-3x" style="margin-bottom: 15px; color: #ddd;"></i>
                        <p style="font-size: 1.1rem;">No comments yet. Be the first to comment!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Related Posts -->
        <?php if(!empty($related_posts)): ?>
            <hr style="margin: 50px 0; border: none; border-top: 2px solid #eee;">
            
            <h3 style="font-size: 1.8rem; color: #333; margin-bottom: 30px;">Related Posts</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 25px;">
                <?php foreach($related_posts as $rp): ?>
                    <div style="background: white; border: 1px solid #eee; border-radius: 12px; overflow: hidden; transition: transform 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                        <?php if(!empty($rp['image_path'])): ?>
                            <img src="<?php echo $rp['image_path']; ?>" style="width:100%; height:150px; object-fit:cover;">
                        <?php else: ?>
                            <div style="width:100%; height:150px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display:flex; align-items:center; justify-content:center; color:white;">
                                <i class="fas fa-image fa-2x"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div style="padding: 20px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 1.1rem;">
                                <a href="post.php?slug=<?php echo $rp['slug']; ?>" style="color: #333; text-decoration: none;">
                                    <?php echo htmlspecialchars($rp['title']); ?>
                                </a>
                            </h4>
                            <div style="display: flex; justify-content: space-between; color: #999; font-size: 0.9rem;">
                                <span><i class="fas fa-heart" style="color: #ff4757;"></i> <?php 
                                    $like_count = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
                                    $like_count->execute([$rp['id']]);
                                    echo $like_count->fetchColumn();
                                ?></span>
                                <span><i class="fas fa-eye"></i> <?php echo $rp['views']; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</div>

<!-- jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // Like button functionality
    $('.like-btn').click(function() {
        var button = $(this);
        var postId = button.data('post-id');
        
        console.log('Liking post ID:', postId);
        
        // Disable button and show loading
        button.prop('disabled', true);
        var originalText = button.html();
        button.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        
        $.ajax({
            url: 'like-post.php',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ post_id: postId }),
            dataType: 'json',
            success: function(response) {
                console.log('Response:', response);
                
                if(response.success) {
                    if(response.action === 'liked') {
                        // Liked state
                        button.css('background', '#ff4757');
                        button.find('i').removeClass('far').addClass('fas');
                        button.find('.btn-text').text('Liked');
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Liked!',
                            text: 'You liked this post',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        // Unliked state
                        button.css('background', '#667eea');
                        button.find('i').removeClass('fas').addClass('far');
                        button.find('.btn-text').text('Like');
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Unliked!',
                            text: 'You unliked this post',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    
                    // Update count
                    $('#like-count-value').text(response.count);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.error || 'Something went wrong'
                    });
                }
                
                // Restore button
                button.html(originalText);
                button.prop('disabled', false);
            },
            error: function(xhr, status, error) {
                console.log('Error:', error);
                console.log('Response:', xhr.responseText);
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Network error. Please try again.'
                });
                
                // Restore button
                button.html(originalText);
                button.prop('disabled', false);
            }
        });
    });
    
    // Comment form functionality
    $('#comment-form').submit(function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('.comment-submit');
        var originalText = submitBtn.html();
        
        // Disable button
        submitBtn.prop('disabled', true);
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Posting...');
        
        $.ajax({
            url: 'comment.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    // Clear form
                    form.find('textarea').val('');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Your comment has been posted',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.error || 'Failed to post comment'
                    });
                }
                
                // Restore button
                submitBtn.html(originalText);
                submitBtn.prop('disabled', false);
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Network error occurred'
                });
                
                submitBtn.html(originalText);
                submitBtn.prop('disabled', false);
            }
        });
    });
});
</script>

<style>
/* Like button hover effect */
.like-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(102,126,234,0.4);
}

.like-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* Comment hover effect */
.comment {
    transition: transform 0.3s, box-shadow 0.3s;
}

.comment:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

/* Related post hover effect */
.related-post-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

/* Loading animation */
.fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive design */
@media (max-width: 768px) {
    .single-post {
        padding: 20px !important;
    }
    
    h1 {
        font-size: 2rem !important;
    }
    
    #comment-form > div {
        flex-direction: column;
    }
    
    #comment-form img {
        width: 50px;
        height: 50px;
        margin: 0 auto;
    }
    
    .comment > div {
        flex-direction: column;
    }
    
    .comment img {
        margin: 0 auto;
    }
    
    .comment > div > div:first-child {
        flex-direction: column;
        gap: 5px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>