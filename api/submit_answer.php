<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['answer'])) {
    $question_id = (int)$_POST['question_id'];
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $question_check = mysqli_query($conn, "SELECT id FROM qa_questions WHERE id = $question_id");
    if (mysqli_num_rows($question_check) == 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Question not found']);
        exit();
    }
    $sql = "INSERT INTO qa_answers (question_id, user_id, content) VALUES ($question_id, $user_id, '$content')";
    if (mysqli_query($conn, $sql)) {
        mysqli_query($conn, "UPDATE users SET total_xp = total_xp + 10 WHERE id = $user_id");
        echo json_encode(['success' => true, 'xp_earned' => 10]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['vote'])) {
    $answer_id = (int)$_POST['answer_id'];
    $vote_type = $_POST['vote'] == 'up' ? 1 : -1;
    $sql = "UPDATE qa_answers SET votes = votes + $vote_type WHERE id = $answer_id";
    if (mysqli_query($conn, $sql)) {
        mysqli_query($conn, "UPDATE users SET total_xp = total_xp + 2 WHERE id = $user_id");
        echo json_encode(['success' => true, 'xp_earned' => 2]);
    }
}
?>