<?php
require_once 'config/database.php';
require_once 'functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$post_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get post details
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$post_id, $user_id]);
$post = $stmt->fetch();

if(!$post) {
    $_SESSION['error'] = 'Post not found or you don\'t have permission to edit it';
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';
$categories = getAllCategories();

// Get post tags
$stmt = $pdo->prepare("
    SELECT t.name 
    FROM tags t
    JOIN post_tags pt ON t.id = pt.tag_id
    WHERE pt.post_id = ?
");
$stmt->execute([$post_id]);
$post_tags = $stmt->fetchAll(PDO::FETCH_COLUMN);
$tags_string = implode(', ', $post_tags);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $status = $_POST['status'] ?? 'published';
    $tags = isset($_POST['tags']) ? array_map('trim', explode(',', $_POST['tags'])) : [];
    
    // Validation
    if(empty($title)) {
        $error = 'Please enter a title';
    } elseif(empty($content)) {
        $error = 'Please enter content';
    } elseif(strlen($title) > 200) {
        $error = 'Title is too long (maximum 200 characters)';
    } else {
        // Handle image upload
        $image_path = $post['image_path'];
        
        // Check if image should be removed
        if(isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if($image_path && file_exists($image_path)) {
                unlink($image_path);
            }
            $image_path = null;
        }
        
        // Handle new image upload
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload = uploadImage($_FILES['image'], 'uploads/posts/');
            if($upload['success']) {
                // Delete old image if exists
                if($image_path && file_exists($image_path)) {
                    unlink($image_path);
                }
                $image_path = $upload['path'];
            } else {
                $error = $upload['error'];
            }
        }
        
        // Update post if no errors
        if(empty($error)) {
            // Generate new slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
            $slug = $slug . '-' . $post_id;
            
            // Generate excerpt
            $excerpt = substr(strip_tags($content), 0, 200) . '...';
            
            $stmt = $pdo->prepare("
                UPDATE posts 
                SET title = ?, slug = ?, content = ?, excerpt = ?, 
                    category_id = ?, image_path = ?, status = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            
            if($stmt->execute([$title, $slug, $content, $excerpt, $category_id, $image_path, $status, $post_id, $user_id])) {
                // Update tags
                // First remove existing tags
                $stmt = $pdo->prepare("DELETE FROM post_tags WHERE post_id = ?");
                $stmt->execute([$post_id]);
                
                // Add new tags
                if(!empty($tags)) {
                    addTagsToPost($post_id, $tags);
                }
                
                $success = 'Post updated successfully!';
                
                // Refresh post data
                $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
                $stmt->execute([$post_id, $user_id]);
                $post = $stmt->fetch();
                
                // Refresh tags string
                $tags_string = implode(', ', $tags);
            } else {
                $error = 'Failed to update post. Please try again.';
            }
        }
    }
}

$page_title = 'Edit Post';
include 'includes/header.php';
?>

<div class="post-editor-container">
    <div class="editor-header">
        <h1><i class="fas fa-edit"></i> Edit Post</h1>
        <p>Make changes to your post</p>
    </div>
    
    <?php if($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success; ?>
            <div class="alert-actions">
                <a href="post.php?slug=<?php echo $post['slug']; ?>" class="btn-sm btn-success" target="_blank">View Post</a>
                <a href="dashboard.php" class="btn-sm btn-secondary">Dashboard</a>
            </div>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="" enctype="multipart/form-data" class="post-editor-form">
        <!-- Title Field -->
        <div class="form-group">
            <label for="title">Post Title <span class="required">*</span></label>
            <input type="text" 
                   id="title" 
                   name="title" 
                   value="<?php echo htmlspecialchars($post['title']); ?>" 
                   placeholder="Enter an engaging title"
                   maxlength="200"
                   required>
            <div class="character-count">
                <span id="titleCount"><?php echo strlen($post['title']); ?></span>/200
            </div>
        </div>
        
        <!-- Content Field -->
        <div class="form-group">
            <label for="content">Content <span class="required">*</span></label>
            <div class="editor-toolbar">
                <button type="button" onclick="insertFormat('bold')" title="Bold"><i class="fas fa-bold"></i></button>
                <button type="button" onclick="insertFormat('italic')" title="Italic"><i class="fas fa-italic"></i></button>
                <button type="button" onclick="insertFormat('underline')" title="Underline"><i class="fas fa-underline"></i></button>
                <button type="button" onclick="insertFormat('h2')" title="Heading"><i class="fas fa-heading"></i></button>
                <button type="button" onclick="insertFormat('link')" title="Link"><i class="fas fa-link"></i></button>
                <button type="button" onclick="insertFormat('list')" title="List"><i class="fas fa-list"></i></button>
                <button type="button" onclick="insertFormat('quote')" title="Quote"><i class="fas fa-quote-right"></i></button>
                <button type="button" onclick="insertFormat('code')" title="Code"><i class="fas fa-code"></i></button>
            </div>
            <textarea id="content" 
                      name="content" 
                      rows="15" 
                      placeholder="Write your post content here..."
                      required><?php echo htmlspecialchars($post['content']); ?></textarea>
            <div class="character-count">
                <span id="contentCount"><?php echo strlen($post['content']); ?></span> characters
            </div>
        </div>
        
        <!-- Post Meta Information -->
        <div class="post-meta-info">
            <div class="meta-item">
                <i class="fas fa-calendar-alt"></i>
                <strong>Created:</strong> <?php echo date('F j, Y g:i A', strtotime($post['created_at'])); ?>
            </div>
            <div class="meta-item">
                <i class="fas fa-history"></i>
                <strong>Last Updated:</strong> <?php echo date('F j, Y g:i A', strtotime($post['updated_at'])); ?>
            </div>
            <div class="meta-item">
                <i class="fas fa-eye"></i>
                <strong>Views:</strong> <?php echo number_format($post['views']); ?>
            </div>
            <div class="meta-item">
                <i class="fas fa-heart"></i>
                <strong>Likes:</strong> <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
                    $stmt->execute([$post_id]);
                    echo $stmt->fetchColumn();
                ?>
            </div>
            <div class="meta-item">
                <i class="fas fa-comment"></i>
                <strong>Comments:</strong> <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                    $stmt->execute([$post_id]);
                    echo $stmt->fetchColumn();
                ?>
            </div>
        </div>
        
        <!-- Post Settings Grid -->
        <div class="settings-grid">
            <!-- Category -->
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">Select a category</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                            <?php echo ($post['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Status -->
            <div class="form-group">
                <label for="status">Post Status</label>
                <select id="status" name="status">
                    <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                    <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="archived" <?php echo $post['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                </select>
            </div>
            
            <!-- Tags -->
            <div class="form-group full-width">
                <label for="tags">Tags</label>
                <input type="text" 
                       id="tags" 
                       name="tags" 
                       value="<?php echo htmlspecialchars($tags_string); ?>" 
                       placeholder="Enter tags separated by commas (e.g., technology, programming, web)">
                <small class="form-text">Separate tags with commas</small>
            </div>
            
            <!-- Featured Image -->
            <div class="form-group full-width">
                <label>Featured Image</label>
                
                <?php if($post['image_path']): ?>
                    <div class="current-image-section">
                        <p><strong>Current Image:</strong></p>
                        <div class="current-image-wrapper">
                            <img src="<?php echo htmlspecialchars($post['image_path']); ?>" 
                                 alt="Current featured image" 
                                 class="current-image">
                            <label class="checkbox-label">
                                <input type="checkbox" name="remove_image" value="1">
                                <i class="fas fa-trash"></i> Remove this image
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="image-upload-area" id="dropArea" <?php echo $post['image_path'] ? 'style="display: none;"' : ''; ?>>
                    <i class="fas fa-cloud-upload-alt fa-3x"></i>
                    <p>Drag & drop a new image here or click to browse</p>
                    <input type="file" 
                           id="image" 
                           name="image" 
                           accept="image/jpeg,image/png,image/gif,image/webp"
                           style="display: none;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('image').click()">
                        Choose New Image
                    </button>
                    <p class="help-text">Supported: JPG, PNG, GIF, WEBP (Max 5MB)</p>
                </div>
                
                <div id="imagePreview" class="image-preview" style="display: none;">
                    <img src="" alt="Preview">
                    <button type="button" class="btn-remove-image" onclick="removeNewImage()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Form Actions -->
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-large">
                <i class="fas fa-save"></i> Update Post
            </button>
            <a href="post.php?slug=<?php echo $post['slug']; ?>" class="btn btn-info btn-large" target="_blank">
                <i class="fas fa-eye"></i> Preview
            </a>
            <a href="dashboard.php" class="btn btn-secondary btn-large">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </form>
</div>

<script>
// Character counters
document.getElementById('title').addEventListener('input', function() {
    document.getElementById('titleCount').textContent = this.value.length;
});

document.getElementById('content').addEventListener('input', function() {
    document.getElementById('contentCount').textContent = this.value.length;
});

// Rich text formatting (same as create-post.php)
function insertFormat(format) {
    const textarea = document.getElementById('content');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = textarea.value.substring(start, end);
    let formattedText = '';
    
    switch(format) {
        case 'bold':
            formattedText = `**${selectedText}**`;
            break;
        case 'italic':
            formattedText = `*${selectedText}*`;
            break;
        case 'underline':
            formattedText = `<u>${selectedText}</u>`;
            break;
        case 'h2':
            formattedText = `## ${selectedText}`;
            break;
        case 'link':
            const url = prompt('Enter URL:', 'https://');
            if(url) {
                formattedText = `[${selectedText || 'link text'}](${url})`;
            } else {
                return;
            }
            break;
        case 'list':
            formattedText = selectedText.split('\n').map(line => `- ${line}`).join('\n');
            break;
        case 'quote':
            formattedText = `> ${selectedText}`;
            break;
        case 'code':
            formattedText = selectedText.includes('\n') ? 
                `\`\`\`\n${selectedText}\n\`\`\`` : 
                `\`${selectedText}\``;
            break;
    }
    
    textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
    textarea.focus();
    textarea.setSelectionRange(start + formattedText.length, start + formattedText.length);
}

// Image preview for new image
document.getElementById('image').addEventListener('change', function(e) {
    if(this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('imagePreview img').src = e.target.result;
            document.getElementById('dropArea').style.display = 'none';
        }
        reader.readAsDataURL(this.files[0]);
    }
});

// Remove new image preview
function removeNewImage() {
    document.getElementById('image').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('dropArea').style.display = 'block';
}

// Confirm before leaving if changes made
let formChanged = false;
document.querySelectorAll('input, textarea, select').forEach(element => {
    element.addEventListener('change', () => formChanged = true);
});

window.addEventListener('beforeunload', function(e) {
    if(formChanged) {
        e.preventDefault();
        e.returnValue = '';
    }
});

// Auto-hide success message
setTimeout(() => {
    document.querySelectorAll('.alert-success').forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

<style>
.post-meta-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin: 20px 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #495057;
    font-size: 0.95rem;
}

.meta-item i {
    color: #667eea;
    width: 20px;
}

.current-image-section {
    margin-bottom: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.current-image-wrapper {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-top: 10px;
}

.current-image {
    max-width: 200px;
    max-height: 150px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 15px;
    background: #fff3cd;
    border-radius: 5px;
    color: #856404;
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin-right: 5px;
}

.alert-actions {
    margin-top: 15px;
    display: flex;
    gap: 10px;
}

.btn-success {
    background: #28a745;
    color: white;
    text-decoration: none;
    padding: 5px 15px;
    border-radius: 4px;
    display: inline-block;
}

.btn-success:hover {
    background: #218838;
}

@media (max-width: 768px) {
    .post-meta-info {
        grid-template-columns: 1fr;
    }
    
    .current-image-wrapper {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<?php include 'includes/footer.php'; ?>