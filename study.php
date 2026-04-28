<?php
include 'config.php';
include 'includes/auth.php';

$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

// Handle add subject
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_subject'])) {
    $name = mysqli_real_escape_string($conn, $_POST['subject_name']);
    $modules = (int)$_POST['modules_count'];
    mysqli_query($conn, "INSERT INTO study_subjects (user_id, name, modules_count) VALUES ($user_id, '$name', $modules)");
    header('Location: study.php');
    exit();
}

// Handle add note
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_note'])) {
    $subject_id = (int)$_POST['subject_id'];
    $title = mysqli_real_escape_string($conn, $_POST['note_title']);
    $content = mysqli_real_escape_string($conn, $_POST['note_content']);
    mysqli_query($conn, "INSERT INTO notes (user_id, subject_id, title, content) VALUES ($user_id, $subject_id, '$title', '$content')");
    header('Location: study.php');
    exit();
}

// Handle add task
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task'])) {
    $title = mysqli_real_escape_string($conn, $_POST['task_title']);
    $priority = $_POST['task_priority'];
    $duration = (int)$_POST['task_duration'];
    $due_date = $_POST['task_due_date'];
    $subject_id = !empty($_POST['task_subject_id']) ? (int)$_POST['task_subject_id'] : 'NULL';
    
    if ($subject_id === 'NULL') {
        $sql = "INSERT INTO tasks (user_id, title, priority, duration_minutes, due_date) 
                VALUES ($user_id, '$title', '$priority', $duration, '$due_date')";
    } else {
        $sql = "INSERT INTO tasks (user_id, title, priority, duration_minutes, due_date, subject_id) 
                VALUES ($user_id, '$title', '$priority', $duration, '$due_date', $subject_id)";
    }
    mysqli_query($conn, $sql);
    header('Location: study.php');
    exit();
}

// Handle delete task
if (isset($_GET['delete_task'])) {
    $task_id = (int)$_GET['delete_task'];
    mysqli_query($conn, "DELETE FROM tasks WHERE id=$task_id AND user_id=$user_id");
    header('Location: study.php');
    exit();
}

$subjects = mysqli_query($conn, "SELECT * FROM study_subjects WHERE user_id=$user_id");
$notes = mysqli_query($conn, "SELECT n.*, s.name as subject_name FROM notes n JOIN study_subjects s ON n.subject_id = s.id WHERE n.user_id=$user_id ORDER BY n.created_at DESC LIMIT 10");
$tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id ORDER BY FIELD(priority, 'High', 'Medium', 'Low'), due_date ASC");

$week_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$current_week_start = date('Y-m-d', strtotime('monday this week'));
$all_subjects = mysqli_query($conn, "SELECT id, name FROM study_subjects WHERE user_id=$user_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Study Workspace - Focus OS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .workspace-header { margin-bottom: 32px; }
        .workspace-tabs { display: flex; gap: 8px; margin-bottom: 32px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; }
        .tab-btn { background: transparent; border: none; color: #888; padding: 8px 20px; cursor: pointer; font-size: 16px; transition: all 0.2s; }
        .tab-btn.active { color: #a855f7; border-bottom: 2px solid #a855f7; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .subjects-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .subject-card { background: rgba(255,255,255,0.05); border-radius: 16px; padding: 20px; border: 1px solid rgba(255,255,255,0.1); transition: transform 0.2s; }
        .subject-card:hover { transform: translateY(-2px); border-color: rgba(168,85,247,0.3); }
        .subject-card h3 { margin-bottom: 16px; font-size: 18px; }
        .progress-bar { background: rgba(255,255,255,0.1); height: 8px; border-radius: 4px; margin: 16px 0; overflow: hidden; }
        .progress-fill { background: linear-gradient(90deg, #a855f7, #7c3aed); height: 100%; border-radius: 4px; transition: width 0.3s; }
        .subject-stats { display: flex; justify-content: space-between; font-size: 13px; color: #aaa; margin: 12px 0; }
        .btn-small { background: rgba(168,85,247,0.2); border: 1px solid #a855f7; color: #a855f7; padding: 6px 16px; border-radius: 20px; text-decoration: none; font-size: 12px; display: inline-block; margin-top: 8px; }
        .btn-small:hover { background: #a855f7; color: white; }
        .note-card { background: rgba(255,255,255,0.05); border-radius: 12px; padding: 16px; margin-bottom: 12px; cursor: pointer; }
        .note-meta { font-size: 12px; color: #888; margin-bottom: 8px; }
        .tasks-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
        .tasks-list { display: flex; flex-direction: column; gap: 12px; }
        .task-card { display: flex; align-items: center; gap: 16px; background: rgba(255,255,255,0.05); padding: 16px; border-radius: 12px; transition: all 0.2s; }
        .task-card:hover { background: rgba(255,255,255,0.08); }
        .task-card.completed .task-title { text-decoration: line-through; color: #666; }
        .task-info { flex: 1; }
        .task-title { font-size: 16px; margin-bottom: 6px; font-weight: 500; }
        .task-meta { display: flex; gap: 12px; font-size: 12px; color: #888; flex-wrap: wrap; }
        .priority-badge { padding: 2px 8px; border-radius: 20px; font-size: 10px; font-weight: bold; }
        .priority-badge.high { background: rgba(239,68,68,0.2); color: #ef4444; }
        .priority-badge.medium { background: rgba(245,158,11,0.2); color: #f59e0b; }
        .priority-badge.low { background: rgba(34,197,94,0.2); color: #22c55e; }
        .subject-badge { background: rgba(168,85,247,0.2); padding: 2px 8px; border-radius: 20px; font-size: 10px; color: #a855f7; }
        .task-actions .delete-btn { background: rgba(239,68,68,0.2); border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; color: #ef4444; text-decoration: none; font-size: 14px; }
        .task-checkbox { width: 20px; height: 20px; cursor: pointer; accent-color: #a855f7; }
        .planner-info { margin-bottom: 24px; }
        .week-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 12px; margin-bottom: 32px; overflow-x: auto; }
        .day-column { background: rgba(255,255,255,0.03); border-radius: 12px; padding: 12px; min-width: 140px; }
        .day-header { text-align: center; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .day-header strong { display: block; font-size: 14px; }
        .day-header span { font-size: 11px; color: #888; }
        .day-progress { font-size: 10px; color: #a855f7; margin-top: 6px; }
        .day-tasks { min-height: 200px; }
        .empty-day { text-align: center; font-size: 11px; color: #555; padding: 20px 0; }
        .planner-task { background: rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; margin-bottom: 8px; transition: all 0.2s; }
        .planner-task.completed { opacity: 0.5; }
        .planner-task.completed .planner-task-title { text-decoration: line-through; }
        .planner-task-title { font-size: 11px; font-weight: 500; margin-bottom: 4px; word-break: break-word; }
        .planner-task-meta { display: flex; gap: 6px; font-size: 9px; color: #888; }
        .planner-priority { padding: 1px 5px; border-radius: 10px; }
        .planner-priority.high { background: rgba(239,68,68,0.2); color: #ef4444; }
        .planner-priority.medium { background: rgba(245,158,11,0.2); color: #f59e0b; }
        .planner-priority.low { background: rgba(34,197,94,0.2); color: #22c55e; }
        .weekly-summary { background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(124,58,237,0.1)); border-radius: 16px; padding: 20px; border: 1px solid rgba(168,85,247,0.2); }
        .summary-stats { display: flex; justify-content: space-around; margin-bottom: 20px; }
        .summary-stat { text-align: center; }
        .stat-number { font-size: 28px; font-weight: bold; color: #a855f7; }
        .stat-label { font-size: 12px; color: #888; }
        .week-progress-bar { background: rgba(255,255,255,0.1); height: 8px; border-radius: 4px; overflow: hidden; }
        .week-progress-fill { background: linear-gradient(90deg, #a855f7, #7c3aed); height: 100%; border-radius: 4px; transition: width 0.5s; }
        .empty-state { text-align: center; padding: 60px 20px; color: #888; }
        .empty-icon { font-size: 48px; margin-bottom: 16px; }
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; z-index: 1000; display: none; }
        .modal-content { background: #1a1a2e; padding: 32px; border-radius: 20px; width: 500px; max-width: 90%; }
        .modal-content input, .modal-content select, .modal-content textarea { width: 100%; padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff; margin-bottom: 16px; }
        .modal-buttons { display: flex; gap: 12px; margin-top: 16px; }
        .btn-primary { background: linear-gradient(135deg, #a855f7, #7c3aed); color: white; border: none; padding: 12px 24px; border-radius: 40px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .btn-secondary { background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); padding: 12px 24px; border-radius: 40px; cursor: pointer; }
        .logout-item { margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .logout-item a { color: #ef4444 !important; }
        @media (max-width: 1000px) { .week-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (max-width: 700px) { .week-grid { grid-template-columns: repeat(2, 1fr); } }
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
                <li class="active"><a href="study.php">Study</a></li>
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
            <div class="workspace-header">
                <h2>Study Workspace</h2>
                <p>Structured learning environment</p>
            </div>
            
            <div class="workspace-tabs">
                <button class="tab-btn" data-tab="subjects">📚 Subjects</button>
                <button class="tab-btn" data-tab="notes">📝 Notes</button>
                <button class="tab-btn active" data-tab="tasks">✅ Tasks</button>
                <button class="tab-btn" data-tab="planner">📅 Planner</button>
            </div>
            
            <!-- Subjects Tab -->
            <div id="subjects" class="tab-content">
                <div class="subjects-grid">
                    <?php if(mysqli_num_rows($subjects) == 0): ?>
                        <div class="empty-state"><div class="empty-icon">📚</div><p>No subjects yet. Add your first subject!</p></div>
                    <?php else: ?>
                        <?php while($subject = mysqli_fetch_assoc($subjects)): 
                            $task_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, SUM(completed) as completed FROM tasks WHERE user_id=$user_id AND subject_id={$subject['id']}"));
                            $tasks_count = $task_stats['total'] ?? 0;
                            $completed_count_tasks = $task_stats['completed'] ?? 0;
                            $real_progress = $tasks_count > 0 ? round(($completed_count_tasks / $tasks_count) * 100) : 0;
                            mysqli_query($conn, "UPDATE study_subjects SET progress=$real_progress WHERE id={$subject['id']}");
                        ?>
                        <div class="subject-card">
                            <h3><?= htmlspecialchars($subject['name']) ?></h3>
                            <div class="progress-bar"><div class="progress-fill" style="width: <?= $real_progress ?>%"></div></div>
                            <div class="subject-stats"><span><?= $real_progress ?>% complete</span><span><?= $tasks_count ?> tasks</span></div>
                            <a href="?subject_id=<?= $subject['id'] ?>" class="btn-small">View Tasks</a>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
                <button class="btn-secondary" onclick="showAddSubject()">+ Add New Subject</button>
                
                <div id="addSubjectModal" class="modal" style="display:none">
                    <div class="modal-content">
                        <h3>📚 Add New Subject</h3>
                        <form method="POST">
                            <input type="text" name="subject_name" placeholder="Subject name (e.g., Computer Science)" required>
                            <input type="number" name="modules_count" placeholder="Number of modules" required>
                            <div class="modal-buttons"><button type="submit" name="add_subject" class="btn-primary">Create Subject</button><button type="button" class="btn-secondary" onclick="hideAddSubject()">Cancel</button></div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Notes Tab -->
            <div id="notes" class="tab-content">
                <div class="notes-list">
                    <?php if(mysqli_num_rows($notes) == 0): ?>
                        <div class="empty-state"><div class="empty-icon">📝</div><p>No notes yet. Add your first note!</p></div>
                    <?php else: ?>
                        <?php while($note = mysqli_fetch_assoc($notes)): ?>
                        <div class="note-card">
                            <div class="note-meta"><?= htmlspecialchars($note['subject_name']) ?> · <?= time_ago($note['created_at']) ?></div>
                            <h3><?= htmlspecialchars($note['title']) ?></h3>
                            <p><?= substr(htmlspecialchars($note['content']), 0, 150) ?>...</p>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
                <button class="btn-secondary" onclick="showAddNote()">+ Add New Note</button>
                
                <div id="addNoteModal" class="modal" style="display:none">
                    <div class="modal-content">
                        <h3>📝 Add New Note</h3>
                        <form method="POST">
                            <select name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php $subjects_reset = mysqli_query($conn, "SELECT * FROM study_subjects WHERE user_id=$user_id"); while($subj = mysqli_fetch_assoc($subjects_reset)): ?>
                                <option value="<?= $subj['id'] ?>"><?= htmlspecialchars($subj['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <input type="text" name="note_title" placeholder="Note title" required>
                            <textarea name="note_content" placeholder="Note content" rows="5" required></textarea>
                            <div class="modal-buttons"><button type="submit" name="add_note" class="btn-primary">Save Note</button><button type="button" class="btn-secondary" onclick="hideAddNote()">Cancel</button></div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Tasks Tab -->
            <div id="tasks" class="tab-content active">
                <div class="tasks-header">
                    <h3>All Tasks</h3>
                    <button class="btn-primary" onclick="showAddTask()">+ Add Task</button>
                </div>
                <div class="tasks-list">
                    <?php if(mysqli_num_rows($tasks) == 0): ?>
                        <div class="empty-state"><div class="empty-icon">✅</div><p>No tasks yet. Click "Add Task" to create one!</p></div>
                    <?php else: ?>
                        <?php while($task = mysqli_fetch_assoc($tasks)): 
                            $subject_name = '';
                            if($task['subject_id']) {
                                $subj = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM study_subjects WHERE id={$task['subject_id']}"));
                                $subject_name = $subj['name'] ?? '';
                            }
                        ?>
                        <div class="task-card <?= $task['completed'] ? 'completed' : '' ?>">
                            <input type="checkbox" class="task-checkbox" data-id="<?= $task['id'] ?>" <?= $task['completed'] ? 'checked' : '' ?>>
                            <div class="task-info">
                                <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                                <div class="task-meta">
                                    <span class="priority-badge <?= strtolower($task['priority']) ?>"><?= $task['priority'] ?></span>
                                    <span>⏱️ <?= $task['duration_minutes'] ?> min</span>
                                    <span>📅 <?= date('M d, Y', strtotime($task['due_date'])) ?></span>
                                    <?php if($subject_name): ?><span class="subject-badge">📚 <?= htmlspecialchars($subject_name) ?></span><?php endif; ?>
                                </div>
                            </div>
                            <div class="task-actions"><a href="?delete_task=<?= $task['id'] ?>" class="delete-btn" onclick="return confirm('Delete this task?')">🗑️</a></div>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Planner Tab -->
            <div id="planner" class="tab-content">
                <div class="planner-info"><h3>📅 Weekly Study Planner</h3><p>Plan your tasks for the week and track your progress</p></div>
                <div class="week-grid">
                    <?php foreach($week_days as $index => $day): 
                        $current_date = date('Y-m-d', strtotime($current_week_start . " +$index days"));
                        $day_tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id AND due_date='$current_date' ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
                        $day_completed = 0; $day_total = 0;
                        while($t = mysqli_fetch_assoc($day_tasks)) { $day_total++; if($t['completed']) $day_completed++; }
                        $day_tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id AND due_date='$current_date' ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
                    ?>
                    <div class="day-column">
                        <div class="day-header"><strong><?= $day ?></strong><span><?= date('d/m', strtotime($current_date)) ?></span><?php if($day_total > 0): ?><div class="day-progress"><?= $day_completed ?>/<?= $day_total ?> done</div><?php endif; ?></div>
                        <div class="day-tasks">
                            <?php if($day_total == 0): ?><div class="empty-day">✨ No tasks</div><?php else: ?><?php while($day_task = mysqli_fetch_assoc($day_tasks)): ?>
                                <div class="planner-task <?= $day_task['completed'] ? 'completed' : '' ?>">
                                    <div class="planner-task-title"><?= htmlspecialchars($day_task['title']) ?></div>
                                    <div class="planner-task-meta"><span><?= $day_task['duration_minutes'] ?>min</span><span class="planner-priority <?= strtolower($day_task['priority']) ?>"><?= $day_task['priority'] ?></span></div>
                                </div>
                            <?php endwhile; endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php
                $week_tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id AND due_date BETWEEN '$current_week_start' AND DATE_ADD('$current_week_start', INTERVAL 6 DAY)");
                $week_total = 0; $week_completed = 0;
                while($wt = mysqli_fetch_assoc($week_tasks)) { $week_total++; if($wt['completed']) $week_completed++; }
                $week_percent = $week_total > 0 ? round(($week_completed / $week_total) * 100) : 0;
                ?>
                <div class="weekly-summary">
                    <h4>Week Summary</h4>
                    <div class="summary-stats">
                        <div class="summary-stat"><div class="stat-number"><?= $week_total ?></div><div class="stat-label">Total Tasks</div></div>
                        <div class="summary-stat"><div class="stat-number"><?= $week_completed ?></div><div class="stat-label">Completed</div></div>
                        <div class="summary-stat"><div class="stat-number"><?= $week_percent ?>%</div><div class="stat-label">Completion Rate</div></div>
                    </div>
                    <div class="week-progress-bar"><div class="week-progress-fill" style="width: <?= $week_percent ?>%"></div></div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add Task Modal -->
    <div id="addTaskModal" class="modal" style="display:none">
        <div class="modal-content">
            <h3>➕ Add New Task</h3>
            <form method="POST">
                <input type="text" name="task_title" placeholder="Task title (e.g., Complete React module)" required>
                <select name="task_priority" required>
                    <option value="High">🔴 High Priority</option>
                    <option value="Medium">🟡 Medium Priority</option>
                    <option value="Low">🟢 Low Priority</option>
                </select>
                <input type="number" name="task_duration" placeholder="Duration (minutes)" required>
                <input type="date" name="task_due_date" value="<?= date('Y-m-d') ?>" required>
                <select name="task_subject_id">
                    <option value="">-- No Subject --</option>
                    <?php $subjects_dropdown = mysqli_query($conn, "SELECT id, name FROM study_subjects WHERE user_id=$user_id"); while($subj = mysqli_fetch_assoc($subjects_dropdown)): ?>
                    <option value="<?= $subj['id'] ?>">📚 <?= htmlspecialchars($subj['name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <div class="modal-buttons"><button type="submit" name="add_task" class="btn-primary">Save Task</button><button type="button" class="btn-secondary" onclick="hideAddTask()">Cancel</button></div>
            </form>
        </div>
    </div>
    
    <script>
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.dataset.tab;
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
    function showAddSubject() { document.getElementById('addSubjectModal').style.display = 'flex'; }
    function hideAddSubject() { document.getElementById('addSubjectModal').style.display = 'none'; }
    function showAddNote() { document.getElementById('addNoteModal').style.display = 'flex'; }
    function hideAddNote() { document.getElementById('addNoteModal').style.display = 'none'; }
    function showAddTask() { document.getElementById('addTaskModal').style.display = 'flex'; }
    function hideAddTask() { document.getElementById('addTaskModal').style.display = 'none'; }
    document.querySelectorAll('.task-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const taskId = this.dataset.id;
            const completed = this.checked ? 1 : 0;
            fetch('api/update_task.php', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'task_id=' + taskId + '&completed=' + completed })
            .then(response => response.json())
            .then(data => { if (data.success) { setTimeout(() => location.reload(), 300); } });
        });
    });
    window.onclick = function(event) { const modals = document.querySelectorAll('.modal'); modals.forEach(modal => { if (event.target == modal) { modal.style.display = 'none'; } }); }
    </script>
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
    return date('M d', $time);
}
?>