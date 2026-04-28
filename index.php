<?php
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $focus_domain = $_POST['focus_domain'];
    $discipline_level = $_POST['discipline_level'];
    
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Email already exists! Please login.";
    } else {
        $sql = "INSERT INTO users (fullname, email, password, focus_domain, discipline_level) 
                VALUES ('$fullname', '$email', '$password', '$focus_domain', '$discipline_level')";
        
        if (mysqli_query($conn, $sql)) {
            $_SESSION['user_id'] = mysqli_insert_id($conn);
            header('Location: dashboard.php');
            exit();
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Focus OS - Rebuild Your Focus</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="onboarding">
    <div class="onboarding-container">
        <div class="logo">
            <h1>FOCUS OS</h1>
            <p>Rebuild your focus. Rebuild your mind.</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?= $error ?> <a href="login.php">Login here</a></div>
        <?php endif; ?>
        
        <form method="POST" class="onboarding-form">
            <div class="form-section">
                <h2>What's your primary goal?</h2>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="focus_domain" value="Study" required>
                        <h3>Study</h3>
                        <p>Academic learning & knowledge retention</p>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="focus_domain" value="Programming" required>
                        <h3>Programming</h3>
                        <p>Deep coding & technical mastery</p>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="focus_domain" value="Productivity" required>
                        <h3>Productivity</h3>
                        <p>Professional work & project completion</p>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="focus_domain" value="Self Discipline" required>
                        <h3>Self Discipline</h3>
                        <p>Mental strength & habit formation</p>
                    </label>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Choose your discipline level</h2>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="discipline_level" value="Beginner" required>
                        <h3>Beginner</h3>
                        <p>New to focus training. Gentle guidance & flexible structure.</p>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="discipline_level" value="Medium" required>
                        <h3>Medium</h3>
                        <p>Some experience with focus. Balanced discipline and support.</p>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="discipline_level" value="Hardcore" required>
                        <h3>Hardcore</h3>
                        <p>Maximum discipline. Strict accountability and minimal tolerance.</p>
                    </label>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Create your account</h2>
                <input type="text" name="fullname" placeholder="Full name" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            
            <button type="submit" class="btn-primary">Continue</button>
        </form>
        
        <div class="auth-links">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
    
    <style>
    .error-message {
        background: rgba(239, 68, 68, 0.2);
        border: 1px solid #ef4444;
        color: #ef4444;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
    }
    .error-message a { color: #ef4444; text-decoration: underline; }
    .auth-links { text-align: center; margin-top: 24px; color: #888; }
    .auth-links a { color: #a855f7; text-decoration: none; }
    .auth-links a:hover { text-decoration: underline; }
    .choice-card input { display: none; }
    .choice-card.selected { background: rgba(168, 85, 247, 0.2); border-color: #a855f7; }
    </style>
    
    <script>
    document.querySelectorAll('.choice-card').forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                const parent = this.parentElement;
                const siblings = parent.querySelectorAll('.choice-card');
                siblings.forEach(s => s.classList.remove('selected'));
                this.classList.add('selected');
            }
        });
    });
    </script>
</body>
</html>