<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

$userId  = (int) $_GET['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $role = trim($_POST['role']);

    if ($username === '' ) {
        $message = "Username are required.";
    } else {
$sql = "
    UPDATE `User`
    SET Username = ?,
    Role = ?
    WHERE User_ID = $userId
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $role);
$stmt->execute();

header("Location: admin.php");
exit();

    }
}

$sql = "
SELECT 
    User.User_ID,
    User.Username,
    User.Role,
    Person.First_Name,
    Person.Last_Name
    FROM User,
    Person
WHERE User.Person_ID = Person.Person_ID
  AND User.User_ID = $userId;

";

$user = $conn->query($sql)->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Edit User (ID: <?php echo $user['User_ID']; ?>)</h5>
                </div>
                <div class="card-body">
         
                    <p><strong>Name:</strong>
                        <?php echo $user['First_Name'] . ' ' . $user['Last_Name'] ?>
                    </p>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   value="<?php echo $user['Username']; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="ADMIN"   <?php if ($user['Role'] === 'ADMIN')   echo 'selected'; ?>>ADMIN</option>
                                <option value="DOCTOR"  <?php if ($user['Role'] === 'DOCTOR')  echo 'selected'; ?>>DOCTOR</option>
                                <option value="PATIENT" <?php if ($user['Role'] === 'PATIENT') echo 'selected'; ?>>PATIENT</option>
                            </select>
                        </div>
                            <?php
                                if (!empty($message)) {
                                    echo "<div class='alert alert-danger'>" . $message . "</div>";

                                }                     
                                ?>
                        <div class="d-flex justify-content-between">
                            <a href="admin.php" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
