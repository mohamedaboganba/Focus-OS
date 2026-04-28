<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$task_id = (int)$_POST['task_id'];
$completed = (int)$_POST['completed'];
$user_id = $_SESSION['user_id'];

$check = mysqli_query($conn, "SELECT id, subject_id FROM tasks WHERE id=$task_id AND user_id=$user_id");
if (mysqli_num_rows($check) == 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$task = mysqli_fetch_assoc($check);
$subject_id = $task['subject_id'];

$sql = "UPDATE tasks SET completed=$completed WHERE id=$task_id";
mysqli_query($conn, $sql);

// Update subject progress if task is linked to a subject
if ($subject_id) {
    $task_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, SUM(completed) as completed FROM tasks WHERE user_id=$user_id AND subject_id=$subject_id"));
    $tasks_count = $task_stats['total'] ?? 0;
    $completed_count = $task_stats['completed'] ?? 0;
    $progress = $tasks_count > 0 ? round(($completed_count / $tasks_count) * 100) : 0;
    mysqli_query($conn, "UPDATE study_subjects SET progress=$progress WHERE id=$subject_id AND user_id=$user_id");
}

echo json_encode(['success' => true]);
?>