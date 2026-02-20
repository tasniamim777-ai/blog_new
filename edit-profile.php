<?php
require_once 'config/database.php';
require_once 'functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $data = [];
    
    // Validate email if changed
    if($email !== $user['email']) {
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if($stmt->fetch()) {
                $error = 'Email already exists';
            } else {
                $data['email'] = $email;
            }
        }
    }
    
    // Update profile fields
    $data['full_name'] = $full_name ?: null;
    $data['bio'] = $bio ?: null;
    
    // Handle profile picture upload
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['profile_pic']['type'];
        $file_size = $_FILES['profile_pic']['size'];
        
        if(!in_array($file_type, $allowed_types)) {
            $error = 'Invalid file type. Please upload JPG, PNG, GIF, or WEBP.';
        } elseif($file_size > 5 * 1024 * 1024) { // 5MB max
            $error = 'File too large. Maximum size is 5MB.';
        } else {
            $upload = uploadImage($_FILES['profile_pic'], 'uploads/profiles/');
            if($upload['success']) {
                // Delete old profile picture if not default
                if($user['profile_pic'] && $user['profile_pic'] != 'uploads/default-profile.png' && file_exists($user['profile_pic'])) {
                    unlink($user['profile_pic']);
                }
                $data['profile_pic'] = $upload['path'];
                $_SESSION['profile_pic'] = $upload['path'];
            } else {
                $error = $upload['error'];
            }
        }
    }
    
    // Handle password change
    if(!empty($new_password)) {
        if(empty($current_password)) {
            $error = 'Please enter your current password';
        } elseif(!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect';
        } elseif(strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters';
        } elseif($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } else {
            $data['password'] = password_hash($new_password, PASSWORD_DEFAULT);
        }
    }
    
    // Update profile if no errors
    if(empty($error)) {
        if(updateUserProfile($user_id, $data)) {
            $success = 'Profile updated successfully!';
            // Refresh user data
            $user = getUserById($user_id);
            
            // Update session name if changed
            if(isset($data['full_name'])) {
                $_SESSION['full_name'] = $data['full_name'];
            }
        } else {
            $error = 'Failed to update profile';
        }
    }
}

$page_title = 'Edit Profile';
include 'includes/header.php';
?>

<div class="edit-profile-container">
    <div class="edit-profile-card">
        <div class="edit-profile-header">
            <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
            <p>Update your personal information and settings</p>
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
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" class="edit-profile-form">
            <!-- Profile Picture Section -->
            <div class="form-section">
                <h2>Profile Picture</h2>
                <div class="profile-pic-section">
                    <div class="current-pic-wrapper">
                        <img src="<?php echo htmlspecialchars($user['profile_pic'] ?? 'uploads/default-profile.png'); ?>" 
                             alt="Profile" 
                             class="current-profile-pic" 
                             id="profilePreview">
                    </div>
                    
                    <div class="pic-upload-controls">
                        <div class="file-input-wrapper">
                            <input type="file" 
                                   id="profile_pic" 
                                   name="profile_pic" 
                                   accept="image/jpeg,image/png,image/gif,image/webp"
                                   onchange="previewImage(this)">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('profile_pic').click()">
                                <i class="fas fa-camera"></i> Choose New Photo
                            </button>
                        </div>
                        <p class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Allowed: JPG, PNG, GIF, WEBP (Max 5MB)
                        </p>
                        <?php if($user['profile_pic'] && $user['profile_pic'] != 'uploads/default-profile.png'): ?>
                            <button type="button" class="btn-link text-danger" onclick="removeProfilePic()">
                                <i class="fas fa-trash"></i> Remove Current Photo
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Basic Information -->
            <div class="form-section">
                <h2>Basic Information</h2>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    <small class="form-text text-muted">Username cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" 
                           id="full_name" 
                           name="full_name" 
                           value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" 
                           placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" 
                              name="bio" 
                              rows="5" 
                              placeholder="Tell us a little about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    <small class="form-text text-muted">Maximum 500 characters</small>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="form-section">
                <h2>Change Password</h2>
                <p class="section-description">Leave blank if you don't want to change your password</p>
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" 
                           id="current_password" 
                           name="current_password" 
                           placeholder="Enter current password">
                </div>
                
                <div class="form-row">
                    <div class="form-group half">
                        <label for="new_password">New Password</label>
                        <input type="password" 
                               id="new_password" 
                               name="new_password" 
                               placeholder="Enter new password"
                               minlength="6">
                        <small class="form-text">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group half">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="Confirm new password">
                    </div>
                </div>
            </div>
            
            <!-- Account Settings -->
            <div class="form-section">
                <h2>Account Settings</h2>
                
                <div class="settings-group">
                    <label class="switch-label">
                        <input type="checkbox" name="email_notifications" <?php echo $user['email_notifications'] ? 'checked' : ''; ?>>
                        <span class="switch"></span>
                        <span class="label-text">Email Notifications</span>
                    </label>
                    <p class="setting-description">Receive email notifications for comments and likes</p>
                </div>
                
                <div class="settings-group">
                    <label class="switch-label">
                        <input type="checkbox" name="profile_visibility" <?php echo $user['profile_visibility'] ? 'checked' : ''; ?>>
                        <span class="switch"></span>
                        <span class="label-text">Public Profile</span>
                    </label>
                    <p class="setting-description">Make your profile visible to everyone</p>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="profile.php?username=<?php echo urlencode($user['username']); ?>" class="btn btn-secondary btn-large">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input) {
    if(input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profilePreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function removeProfilePic() {
    if(confirm('Are you sure you want to remove your profile picture?')) {
        // Add hidden input to indicate removal
        const form = document.querySelector('.edit-profile-form');
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'remove_profile_pic';
        input.value = '1';
        form.appendChild(input);
        
        // Reset preview to default
        document.getElementById('profilePreview').src = 'uploads/default-profile.png';
        
        // Clear file input
        document.getElementById('profile_pic').value = '';
    }
}

// Password match validation
document.getElementById('confirm_password')?.addEventListener('input', function() {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = this.value;
    
    if(newPass && confirmPass) {
        if(newPass !== confirmPass) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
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
.edit-profile-container {
    max-width: 800px;
    margin: 40px auto;
}

.edit-profile-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 20px rgba(0,0,0,0.1);
    overflow: hidden;
}

.edit-profile-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    text-align: center;
}

.edit-profile-header h1 {
    margin-bottom: 10px;
    font-size: 2rem;
}

.edit-profile-header p {
    opacity: 0.95;
    font-size: 1.1rem;
}

.edit-profile-form {
    padding: 30px;
}

.form-section {
    margin-bottom: 40px;
    padding-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h2 {
    color: #333;
    margin-bottom: 20px;
    font-size: 1.5rem;
}

.profile-pic-section {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.current-pic-wrapper {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #667eea;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.current-profile-pic {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pic-upload-controls {
    flex: 1;
}

.file-input-wrapper input[type="file"] {
    display: none;
}

.help-text {
    margin-top: 10px;
    color: #666;
    font-size: 0.9rem;
}

.btn-link {
    background: none;
    border: none;
    color: #dc3545;
    cursor: pointer;
    text-decoration: underline;
    margin-top: 10px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.settings-group {
    margin-bottom: 20px;
}

.switch-label {
    display: flex;
    align-items: center;
    gap: 15px;
    cursor: pointer;
}

.switch {
    position: relative;
    width: 50px;
    height: 24px;
    background: #ccc;
    border-radius: 12px;
    transition: background 0.3s;
}

.switch:before {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    top: 2px;
    left: 2px;
    transition: transform 0.3s;
}

input:checked + .switch {
    background: #667eea;
}

input:checked + .switch:before {
    transform: translateX(26px);
}

.setting-description {
    margin-left: 65px;
    color: #666;
    font-size: 0.9rem;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 30px;
}

@media (max-width: 768px) {
    .profile-pic-section {
        flex-direction: column;
        text-align: center;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions button,
    .form-actions a {
        width: 100%;
        text-align: center;
    }
}
</style>

<?php include 'includes/footer.php'; ?>