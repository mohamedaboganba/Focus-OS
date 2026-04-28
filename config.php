<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'focus_os_db';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

session_start();
?>