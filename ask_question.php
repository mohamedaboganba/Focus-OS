<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $tags = mysqli_real_escape_string($conn, $_POST['tags']);
    
    $sql = "INSERT INTO qa_questions (user_id, title, content, tags) VALUES ($user_id, '$title', '$content', '$tags')";
    if (mysqli_query($conn, $sql)) {
        header('Location: qa.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ask Question - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .ask-question-container { max-width: 800px; margin: 0 auto; }
        .question-form input, .question-form textarea { margin-bottom: 20px; width: 100%; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
    </style>
</head>
<body>
    <div class="app-container">
        <nav class="sidebar">
            <div class="logo">FOCUS OS</div>
            <div class="stats-mini"><div>Streak <span>7 days</span></div><div>Total XP <span>2,840</span></div></div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="study.php">Study</a></li>
                <li><a href="focus.php">Focus</a></li>
                <li><a href="community.php">Community</a></li>
                <li class="active"><a href="qa.php">Q&A</a></li>
                <li><a href="roadmap.php">Roadmap</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </nav>
        
        <main class="main-content">
            <div class="ask-question-container">
                <h2>Ask a Question</h2>
                <form method="POST" class="question-form">
                    <input type="text" name="title" placeholder="Question title" required>
                    <textarea name="content" placeholder="Describe your question in detail..." rows="8" required></textarea>
                    <input type="text" name="tags" placeholder="Tags (comma separated, e.g., PHP, Database, React)" required>
                    <button type="submit" class="btn-primary">Post Question</button>
                    <a href="qa.php" class="btn-secondary">Cancel</a>
                </form>
            </div>
        </main>
    </div>
</body>
</html>