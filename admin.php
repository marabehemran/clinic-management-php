<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

$personId = (int) $_SESSION['person_id'];

$profileMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {

    $firstName = trim($_POST['first_name']);
    $lastName  = trim($_POST['last_name']);
    $email     = trim($_POST['email'] );
    $phone     = trim($_POST['phone'] );
    $address   = trim($_POST['address'] );

 
$sql = "
UPDATE Person SET
    First_Name = ?,
    Last_Name  = ?,
    Email      = ?,
    Phone      = ?,
    Address    = ?
WHERE Person_ID = $personId
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $firstName, $lastName, $email, $phone, $address);
$stmt->execute();

$profileMessage = "The changes were saved successfully.";

}


$adminPerson = null;

$sqlAdmin = "
    SELECT 
        First_Name,
        Last_Name,
        Email,
        Phone,
        Address
    FROM Person
    WHERE Person_ID = $personId
";

$resultAdmin = $conn->query($sqlAdmin);

if ($resultAdmin && $resultAdmin->num_rows > 0) {
    $adminPerson = $resultAdmin->fetch_assoc();
}


$totalUsers    = 0;
$totalDoctors  = 0;
$totalPatients = 0;
$totalAppts    = 0;
$totalPayments = 0;

$row = $conn->query("SELECT COUNT(User_ID) FROM User")->fetch_row();
$totalUsers = $row[0];

$row = $conn->query("SELECT COUNT(Doctor_ID) FROM Doctor")->fetch_row();
$totalDoctors = $row[0];

$row = $conn->query("SELECT COUNT(Patient_ID) FROM Patient")->fetch_row();
$totalPatients = $row[0];

$row = $conn->query("SELECT COUNT(Appointment_ID) FROM Appointment")->fetch_row();
$totalAppts = $row[0];

$row = $conn->query("SELECT SUM(Amount) FROM Payment")->fetch_row();
$totalPayments = $row[0] ?? 0; 

$usersResult = $conn->query("
 SELECT 
    User.User_ID,
    User.Username,
    User.Role,
    User.Person_ID,
    Person.First_Name,
    Person.Last_Name
FROM User, Person
WHERE User.Person_ID = Person.Person_ID
ORDER BY User.User_ID;

");


$doctorsResult = $conn->query("
 SELECT 
    Doctor.Doctor_ID,
    Person.First_Name,
    Person.Last_Name,
    Doctor.Specialty,
    Doctor.Years_Of_Experience,
    Person.Phone
FROM Doctor, Person
WHERE Doctor.Person_ID = Person.Person_ID
ORDER BY Doctor.Doctor_ID;

");


$patientsResult = $conn->query("
SELECT
    Patient.Patient_ID,
    Person.First_Name,
    Person.Last_Name,
    Person.Gender,
    Patient.Blood_Type,
    Person.Phone
FROM Patient, Person
WHERE Patient.Person_ID = Person.Person_ID
ORDER BY Patient.Patient_ID;

");


$appointmentsResult = $conn->query("
  SELECT
    Appointment.Appointment_ID,
    PersonPat.First_Name AS PatFirst,
    PersonPat.Last_Name  AS PatLast,
    PersonDoc.First_Name AS DocFirst,
    PersonDoc.Last_Name  AS DocLast,
    Appointment.Appointment_Date,
    Appointment.Status
FROM Appointment,
     Patient,
     Person AS PersonPat,
     Doctor,
     Person AS PersonDoc
WHERE Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID     = PersonPat.Person_ID
  AND Appointment.Doctor_ID = Doctor.Doctor_ID
  AND Doctor.Person_ID      = PersonDoc.Person_ID
ORDER BY Appointment.Appointment_Date DESC;

");


$paymentsResult = $conn->query("
  SELECT
    Payment.Payment_ID,
    Payment.Appointment_ID,
    Payment.Payment_Date,
    Payment.Amount,
    Payment.Payment_Method
FROM Payment
ORDER BY Payment.Payment_Date DESC;

");


$recordsResult = $conn->query("
   SELECT 
    Medical_Record.Record_ID,
    Medical_Record.Record_Date,
    Medical_Record.Diagnosis,
    Appointment.Appointment_ID,
    PersonPat.First_Name AS PatFirst,
    PersonPat.Last_Name  AS PatLast,
    PersonDoc.First_Name AS DocFirst,
    PersonDoc.Last_Name  AS DocLast
FROM Medical_Record,
     Appointment,
     Patient,
     Person AS PersonPat,
     Doctor,
     Person AS PersonDoc
WHERE Medical_Record.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID = PersonPat.Person_ID
  AND Appointment.Doctor_ID = Doctor.Doctor_ID
  AND Doctor.Person_ID = PersonDoc.Person_ID
ORDER BY Medical_Record.Record_Date DESC;
");
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic | Admin Dashboard</title>

    <link rel="stylesheet" href="css/primary.css">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="css/normalize.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"  rel="stylesheet">
    <link rel="icon" type="image/png" href="images/logo.png">

    <style>
        body {
            background-color: #f6f7fb;
            font-family: 'Cairo', sans-serif;
        }
        .admin-main {
            margin-top: 90px;
            margin-bottom: 40px;
        }
    </style>
</head>
<body>

    <header>
        <div class="container d-flex align-items-center justify-content-between">
            <a href="index.html" class="logo d-flex align-items-center gap-2">
                <img src="images/logo-removebg-preview.png" alt="logo">
            </a>

            <i class="fas fa-bars d-lg-none d-md-none"></i>

            <nav class="d-none d-lg-block d-md-block">
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="#users">Users</a></li>
                    <li><a href="#doctors">Doctors</a></li>
                    <li><a href="#patients">Patients</a></li>
                    <li><a href="#appointments">Appointments</a></li>
                    <li><a href="#payments">Payments</a></li>
                </ul>
            </nav>

            <div class="user-info d-flex align-items-center gap-2">
                <span class="fw-semibold">
                    Admin
                </span>
                <a href="logout.php" class="btn btn-outline-danger rounded-pill px-3 py-1 fw-semibold">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <div class="admin-main">
        <div class="container">
            <div class="row align-items-center mb-4">
                <div class="col-lg-8 col-md-7 col-sm-12 mb-3 mb-md-0">
                    <h1 class="h3 fw-bold mb-2">Admin Control Panel </h1>
                    <p class="text-muted mb-0">
                        Manage users, doctors, patients, appointments, payments, and medical records of the clinic.
                    </p>
                </div>
                <div class="col-lg-4 col-md-5 col-sm-12 text-md-end">
                    <a href="#users" class="btn btn-primary me-2 mb-2">
                        <i class="fa-solid fa-user-plus me-1"></i> Add User
                    </a>
                    <a href="#reports" class="btn btn-outline-primary mb-2">
                        <i class="fa-solid fa-chart-column me-1"></i> Reports
                    </a>
                </div>
            </div>

            <div class="row">
              <div class="col-lg-3 col-md-4 col-sm-12 mb-4 mb-md-0">
    <div class="card shadow-sm border-0">
        <div class="list-group list-group-flush">

            <a href="#dashboard" class="list-group-item list-group-item-action active">
                <i class="fa-solid fa-gauge me-2"></i> Dashboard
            </a>

            <a href="#users" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-users-gear me-2"></i> Users
            </a>

            <a href="#doctors" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-user-doctor me-2"></i> Doctors
            </a>

            <a href="#patients" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-users me-2"></i> Patients
            </a>

            <a href="#appointments" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-calendar-days me-2"></i> Appointments
            </a>

            <a href="#payments" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-credit-card me-2"></i> Payments
            </a>

            <a href="#records" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-notes-medical me-2"></i> Medical Records
            </a>

            <a href="#profile" class="list-group-item list-group-item-action">
                <i class="fa-solid fa-user-gear me-2"></i> Profile
            </a>

        </div>
    </div>
</div>


                <div class="col-lg-9 col-md-8 col-sm-12">

                    <section id="dashboard" class="mb-4">
                        <div class="row g-3">
                            <div class="col-lg-3 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-users-gear"></i>
                                        </div>
                                        <div class="text-muted small">Total Users</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $totalUsers; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-user-doctor"></i>
                                        </div>
                                        <div class="text-muted small">Doctors</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $totalDoctors; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-users"></i>
                                        </div>
                                        <div class="text-muted small">Patients</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $totalPatients; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-credit-card"></i>
                                        </div>
                                        <div class="text-muted small">Total Payments</div>
                                        <div class="fs-5 fw-bold">
                                            $ <?php echo $totalPayments; ?>
                                        </div>
                                        <div class="small text-muted">
                                            Total Appointments: <?php echo $totalAppts; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    <section id="users" class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h4 fw-bold mb-0">Users</h2>
                            <a href="#" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-user-plus me-1"></i> Add User
                            </a>
                        </div>

                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>User_ID</th>
                                                <th>Username</th>
                                                <th>Role</th>
                                                <th>Person_ID</th>
                                                <th>Full Name</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            if ($usersResult->num_rows > 0) {
                                                while ($row = $usersResult->fetch_assoc()) {
                                                    echo "<tr>";
                                                    echo "<td>{$row['User_ID']}</td>";
                                                    echo "<td>" . $row['Username'] . "</td>";
                                                    echo "<td>" . $row['Role'] . "</td>";
                                                    echo "<td>{$row['Person_ID']}</td>";
                                                    echo "<td>" . $row['First_Name'] . ' ' . $row['Last_Name'] . "</td>";
                                                    echo " <td><a href='edit_user.php?user_id={$row['User_ID']}' class='btn btn-outline-primary btn-sm'>Edit</a>
                                                    <a href='delete_user.php?user_id={$row['User_ID']}' class='btn btn-outline-danger btn-sm' onclick=\"return confirm('Are you sure you want to delete this user?');\">Delete</a></td>";
                                                    echo "</tr>";
                                                }
                                                } 
                                                else {

                                                    echo "<tr><td colspan='6' class='text-center text-muted'>There are currently no users.</td></tr> ";
                                                }
                                            ?>
                                        </tbody>


                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="doctors" class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h4 fw-bold mb-0">Doctors</h2>
                            <a href="#" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-user-doctor me-1"></i> Add Doctor
                            </a>
                        </div>

                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Doctor_ID</th>
                                                <th>Name</th>
                                                <th>Specialty</th>
                                                <th>Years_Of_Experience</th>
                                                <th>Phone</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($doctorsResult->num_rows > 0) {
                                                while ($row = $doctorsResult->fetch_assoc()) {
                                                    echo "<tr>
                                                    <td>{$row['Doctor_ID']}</td>
                                                    <td>Dr. {$row['First_Name']} {$row['Last_Name']}</td>
                                                    <td>{$row['Specialty']}</td>
                                                    <td>{$row['Years_Of_Experience']}</td>
                                                    <td>{$row['Phone']}</td>
                                                    <td><a href='view_doctor.php?doctor_id={$row['Doctor_ID']}' class='btn btn-outline-primary btn-sm'>View Dashboard</a>
                                                        <a href='delete_doctor.php?doctor_id={$row['Doctor_ID']}' class='btn btn-outline-danger btn-sm' onclick=\"return confirm('Are you sure?');\">Delete</a>
                                                    </td>
                                                    </tr>";
                                                }
                                            } else {
                                                echo "<tr> <td colspan='6' class='text-center text-muted'>There are no doctors currently</td></tr>";
                                            }
                                            ?>
                                        </tbody>

                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>


                    <section id="patients" class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h4 fw-bold mb-0">Patients</h2>
                            <a href="#" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-user-plus me-1"></i> Add Patient
                            </a>
                        </div>

                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Patient_ID</th>
                                                <th>Name</th>
                                                <th>Gender</th>
                                                <th>Blood_Type</th>
                                                <th>Phone</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($patientsResult->num_rows > 0) {
                                                 while ($row = $patientsResult->fetch_assoc()) {
                                                    echo "<tr>";
                                                    echo "<td>" . $row['Patient_ID'] . "</td>";
                                                    echo "<td>" . $row['First_Name'] . " " . $row['Last_Name'] . "</td>";
                                                    echo "<td>" . $row['Gender'] . "</td>";
                                                    echo "<td>" . $row['Blood_Type'] . "</td>";
                                                    echo "<td>" . $row['Phone'] . "</td>";
                                                    echo "<td><a href='#appointments' class='btn btn-outline-primary btn-sm'>View Appointments</a>
                                                            <a href='#records' class='btn btn-outline-secondary btn-sm'>View Records</a> </td>";
                                                    echo "</tr>";
                                                }

                                            } else {
                                                    echo "<tr> <td colspan='6' class='text-center text-muted'> There are no patients</td> </tr>";
                                            }

                                            ?>
                                            </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="appointments" class="mb-4">
                        <h2 class="h4 fw-bold mb-3">Appointments</h2>
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Appointment_ID</th>
                                                <th>Patient</th>
                                                <th>Doctor</th>
                                                <th>Appointment_Date</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php 
                                        if ($appointmentsResult->num_rows > 0) {
                                            while ($row = $appointmentsResult->fetch_assoc()) {
                                                $statusClass = "text-bg-secondary";
                                                if ($row['Status'] === 'Confirmed') {
                                                    $statusClass = "text-bg-success";
                                                } elseif ($row['Status'] === 'Pending') {
                                                    $statusClass = "text-bg-warning";
                                                } elseif ($row['Status'] === 'Cancelled') {
                                                    $statusClass = "text-bg-danger";
                                                }
                                                echo "<tr>";
                                                echo "<td>" . $row['Appointment_ID'] . "</td>";
                                                echo "<td>" . $row['PatFirst'] . " " . $row['PatLast'] . "</td>";
                                                echo "<td>Dr. " . $row['DocFirst'] . " " . $row['DocLast'] . "</td>";
                                                echo "<td>" . $row['Appointment_Date'] . "</td>";
                                                echo "<td><span class='badge rounded-pill $statusClass'>  " . $row['Status'] . "</span></td>";
                                                echo "<td><a href='update_appointment.php?id={$row['Appointment_ID']}&status=Confirmed' class='btn btn-outline-success btn-sm'>Confirm</a>
                                                <a href='update_appointment.php?id={$row['Appointment_ID']}&status=Cancelled' class='btn btn-outline-danger btn-sm'>Cancel</a></td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='6' class='text-center text-muted'>There are no appointments currently</td> </tr> ";}
                                        ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="payments" class="mb-4">
                        <h2 class="h4 fw-bold mb-3">Payments</h2>
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Payment_ID</th>
                                                <th>Appointment_ID</th>
                                                <th>Payment_Date</th>
                                                <th>Amount</th>
                                                <th>Payment_Method</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        if ($paymentsResult->num_rows > 0) {
                                            while ($row = $paymentsResult->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td>" . $row['Payment_ID'] . "</td>";
                                                echo "<td>" . $row['Appointment_ID'] . "</td>";
                                                echo "<td>" . $row['Payment_Date'] . "</td>";
                                                echo "<td>$" . $row['Amount'] . "</td>";
                                                echo "<td>" . $row['Payment_Method'] . "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr>  <td colspan='5' class='text-center text-muted'>No payments have been recorded.</td></tr>";
                                        }
                                        ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                   <section id="records" class="mb-4">
                    <h2 class="h4 fw-bold mb-3">Medical Records</h2>
                    <?php
                    if ($recordsResult->num_rows > 0) {
                        while ($rec = $recordsResult->fetch_assoc()) {
                            echo "<div class='card shadow-sm border-0 mb-3'>
                                <div class='card-body'>
                                    <div class='d-flex justify-content-between align-items-center mb-1'>
                                        <h3 class='h6 fw-bold mb-0'> Record_ID: {$rec['Record_ID']} </h3>
                                        <span class='small text-muted'>Record_Date: {$rec['Record_Date']}</span>
                                    </div>
                                    <div class='small text-muted mb-2'>
                                        Patient: {$rec['PatFirst']} {$rec['PatLast']}
                                        | Doctor: Dr. {$rec['DocFirst']} {$rec['DocLast']}
                                        | Appointment_ID: {$rec['Appointment_ID']}
                                    </div>
                                    <p class='mb-1'><strong>Diagnosis:</strong>{$rec['Diagnosis']}</p>
                                </div>
                            </div>";
                        }

                    } else {  echo "<p class='text-muted'>There are no medical records yet.</p>";
                    }
                    ?>
                </section>         
                <section id="profile" class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h4 fw-bold mb-0">Profile</h2>
                    </div>
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <?php
                            if ($profileMessage) {
                                echo "<div class='alert alert-success'>$profileMessage</div>";
                            }
                            ?>
                            <form method="POST" class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">First Name</label>
                                    <input type="text" class="form-control"name="first_name" value="<?php echo $adminPerson['First_Name']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" class="form-control" name="last_name" value="<?php echo $adminPerson['Last_Name']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" value="<?php echo $adminPerson['Email']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" class="form-control" name="phone" value="<?php echo $adminPerson['Phone']; ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address</label>
                                    <input type="text" class="form-control" name="address" value="<?php echo $adminPerson['Address']; ?>">
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" name="save_profile" class="btn btn-primary px-4">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>


                </div> 
            </div> 
        </div>
    </div> 

    <div class="footer">
        <div class="container">
            <div class="row">
                <div class="box col-lg-5 col-md-7 col-sm-12">
                    <div>
                        <img src="images/logo-removebg-preview.png" alt="">
                        <span>Clinic</span>
                    </div>
                    <p>Our clinic provides comprehensive medical care using the latest equipment and under the supervision of a select group of professional doctors.</p>
                    <span><span class="copyright">&copy;</span> All rights reserved</span>
                </div>
                <div class="box col-lg-3 col-md-5 col-sm-12">
                    <p>social media</p>
                    <a href="#" class="facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="youtube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                <div class="box col-lg-4 col-md-4 col-sm-12">
                    <p>Contact us</p>
                    <a href="#"><i class="fa fa-phone" aria-hidden="true"></i>05900000000</a>
                    <a href="#"><i class="fas fa-envelope"></i>Clinic@gmail.com</a>
                    <a href="#"><i class="fas fa-map-marker-alt"></i>Map</a>
                    <a href="#"><i class="fas fa-clock"></i>24 hours in day-7 day in week</a>
                </div>
            </div>
        </div>
    </div>

    <script 
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>
</body>
</html>
