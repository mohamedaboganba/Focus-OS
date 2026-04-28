<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

$tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id=$user_id AND due_date='$today'");
$total_tasks = mysqli_num_rows($tasks);
$completed_count = 0;
while($task = mysqli_fetch_assoc($tasks)) {
    if($task['completed']) $completed_count++;
}

echo json_encode([
    'success' => true,
    'total_tasks' => $total_tasks,
    'completed_count' => $completed_count
]);
?>