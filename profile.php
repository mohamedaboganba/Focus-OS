<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $discipline = $_POST['discipline_level'];
    $domain = $_POST['focus_domain'];
    $daily_goal = (int)$_POST['daily_goal_minutes'];
    
    $avatar_sql = "";
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['avatar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $filename);
            $target = "assets/uploads/avatars/" . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
                $avatar_sql = ", avatar='$target'";
            }
        }
    }
    
    $sql = "UPDATE users SET fullname='$fullname', discipline_level='$discipline', focus_domain='$domain', daily_goal_minutes=$daily_goal $avatar_sql WHERE id=$user_id";
    mysqli_query($conn, $sql);
    header('Location: profile.php');
    exit();
}

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
$completed_roadmaps = mysqli_query($conn, "SELECT COUNT(*) as count FROM user_roadmaps WHERE user_id=$user_id AND progress=100");
$completed_count = mysqli_fetch_assoc($completed_roadmaps)['count'];

$today = date('Y-m-d');
$focus_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(duration_minutes) as total FROM focus_sessions WHERE user_id=$user_id AND session_date='$today'"));
$total_focus_today = $focus_today['total'] ?? 0;
$daily_goal = $user['daily_goal_minutes'] ?? 60;
$goal_percent = $daily_goal > 0 ? min(($total_focus_today / $daily_goal) * 100, 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-header { text-align: center; margin-bottom: 40px; }
        .avatar-large img { width: 120px; height: 120px; border-radius: 60px; object-fit: cover; border: 3px solid #a855f7; }
        .profile-stats { display: flex; gap: 24px; justify-content: center; margin-bottom: 40px; }
        .stat-box { text-align: center; background: rgba(255,255,255,0.05); padding: 16px 24px; border-radius: 16px; }
        .stat-box .value { font-size: 32px; font-weight: bold; color: #a855f7; }
        .stat-box .label { font-size: 12px; color: #888; }
        .completed-roadmaps, .achievements, .edit-profile, .daily-goals { background: rgba(255,255,255,0.05); border-radius: 20px; padding: 24px; margin-bottom: 24px; }
        .completed-roadmaps h3, .achievements h3, .edit-profile h3, .daily-goals h3 { margin-bottom: 16px; }
        .roadmap-item { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .achievement-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; }
        .achievement { background: rgba(255,255,255,0.03); padding: 16px; border-radius: 12px; text-align: center; }
        .profile-form input, .profile-form select { margin-bottom: 16px; width: 100%; padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff; }
        .goal-progress-card { background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(124,58,237,0.1)); border-radius: 16px; padding: 16px; margin-bottom: 16px; border: 1px solid rgba(168,85,247,0.2); }
        .goal-progress-bar { background: rgba(255,255,255,0.1); height: 10px; border-radius: 5px; overflow: hidden; margin: 12px 0; }
        .goal-progress-fill { background: linear-gradient(90deg, #22c55e, #a855f7); height: 100%; border-radius: 5px; transition: width 0.5s; }
        .goal-stats { display: flex; justify-content: space-between; font-size: 14px; }
        .goal-achieved { color: #22c55e; margin-top: 8px; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
        .btn-primary { background: linear-gradient(135deg, #a855f7, #7c3aed); color: white; border: none; padding: 12px 24px; border-radius: 40px; font-size: 14px; font-weight: 600; cursor: pointer; width: 100%; }
    </style>
</head>
<body>
    <div class="app-container">
        <nav class="sidebar">
            <div class="logo">FOCUS OS</div>
            <div class="stats-mini">
                <div>Streak <span><?= $user['streak'] ?> days</span></div>
                <div>Total XP <span><?= number_format($user['total_xp']) ?></span></div>
            </div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="study.php">Study</a></li>
                <li><a href="focus.php">Focus</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="qa.php">Q&A</a></li>
                <li><a href="roadmap.php">Roadmap</a></li>
                <li class="active"><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content">
            <div class="profile-header">
                <div class="avatar-large">
                    <img src="<?= $user['avatar'] ?>" alt="Avatar" onerror="this.src='assets/uploads/avatars/default.png'">
                </div>
                <h2><?= htmlspecialchars($user['fullname']) ?></h2>
                <p><?= $user['email'] ?></p>
            </div>
            
            <div class="profile-stats">
                <div class="stat-box"><div class="value"><?= $user['consistency'] ?>%</div><div class="label">Consistency</div></div>
                <div class="stat-box"><div class="value"><?= $user['compliance'] ?>/100</div><div class="label">Compliance</div></div>
                <div class="stat-box"><div class="value"><?= $user['streak'] ?></div><div class="label">Day Streak</div></div>
            </div>
            
            <div class="daily-goals">
                <h3>🎯 Daily Focus Goal</h3>
                <p>Your streak increases when you reach your daily focus goal!</p>
                <div class="goal-progress-card">
                    <div class="goal-stats"><span>Today's Focus</span><span><strong><?= $total_focus_today ?></strong> / <?= $daily_goal ?> min</span></div>
                    <div class="goal-progress-bar"><div class="goal-progress-fill" style="width: <?= $goal_percent ?>%"></div></div>
                    <?php if($total_focus_today >= $daily_goal): ?>
                        <div class="goal-achieved">✅ Goal achieved! Your streak will increase today!</div>
                    <?php else: ?>
                        <div class="goal-remaining">⏳ Need <?= $daily_goal - $total_focus_today ?> more minutes</div>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="profile-form">
                    <h4>Set Your Daily Goal</h4>
                    <input type="number" name="daily_goal_minutes" value="<?= $daily_goal ?>" min="10" max="480" step="10">
                    <small>Recommended: 60-120 minutes per day</small>
                    <button type="submit" name="update_profile" class="btn-primary">Save Goal</button>
                </form>
            </div>
            
            <div class="completed-roadmaps">
                <h3>Completed Roadmaps</h3>
                <?php if($completed_count > 0): ?>
                    <div class="roadmap-item">React Fundamentals - 12 modules • Completed Mar 2026</div>
                    <div class="roadmap-item">JavaScript Deep Dive - 16 modules • Completed Feb 2026</div>
                <?php else: ?>
                    <p style="color:#888;">No completed roadmaps yet.</p>
                <?php endif; ?>
            </div>
            
            <div class="achievements">
                <h3>Achievements</h3>
                <div class="achievement-grid">
                    <div class="achievement">🏆 <?= $user['streak'] >= 7 ? '✅' : '🔒' ?> 7 Day Streak</div>
                    <div class="achievement">⭐ <?= $user['total_xp'] >= 1000 ? '✅' : '🔒' ?> 1000 XP</div>
                    <div class="achievement">📚 <?= $completed_count >= 1 ? '✅' : '🔒' ?> First Roadmap</div>
                    <div class="achievement">💬 Top Contributor</div>
                </div>
            </div>
            
            <div class="edit-profile">
                <h3>Edit Profile</h3>
                <form method="POST" enctype="multipart/form-data" class="profile-form">
                    <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                    <select name="discipline_level">
                        <option <?= $user['discipline_level'] == 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                        <option <?= $user['discipline_level'] == 'Medium' ? 'selected' : '' ?>>Medium</option>
                        <option <?= $user['discipline_level'] == 'Hardcore' ? 'selected' : '' ?>>Hardcore</option>
                    </select>
                    <select name="focus_domain">
                        <option <?= $user['focus_domain'] == 'Study' ? 'selected' : '' ?>>Study</option>
                        <option <?= $user['focus_domain'] == 'Programming' ? 'selected' : '' ?>>Programming</option>
                        <option <?= $user['focus_domain'] == 'Productivity' ? 'selected' : '' ?>>Productivity</option>
                        <option <?= $user['focus_domain'] == 'Self Discipline' ? 'selected' : '' ?>>Self Discipline</option>
                    </select>
                    <input type="file" name="avatar" accept="image/*">
                    <button type="submit" name="update_profile" class="btn-primary">Save Changes</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>