<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/' : '/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $db = Database::getInstance();
            $clientIP = getClientIP();
            
            if (!checkRateLimit($clientIP, 5, 300)) {
                $error = 'Too many login attempts. Please try again later.';
            } else {
                $user = $db->selectOne(
                    "SELECT * FROM users WHERE username = :username OR email = :username",
                    ['username' => $username]
                );
                
                if ($user) {
                    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                        $error = 'Account is temporarily locked. Please try again later.';
                    } elseif ($user['status'] !== 'active') {
                        $error = 'Your account is not active.';
                    } elseif (password_verify($password, $user['password'])) {
                        $db->update('users', [
                            'last_login' => date('Y-m-d H:i:s'),
                            'login_attempts' => 0,
                            'locked_until' => null
                        ], 'id = :id', ['id' => $user['id']]);
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_email'] = $user['email'];
                        
                        logAdminAction($user['id'], 'logged in', 'user', $user['id']);
                        
                        redirect($user['role'] === 'admin' ? '/admin/' : '/');
                    } else {
                        $attempts = $user['login_attempts'] + 1;
                        $updateData = ['login_attempts' => $attempts];
                        
                        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                            $updateData['locked_until'] = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
                            $error = 'Too many failed attempts. Account locked for 15 minutes.';
                        } else {
                            $error = 'Invalid credentials. ' . (MAX_LOGIN_ATTEMPTS - $attempts) . ' attempts remaining.';
                        }
                        
                        $db->update('users', $updateData, 'id = :id', ['id' => $user['id']]);
                    }
                } else {
                    $error = 'Invalid credentials.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="/" class="auth-logo">
                    <h1><?php echo SITE_NAME; ?></h1>
                </a>
                <h2>Welcome Back</h2>
                <p>Sign in to your account</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           required 
                           autofocus
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           required>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                    <a href="/forgot-password.php" class="forgot-link">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>
            
            <div class="auth-footer">
                <p>Don't have an account? <a href="/register.php">Sign up</a></p>
                <p><a href="/">← Back to home</a></p>
            </div>
        </div>
        
        <div class="auth-info">
            <h3>Default Admin Login:</h3>
            <p><strong>Username:</strong> admin</p>
            <p><strong>Password:</strong> admin123</p>
            <p class="warning">⚠️ Please change the default password after first login!</p>
        </div>
    </div>
</body>
</html>
