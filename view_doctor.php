<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}


$doctorId = (int) $_GET['doctor_id'];

$sql = "
SELECT 
    Doctor.Doctor_ID,
    Doctor.Specialty,
    Doctor.Years_Of_Experience,
    Person.First_Name,
    Person.Last_Name,
    Person.Email,
    Person.Phone,
    Person.Address
FROM Doctor,
     Person
WHERE Doctor.Person_ID = Person.Person_ID
  AND Doctor.Doctor_ID = $doctorId;

";

$doctorResult = $conn->query($sql);
$doctor = $doctorResult->fetch_assoc();

if (!$doctor) {
    echo "Doctor not found.";
    exit();
}

$sql2 = "
SELECT 
    Appointment.Appointment_ID,
    Appointment.Appointment_Date,
    Appointment.Status,
    Person.First_Name AS PatFirst,
    Person.Last_Name  AS PatLast
FROM Appointment,
     Patient,
     Person
WHERE Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID = Person.Person_ID
  AND Appointment.Doctor_ID = $doctorId
ORDER BY Appointment.Appointment_Date DESC;

";

$appointments = $conn->query($sql2);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard (Admin View)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container py-4">
        <a href="admin.php" class="btn btn-secondary mb-3">&laquo; Back to Admin</a>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    Doctor Dashboard -
                    Dr. <?php echo $doctor['First_Name'] . ' ' . $doctor['Last_Name']; ?>
                </h5>
            </div>
            <div class="card-body">
                <p><strong>Specialty:</strong> <?php echo $doctor['Specialty']; ?></p>
                <p><strong>Years of Experience:</strong> <?php echo $doctor['Years_Of_Experience']; ?></p>
                <p><strong>Email:</strong> <?php echo $doctor['Email']; ?></p>
                <p><strong>Phone:</strong> <?php echo $doctor['Phone']; ?></p>
                <p><strong>Address:</strong> <?php echo $doctor['Address']; ?></p>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h5 class="mb-0">Appointments</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($appointments->num_rows == 0) {
                                echo "<tr><td colspan='4' class='text-center text-muted'>No appointments found for this doctor. </td></tr> ";
                            } else {

                                while ($row = $appointments->fetch_assoc()) {

                                    $id = $row['Appointment_ID'];
                                    $name = $row['PatFirst'] . ' ' . $row['PatLast'];
                                    $date = $row['Appointment_Date'];
                                    $status = $row['Status'];
                                    echo "<tr>
                                                <td>$id</td>
                                                <td>$name</td>
                                                <td>$date</td>
                                                <td>$status</td>
                                            </tr>";
                                }
                            }
                            ?>
                        </tbody>

                    </table>
                </div>
            </div>
        </div>

    </div>

</body>

</html>