<?php
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'Invalid email or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="onboarding">
    <div class="onboarding-container">
        <div class="logo">
            <h1>FOCUS OS</h1>
            <p>Rebuild your focus. Rebuild your mind.</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" class="login-form">
            <div class="form-section">
                <h2>Welcome Back</h2>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" class="btn-primary">Login</button>
            </div>
        </form>
        
        <div class="auth-links">
            <p>Don't have an account? <a href="index.php">Create one</a></p>
        </div>
    </div>
    
    <style>
    .login-form { max-width: 400px; margin: 0 auto; }
    .error-message { background: rgba(239,68,68,0.2); border: 1px solid #ef4444; color: #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    .auth-links { text-align: center; margin-top: 24px; color: #888; }
    .auth-links a { color: #a855f7; text-decoration: none; }
    </style>
</body>
</html>