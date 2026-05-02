<?php
include 'config.php';
include 'includes/auth.php';
$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Focus Session - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .timer-container { text-align: center; padding: 60px 20px; }
        .mode-buttons { display: flex; gap: 12px; justify-content: center; margin-bottom: 40px; }
        .mode { background: rgba(255,255,255,0.1); border: none; padding: 10px 24px; border-radius: 40px; color: #fff; cursor: pointer; }
        .mode.active { background: #a855f7; }
        .timer-display { font-size: 120px; font-weight: bold; font-family: monospace; margin-bottom: 40px; }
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
                <li class="active"><a href="focus.php">Focus</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="qa.php">Q&A</a></li>
                <li><a href="roadmap.php">Roadmap</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li class="logout-item"><a href="logout.php">🚪 Logout</a></li>
            </ul>
            <div class="discipline-badge">DISCIPLINE LEVEL<br><strong><?= $user['discipline_level'] ?></strong></div>
        </nav>
        
        <main class="main-content focus-main">
            <div class="timer-container">
                <div class="mode-buttons"><button class="mode active" data-mode="focus">Focus</button><button class="mode" data-mode="break">Break</button></div>
                <div class="timer-display" id="timer">55:00</div>
                <button class="btn-primary" id="startTimer">Start</button>
            </div>
        </main>
    </div>
    
    <script>
    let time = 55 * 60;
    let timerInterval = null;
    let isRunning = false;
    let isFocus = true;
    const timerDisplay = document.getElementById('timer');
    const startBtn = document.getElementById('startTimer');
    const modeBtns = document.querySelectorAll('.mode');
    function updateDisplay() { const minutes = Math.floor(time / 60); const seconds = time % 60; timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`; }
    function startTimer() { if (timerInterval) clearInterval(timerInterval); isRunning = true; timerInterval = setInterval(() => { if (time > 0) { time--; updateDisplay(); } else { clearInterval(timerInterval); isRunning = false; alert(isFocus ? 'Focus session complete! Time for a break.' : 'Break over! Back to focus.'); if (isFocus) { fetch('api/start_session.php', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'duration=55' }); } switchMode(); } }, 1000); }
    function switchMode() { isFocus = !isFocus; time = isFocus ? 55 * 60 : 10 * 60; updateDisplay(); modeBtns.forEach(btn => { btn.classList.toggle('active', (isFocus && btn.dataset.mode === 'focus') || (!isFocus && btn.dataset.mode === 'break')); }); if (isRunning) startTimer(); }
    startBtn.addEventListener('click', () => { if (isRunning) { clearInterval(timerInterval); isRunning = false; startBtn.textContent = 'Start'; } else { startTimer(); startBtn.textContent = 'Pause'; } });
    modeBtns.forEach(btn => { btn.addEventListener('click', () => { if (isRunning) { clearInterval(timerInterval); isRunning = false; startBtn.textContent = 'Start'; } isFocus = btn.dataset.mode === 'focus'; time = isFocus ? 55 * 60 : 10 * 60; updateDisplay(); modeBtns.forEach(b => b.classList.remove('active')); btn.classList.add('active'); }); });
    updateDisplay();
    </script>
</body>
</html>