<?php
require_once 'config/database.php';

// লগইন চেক
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$post_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// পোস্টের তথ্য এবং ইউজারের মালিকানা চেক
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$post_id, $user_id]);
$post = $stmt->fetch();

if(!$post) {
    $_SESSION['error'] = 'পোস্টটি পাওয়া যায়নি অথবা আপনার এটি ডিলিট করার অনুমতি নেই।';
    header('Location: dashboard.php');
    exit();
}

// যদি কনফার্মেশন 'yes' হয় তবে ডিলিট শুরু
if(isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    try {
        $pdo->beginTransaction();
        
        // ১. সব সম্পর্কিত ডাটা ডিলিট (কমেন্ট, লাইক, সেভ করা পোস্ট, ট্যাগ)
        $pdo->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$post_id]);
        $pdo->prepare("DELETE FROM likes WHERE post_id = ?")->execute([$post_id]);
        $pdo->prepare("DELETE FROM saved_posts WHERE post_id = ?")->execute([$post_id]);
        $pdo->prepare("DELETE FROM post_tags WHERE post_id = ?")->execute([$post_id]);
        
        // ২. ইমেজ ফাইল ফোল্ডার থেকে মুছে ফেলা
        if($post['image_path'] && file_exists($post['image_path'])) {
            unlink($post['image_path']);
        }
        
        // ৩. মূল পোস্ট ডিলিট
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = 'পোস্টটি সফলভাবে চিরতরে মুছে ফেলা হয়েছে।';
        header('Location: dashboard.php');
        exit();
        
    } catch(Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'ত্রুটি: ' . $e->getMessage();
        header('Location: dashboard.php');
        exit();
    }
}

// যদি কনফার্মেশন না থাকে, তবে কনফার্মেশন পেজ দেখাবে (আপনার ডিজাইন অনুযায়ী)
$page_title = 'Delete Post';
include 'includes/header.php';
?>

<div class="delete-container" style="max-width: 600px; margin: 50px auto; text-align: center; padding: 40px; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
    <div style="background: #fee2e2; width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <i class="fas fa-trash-alt" style="font-size: 2.5rem; color: #dc2626;"></i>
    </div>
    <h2 style="color: #1f2937;">আপনি কি নিশ্চিত?</h2>
    <p style="color: #6b7280; margin: 15px 0 30px;">"<?php echo htmlspecialchars($post['title']); ?>" পোস্টটি ডিলিট করলে এটি আর ফিরে পাওয়া যাবে না।</p>
    
    <div style="display: flex; gap: 15px; justify-content: center;">
        <a href="?id=<?php echo $post_id; ?>&confirm=yes" class="btn" style="background: #dc2626; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: bold;">হ্যাঁ, ডিলিট করুন</a>
        <a href="dashboard.php" class="btn" style="background: #e5e7eb; color: #374151; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: bold;">ফিরে যান</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>