<?php
require_once 'config/database.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if(empty($username) || empty($password)) {
        $error = 'Please enter username and password';
    } else {
        // Get user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if($user && password_verify($password, $user['password'])) {
            // Check if account is active
            if($user['status'] !== 'active') {
                $error = 'Your account has been suspended. Please contact support.';
            } else {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['profile_pic'] = $user['profile_pic'];
                $_SESSION['role'] = $user['role'];
                
                // Update last login
                $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                
                // Remember me functionality
                if($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + (86400 * 30); // 30 days
                    
                    // Store token in database (create remember_tokens table if needed)
                    // For now, just set cookie
                    setcookie('remember_token', $token, $expiry, '/', '', false, true);
                    setcookie('remember_user', $user['id'], $expiry, '/', '', false, true);
                }
                
                // Redirect to intended page or home
                $redirect = $_SESSION['redirect_url'] ?? 'index.php';
                unset($_SESSION['redirect_url']);
                header('Location: ' . $redirect);
                exit();
            }
        } else {
            $error = 'Invalid username or password';
        }
    }
}

$page_title = 'Login';
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-sign-in-alt fa-3x"></i>
            <h1>Welcome Back</h1>
            <p>Sign in to continue to your account</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i> Username or Email
                </label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       placeholder="Enter your username or email"
                       autofocus
                       required>
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       placeholder="Enter your password"
                       required>
            </div>
            
            <div class="form-group form-flex">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember">
                    <span>Remember me</span>
                </label>
                
                <a href="forgot-password.php" class="forgot-link">
                    Forgot Password?
                </a>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>
        
        <div class="auth-footer">
            <p>Don't have an account? <a href="register.php">Create one now</a></p>
        </div>
        
        <div class="auth-alternatives">
            <p class="separator"><span>Or sign in with</span></p>
            <div class="social-auth">
                <a href="#" class="social-btn google" onclick="alert('Google login coming soon!')">
                    <i class="fab fa-google"></i> Google
                </a>
                <a href="#" class="social-btn github" onclick="alert('GitHub login coming soon!')">
                    <i class="fab fa-github"></i> GitHub
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>