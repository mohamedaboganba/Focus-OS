<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

if (isset($_GET['start_roadmap'])) {
    $roadmap_id = (int)$_GET['start_roadmap'];
    $check = mysqli_query($conn, "SELECT id FROM user_roadmaps WHERE user_id=$user_id AND roadmap_id=$roadmap_id");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO user_roadmaps (user_id, roadmap_id, progress, started_at) VALUES ($user_id, $roadmap_id, 0, CURDATE())");
    }
    header('Location: roadmap.php');
    exit();
}

$user_roadmaps = mysqli_query($conn, "SELECT ur.*, r.title, r.description, r.weeks, r.modules_count, r.rating, r.students_count FROM user_roadmaps ur JOIN roadmaps r ON ur.roadmap_id = r.id WHERE ur.user_id = $user_id");
$featured_roadmaps = mysqli_query($conn, "SELECT * FROM roadmaps ORDER BY students_count DESC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Learning Roadmaps - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .roadmap-header { margin-bottom: 32px; }
        .roadmap-layout { display: flex; gap: 32px; }
        .roadmap-sidebar { width: 280px; flex-shrink: 0; }
        .roadmap-main { flex: 1; }
        .roadmap-features { background: rgba(255,255,255,0.05); border-radius: 16px; padding: 20px; margin-bottom: 24px; }
        .roadmap-features h3 { margin-bottom: 16px; font-size: 18px; }
        .roadmap-features ul { list-style: none; }
        .roadmap-features li { padding: 10px 0; color: #aaa; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .create-btn { width: 100%; }
        .section-title { font-size: 20px; margin-bottom: 20px; margin-top: 0; }
        .roadmaps-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; margin-bottom: 48px; }
        .roadmap-card { background: rgba(255,255,255,0.05); border-radius: 20px; padding: 24px; border: 1px solid rgba(255,255,255,0.1); position: relative; transition: transform 0.2s; }
        .roadmap-card:hover { transform: translateY(-4px); border-color: rgba(168,85,247,0.3); }
        .roadmap-rating { position: absolute; top: 20px; right: 20px; background: rgba(0,0,0,0.5); padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .roadmap-card h3 { font-size: 18px; margin-bottom: 10px; padding-right: 50px; }
        .roadmap-card p { font-size: 14px; color: #aaa; margin-bottom: 16px; line-height: 1.5; }
        .roadmap-stats { display: flex; gap: 12px; margin: 16px 0; font-size: 12px; color: #aaa; flex-wrap: wrap; }
        .roadmap-stats span { background: rgba(255,255,255,0.05); padding: 4px 10px; border-radius: 20px; }
        .progress-bar { background: rgba(255,255,255,0.1); height: 8px; border-radius: 4px; margin: 16px 0; overflow: hidden; }
        .progress-fill { background: linear-gradient(90deg, #a855f7, #7c3aed); height: 100%; border-radius: 4px; transition: width 0.3s; }
        .roadmap-progress-text { font-size: 12px; color: #a855f7; margin: 8px 0; text-align: right; }
        .roadmap-btn { display: block; text-align: center; text-decoration: none; margin-top: 16px; }
        .my-roadmaps { background: rgba(255,255,255,0.03); border-radius: 20px; padding: 24px; }
        .user-roadmap-card { display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.05); border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .roadmap-info { flex: 1; }
        .roadmap-info h4 { margin-bottom: 8px; font-size: 16px; }
        .roadmap-meta { display: flex; gap: 16px; font-size: 12px; color: #888; margin: 8px 0; }
        .user-roadmap-progress { font-size: 24px; font-weight: bold; color: #a855f7; margin-left: 16px; }
        .empty-state { text-align: center; padding: 60px 20px; color: #888; }
        .empty-state-icon { font-size: 48px; margin-bottom: 16px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: #1a1a2e; padding: 32px; border-radius: 20px; width: 500px; max-width: 90%; }
        .modal-content input, .modal-content textarea { width: 100%; margin-bottom: 16px; }
        .modal-buttons { display: flex; gap: 12px; margin-top: 16px; }
        .btn-primary { background: linear-gradient(135deg, #a855f7, #7c3aed); color: white; border: none; padding: 12px 24px; border-radius: 40px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .btn-secondary { background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); padding: 12px 24px; border-radius: 40px; cursor: pointer; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
        @media (max-width: 900px) { .roadmap-layout { flex-direction: column; } .roadmap-sidebar { width: 100%; } }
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
                <li><a href="qa.php">Q&A</a></li>
                <li class="active"><a href="roadmap.php">Roadmap</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content">
            <div class="roadmap-header"><h2>Learning Roadmaps</h2><p>Structured learning paths created by experts</p></div>
            
            <div class="roadmap-layout">
                <div class="roadmap-sidebar">
                    <div class="roadmap-features"><h3>Roadmap Features</h3><ul><li>✅ Auto-convert to tasks</li><li>✅ Track progress & streaks</li><li>✅ Expert-curated content</li><li>✅ Community rankings</li></ul></div>
                    <button class="btn-primary create-btn" onclick="showCreateRoadmap()">+ Create Custom Roadmap</button>
                </div>
                
                <div class="roadmap-main">
                    <h3 class="section-title">Featured Roadmaps</h3>
                    <?php if(mysqli_num_rows($featured_roadmaps) == 0): ?>
                        <div class="empty-state"><div class="empty-state-icon">🗺️</div><p>No roadmaps available yet.</p></div>
                    <?php else: ?>
                        <div class="roadmaps-grid">
                            <?php while($roadmap = mysqli_fetch_assoc($featured_roadmaps)): 
                                $user_progress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT progress FROM user_roadmaps WHERE user_id=$user_id AND roadmap_id={$roadmap['id']}"));
                                $progress = $user_progress['progress'] ?? 0;
                            ?>
                            <div class="roadmap-card"><div class="roadmap-rating">⭐ <?= $roadmap['rating'] ?></div><h3><?= htmlspecialchars($roadmap['title']) ?></h3><p><?= htmlspecialchars($roadmap['description']) ?></p><div class="roadmap-stats"><span>🎓 <?= number_format($roadmap['students_count']) ?> students</span><span>⏱️ <?= $roadmap['weeks'] ?> weeks</span><span>📚 <?= $roadmap['modules_count'] ?> modules</span></div><?php if($progress > 0): ?><div class="progress-bar"><div class="progress-fill" style="width: <?= $progress ?>%"></div></div><div class="roadmap-progress-text"><?= $progress ?>% complete</div><?php endif; ?><a href="?start_roadmap=<?= $roadmap['id'] ?>" class="btn-primary roadmap-btn"><?= $progress > 0 ? 'Continue Roadmap' : 'Start Roadmap' ?></a></div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                    
                    <h3 class="section-title">My Roadmaps</h3>
                    <?php if(mysqli_num_rows($user_roadmaps) == 0): ?>
                        <div class="empty-state"><div class="empty-state-icon">📋</div><p>You haven't started any roadmaps yet.</p><p>Choose one from the featured section above!</p></div>
                    <?php else: ?>
                        <div class="my-roadmaps">
                            <?php while($ur = mysqli_fetch_assoc($user_roadmaps)): ?>
                            <div class="user-roadmap-card"><div class="roadmap-info"><h4><?= htmlspecialchars($ur['title']) ?></h4><div class="roadmap-meta"><span>Started: <?= date('M d, Y', strtotime($ur['started_at'])) ?></span><span><?= $ur['modules_count'] ?> modules total</span></div><div class="progress-bar"><div class="progress-fill" style="width: <?= $ur['progress'] ?>%"></div></div></div><div class="user-roadmap-progress"><?= $ur['progress'] ?>%</div></div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <div id="createRoadmapModal" class="modal"><div class="modal-content"><h3>➕ Create Custom Roadmap</h3><form method="POST" action="api/create_roadmap.php"><input type="text" name="title" placeholder="Roadmap title" required><textarea name="description" placeholder="Description" rows="3" required></textarea><input type="number" name="weeks" placeholder="Weeks to complete" required><input type="number" name="modules" placeholder="Number of modules" required><div class="modal-buttons"><button type="submit" class="btn-primary">Create Roadmap</button><button type="button" class="btn-secondary" onclick="hideCreateRoadmap()">Cancel</button></div></form></div></div>
    
    <script>
    function showCreateRoadmap() { document.getElementById('createRoadmapModal').style.display = 'flex'; }
    function hideCreateRoadmap() { document.getElementById('createRoadmapModal').style.display = 'none'; }
    window.onclick = function(event) { const modal = document.getElementById('createRoadmapModal'); if (event.target == modal) { modal.style.display = 'none'; } }
    </script>
</body>
</html>