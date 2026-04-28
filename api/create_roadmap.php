<?php
include 'C:\xampp\htdocs\focus-project-test\config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$title = mysqli_real_escape_string($conn, $_POST['title']);
$description = mysqli_real_escape_string($conn, $_POST['description']);
$weeks = (int)$_POST['weeks'];
$modules = (int)$_POST['modules'];

$sql = "INSERT INTO roadmaps (title, description, weeks, modules_count, rating, students_count) VALUES ('$title', '$description', $weeks, $modules, 0.0, 0)";
if (mysqli_query($conn, $sql)) {
    $roadmap_id = mysqli_insert_id($conn);
    mysqli_query($conn, "INSERT INTO user_roadmaps (user_id, roadmap_id, progress) VALUES ($user_id, $roadmap_id, 0)");
}
header('Location: ../roadmap.php');
?> 