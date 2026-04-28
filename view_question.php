<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$question_id = (int)$_GET['id'];

mysqli_query($conn, "UPDATE qa_questions SET views = views + 1 WHERE id = $question_id");

$question = mysqli_fetch_assoc(mysqli_query($conn, "SELECT q.*, u.fullname, u.avatar, u.discipline_level FROM qa_questions q JOIN users u ON q.user_id = u.id WHERE q.id = $question_id"));

if (!$question) { header('Location: qa.php'); exit(); }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['answer'])) {
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    mysqli_query($conn, "INSERT INTO qa_answers (question_id, user_id, content) VALUES ($question_id, $user_id, '$content')");
    header("Location: view_question.php?id=$question_id");
    exit();
}

$answers = mysqli_query($conn, "SELECT a.*, u.fullname, u.avatar, u.discipline_level FROM qa_answers a JOIN users u ON a.user_id = u.id WHERE a.question_id = $question_id ORDER BY a.votes DESC, a.created_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($question['title']) ?> - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .question-detail { max-width: 900px; margin: 0 auto; }
        .question-header { border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; margin-bottom: 24px; }
        .question-metadata { display: flex; gap: 20px; font-size: 13px; color: #888; margin-top: 12px; }
        .question-body { background: rgba(255,255,255,0.03); padding: 24px; border-radius: 12px; margin-bottom: 32px; }
        .answers-section { margin-bottom: 32px; }
        .answer-card { background: rgba(255,255,255,0.03); border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        .answer-meta { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .answer-date { font-size: 11px; color: #888; }
        .your-answer { background: rgba(255,255,255,0.03); border-radius: 12px; padding: 24px; }
        .your-answer textarea { width: 100%; margin-bottom: 16px; }
        .avatar-small { width: 40px; height: 40px; border-radius: 20px; object-fit: cover; }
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
            <div class="question-detail">
                <div class="question-header">
                    <h1><?= htmlspecialchars($question['title']) ?></h1>
                    <div class="question-tags"><?php foreach(explode(',', $question['tags']) as $tag): ?><span class="tag" style="background:rgba(168,85,247,0.2);padding:4px 10px;border-radius:12px;font-size:11px;color:#a855f7;margin-right:8px;"><?= htmlspecialchars(trim($tag)) ?></span><?php endforeach; ?></div>
                    <div class="question-metadata"><span>Asked by <?= htmlspecialchars($question['fullname']) ?></span><span><?= time_ago($question['created_at']) ?></span><span>👁️ <?= number_format($question['views']) ?> views</span></div>
                </div>
                <div class="question-body"><p><?= nl2br(htmlspecialchars($question['content'])) ?></p></div>
                
                <div class="answers-section"><h3><?= mysqli_num_rows($answers) ?> Answers</h3>
                    <?php while($answer = mysqli_fetch_assoc($answers)): ?>
                    <div class="answer-card"><div class="answer-meta"><img src="<?= $answer['avatar'] ?>" class="avatar-small"><div><strong><?= htmlspecialchars($answer['fullname']) ?></strong><div class="answer-date"><?= time_ago($answer['created_at']) ?></div></div></div><div class="answer-content"><?= nl2br(htmlspecialchars($answer['content'])) ?></div></div>
                    <?php endwhile; ?>
                </div>
                
                <div class="your-answer"><h3>Your Answer</h3><form method="POST"><textarea name="content" rows="6" placeholder="Write your answer here..." required></textarea><button type="submit" name="answer" class="btn-primary">Post Answer</button></form></div>
            </div>
        </main>
    </div>
</body>
</html>

<?php
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    if($diff < 60) return $diff . ' seconds ago';
    if($diff < 3600) return floor($diff/60) . ' minutes ago';
    if($diff < 86400) return floor($diff/3600) . ' hours ago';
    if($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M d, Y', $time);
}
?>