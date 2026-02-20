<?php
require_once 'config/database.php';
require_once 'functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

// ১. ক্যাটাগরিগুলো সরাসরি ডাটাবেস থেকে আনা
try {
    $stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $status = $_POST['status'] ?? 'published';
    $user_id = $_SESSION['user_id'];
    
    // Validation
    if(empty($title)) {
        $error = 'Please enter a title';
    } elseif(empty($content)) {
        $error = 'Please enter content';
    } else {
        
        // ২. ইমেজ আপলোড লজিক (সরাসরি এখানে)
        $image_path = null;
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "uploads/posts/";
            
            // ফোল্ডার না থাকলে তৈরি করা
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_filename = uniqid('post_') . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                } else {
                    $error = 'Failed to move uploaded file.';
                }
            } else {
                $error = 'Invalid file type. Only JPG, PNG, GIF, WEBP are allowed.';
            }
        }
        
        // ৩. সরাসরি ডাটাবেসে পোস্ট সেভ করা (কোনো ফাংশন কল ছাড়াই)
        if(empty($error)) {
            try {
                // স্লাগ তৈরি করা (URL এর জন্য)
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
                
                $sql = "INSERT INTO posts (user_id, title, content, category_id, image_path, status, slug) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute([$user_id, $title, $content, $category_id, $image_path, $status, $slug]);
                
                if($result) {
                    $success = 'Post created successfully!';
                    $_POST = []; // ফর্ম ক্লিয়ার করা
                    $image_path = null;
                } else {
                    $error = 'Failed to create post. Database error.';
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Create New Post';
include 'includes/header.php';
?>

<div class="container" style="max-width: 800px; margin-top: 50px;">
    <h2><i class="fas fa-pen-fancy"></i> Create New Post</h2>
    
    <?php if($error): ?>
        <div style="color: red; background: #fee; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
            <strong>Error:</strong> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div style="color: green; background: #efe; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
            <strong>Success:</strong> <?php echo $success; ?> 
            <a href="dashboard.php">Go to Dashboard</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div style="margin-bottom: 15px;">
            <label>Post Title *</label><br>
            <input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" style="width: 100%; padding: 10px; margin-top: 5px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label>Content *</label><br>
            <textarea name="content" rows="10" style="width: 100%; padding: 10px; margin-top: 5px;" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
        </div>
        
        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
            <div style="flex: 1;">
                <label>Category</label><br>
                <select name="category_id" style="width: 100%; padding: 10px; margin-top: 5px;">
                    <option value="">Select Category</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex: 1;">
                <label>Status</label><br>
                <select name="status" style="width: 100%; padding: 10px; margin-top: 5px;">
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom: 20px;">
            <label>Featured Image</label><br>
            <input type="file" name="image" accept="image/*" style="margin-top: 5px;">
        </div>
        
        <div>
            <button type="submit" style="background: #007bff; color: white; padding: 10px 25px; border: none; border-radius: 5px; cursor: pointer;">
                Publish Post
            </button>
            <a href="dashboard.php" style="margin-left: 10px; color: #666;">Cancel</a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>