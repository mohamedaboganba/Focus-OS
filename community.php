<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

if (isset($_GET['join_room'])) {
    $room_id = (int)$_GET['join_room'];
    mysqli_query($conn, "UPDATE rooms SET current_users = current_users + 1 WHERE id=$room_id");
    header('Location: focus.php?room=' . $room_id);
    exit();
}

$rooms = mysqli_query($conn, "SELECT * FROM rooms ORDER BY current_users DESC");
$active_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as count FROM focus_sessions WHERE session_date = CURDATE()"))['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Community - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .community-header { margin-bottom: 32px; }
        .active-users-badge { display: inline-block; background: rgba(168,85,247,0.2); padding: 8px 16px; border-radius: 40px; margin-top: 12px; font-size: 14px; }
        .room-filters { display: flex; gap: 12px; margin-bottom: 32px; flex-wrap: wrap; }
        .filter-btn { background: rgba(255,255,255,0.05); border: none; color: #aaa; padding: 8px 20px; border-radius: 40px; cursor: pointer; transition: all 0.2s; }
        .filter-btn.active, .filter-btn:hover { background: #a855f7; color: white; }
        .rooms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; margin-bottom: 48px; }
        .room-card { background: rgba(255,255,255,0.05); border-radius: 20px; padding: 24px; border: 1px solid rgba(255,255,255,0.1); transition: transform 0.2s; }
        .room-card:hover { transform: translateY(-4px); border-color: rgba(168,85,247,0.3); }
        .room-type { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; margin-bottom: 16px; }
        .room-type.study { background: rgba(59,130,246,0.2); color: #3b82f6; }
        .room-type.silent { background: rgba(107,114,128,0.2); color: #9ca3af; }
        .room-type.discussion { background: rgba(168,85,247,0.2); color: #a855f7; }
        .room-type.deep-work { background: rgba(239,68,68,0.2); color: #ef4444; }
        .room-stats { display: flex; justify-content: space-between; margin: 16px 0; font-size: 14px; color: #aaa; }
        .progress-bar { background: rgba(255,255,255,0.1); height: 6px; border-radius: 3px; overflow: hidden; margin: 12px 0; }
        .progress-fill { background: #a855f7; height: 100%; border-radius: 3px; }
        .join-btn { display: block; text-align: center; text-decoration: none; margin-top: 16px; background: linear-gradient(135deg, #a855f7, #7c3aed); color: white; border: none; padding: 10px; border-radius: 40px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .types-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px; }
        .type-card { background: rgba(255,255,255,0.03); padding: 16px; border-radius: 12px; text-align: center; }
        .type-card h4 { margin-bottom: 8px; }
        .type-card p { font-size: 12px; color: #888; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
    </style>
</head>
<body>
    <div class="app-container">
        <nav class="sidebar">
            <div class="logo">FOCUS OS</div>
            <div class="stats-mini"><div>Streak <span><?= $user['streak'] ?> days</span></div><div>Total XP <span><?= $user['total_xp'] ?></span></div></div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="study.php">Study</a></li>
                <li><a href="focus.php">Focus</a></li>
                <li class="active"><a href="community.php">Community</a></li>
                <li><a href="qa.php">Q&A</a></li>
                <li><a href="roadmap.php">Roadmap</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content">
            <div class="community-header">
                <h2>Community</h2>
                <p>Structured focus rooms and collaborative spaces</p>
                <div class="active-users-badge">👥 <?= number_format($active_users) ?> Active Users</div>
            </div>
            
            <div class="room-filters">
                <button class="filter-btn active" data-type="all">All Rooms</button>
                <button class="filter-btn" data-type="Study">📚 Study</button>
                <button class="filter-btn" data-type="Silent">🤫 Silent</button>
                <button class="filter-btn" data-type="Discussion">💬 Discussion</button>
                <button class="filter-btn" data-type="Deep Work">⚡ Deep Work</button>
            </div>
            
            <div class="rooms-grid">
                <?php while($room = mysqli_fetch_assoc($rooms)): ?>
                <div class="room-card" data-type="<?= $room['type'] ?>">
                    <div class="room-type <?= strtolower(str_replace(' ', '-', $room['type'])) ?>"><?= $room['type'] ?></div>
                    <h3><?= htmlspecialchars($room['name']) ?></h3>
                    <div class="room-stats"><span>👥 <?= $room['current_users'] ?>/<?= $room['max_users'] ?></span><span>⏱️ <?= $room['duration_hours'] ?>h</span></div>
                    <div class="progress-bar"><div class="progress-fill" style="width: <?= ($room['current_users'] / $room['max_users']) * 100 ?>%"></div></div>
                    <a href="?join_room=<?= $room['id'] ?>" class="join-btn">Join Room</a>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div class="room-types-info">
                <h3>Room Types</h3>
                <div class="types-grid">
                    <div class="type-card"><h4>Study Rooms</h4><p>Live focus sessions with structured learning</p></div>
                    <div class="type-card"><h4>Silent Rooms</h4><p>No chat, only presence and accountability</p></div>
                    <div class="type-card"><h4>Discussion</h4><p>Topic-based learning conversations</p></div>
                    <div class="type-card"><h4>Deep Work</h4><p>Extended focus sessions, 3+ hours</p></div>
                </div>
            </div>
        </main>
    </div>
    <script>
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const type = this.dataset.type;
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll('.room-card').forEach(card => {
                if (type === 'all' || card.dataset.type === type) { card.style.display = 'block'; }
                else { card.style.display = 'none'; }
            });
        });
    });
    </script>
</body>
</html>