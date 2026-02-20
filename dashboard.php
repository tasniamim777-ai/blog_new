<?php
require_once 'config/database.php';
require_once 'functions.php';

// লগইন চেক
if(!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// ১. পোস্ট লিস্ট আনা (লাইক, কমেন্ট ও ভিউ সহ)
try {
    $stmt = $pdo->prepare("
        SELECT p.*, 
               c.name as category_name,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = :user_id
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset
    ");

    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
} catch (PDOException $e) {
    $posts = [];
}

// ২. ইউজার ডাটা আনা
$user = getUserById($user_id);

$page_title = 'Dashboard';
include 'includes/header.php';
?>

<div class="container dashboard" style="margin-top: 30px; margin-bottom: 50px;">
    
    <?php if(isset($_SESSION['success'])): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div class="welcome-banner" style="background: var(--gradient); color: white; padding: 40px; border-radius: 15px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <div>
            <h1>স্বাগতম, <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>!</h1>
            <p style="opacity: 0.9;">আপনার ব্লগের বর্তমান অবস্থা এবং পোস্টগুলো এখানে ম্যানেজ করুন।</p>
        </div>
        <div class="welcome-actions">
            <a href="create-post.php" class="btn" style="background: white; color: #764ba2; padding: 12px 25px; border-radius: 30px; text-decoration: none; font-weight: bold; transition: 0.3s;">
                <i class="fas fa-plus-circle"></i> নতুন পোস্ট লিখুন
            </a>
        </div>
    </div>
    
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0;">
        <div class="stat-card" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; border-bottom: 4px solid #4a90e2;">
            <i class="fas fa-file-alt" style="font-size: 2rem; color: #4a90e2; margin-bottom: 10px;"></i>
            <h3 style="color: #666; font-size: 1rem;">মোট পোস্ট</h3>
            <p style="font-size: 2.5rem; font-weight: bold; color: #333;"><?php 
                $st = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                $st->execute([$user_id]);
                echo $st->fetchColumn(); 
            ?></p>
        </div>
        <div class="stat-card" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; border-bottom: 4px solid #e91e63;">
            <i class="fas fa-heart" style="font-size: 2rem; color: #e91e63; margin-bottom: 10px;"></i>
            <h3 style="color: #666; font-size: 1rem;">মোট লাইক</h3>
            <p style="font-size: 2.5rem; font-weight: bold; color: #333;"><?php 
                $st = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id IN (SELECT id FROM posts WHERE user_id = ?)");
                $st->execute([$user_id]);
                echo $st->fetchColumn(); 
            ?></p>
        </div>
    </div>

    <div class="dashboard-main" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05);">
        <h2 style="margin-bottom: 25px; color: #333; border-left: 5px solid #764ba2; padding-left: 15px;">আপনার পোস্টসমূহ ম্যানেজ করুন</h2>
        
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 600px;">
                <thead>
                    <tr style="background: #f8f9fa; text-align: left;">
                        <th style="padding: 15px; border-bottom: 2px solid #eee;">টাইটেল</th>
                        <th style="padding: 15px; border-bottom: 2px solid #eee;">ক্যাটাগরি</th>
                        <th style="padding: 15px; border-bottom: 2px solid #eee;">স্ট্যাটাস</th>
                        <th style="padding: 15px; border-bottom: 2px solid #eee;">লাইক/কমেন্ট</th>
                        <th style="padding: 15px; border-bottom: 2px solid #eee;">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($posts)): ?>
                        <tr><td colspan="5" style="padding: 30px; text-align: center; color: #999;">কোনো পোস্ট পাওয়া যায়নি।</td></tr>
                    <?php else: ?>
                        <?php foreach($posts as $post): ?>
                        <tr style="border-bottom: 1px solid #f1f1f1; transition: 0.2s;" onmouseover="this.style.background='#fcfcfc'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 15px; font-weight: 500; color: #333;"><?php echo htmlspecialchars($post['title']); ?></td>
                            <td style="padding: 15px;"><span style="background: #eef2ff; color: #4f46e5; padding: 4px 10px; border-radius: 15px; font-size: 0.85rem;"><?php echo htmlspecialchars($post['category_name'] ?? 'N/A'); ?></span></td>
                            <td style="padding: 15px;">
                                <span style="padding: 4px 10px; border-radius: 15px; font-size: 0.85rem; <?php echo ($post['status']=='published') ? 'background: #d1fae5; color: #065f46;' : 'background: #fef3c7; color: #92400e;'; ?>">
                                    <?php echo ucfirst($post['status']); ?>
                                </span>
                            </td>
                            <td style="padding: 15px; color: #666;">
                                <i class="fas fa-heart" style="color: #ff4d4d;"></i> <?php echo $post['like_count']; ?> &nbsp;
                                <i class="fas fa-comment" style="color: #4a90e2;"></i> <?php echo $post['comment_count']; ?>
                            </td>
                            <td style="padding: 15px;">
                                <div style="display: flex; gap: 10px;">
                                    <a href="edit-post.php?id=<?php echo $post['id']; ?>" style="color: #4a90e2; text-decoration: none; font-size: 1.1rem;" title="এডিট করুন">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="post.php?slug=<?php echo $post['slug']; ?>" target="_blank" style="color: #28a745; text-decoration: none; font-size: 1.1rem;" title="দেখুন">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="delete_post.php?id=<?php echo $post['id']; ?>" style="color: #dc3545; text-decoration: none; font-size: 1.1rem;" title="ডিলিট করুন">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>