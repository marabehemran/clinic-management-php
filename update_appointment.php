<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !isset($_GET['status'])) {
    header("Location: admin.php");
    exit();
}

$appointmentId = (int) $_GET['id'];
$status = $_GET['status'];


$stmt = $conn->prepare("UPDATE Appointment SET Status = ? WHERE Appointment_ID = $appointmentId");
$stmt->bind_param("s", $status);
$stmt->execute();


header("Location: admin.php");
exit();
