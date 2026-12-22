<?php
session_start();
require 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'];

  
    if ($action == 'register') {

        $name     = trim($_POST['name']);
        $email    = trim($_POST['email']);
        $passReg  = trim($_POST['password']); 

        $username = $name;

        if ($name == "" || $email == "" || $passReg == "") {
            $error = "Please enter name, email, and password.";
        } else {

            $sqlCheck = "SELECT User_ID FROM `User` WHERE Username=?";
            $stmt = $conn->prepare($sqlCheck);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $resCheck = $stmt->get_result();

            if ($resCheck && $resCheck->num_rows > 0) {
                $error = "This username is already in use.";
            } else {

                $parts = explode(' ', $name, 2);
                $first = $parts[0];
                $last  = $parts[1] ?? '';

                $sqlPerson = "INSERT INTO Person (First_Name, Last_Name, Email)
                              VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sqlPerson);
                $stmt->bind_param("sss", $first, $last, $email);
                $okPerson = $stmt->execute();

                if (!$okPerson) {
                    $error = "Error creating Person.";
                } else {

                    $personId = $conn->insert_id;

                    $conn->query("INSERT INTO Patient (Person_ID) VALUES ($personId)");

                    $role = "PATIENT";
                    $passHash = password_hash($passReg, PASSWORD_DEFAULT);
                    $sqlUser = "INSERT INTO `User` (Username, Password, Role, Person_ID)
                                VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sqlUser);
                    $stmt->bind_param("sssi", $username, $passHash, $role, $personId);
                    $okUser = $stmt->execute();

                    if (!$okUser) {
                        $error = "Error creating user account.";
                    } else {
                        $userId = $conn->insert_id;
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['username'] = $username;
                        $_SESSION['role']  = $role;
                        $_SESSION['person_id'] = $personId;

                        header("Location: Patient.php");
                        exit;
                    }
                }
            }
        }
    }
    else {

        $username = trim($_POST['username']);
        $passLog  = trim($_POST['password']); 

        if ($username == "" || $passLog == "") {
            $error = "Please enter username and password.";
        } else {

            $sql = "SELECT User_ID, Username, Password, Role, Person_ID
                    FROM `User`
                    WHERE Username=?
                    LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if ($row && password_verify($passLog, $row['Password'])) {

                $_SESSION['user_id'] = $row['User_ID'];
                $_SESSION['username'] = $row['Username'];
                $_SESSION['role'] = $row['Role'];
                $_SESSION['person_id'] = $row['Person_ID'];

                if ($row['Role'] == 'ADMIN') {
                    header("Location: admin.php");
                } elseif ($row['Role'] == 'DOCTOR') {
                    header("Location: doctor.php");
                } else {
                    header("Location: Patient.php");
                }
                exit;

            } else {
                $error = "Incorrect username or password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"
    />
    <link rel="stylesheet" href="css/login.css" />
    
    <title>Login Page | Clinic</title>
  </head>

  <body>
    <div class="container" id="container">
      <div class="form-container sign-up">
        <form method="POST" action="login.php">
          <h1>Create Account</h1>
         
          <input type="text"   name="name"     placeholder="Full Name" />
          <input type="email"  name="email"    placeholder="Email" />
          <input type="password" name="password" placeholder="Password" />

          <button type="submit" name="action" value="register">Sign Up</button>
        </form>
      </div>

      <div class="form-container sign-in">
        <form method="POST" action="login.php">
          <h1>Sign In</h1>

          <?php
            if ($error != "") {
                echo "<p style='color:red; font-weight:bold; font-size:14px;'>$error</p>";
            }
          ?>

          <input type="text"     name="username" placeholder="Username" />
          <input type="password" name="password" placeholder="Password" />
          <a href="#">Forget Your Password?</a>

          <button type="submit" name="action" value="login">Sign In</button>
        </form>
      </div>

      <div class="toggle-container">
        <div class="toggle">
          <div class="toggle-panel toggle-left">
            <h1>Welcome Back!</h1>
            <p>Enter your personal details to use all of site features</p>
            <button class="hidden" id="login">Sign In</button>
          </div>
          <div class="toggle-panel toggle-right">
            <h1>Hello, Friend!</h1>
            <p>Register with your personal details to use all of site features</p>
            <button class="hidden" id="register">Sign Up</button>
          </div>
        </div>
      </div>
    </div>

    <script>
      const container = document.getElementById("container");
      const registerBtn = document.getElementById("register");
      const loginBtn = document.getElementById("login");

      registerBtn.addEventListener("click", () => {
        container.classList.add("active");
      });

      loginBtn.addEventListener("click", () => {
        container.classList.remove("active");
      });
    </script>
  </body>
</html>
