<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['doctor_id'])) {
    header("Location: admin.php");
    exit();
}

$doctorId = (int)$_GET['doctor_id'];

$conn->query("
    DELETE FROM Medical_Record
    WHERE Appointment_ID IN (
        SELECT Appointment_ID
        FROM Appointment
        WHERE Doctor_ID = $doctorId
    )
");

$conn->query("
    DELETE FROM Payment
    WHERE Appointment_ID IN (
        SELECT Appointment_ID
        FROM Appointment
        WHERE Doctor_ID = $doctorId
    )
");

$conn->query("
    DELETE FROM Appointment
    WHERE Doctor_ID = $doctorId
");

$conn->query("
    DELETE FROM Doctor
    WHERE Doctor_ID = $doctorId
");

$conn->close();

header("Location: admin.php");
exit();
?>
