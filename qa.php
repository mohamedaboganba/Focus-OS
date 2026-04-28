<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

$filter = $_GET['filter'] ?? 'newest';
$search = $_GET['search'] ?? '';

$order_by = match($filter) {
    'trending' => 'views DESC',
    'unanswered' => 'answers_count ASC',
    default => 'created_at DESC'
};

$where = $search ? "WHERE title LIKE '%$search%' OR content LIKE '%$search%'" : "";
$unanswered_filter = ($filter == 'unanswered') ? "HAVING answers_count = 0" : "";

$questions = mysqli_query($conn, "
    SELECT q.*, u.fullname, u.avatar, COUNT(a.id) as answers_count
    FROM qa_questions q 
    JOIN users u ON q.user_id = u.id 
    LEFT JOIN qa_answers a ON q.id = a.question_id 
    $where
    GROUP BY q.id
    $unanswered_filter
    ORDER BY $order_by
");

$total_questions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM qa_questions"))['count'];
$answered_percentage = mysqli_fetch_assoc(mysqli_query($conn, "SELECT (COUNT(DISTINCT q.id) / (SELECT COUNT(*) FROM qa_questions) * 100) as pct FROM qa_questions q JOIN qa_answers a ON q.id = a.question_id"))['pct'] ?? 0;

$top_contributors = mysqli_query($conn, "
    SELECT u.fullname, u.avatar, u.discipline_level, COUNT(a.id) as answers, SUM(a.votes) as reputation
    FROM users u
    JOIN qa_answers a ON u.id = a.user_id
    GROUP BY u.id
    ORDER BY answers DESC
    LIMIT 3
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Q&A System - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .qa-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
        .qa-sidebar { float: right; width: 280px; margin-left: 32px; margin-bottom: 32px; }
        .qa-main { overflow: hidden; }
        .community-stats, .top-contributors { background: rgba(255,255,255,0.05); border-radius: 16px; padding: 20px; margin-bottom: 24px; }
        .stat-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .contributor-card { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .avatar-small { width: 40px; height: 40px; border-radius: 20px; object-fit: cover; }
        .contributor-name { font-weight: bold; font-size: 14px; }
        .contributor-stats { font-size: 11px; color: #888; }
        .qa-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
        .search-box { display: flex; gap: 8px; flex: 1; max-width: 400px; }
        .search-box input { flex: 1; margin-bottom: 0; }
        .filter-buttons { display: flex; gap: 12px; }
        .filter-link { color: #aaa; text-decoration: none; padding: 6px 12px; border-radius: 20px; transition: all 0.2s; }
        .filter-link.active, .filter-link:hover { background: rgba(168,85,247,0.2); color: #a855f7; }
        .question-card { display: flex; gap: 16px; background: rgba(255,255,255,0.03); border-radius: 12px; padding: 20px; margin-bottom: 12px; transition: all 0.2s; }
        .question-card:hover { background: rgba(255,255,255,0.05); }
        .question-votes { text-align: center; min-width: 60px; }
        .vote-count { font-size: 20px; font-weight: bold; }
        .vote-label { font-size: 11px; color: #888; }
        .question-title { font-size: 18px; font-weight: bold; color: white; text-decoration: none; margin-bottom: 8px; display: inline-block; }
        .question-title:hover { color: #a855f7; }
        .question-tags { display: flex; gap: 8px; flex-wrap: wrap; }
        .tag { background: rgba(168,85,247,0.2); padding: 4px 10px; border-radius: 12px; font-size: 11px; color: #a855f7; }
        .question-stats { display: flex; gap: 16px; font-size: 12px; color: #888; margin-top: 12px; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
        @media (max-width: 900px) { .qa-sidebar { float: none; width: 100%; margin-left: 0; } }
    </style>
</head>
<body>
    <div class="app-container">
        <nav class="sidebar">
            <div class="logo">FOCUS OS</div>
            <div class="stats-mini"><div>Streak <span><?= $user['streak'] ?> days</span></div><div>Total XP <span><?= number_format($user['total_xp']) ?></span></div></div>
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
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content">
            <div class="qa-header"><div><h2>Q&A System</h2><p>Knowledge-driven community support</p></div><a href="ask_question.php" class="btn-primary">Ask Question</a></div>
            
            <div class="qa-sidebar">
                <div class="community-stats"><h3>Community Stats</h3><div class="stat-item"><span>Total Questions:</span><strong><?= number_format($total_questions) ?></strong></div><div class="stat-item"><span>Answered:</span><strong><?= round($answered_percentage) ?>%</strong></div><div class="stat-item"><span>Avg Response Time:</span><strong>2.4h</strong></div></div>
                <div class="top-contributors"><h3>Top Contributors</h3><?php while($contributor = mysqli_fetch_assoc($top_contributors)): ?><div class="contributor-card"><img src="<?= $contributor['avatar'] ?>" class="avatar-small"><div><div class="contributor-name"><?= htmlspecialchars($contributor['fullname']) ?></div><div class="contributor-stats"><?= number_format($contributor['reputation']) ?> reputation</div></div></div><?php endwhile; ?></div>
            </div>
            
            <div class="qa-main">
                <div class="qa-controls">
                    <form method="GET" class="search-box"><input type="text" name="search" placeholder="Search questions..." value="<?= htmlspecialchars($search) ?>"><button type="submit">🔍</button></form>
                    <div class="filter-buttons"><a href="?filter=newest" class="filter-link <?= $filter == 'newest' ? 'active' : '' ?>">Newest</a><a href="?filter=trending" class="filter-link <?= $filter == 'trending' ? 'active' : '' ?>">Trending</a><a href="?filter=unanswered" class="filter-link <?= $filter == 'unanswered' ? 'active' : '' ?>">Unanswered</a></div>
                </div>
                <div class="questions-list">
                    <?php while($question = mysqli_fetch_assoc($questions)): ?>
                    <div class="question-card"><div class="question-votes"><div class="vote-count"><?= $question['views'] ?></div><div class="vote-label">views</div></div><div class="question-content"><a href="view_question.php?id=<?= $question['id'] ?>" class="question-title"><?= htmlspecialchars($question['title']) ?></a><div class="question-meta"><div class="question-tags"><?php foreach(explode(',', $question['tags']) as $tag): ?><span class="tag"><?= htmlspecialchars(trim($tag)) ?></span><?php endforeach; ?></div><div class="question-stats"><span>💬 <?= $question['answers_count'] ?> answers</span><span>👤 <?= htmlspecialchars($question['fullname']) ?></span><span>⏱️ <?= time_ago($question['created_at']) ?></span></div></div></div></div>
                    <?php endwhile; ?>
                </div>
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
    if($diff < 60) return $diff . 's ago';
    if($diff < 3600) return floor($diff/60) . 'm ago';
    if($diff < 86400) return floor($diff/3600) . 'h ago';
    if($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M d', $time);
}
?>