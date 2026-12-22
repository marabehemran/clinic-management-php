<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'PATIENT') {
    header("Location: login.php");
    exit();
}

$personId = (int) $_SESSION['person_id'];

function loadPatient($conn, $personId)
{
    $personId = (int)$personId;

    $sql = "
        SELECT 
    Person.Person_ID,
    Person.First_Name,
    Person.Last_Name,
    Person.Email,
    Person.Phone,
    Person.Address,
    Person.Birth_Date,
    Patient.Patient_ID,
    Patient.Blood_Type
FROM Person,
     Patient
WHERE Person.Person_ID = Patient.Person_ID
  AND Person.Person_ID = $personId
LIMIT 1;
    ";

    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return null;
}

$patient = loadPatient($conn, $personId);

if (!$patient) {
    die('Patient not found for this user.');
}

$patientId = (int) $patient['Patient_ID'];
$fullName  = $patient['First_Name'] . ' ' . $patient['Last_Name'];

$profile_updated       = false;
$booking_created       = false;
$appointment_cancelled = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $address    = trim($_POST['address'] ?? '');
        $birth_date = $_POST['birth_date'] ?? '';
        $blood_type = trim($_POST['blood_type'] ?? '');


        $sqlUpdatePerson = "
            UPDATE Person
            SET 
                First_Name = ?,
                Last_Name  = ?,
                Email      = ?,
                Phone      = ?,
                Address    = ?,
                Birth_Date = ?
            WHERE Person_ID = $personId
        ";
        $birth_date = $birth_date !== '' ? $birth_date : null;
        $stmt = $conn->prepare($sqlUpdatePerson);
        $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $address, $birth_date);
        $stmt->execute();

        if ($blood_type !== '') {
            $sqlUpdatePatient = "
                UPDATE Patient
                SET Blood_Type = ?
                WHERE Patient_ID = $patientId
            ";
            $stmt = $conn->prepare($sqlUpdatePatient);
            $stmt->bind_param("s", $blood_type);
            $stmt->execute();
        }

        $profile_updated = true;

        $patient = loadPatient($conn, $personId);
        if ($patient) {
            $patientId = (int) $patient['Patient_ID'];
            $fullName  = $patient['First_Name'] . ' ' . $patient['Last_Name'];
        }
    } elseif ($action === 'cancel_appointment') {

        $apptId = isset($_POST['appointment_id']) ? (int) $_POST['appointment_id'] : 0;

        if ($apptId > 0) {
            $sqlCancel = "
                UPDATE Appointment
                SET Status = 'Cancelled'
                WHERE Appointment_ID = $apptId
                  AND Patient_ID = $patientId
            ";
            $conn->query($sqlCancel);
            $appointment_cancelled = true;
        }
    } elseif ($action === 'book_appointment') {

        $speciality = trim($_POST['speciality'] ?? '');
        $date       = trim($_POST['date'] ?? '');
        $time       = trim($_POST['time'] ?? '');
        $notes      = trim($_POST['notes'] ?? '');
        $doctor_id  = isset($_POST['doctor_id']) ? (int) $_POST['doctor_id'] : 0;

        if ($doctor_id > 0 && $date !== '' && $time !== '') {
            $datetime = $date . ' ' . $time; 

            $sqlInsertAppt = "
    INSERT INTO Appointment (Appointment_Date, Status, Notes, Doctor_ID, Patient_ID)
    VALUES (?, 'Pending', ?, $doctor_id, $patientId)
";

            $stmt = $conn->prepare($sqlInsertAppt);
            $stmt->bind_param("ss", $datetime, $notes);
            $stmt->execute();
            $booking_created = true;
        }
    }
}

$sqlAppointments = "
  SELECT 
    Appointment.Appointment_ID,
    Appointment.Appointment_Date,
    Appointment.Status,
    Appointment.Notes,
    Doctor.Doctor_ID,
    Person.First_Name AS DocFirst,
    Person.Last_Name  AS DocLast,
    Doctor.Specialty
FROM Appointment,
     Doctor,
     Person
WHERE Appointment.Doctor_ID = Doctor.Doctor_ID
  AND Doctor.Person_ID = Person.Person_ID
  AND Appointment.Patient_ID = $patientId
ORDER BY Appointment.Appointment_Date DESC;

";
$appointmentsResult = $conn->query($sqlAppointments);

$upcomingCount = 0;
$sqlUpcomingCount = "
    SELECT COUNT(*) AS c
    FROM Appointment
    WHERE Patient_ID = $patientId
      AND Status IN ('Pending', 'Confirmed')
";
$resUpcoming = $conn->query($sqlUpcomingCount);
if ($resUpcoming && $resUpcoming->num_rows > 0) {
    $rowUp = $resUpcoming->fetch_assoc();
    $upcomingCount = (int) $rowUp['c'];
}

$lastVisitRow = null;
$sqlLastVisit = "
   SELECT 
    Appointment.Appointment_Date,
    Doctor.Specialty
FROM Appointment,
     Doctor
WHERE Appointment.Doctor_ID = Doctor.Doctor_ID
  AND Appointment.Patient_ID = $patientId
  AND Appointment.Status = 'Completed'
ORDER BY Appointment.Appointment_Date DESC
LIMIT 1;
";
$resLast = $conn->query($sqlLastVisit);
if ($resLast && $resLast->num_rows > 0) {
    $lastVisitRow = $resLast->fetch_assoc();
}

$sqlSuggestedDocs = "
SELECT 
    Doctor.Doctor_ID,
    Person.First_Name,
    Person.Last_Name,
    Doctor.Specialty,
    Doctor.Years_Of_Experience
FROM Doctor,
     Person
WHERE Doctor.Person_ID = Person.Person_ID
ORDER BY Doctor.Years_Of_Experience DESC;

";
$suggestedDocs = $conn->query($sqlSuggestedDocs);

$sqlPayments = "
  SELECT 
    Payment.Payment_ID,
    Payment.Payment_Date,
    Payment.Amount,
    Payment.Payment_Method
FROM Payment,
     Appointment
WHERE Payment.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Patient_ID = $patientId
ORDER BY Payment.Payment_Date DESC;

";
$paymentsResult = $conn->query($sqlPayments);

$sqlRecords = "
  SELECT 
    Medical_Record.Record_ID,
    Medical_Record.Record_Date,
    Medical_Record.Diagnosis,
    Appointment.Appointment_ID,
    Person.First_Name AS DocFirst,
    Person.Last_Name  AS DocLast,
    Doctor.Specialty
FROM Medical_Record,
     Appointment,
     Doctor,
     Person
WHERE Medical_Record.Appointment_ID = Appointment.Appointment_ID
  AND Appointment.Doctor_ID = Doctor.Doctor_ID
  AND Doctor.Person_ID = Person.Person_ID
  AND Appointment.Patient_ID = $patientId
ORDER BY Medical_Record.Record_Date DESC;

";
$recordsResult = $conn->query($sqlRecords);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic - Patient Dashboard</title>
    <link rel="stylesheet" href="css/primary.css">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="css/normalize.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/logo.png">
    <style>
        body {
            background-color: #f6f7fb;
            font-family: 'Cairo', sans-serif;
        }
    </style>
</head>

<body>

    <header>
        <div class="container d-flex align-items-center justify-content-between">
            <a href="pr.html" class="logo d-flex align-items-center gap-2">
                <img src="images/logo-removebg-preview.png" alt="logo">
            </a>

            <i class="fas fa-bars d-lg-none"></i>

            <nav class="d-none d-lg-block d-md-block">
                <ul>
                    <li><a href="pr.html">Home</a></li>
                    <li><a href="#book">Specialties</a></li>
                    <li><a href="#appointments">My Appointments</a></li>
                    <li><a href="#profile">Profile</a></li>
                </ul>
            </nav>
            <a href="logout.php" class="btn btn-outline-danger rounded-pill px-3 py-1 fw-semibol">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </header>

    <div class="py-4">
        <div class="container">

            <div class="row mb-4 align-items-center">
                <div class="col-lg-8 col-md-7 col-sm-12">
                    <h2 class="mb-1">Welcome, <?php echo $fullName; ?></h2>
                    <p class="text-muted mb-0">
                        Your health dashboard: manage appointments, view records, and contact your doctors easily.
                    </p>
                </div>
                <div class="col-lg-4 col-md-5 col-sm-12 text-md-end mt-3 mt-md-0">
                    <a href="#book" class="btn btn-primary me-2 mb-2">
                        <i class="fa-solid fa-calendar-plus me-1"></i> Book New Appointment
                    </a>
                    <a href="#appointments" class="btn btn-outline-primary mb-2">
                        <i class="fa-solid fa-list-check me-1"></i> View Appointments
                    </a>
                </div>
            </div>

            <?php
            if ($profile_updated) {
                echo "
                    <div class='alert alert-success alert-dismissible fade show' role='alert'>
                        Profile updated successfully.
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
            }

            if ($booking_created) {
                echo "
                        <div class='alert alert-success alert-dismissible fade show' role='alert'>
                            Appointment booked successfully.
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                        </div>";
            }

            if ($appointment_cancelled) {
                echo "
                        <div class='alert alert-warning alert-dismissible fade show' role='alert'>
                            Appointment cancelled successfully.
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                        </div>";
            }
            ?>


            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-12 mb-4 mb-md-0">
                    <div class="card shadow-sm border-0">
                        <div class="list-group list-group-flush">
                            <a href="#dashboard" class="list-group-item list-group-item-action active">
                                <i class="fa-solid fa-gauge me-2"></i> Dashboard
                            </a>
                            <a href="#book" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-calendar-plus me-2"></i> Book Appointment
                            </a>
                            <a href="#appointments" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-calendar-days me-2"></i> My Appointments
                            </a>
                            <a href="#records" class="list-group-item list-group-item-action">
                                <i class="fa-solid fa-notes-medical me-2"></i> Medical Records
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
                                            <i class="fa-solid fa-calendar-check"></i>
                                        </div>
                                        <div class="text-muted small">Upcoming Appointments</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $upcomingCount; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-stethoscope"></i>
                                        </div>
                                        <div class="text-muted small">Last Visit</div>
                                        <div class="fw-bold">
                                            <?php
                                            if ($lastVisitRow) {
                                                echo $lastVisitRow['Specialty'] . " – " . $lastVisitRow['Appointment_Date'];
                                            } else {
                                                echo "No previous visits.";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-6 col-sm-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 px-3 py-3">
                                            <i class="fa-solid fa-droplet"></i>
                                        </div>
                                        <div class="text-muted small">Blood Type</div>
                                        <div class="fs-4 fw-bold">
                                            <?php echo $patient['Blood_Type'] ?? 'Unknown'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="book" class="mb-5">
                        <div class="card shadow-sm border-0 mb-3">
                            <div class="card-header bg-white border-0">
                                <h5 class="mb-0">
                                    <i class="fa-solid fa-calendar-plus me-2"></i>
                                    Book a New Appointment
                                </h5>
                            </div>

                            <div class="card-body">
                                <form id="bookForm" action="" method="post">
                                    <input type="hidden" name="action" value="book_appointment">
                                    <input type="hidden" name="doctor_id" id="doctor_id_input" value="">

                                    <div class="row g-3">

                                        <!-- Speciality -->
                                        <div class="col-md-4">
                                            <label class="form-label">Speciality</label>
                                            <select id="specialitySelect" name="speciality" class="form-select" required>
                                                <option value="">Choose...</option>
                                                <option value="General Medicine">General Medicine</option>
                                                <option value="Orthopedics">Orthopedics</option>
                                                <option value="Cardiology">Cardiology</option>
                                                <option value="Dentistry">Dentistry</option>
                                                <option value="Ophthalmology">Ophthalmology</option>
                                                <option value="ENT (Ear, Nose & Throat)">ENT (Ear, Nose & Throat)</option>
                                                <option value="Neurology">Neurology</option>
                                                <option value="Pediatrics">Pediatrics</option>
                                                <option value="Physiotherapy">Physiotherapy</option>
                                            </select>
                                        </div>

                                        <!-- Date -->
                                        <div class="col-md-4">
                                            <label class="form-label">Date</label>
                                            <input type="date" name="date" class="form-control" required>
                                        </div>

                                        <!-- Time -->
                                        <div class="col-md-4">
                                            <label class="form-label">Time</label>
                                            <input type="time" name="time" class="form-control" required>
                                        </div>

                                        <!-- Suggested Doctors -->
                                        <div class="col-12">
                                            <div class="card shadow-sm border-0">
                                                <div class="card-header bg-white border-0">
                                                    <h6 class="mb-0">
                                                        <i class="fa-solid fa-user-doctor me-2"></i>
                                                        Suggested Doctors
                                                    </h6>
                                                </div>

                                                <div class="card-body">
                                                    <div class="d-flex flex-wrap gap-3" id="doctorsWrap">

                                                        <?php
                                                        if ($suggestedDocs && $suggestedDocs->num_rows > 0) {

                                                            while ($doc = $suggestedDocs->fetch_assoc()) {

                                                                $doctorId = (int)$doc['Doctor_ID'];
                                                                $spec     = $doc['Specialty'];
                                                                $name     = "Dr. " . $doc['First_Name'] . " " . $doc['Last_Name'];
                                                                $years    = (int)$doc['Years_Of_Experience'];
                                                        ?>

                                                                <div class="card shadow-sm border-0 doctor-card"
                                                                    data-doctor-id="<?php echo $doctorId; ?>"
                                                                    data-specialty="<?php echo $spec; ?>"
                                                                    style="min-width:260px; max-width:320px; flex:1 1 260px;">

                                                                    <div class="card-body d-flex flex-column justify-content-between">

                                                                        <div>
                                                                            <div class="fw-bold"><?php echo $name; ?></div>
                                                                            <div class="text-muted small mb-1"><?php echo $spec; ?></div>
                                                                            <div class="small text-secondary mb-1">
                                                                                <i class="fa-solid fa-briefcase-medical me-1"></i>
                                                                                <?php echo $years; ?> years experience
                                                                            </div>
                                                                        </div>

                                                                        <div class="text-end mt-2">
                                                                            <button type="button"
                                                                                class="btn btn-outline-primary btn-sm select-doctor-btn"
                                                                                data-doctor-id="<?php echo $name; ?>"
                                                                                data-specialty="<?php echo $spec; ?>">
                                                                                Book with Dr. <?php echo $doc['First_Name']; ?>
                                                                            </button>
                                                                        </div>

                                                                    </div>
                                                                </div>

                                                        <?php
                                                            } 

                                                        } else {
                                                            echo "<p class='text-muted mb-0'>No doctors found.</p>";
                                                        }
                                                        ?>

                                                    </div>

                                                    <div class="mt-3 small">
                                                        <strong>Selected Doctor:</strong>
                                                        <span id="selectedDoctorText" class="text-muted">None</span>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>


                                        <!-- Notes -->
                                        <div class="col-12">
                                            <label class="form-label">Notes (optional)</label>
                                            <textarea name="notes" class="form-control" rows="2"
                                                placeholder="Describe your symptoms or notes for the doctor"></textarea>
                                        </div>

                                        <!-- Confirm -->
                                        <div class="col-12 text-end">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa-solid fa-check me-1"></i>
                                                Confirm Booking
                                            </button>
                                        </div>

                                    </div>
                                </form>
                            </div>
                        </div>
                    </section>


                    <section id="appointments" class="mb-5">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fa-solid fa-calendar-days me-2"></i>My Appointments</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Doctor</th>
                                                <th>Speciality</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($appointmentsResult && $appointmentsResult->num_rows > 0) {
                                                while ($row = $appointmentsResult->fetch_assoc()) {
                                                    $id         = (int) $row['Appointment_ID'];
                                                    $doctorName = "Dr. " . $row['DocFirst'] . " " . $row['DocLast'];
                                                    $specialty  = $row['Specialty'];
                                                    $date       = $row['Appointment_Date'];
                                                    $status     = $row['Status'];

                                                    $badgeClass = 'text-bg-secondary';
                                                    if ($status === 'Confirmed') {
                                                        $badgeClass = 'text-bg-success';
                                                    } elseif ($status === 'Cancelled') {
                                                        $badgeClass = 'text-bg-danger';
                                                    } elseif ($status === 'Pending') {
                                                        $badgeClass = 'text-bg-warning';
                                                    }

                                                    $actionsHtml = "";
                                                    if ($status !== 'Cancelled') {
                                                        $actionsHtml = '
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="action" value="cancel_appointment">
                                                                <input type="hidden" name="appointment_id" value="' . $id . '">
                                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                                    Cancel
                                                                </button>
                                                            </form>
                                                        ';
                                                    } else {
                                                        $actionsHtml = '<span class="text-muted small">-</span>';
                                                    }

                                                    echo '
                                                    <tr>
                                                        <td>' . $doctorName . '</td>
                                                        <td>' . $specialty . '</td>
                                                        <td>' . $date . '</td>
                                                        <td>
                                                            <span class="badge rounded-pill ' . $badgeClass . '">
                                                                ' . $status . '
                                                            </span>
                                                        </td>
                                                        <td>' . $actionsHtml . '</td>
                                                    </tr>';
                                                }
                                            } else {
                                                echo '
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">
                                                        No appointments found.
                                                    </td>
                                                </tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="records" class="mb-5">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-0">
                                <h5 class="mb-0"><i class="fa-solid fa-notes-medical me-2"></i>Medical Records</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Doctor</th>
                                                <th>Speciality</th>
                                                <th>Diagnosis</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($recordsResult && $recordsResult->num_rows > 0) {
                                                while ($row = $recordsResult->fetch_assoc()) {
                                                    $doctorName = "Dr. " . $row['DocFirst'] . " " . $row['DocLast'];
                                                    echo '
                                                    <tr>
                                                        <td>' . $row['Record_Date'] . '</td>
                                                        <td>' . $doctorName . '</td>
                                                        <td>' . $row['Specialty'] . '</td>
                                                        <td>' . $row['Diagnosis'] . '</td>
                                                    </tr>';
                                                }
                                            } else {
                                                echo '
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted">
                                                        No medical records found.
                                                    </td>
                                                </tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="payments" class="mb-5">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-0">
                                <h5 class="mb-0"><i class="fa-solid fa-credit-card me-2"></i>Payments</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if ($paymentsResult && $paymentsResult->num_rows > 0) {
                                                while ($row = $paymentsResult->fetch_assoc()) {
                                                    echo '
                                                    <tr>
                                                        <td>' . $row['Payment_Date'] . '</td>
                                                        <td>' . $row['Amount'] . '</td>
                                                        <td>' . $row['Payment_Method'] . '</td>
                                                    </tr>';
                                                }
                                            } else {
                                                echo '
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">
                                                        No payments found.
                                                    </td>
                                                </tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="profile" class="mb-5">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-0">
                                <h5 class="mb-0"><i class="fa-solid fa-user-gear me-2"></i>Profile</h5>
                            </div>
                            <div class="card-body">
                                <form action="" method="post">
                                    <input type="hidden" name="action" value="update_profile">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">First Name</label>
                                            <input type="text" name="first_name" class="form-control"
                                                value="<?php echo $patient['First_Name']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" name="last_name" class="form-control"
                                                value="<?php echo $patient['Last_Name']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email</label>
                                            <input type="email" name="email" class="form-control"
                                                value="<?php echo $patient['Email']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone</label>
                                            <input type="text" name="phone" class="form-control"
                                                value="<?php echo $patient['Phone']; ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Address</label>
                                            <input type="text" name="address" class="form-control"
                                                value="<?php echo $patient['Address']; ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Birth Date</label>
                                            <input type="date" name="birth_date" class="form-control"
                                                value="<?php echo $patient['Birth_Date'] ?? ''; ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Blood Type</label>
                                            <input type="text" name="blood_type" class="form-control"
                                                value="<?php echo $patient['Blood_Type'] ?? ''; ?>">
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="submit" class="btn btn-primary">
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
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const select = document.getElementById("specialitySelect");
            const cards = document.querySelectorAll(".doctor-card");
            const doctorInput = document.getElementById("doctor_id_input");
            const bookForm = document.getElementById("bookForm");
            const selectedTxt = document.getElementById("selectedDoctorText");

            if (select) {
                select.addEventListener("change", function() {
                    const chosen = this.value;

                    cards.forEach(card => {
                        const spec = card.getAttribute("data-specialty");

                        if (!chosen || chosen === spec) {
                            card.style.display = "";
                        } else {
                            card.style.display = "none";
                        }
                    });
                });
            }

            document.querySelectorAll(".select-doctor-btn").forEach(btn => {
                btn.addEventListener("click", function() {
                    const id = this.getAttribute("data-doctor-id");
                    const spec = this.getAttribute("data-specialty");

                    doctorInput.value = id;

                    if (select && spec) {
                        select.value = spec;
                        select.dispatchEvent(new Event("change"));
                    }

                    selectedTxt.textContent = "Doctor selected = " + id;
                });
            });

            if (bookForm) {
                bookForm.addEventListener("submit", function(e) {
                    if (!doctorInput.value) {
                        e.preventDefault();
                        alert("Please select a doctor first.");
                    }
                });
            }

        });
    </script>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>
</body>


</html>