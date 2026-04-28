<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$duration = (int)$_POST['duration'];
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

mysqli_query($conn, "INSERT INTO focus_sessions (user_id, duration_minutes, session_date) VALUES ($user_id, $duration, '$today')");
mysqli_query($conn, "UPDATE users SET total_xp = total_xp + $duration WHERE id = $user_id");

$focus_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(duration_minutes) as total FROM focus_sessions WHERE user_id=$user_id AND session_date='$today'"));
$total_focus_today = $focus_today['total'] ?? 0;

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT daily_goal_minutes, last_streak_date, streak FROM users WHERE id=$user_id"));
$daily_goal = $user['daily_goal_minutes'] ?? 60;
$last_streak_date = $user['last_streak_date'];
$current_streak = $user['streak'] ?? 0;
$goal_achieved = ($total_focus_today >= $daily_goal);
$today_streak_not_given = ($last_streak_date != $today);

if ($goal_achieved && $today_streak_not_given) {
    $yesterday_focus = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(duration_minutes) as total FROM focus_sessions WHERE user_id=$user_id AND session_date='$yesterday'"));
    $yesterday_goal_achieved = ($yesterday_focus['total'] ?? 0) >= $daily_goal;
    
    if ($yesterday_goal_achieved || $last_streak_date == $yesterday) {
        $new_streak = $current_streak + 1;
    } else {
        $new_streak = 1;
    }
    mysqli_query($conn, "UPDATE users SET streak = $new_streak, last_streak_date = '$today' WHERE id = $user_id");
    $streak_percent = min(($new_streak / 30) * 100, 100);
    mysqli_query($conn, "UPDATE users SET consistency = $streak_percent WHERE id = $user_id");
}

$user_updated = mysqli_fetch_assoc(mysqli_query($conn, "SELECT streak FROM users WHERE id=$user_id"));
echo json_encode([
    'success' => true,
    'xp_earned' => $duration,
    'total_focus_today' => $total_focus_today,
    'daily_goal' => $daily_goal,
    'goal_achieved' => $goal_achieved,
    'streak' => $user_updated['streak'],
    'remaining_minutes' => max(0, $daily_goal - $total_focus_today)
]);
?>