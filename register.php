<?php
require_once 'config/database.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif(strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long';
    } elseif(strlen($username) > 50) {
        $error = 'Username cannot exceed 50 characters';
    } elseif(!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Username can only contain letters, numbers and underscores';
    } elseif($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif(strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif(strlen($password) > 255) {
        $error = 'Password is too long';
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if($stmt->fetch()) {
            $error = 'Username or email already exists';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, full_name, password, profile_pic, created_at) 
                VALUES (?, ?, ?, ?, 'uploads/default-profile.png', NOW())
            ");
            
            if($stmt->execute([$username, $email, $full_name, $hashed_password])) {
                $success = 'Registration successful! You can now login.';
                
                // Optional: Send welcome email
                // mail($email, "Welcome to My Blog", "Thank you for registering...");
                
                // Clear form
                $_POST = [];
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$page_title = 'Register';
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-user-plus fa-3x"></i>
            <h1>Create Account</h1>
            <p>Join our community of writers and readers</p>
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
                <a href="login.php" class="alert-link">Login here</a>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form" id="registerForm">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i> Username
                </label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       placeholder="Choose a username"
                       minlength="3"
                       maxlength="50"
                       pattern="[a-zA-Z0-9_]+"
                       title="Username can only contain letters, numbers and underscores"
                       required>
                <small class="form-text">Minimum 3 characters, letters, numbers and underscores only</small>
            </div>
            
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i> Email Address
                </label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                       placeholder="your@email.com"
                       required>
                <small class="form-text">We'll never share your email with anyone else</small>
            </div>
            
            <div class="form-group">
                <label for="full_name">
                    <i class="fas fa-id-card"></i> Full Name (Optional)
                </label>
                <input type="text" 
                       id="full_name" 
                       name="full_name" 
                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                       placeholder="Enter your full name">
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       placeholder="Create a password"
                       minlength="6"
                       required>
                <small class="form-text">Minimum 6 characters</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">
                    <i class="fas fa-lock"></i> Confirm Password
                </label>
                <input type="password" 
                       id="confirm_password" 
                       name="confirm_password" 
                       placeholder="Confirm your password"
                       required>
            </div>
            
            <div class="form-group terms">
                <label>
                    <input type="checkbox" name="terms" required>
                    I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                    <a href="privacy.php" target="_blank">Privacy Policy</a>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block" id="registerBtn">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>
        
        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
        
        <div class="auth-alternatives">
            <p class="separator"><span>Or register with</span></p>
            <div class="social-auth">
                <a href="#" class="social-btn google">
                    <i class="fab fa-google"></i> Google
                </a>
                <a href="#" class="social-btn github">
                    <i class="fab fa-github"></i> GitHub
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Client-side validation
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if(password !== confirm) {
        e.preventDefault();
        alert('Passwords do not match!');
    }
});

// Password strength indicator (optional)
document.getElementById('password')?.addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    // You can add visual indicator here
});

function checkPasswordStrength(password) {
    let strength = 0;
    if(password.length >= 6) strength++;
    if(password.match(/[a-z]+/)) strength++;
    if(password.match(/[A-Z]+/)) strength++;
    if(password.match(/[0-9]+/)) strength++;
    if(password.match(/[$@#&!]+/)) strength++;
    return strength;
}
</script>

<?php include 'includes/footer.php'; ?>