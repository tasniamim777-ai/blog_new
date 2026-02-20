<?php
require_once 'config/database.php';
require_once 'functions.php';

$username = $_GET['username'] ?? '';
if(empty($username)) {
    header('Location: index.php');
    exit();
}

// Get user profile
$stmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(DISTINCT p.id) as post_count,
           (SELECT COUNT(*) FROM followers WHERE following_id = u.id) as follower_count,
           (SELECT COUNT(*) FROM followers WHERE follower_id = u.id) as following_count
    FROM users u
    LEFT JOIN posts p ON u.id = p.user_id AND p.status = 'published'
    WHERE u.username = ?
    GROUP BY u.id
");
$stmt->execute([$username]);
$user = $stmt->fetch();

if(!$user) {
    header('HTTP/1.0 404 Not Found');
    include 'includes/header.php';
    echo '<div class="error-page"><h1>404 - User Not Found</h1><p>The user you\'re looking for doesn\'t exist.</p>';
    echo '<a href="index.php" class="btn btn-primary">Go Home</a></div>';
    include 'includes/footer.php';
    exit();
}

// Check if current user follows this profile
$is_following = false;
if(isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$_SESSION['user_id'], $user['id']]);
    $is_following = $stmt->fetch() ? true : false;
}

// Get user's posts
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(DISTINCT l.id) as like_count,
           COUNT(DISTINCT c.id) as comment_count
    FROM posts p
    LEFT JOIN likes l ON p.id = l.post_id
    LEFT JOIN comments c ON p.id = c.post_id
    WHERE p.user_id = ? AND p.status = 'published'
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$stmt->execute([$user['id']]);
$posts = $stmt->fetchAll();

$page_title = $user['username'] . "'s Profile";
include 'includes/header.php';
?>

<div class="profile-page">
    <!-- Profile Header -->
    <div class="profile-header-card">
        <div class="profile-cover">
            <div class="profile-avatar-wrapper">
                <img src="<?php echo htmlspecialchars($user['profile_pic'] ?? 'uploads/default-profile.png'); ?>" 
                     alt="<?php echo htmlspecialchars($user['username']); ?>" 
                     class="profile-avatar-large">
            </div>
        </div>
        
        <div class="profile-info-wrapper">
            <div class="profile-name-section">
                <h1><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h1>
                <p class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></p>
                
                <?php if($user['bio']): ?>
                    <p class="profile-bio"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                <?php endif; ?>
                
                <div class="profile-meta">
                    <span><i class="fas fa-calendar-alt"></i> Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></span>
                    <?php if($user['last_login']): ?>
                        <span><i class="fas fa-clock"></i> Last active <?php echo timeAgo($user['last_login']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="profile-stats-wrapper">
                <div class="profile-stat">
                    <span class="stat-value"><?php echo number_format($user['post_count']); ?></span>
                    <span class="stat-label">Posts</span>
                </div>
                <div class="profile-stat">
                    <span class="stat-value"><?php echo number_format($user['follower_count']); ?></span>
                    <span class="stat-label">Followers</span>
                </div>
                <div class="profile-stat">
                    <span class="stat-value"><?php echo number_format($user['following_count']); ?></span>
                    <span class="stat-label">Following</span>
                </div>
            </div>
            
            <div class="profile-actions">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['user_id'] == $user['id']): ?>
                        <a href="edit-profile.php" class="btn btn-primary">
                            <i class="fas fa-user-edit"></i> Edit Profile
                        </a>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <button class="btn <?php echo $is_following ? 'btn-secondary' : 'btn-primary'; ?> follow-btn" 
                                data-user-id="<?php echo $user['id']; ?>">
                            <i class="fas <?php echo $is_following ? 'fa-user-minus' : 'fa-user-plus'; ?>"></i>
                            <span class="follow-text"><?php echo $is_following ? 'Unfollow' : 'Follow'; ?></span>
                        </button>
                        <button class="btn btn-outline" onclick="openMessageDialog(<?php echo $user['id']; ?>)">
                            <i class="fas fa-envelope"></i> Message
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login to Follow
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Profile Tabs -->
    <div class="profile-tabs">
        <div class="tab-nav">
            <button class="tab-btn active" data-tab="posts">
                <i class="fas fa-pen-fancy"></i> Posts
            </button>
            <button class="tab-btn" data-tab="about">
                <i class="fas fa-info-circle"></i> About
            </button>
            <button class="tab-btn" data-tab="followers">
                <i class="fas fa-users"></i> Followers
            </button>
            <button class="tab-btn" data-tab="following">
                <i class="fas fa-user-friends"></i> Following
            </button>
        </div>
        
        <!-- Posts Tab -->
        <div class="tab-pane active" id="tab-posts">
            <?php if(empty($posts)): ?>
                <div class="empty-state">
                    <i class="fas fa-pen-fancy fa-4x"></i>
                    <h3>No posts yet</h3>
                    <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user['id']): ?>
                        <p>Start writing your first blog post!</p>
                        <a href="create-post.php" class="btn btn-primary">Create Post</a>
                    <?php else: ?>
                        <p><?php echo htmlspecialchars($user['username']); ?> hasn't written any posts yet.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="profile-posts-grid">
                    <?php foreach($posts as $post): ?>
                        <article class="profile-post-card">
                            <?php if($post['image_path']): ?>
                                <a href="post.php?slug=<?php echo $post['slug']; ?>" class="post-thumb">
                                    <img src="<?php echo htmlspecialchars($post['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($post['title']); ?>">
                                </a>
                            <?php endif; ?>
                            
                            <div class="post-details">
                                <h3>
                                    <a href="post.php?slug=<?php echo $post['slug']; ?>">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </h3>
                                
                                <p class="post-excerpt">
                                    <?php 
                                    $excerpt = strip_tags($post['content']);
                                    echo substr($excerpt, 0, 150) . (strlen($excerpt) > 150 ? '...' : '');
                                    ?>
                                </p>
                                
                                <div class="post-meta">
                                    <span><i class="fas fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($post['created_at'])); ?></span>
                                    <span><i class="fas fa-heart"></i> <?php echo $post['like_count']; ?></span>
                                    <span><i class="fas fa-comment"></i> <?php echo $post['comment_count']; ?></span>
                                    <span><i class="fas fa-eye"></i> <?php echo number_format($post['views']); ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- About Tab -->
        <div class="tab-pane" id="tab-about">
            <div class="about-card">
                <h3>About <?php echo htmlspecialchars($user['username']); ?></h3>
                
                <div class="info-grid">
                    <div class="info-item">
                        <label>Full Name</label>
                        <p><?php echo htmlspecialchars($user['full_name'] ?? 'Not provided'); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <label>Username</label>
                        <p>@<?php echo htmlspecialchars($user['username']); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <label>Email</label>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <label>Member Since</label>
                        <p><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <label>Last Active</label>
                        <p><?php echo $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?></p>
                    </div>
                    
                    <div class="info-item">
                        <label>Account Status</label>
                        <p><span class="badge badge-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></p>
                    </div>
                </div>
                
                <?php if($user['bio']): ?>
                    <div class="bio-section">
                        <h4>Bio</h4>
                        <p class="bio-text"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Followers Tab -->
        <div class="tab-pane" id="tab-followers">
            <div class="followers-list">
                <?php
                $stmt = $pdo->prepare("
                    SELECT u.* 
                    FROM followers f
                    JOIN users u ON f.follower_id = u.id
                    WHERE f.following_id = ?
                    ORDER BY f.created_at DESC
                ");
                $stmt->execute([$user['id']]);
                $followers = $stmt->fetchAll();
                
                if(empty($followers)): 
                ?>
                    <div class="empty-state">
                        <i class="fas fa-users fa-4x"></i>
                        <h3>No followers yet</h3>
                        <p>When someone follows <?php echo htmlspecialchars($user['username']); ?>, they'll appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($followers as $follower): ?>
                        <div class="user-card">
                            <img src="<?php echo $follower['profile_pic'] ?? 'uploads/default-profile.png'; ?>" 
                                 alt="<?php echo $follower['username']; ?>" 
                                 class="user-avatar">
                            <div class="user-info">
                                <h4>
                                    <a href="profile.php?username=<?php echo urlencode($follower['username']); ?>">
                                        <?php echo htmlspecialchars($follower['full_name'] ?? $follower['username']); ?>
                                    </a>
                                </h4>
                                <p class="user-username">@<?php echo htmlspecialchars($follower['username']); ?></p>
                            </div>
                            <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] != $follower['id']): ?>
                                <button class="btn-sm follow-btn-small" data-user-id="<?php echo $follower['id']; ?>">
                                    Follow
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Following Tab -->
        <div class="tab-pane" id="tab-following">
            <div class="following-list">
                <?php
                $stmt = $pdo->prepare("
                    SELECT u.* 
                    FROM followers f
                    JOIN users u ON f.following_id = u.id
                    WHERE f.follower_id = ?
                    ORDER BY f.created_at DESC
                ");
                $stmt->execute([$user['id']]);
                $following = $stmt->fetchAll();
                
                if(empty($following)): 
                ?>
                    <div class="empty-state">
                        <i class="fas fa-user-friends fa-4x"></i>
                        <h3>Not following anyone</h3>
                        <p><?php echo htmlspecialchars($user['username']); ?> isn't following anyone yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($following as $followed): ?>
                        <div class="user-card">
                            <img src="<?php echo $followed['profile_pic'] ?? 'uploads/default-profile.png'; ?>" 
                                 alt="<?php echo $followed['username']; ?>" 
                                 class="user-avatar">
                            <div class="user-info">
                                <h4>
                                    <a href="profile.php?username=<?php echo urlencode($followed['username']); ?>">
                                        <?php echo htmlspecialchars($followed['full_name'] ?? $followed['username']); ?>
                                    </a>
                                </h4>
                                <p class="user-username">@<?php echo htmlspecialchars($followed['username']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Remove active class from all tabs and panes
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
        
        // Add active class to clicked tab
        this.classList.add('active');
        
        // Show corresponding pane
        const tabId = this.dataset.tab;
        document.getElementById(`tab-${tabId}`).classList.add('active');
    });
});

// Follow functionality
document.querySelector('.follow-btn')?.addEventListener('click', function() {
    const userId = this.dataset.userId;
    const btn = this;
    const icon = btn.querySelector('i');
    const text = btn.querySelector('.follow-text');
    
    fetch('follow.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_id: userId })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            if(data.action === 'followed') {
                btn.classList.remove('btn-secondary');
                btn.classList.add('btn-primary');
                icon.classList.remove('fa-user-plus');
                icon.classList.add('fa-user-minus');
                text.textContent = 'Unfollow';
                
                // Update follower count
                const followerStat = document.querySelector('.profile-stat:nth-child(2) .stat-value');
                if(followerStat) {
                    followerStat.textContent = parseInt(followerStat.textContent) + 1;
                }
            } else {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-secondary');
                icon.classList.remove('fa-user-minus');
                icon.classList.add('fa-user-plus');
                text.textContent = 'Follow';
                
                // Update follower count
                const followerStat = document.querySelector('.profile-stat:nth-child(2) .stat-value');
                if(followerStat) {
                    followerStat.textContent = Math.max(0, parseInt(followerStat.textContent) - 1);
                }
            }
        }
    });
});

// Small follow buttons for followers list
document.querySelectorAll('.follow-btn-small').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.userId;
        
        fetch('follow.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: userId })
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                this.textContent = data.action === 'followed' ? 'Following' : 'Follow';
                this.classList.toggle('btn-primary');
                this.classList.toggle('btn-secondary');
            }
        });
    });
});

function openMessageDialog(userId) {
    // Implement message functionality
    alert('Messaging feature coming soon!');
}
</script>

<?php include 'includes/footer.php'; ?>