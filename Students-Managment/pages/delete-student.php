<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$deleteId = isset($_GET['delete_id']) && is_numeric($_GET['delete_id']) ? (int) $_GET['delete_id'] : 0;
if ($deleteId <= 0) {
    header('Location: students.php');
    exit;
}

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_error) {
    header('Location: students.php');
    exit;
}

$deleteUserSql = 'DELETE users FROM users JOIN students ON users.id = students.user_id WHERE students.id = ?';
if ($stmt = $mysqli->prepare($deleteUserSql)) {
    $stmt->bind_param('i', $deleteId);
    $stmt->execute();
    $stmt->close();
}

$mysqli->close();
header('Location: students.php?deleted=1');
exit;
