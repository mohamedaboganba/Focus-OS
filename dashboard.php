<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Focus stats
$focus_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(duration_minutes) as total FROM focus_sessions WHERE user_id=$user_id AND session_date='$today'"));
$focus_minutes = $focus_today['total'] ?? 0;
$focus_hours = floor($focus_minutes / 60);
$focus_remain_minutes = $focus_minutes % 60;

$focus_yesterday = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(duration_minutes) as total FROM focus_sessions WHERE user_id=$user_id AND session_date='$yesterday'"));
$focus_minutes_yesterday = $focus_yesterday['total'] ?? 0;

if ($focus_minutes_yesterday > 0) {
    $focus_change = round((($focus_minutes - $focus_minutes_yesterday) / $focus_minutes_yesterday) * 100);
} else {
    $focus_change = ($focus_minutes > 0) ? 100 : 0;
}

// Tasks stats
$tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id AND due_date='$today' ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
$total_tasks = mysqli_num_rows($tasks);
$completed_count = 0;
$tasks_result = [];
while($task = mysqli_fetch_assoc($tasks)) {
    if($task['completed']) $completed_count++;
    $tasks_result[] = $task;
}

$tasks_yesterday = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM tasks WHERE user_id=$user_id AND completed=1 AND due_date='$yesterday'"));
$tasks_yesterday_count = $tasks_yesterday['count'] ?? 0;
$tasks_change = ($completed_count - $tasks_yesterday_count);

if ($total_tasks > 0) {
    $consistency = round(($completed_count / $total_tasks) * 100);
} else {
    $consistency = $user['consistency'] ?? 0;
}

// Daily goal
$daily_goal = $user['daily_goal_minutes'] ?? 60;
$goal_percent = $daily_goal > 0 ? min(($focus_minutes / $daily_goal) * 100, 100) : 0;
$goal_achieved = $focus_minutes >= $daily_goal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .empty-tasks { text-align: center; padding: 40px 20px; }
        .empty-tasks-icon { font-size: 48px; margin-bottom: 16px; }
        .empty-tasks h4 { color: #fff; margin-bottom: 8px; }
        .empty-tasks p { color: #888; font-size: 14px; margin-bottom: 20px; }
        .empty-tasks .btn-small { background: rgba(168,85,247,0.2); border: 1px solid #a855f7; color: #a855f7; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-size: 14px; display: inline-block; }
        .empty-tasks .btn-small:hover { background: #a855f7; color: white; }
        .focus-metrics span { color: #22c55e; font-weight: bold; }
        .stat-trend.positive { color: #22c55e; }
        .stat-trend.negative { color: #ef4444; }
        .today-plan { background: rgba(255,255,255,0.05); border-radius: 20px; padding: 24px; margin-bottom: 24px; }
        .today-plan h3 { margin-bottom: 20px; font-size: 18px; }
        .task-item { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .task-item:last-child { border-bottom: none; }
        .task-left { display: flex; align-items: center; gap: 12px; flex: 1; }
        .task-left input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; accent-color: #a855f7; margin: 0; }
        .task-title { font-size: 16px; font-weight: 500; color: #fff; }
        .task-item.completed .task-title { text-decoration: line-through; color: #666; }
        .task-right { display: flex; align-items: center; gap: 16px; }
        .task-duration { font-size: 14px; color: #888; }
        .task-priority { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .task-priority.high { background: rgba(239,68,68,0.2); color: #ef4444; }
        .task-priority.medium { background: rgba(245,158,11,0.2); color: #f59e0b; }
        .task-priority.low { background: rgba(34,197,94,0.2); color: #22c55e; }
        .progress-text { margin-top: 16px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.1); text-align: right; font-size: 14px; color: #a855f7; font-weight: 500; }
        .daily-goal-card { background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(124,58,237,0.1)); border-radius: 20px; padding: 20px; margin-bottom: 24px; border: 1px solid rgba(168,85,247,0.2); }
        .goal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .goal-target { color: #a855f7; font-weight: bold; }
        .goal-progress-bar { background: rgba(255,255,255,0.1); height: 8px; border-radius: 4px; overflow: hidden; margin: 12px 0; }
        .goal-progress-fill { background: linear-gradient(90deg, #22c55e, #a855f7); height: 100%; border-radius: 4px; transition: width 0.5s; }
        .goal-stats { display: flex; justify-content: space-between; font-size: 13px; color: #aaa; }
        .goal-achieved { margin-top: 10px; color: #22c55e; font-size: 13px; }
        .goal-remaining { margin-top: 10px; color: #f59e0b; font-size: 13px; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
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
                <li class="active"><a href="dashboard.php">Dashboard</a></li>
                <li><a href="study.php">Study</a></li>
                <li><a href="focus.php">Focus</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="qa.php">Q&A</a></li>
                <li><a href="roadmap.php">Roadmap</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content">
            <div class="welcome-header">
                <h2>Welcome back, <?= htmlspecialchars($user['fullname']) ?></h2>
                <p><?= date('l, F j, Y') ?></p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= $focus_hours ?>h <?= $focus_remain_minutes ?>m</div>
                    <div class="stat-label">Today's Focus</div>
                    <div class="stat-trend <?= $focus_change >= 0 ? 'positive' : 'negative' ?>"><?= $focus_change >= 0 ? '+' : '' ?><?= $focus_change ?>%</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $completed_count ?></div>
                    <div class="stat-label">Tasks Completed</div>
                    <div class="stat-trend <?= $tasks_change >= 0 ? 'positive' : 'negative' ?>"><?= $tasks_change >= 0 ? '+' : '' ?><?= $tasks_change ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $consistency ?>%</div>
                    <div class="stat-label">Consistency</div>
                </div>
            </div>
            
            <div class="daily-goal-card">
                <div class="goal-header">
                    <h4>🎯 Today's Goal</h4>
                    <span class="goal-target"><?= $daily_goal ?> minutes</span>
                </div>
                <div class="goal-progress-bar">
                    <div class="goal-progress-fill" style="width: <?= $goal_percent ?>%"></div>
                </div>
                <div class="goal-stats">
                    <span>⏱️ <?= $focus_minutes ?> / <?= $daily_goal ?> minutes</span>
                    <span><?= round($goal_percent) ?>%</span>
                </div>
                <?php if($goal_achieved): ?>
                    <div class="goal-achieved">✅ Goal achieved! Your streak will increase today!</div>
                <?php else: ?>
                    <div class="goal-remaining">⏳ Need <?= $daily_goal - $focus_minutes ?> more minutes to reach your goal</div>
                <?php endif; ?>
            </div>
            
            <div class="focus-state">
                <h3>FOCUS STATE</h3>
                <p>You're in a strong focus state</p>
                <div class="focus-metrics">
                    <div>Attention Depth <span><?= $focus_minutes > 60 ? 'High' : ($focus_minutes > 30 ? 'Medium' : 'Low') ?></span></div>
                    <div>Distraction Resistance <span><?= $user['streak'] >= 7 ? 'Strong' : ($user['streak'] >= 3 ? 'Medium' : 'Building') ?></span></div>
                </div>
            </div>
            
            <div class="today-plan">
                <h3>Today's Plan</h3>
                <?php if (count($tasks_result) == 0): ?>
                    <div class="empty-tasks">
                        <div class="empty-tasks-icon">📋</div>
                        <h4>No tasks for today</h4>
                        <p>You don't have any tasks scheduled for today.</p>
                        <a href="study.php" class="btn-small">+ Add Tasks</a>
                    </div>
                <?php else: ?>
                    <?php foreach($tasks_result as $task): ?>
                    <div class="task-item <?= $task['completed'] ? 'completed' : '' ?>">
                        <div class="task-left">
                            <input type="checkbox" class="task-checkbox" data-id="<?= $task['id'] ?>" <?= $task['completed'] ? 'checked' : '' ?>>
                            <span class="task-title"><?= htmlspecialchars($task['title']) ?></span>
                        </div>
                        <div class="task-right">
                            <span class="task-duration"><?= $task['duration_minutes'] ?>min</span>
                            <span class="task-priority <?= strtolower($task['priority']) ?>"><?= $task['priority'] ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="progress-text"><?= $completed_count ?>/<?= $total_tasks ?> completed</div>
                <?php endif; ?>
            </div>
            
            <div class="quick-actions">
                <button onclick="location.href='focus.php'" class="btn-primary">Start Focus Session</button>
                <button onclick="location.href='study.php'" class="btn-secondary">Study Workspace</button>
                <button onclick="location.href='community.php'" class="btn-secondary">Join Room</button>
            </div>
            
            <div class="ai-insight">
                <h4>🤖 AI Insight</h4>
                <p>Your focus peaks between 9-11 AM. Consider scheduling your most demanding tasks during this window for optimal performance.</p>
            </div>
        </main>
    </div>
    
    <script>
    document.querySelectorAll('.task-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const taskId = this.dataset.id;
            const completed = this.checked ? 1 : 0;
            
            fetch('api/update_task.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'task_id=' + taskId + '&completed=' + completed
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });
    });
    </script>
</body>
</html>