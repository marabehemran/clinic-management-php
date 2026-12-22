<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'DOCTOR') {
    header("Location: login.php");
    exit();
}

$personId = (int) $_SESSION['person_id'];


$sqlDoctor = "
   SELECT 
    Doctor.Doctor_ID,
    Person.First_Name,
    Person.Last_Name,
    Person.Email,
    Person.Phone,
    Person.Address,
    Doctor.Specialty,
    Doctor.Years_Of_Experience
FROM Doctor, Person
WHERE Doctor.Person_ID = Person.Person_ID
  AND Doctor.Person_ID = $personId;

";

$resultDoctor = $conn->query($sqlDoctor);

if ($resultDoctor && $resultDoctor->num_rows > 0) {
    $doctor = $resultDoctor->fetch_assoc();
} else {
    die('Doctor not found for this user.');
}

$doctorId   = (int) $doctor['Doctor_ID'];
$doctorName = $doctor['First_Name'] . ' ' . $doctor['Last_Name'];

$profileMessage       = "";
$recordMessage        = "";
$selectedAppointmentId = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['save_profile'])) {
        $firstName  = trim($_POST['first_name'] ?? '');
        $lastName   = trim($_POST['last_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $address    = trim($_POST['address'] ?? '');
        $specialty  = trim($_POST['specialty'] ?? '');
        $experience = (int) ($_POST['experience'] ?? 0);

        $sqlUpdatePerson = "
            UPDATE Person
            SET 
                First_Name = ?,
                Last_Name  = ?,
                Email      = ?,
                Phone      = ?,
                Address    = ?
            WHERE Person_ID = $personId
        ";
        $stmt = $conn->prepare($sqlUpdatePerson);
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $phone, $address);
        $stmt->execute();

        $sqlUpdateDoctor = "
            UPDATE Doctor
            SET 
                Specialty = ?,
                Years_Of_Experience = $experience
            WHERE Doctor_ID = $doctorId
        ";
        $stmt = $conn->prepare($sqlUpdateDoctor);
        $stmt->bind_param("s", $specialty);
        $stmt->execute();

        $doctor['First_Name']          = $firstName;
        $doctor['Last_Name']           = $lastName;
        $doctor['Email']               = $email;
        $doctor['Phone']               = $phone;
        $doctor['Address']             = $address;
        $doctor['Specialty']           = $specialty;
        $doctor['Years_Of_Experience'] = $experience;

        $profileMessage = "The changes have been saved.";
    }

    if (isset($_POST['add_record'])) {
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $diagnosis     = trim($_POST['diagnosis'] ?? '');

        if ($appointmentId > 0 && $diagnosis !== '') {

            $sqlCheckAppt = "
                SELECT Patient_ID
                FROM Appointment
                WHERE Appointment_ID = $appointmentId
                  AND Doctor_ID = $doctorId
            ";
            $resAppt = $conn->query($sqlCheckAppt);

            if ($rowAppt = $resAppt->fetch_assoc()) {
                $patientId = (int)$rowAppt['Patient_ID'];

                $sqlInsertRecord = "
                    INSERT INTO Medical_Record (Record_Date, Diagnosis, Appointment_ID, Patient_ID, Doctor_ID)
                    VALUES (NOW(), ?, $appointmentId, $patientId, $doctorId)
                ";
                $stmt = $conn->prepare($sqlInsertRecord);
                $stmt->bind_param("s", $diagnosis);
                $stmt->execute();

                $recordMessage = "Medical record successfully added";
            } else {
                $recordMessage = "This appointment could not be found for this doctor.";
            }
        } else {
            $recordMessage = "Please select an appointment and book a diagnosis.";
        }
    }
}


$sqlAppointments = "
 SELECT 
    Appointment.Appointment_ID,
    Appointment.Appointment_Date,
    Appointment.Status,
    Appointment.Notes,
    Patient.Patient_ID,
    PersonPat.First_Name AS PatFirst,
    PersonPat.Last_Name  AS PatLast
FROM Appointment,
     Patient,
     Person AS PersonPat
WHERE Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID = PersonPat.Person_ID
  AND Appointment.Doctor_ID = $doctorId
ORDER BY Appointment.Appointment_Date DESC;

";
$docAppointments = $conn->query($sqlAppointments);


$todayAppointments = 0;

$sqlTodayCount = "
    SELECT COUNT(*) AS c
    FROM Appointment
    WHERE Doctor_ID = $doctorId
      AND DATE(Appointment_Date) = CURDATE()
";
$resToday = $conn->query($sqlTodayCount);
if ($resToday) {
    $rowToday = $resToday->fetch_assoc();
    $todayAppointments = (int) $rowToday['c'];
}

$recordsCount = 0;

$sqlRecordsCount = "
SELECT COUNT(*) AS c
FROM Medical_Record, Appointment
WHERE Medical_Record.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Doctor_ID = $doctorId;

";
$resRec = $conn->query($sqlRecordsCount);
if ($resRec) {
    $rowRec = $resRec->fetch_assoc();
    $recordsCount = (int) $rowRec['c'];
}


$totalPatients = 0;

$sqlTotalPatients = "
    SELECT COUNT(DISTINCT Patient_ID) AS c
    FROM Appointment
    WHERE Doctor_ID = $doctorId
";
$resTotalPat = $conn->query($sqlTotalPatients);
if ($resTotalPat) {
    $rowPat = $resTotalPat->fetch_assoc();
    $totalPatients = (int) $rowPat['c'];
}


$sqlPatients = "
SELECT DISTINCT
    Patient.Patient_ID,
    PersonPat.First_Name,
    PersonPat.Last_Name,
    PersonPat.Gender,
    Patient.Blood_Type,
    PersonPat.Phone
FROM Appointment,
     Patient,
     Person AS PersonPat
WHERE Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID = PersonPat.Person_ID
  AND Appointment.Doctor_ID = $doctorId
ORDER BY PersonPat.First_Name, PersonPat.Last_Name;

";
$patientsResult = $conn->query($sqlPatients);


$sqlRecords = "
SELECT 
    Medical_Record.Record_ID,
    Medical_Record.Record_Date,
    Medical_Record.Diagnosis,
    Appointment.Appointment_ID,
    Person.First_Name AS PatFirst,
    Person.Last_Name  AS PatLast
FROM Medical_Record,
     Appointment,
     Patient,
     Person
WHERE Medical_Record.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Patient_ID = Patient.Patient_ID
  AND Patient.Person_ID = Person.Person_ID
  AND Appointment.Doctor_ID = $doctorId
ORDER BY Medical_Record.Record_Date DESC;

";
$recordsResult = $conn->query($sqlRecords);


$sqlPayments = "
  SELECT 
    Payment.Payment_ID,
    Payment.Appointment_ID,
    Payment.Payment_Date,
    Payment.Amount,
    Payment.Payment_Method
FROM Payment,
     Appointment
WHERE Payment.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Doctor_ID = $doctorId
ORDER BY Payment.Payment_Date DESC;

";
$paymentsResult = $conn->query($sqlPayments);

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Doctor Page</title>
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="css/primary.css">
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet">
    <style>
        .doctor-main {
            padding: 40px 0;
        }

        .doctor-main h1 {
            margin-bottom: 10px;
        }

        .doctor-main p {
            margin-bottom: 40px;
        }

        body {
            background-color: #f6f7fb;
            ;font-family: 'Cairo', sans-serif
        }
    </style>
</head>

<body>

    <header>
        <div class="container d-flex align-items-center justify-content-between">
            <a href="index.html" class="logo d-flex align-items-center gap-2">
                <img src="images/logo-removebg-preview.png" alt="logo">
            </a>

            <i class="fas fa-bars d-lg-none"></i>

            <nav class="d-none d-lg-block d-md-block">
                <ul>
                    <li><a href="index.html#hero">Home</a></li>
                    <li><a href="index.html#services">Specialties</a></li>
                    <li><a href="index.html#doctors">Doctors</a></li>
                    <li><a href="index.html#about">About</a></li>
                    <li><a href="index.html#contact">Contact Us</a></li>
                </ul>
            </nav>

            <a href="logout.php" class="btn btn-outline-danger rounded-pill px-3 py-1 fw-semibold">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </header>

    <div class="doctor-main">
        <div class="container">
            <div class="row mb-4">
                <div class="col-lg-8 col-md-7 col-sm-12">
                    <h1 class="h3 fw-bold mb-1">Doctor Dashboard</h1>
                    <p class="text-muted mb-0">
                        Manage today’s appointments, review medical records, and follow up with your patients.
                    </p>
                </div>
                <div class="col-lg-4 col-md-5 col-sm-12 text-md-end">
                    <a href="#appointments" class="btn btn-primary me-2 mb-2">
                        <i class="fa-solid fa-calendar-day me-1"></i> Today’s Appointments
                    </a>
                    <a href="#records" class="btn btn-outline-primary mb-2">
                        <i class="fa-solid fa-notes-medical me-1"></i> Medical Records
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-12 mb-4">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body text-center">
                            <h5 class="fw-bold mb-0">Dr. <?php echo $doctorName; ?></h5>
                            <p class="text-muted small mb-1"><?php echo $doctor['Specialty']; ?></p>
                            <p class="text-muted small mb-0">
                                <i class="fa-solid fa-envelope me-1"></i>
                                <?php echo $doctor['Email']; ?>
                            </p>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0">
                        <div class="list-group list-group-flush">
                            <a href="#dashboard" class="list-group-item list-group-item-action active">
                                <i class="fa-solid fa-gauge me-2"></i> Dashboard
                            </a>
                            <a href="#appointments" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-calendar-days me-2"></i> Appointments
                            </a>
                            <a href="#patients" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-users me-2"></i> Patients
                            </a>
                            <a href="#records" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-notes-medical me-2"></i> Records
                            </a>
                            <a href="#payments" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-credit-card me-2"></i> Payments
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
                            <div class="col-lg-4 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-calendar-day"></i>
                                        </div>
                                        <div class="text-muted small">Today’s Appointments</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $todayAppointments; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-users"></i>
                                        </div>
                                        <div class="text-muted small">Total Patients</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $totalPatients; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-notes-medical"></i>
                                        </div>
                                        <div class="text-muted small">Records Written</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $recordsCount; ?>
                                        </div>
                                    </div>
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
                                                <th>Appointment_Date</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php

                                            if ($docAppointments->num_rows > 0) {

                                                while ($row = $docAppointments->fetch_assoc()) {

                                                    if ($row['Status'] === 'Confirmed') {
                                                        $statusClass = "text-bg-success";
                                                    } elseif ($row['Status'] === 'Pending') {
                                                        $statusClass = "text-bg-warning";
                                                    } elseif ($row['Status'] === 'Cancelled') {
                                                        $statusClass = "text-bg-danger";
                                                    } else {
                                                        $statusClass = "text-bg-secondary";
                                                    }

                                                    echo "<tr>";

                                                    echo "<td>{$row['Appointment_ID']}</td>";
                                                    echo "<td>{$row['PatFirst']} {$row['PatLast']}</td>";
                                                    echo "<td>{$row['Appointment_Date']}</td>";

                                                    echo " <td> <span class='badge rounded-pill $statusClass'>{$row['Status']}</span></td> ";

                                                    echo "<td>{$row['Notes']}</td>";

                                                    echo " <td>     <a href='doctor.php?appointment_id={$row['Appointment_ID']}#records' class='btn btn-outline-primary btn-sm'>      Add/View Record           </a>  </td> ";

                                                    echo "</tr>";
                                                }
                                            } else {

                                                echo "<tr> <td colspan='6' class='text-center text-muted'>There are no available dates at the moment.</td> </tr>";
                                            }

                                            ?>
                                        </tbody>

                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="patients" class="mb-4">
                        <h2 class="h4 fw-bold mb-3">Patients</h2>
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Patient_ID</th>
                                                <th>Name</th>
                                                <th>Gender</th>
                                                <th>Blood Type</th>
                                                <th>Phone</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($patientsResult->num_rows > 0) {
                                                while ($row = $patientsResult->fetch_assoc()) {
                                                    echo "<tr>";
                                                    echo "<td>{$row['Patient_ID']}</td>";
                                                    echo "<td>{$row['First_Name']} {$row['Last_Name']}</td>";
                                                    echo "<td>{$row['Gender']}</td>";
                                                    echo "<td>{$row['Blood_Type']}</td>";
                                                    echo "<td>{$row['Phone']}</td>";
                                                    echo " <td><a href='#appointments' class='btn btn-outline-primary btn-sm'>  View Appointments </a> </td>";
                                                    echo "</tr>";
                                                }
                                            } else {

                                                echo "<tr><td colspan='6' class='text-center text-muted'> There are no patients currently associated with this doctor. </td></tr> ";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="records" class="mb-4">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h4 fw-bold mb-0">Medical Records</h2>
                            <a href="#add-record-form" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-plus me-1"></i> Add New Record
                            </a>
                        </div>

                        <?php
                        if ($recordMessage) {
                            echo "<div class='alert alert-info py-2 mb-3'>" . $recordMessage . "</div>";
                        }
                        ?>


                        <div class="card shadow-sm border-0 mb-3" id="add-record-form">
                            <div class="card-body">
                                <form method="post" class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Appointment</label>
                                        <select name="appointment_id" class="form-select">
                                            <?php
                                            $sqlApptForSelect = "
                                            SELECT
                                                Appointment.Appointment_ID,
                                                Appointment.Appointment_Date,
                                                Person.First_Name,
                                                Person.Last_Name
                                            FROM Appointment,Patient,Person
                                            WHERE Appointment.Patient_ID = Patient.Patient_ID
                                            AND Patient.Person_ID      = Person.Person_ID
                                            AND Appointment.Doctor_ID  = $doctorId
                                            ORDER BY Appointment.Appointment_Date DESC;";
                                            $resApptSelect = $conn->query($sqlApptForSelect);
                                            if ($resApptSelect && $resApptSelect->num_rows > 0) {
                                                while ($rowAp = $resApptSelect->fetch_assoc()) {
                                                    $selected = ($selectedAppointmentId === (int) $rowAp['Appointment_ID']) ? "selected" : "";
                                                    echo "<option value='{$rowAp['Appointment_ID']}' $selected>" . $rowAp['Appointment_Date'] . ' - ' . $rowAp['First_Name'] . ' ' . $rowAp['Last_Name'] ."</option>";
                                                }
                                            } else {
                                                echo "<option value=''>There are no appointments available</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold small">Diagnosis</label>
                                        <input type="text" name="diagnosis" class="form-control" placeholder="Enter the diagnosis">
                                    </div>

                                    <div class="col-12 text-end">
                                        <button type="submit" name="add_record" class="btn btn-success">
                                            <i class="fa-solid fa-plus me-1"></i> Add Record
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <?php
                        if ($recordsResult->num_rows > 0) {
                            while ($rec = $recordsResult->fetch_assoc()) {
                                echo " <div class='card shadow-sm border-0 mb-3'>
                                <div class='card-body'>
                                <div class='d-flex justify-content-between align-items-center mb-1'><h3 class='h6 fw-bold mb-0'>  Record_ID: {$rec['Record_ID']}</h3>
                                <span class='small text-muted'> Record_Date: {$rec['Record_Date']}</span>
                                </div>
                                <div class='small text-muted mb-2'>Patient: {$rec['PatFirst']} {$rec['PatLast']} | Appointment_ID: {$rec['Appointment_ID']}</div>
                                <p class='mb-1'> <strong>Diagnosis:</strong>{$rec['Diagnosis']}</p>
                                </div>
                                </div>";
                            }
                        } else {

                            echo "<p class='text-muted'>There are no medical records yet.</p>";
                        }
                        ?>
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
                                                    echo "<td>{$row['Payment_ID']}</td>";
                                                    echo "<td>{$row['Appointment_ID']}</td>";
                                                    echo "<td>{$row['Payment_Date']}</td>";
                                                    echo "<td>$" . $row['Amount'] . "</td>";
                                                    echo "<td>{$row['Payment_Method']}</td>";
                                                    echo "</tr>";
                                                }
                                            } else {

                                                echo "<tr><td colspan='5' class='text-center text-muted'>No payments have been recorded at this time.</td></tr>";
                                            }

                                            ?>
                                        </tbody>

                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="profile" class="mb-4">
                        <h2 class="h4 fw-bold mb-3">Profile</h2>
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <?php
                                if ($profileMessage) {
                                    echo "<div class='alert alert-success py-2 mb-3'>" . $profileMessage . "</div>";
                                }
                                ?>

                                <form action="#" method="post">
                                    <div class="row g-3">
                                        <div class="col-lg-6 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">First_Name</label>
                                            <input type="text" class="form-control" name="first_name"
                                                value="<?php echo $doctor['First_Name']; ?>">
                                        </div>
                                        <div class="col-lg-6 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Last_Name</label>
                                            <input type="text" class="form-control" name="last_name"
                                                value="<?php echo $doctor['Last_Name']; ?>">
                                        </div>
                                        <div class="col-lg-6 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Email</label>
                                            <input type="email" class="form-control" name="email"
                                                value="<?php echo $doctor['Email']; ?>">
                                        </div>
                                        <div class="col-lg-6 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Phone</label>
                                            <input type="text" class="form-control" name="phone"
                                                value="<?php echo $doctor['Phone']; ?>">
                                        </div>
                                        <div class="col-lg-6 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Address</label>
                                            <input type="text" class="form-control" name="address"
                                                value="<?php echo $doctor['Address']; ?>">
                                        </div>
                                        <div class="col-lg-3 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Specialty</label>
                                            <input type="text" class="form-control" name="specialty"
                                                value="<?php echo $doctor['Specialty']; ?>">
                                        </div>
                                        <div class="col-lg-3 col-md-6 col-sm-12">
                                            <label class="form-label fw-semibold small">Years_Of_Experience</label>
                                            <input type="number" class="form-control" name="experience"
                                                value="<?php echo $doctor['Years_Of_Experience']; ?>">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold small">About</label>
                                            <textarea name="about" rows="3" class="form-control"
                                                placeholder="Short bio about the doctor"></textarea>
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="submit" name="save_profile" class="btn btn-primary">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                                            </button>
                                        </div>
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