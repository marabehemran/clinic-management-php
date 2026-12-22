<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['user_id'])) {
    header("Location: admin.php");
    exit();
}

$userId = (int) $_GET['user_id'];

$conn->query("DELETE FROM `User` WHERE User_ID = $userId");

header("Location: admin.php");
exit();
