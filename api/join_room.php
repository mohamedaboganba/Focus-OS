<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_id = (int)$_POST['room_id'];
    $room_check = mysqli_query($conn, "SELECT * FROM rooms WHERE id = $room_id");
    if (mysqli_num_rows($room_check) == 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Room not found']);
        exit();
    }
    $room = mysqli_fetch_assoc($room_check);
    if ($room['current_users'] >= $room['max_users']) {
        http_response_code(400);
        echo json_encode(['error' => 'Room is full']);
        exit();
    }
    mysqli_query($conn, "UPDATE rooms SET current_users = current_users + 1 WHERE id = $room_id");
    $duration = $room['duration_hours'] * 60;
    mysqli_query($conn, "INSERT INTO focus_sessions (user_id, duration_minutes, session_date) VALUES ($user_id, $duration, CURDATE())");
    $xp_earned = $duration;
    mysqli_query($conn, "UPDATE users SET total_xp = total_xp + $xp_earned WHERE id = $user_id");
    echo json_encode(['success' => true, 'room' => ['id' => $room['id'], 'name' => $room['name'], 'type' => $room['type'], 'duration_hours' => $room['duration_hours']], 'xp_earned' => $xp_earned]);
}
?>