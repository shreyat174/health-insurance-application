<?php
session_start();
include "db.php";
include "admin_details.php";

// if already logged in, go to the correct page
if (isset($_SESSION["role"])) {
    if ($_SESSION["role"] == "admin") {
        header("Location: applications.php");
    } else {
        header("Location: my_application.php");
    }
    exit();
}

$error = "";
$message = "";
if (isset($_GET["registered"])) {
    $message = "Account created successfully. Please log in.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role     = $_POST["role"];
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($username == "" || $password == "") {
        $error = "Please enter all the details.";
    } else if ($role == "admin") {
        // admin login (details are in admin_details.php)
        if ($admin_password == "CHANGE_THIS_PASSWORD") {
            $error = "Admin password is not set yet. Change it in admin_details.php";
        } else if ($username == $admin_username && $password == $admin_password) {
            $_SESSION["role"] = "admin";
            header("Location: applications.php");
            exit();
        } else {
            $error = "Wrong admin username or password.";
        }
    } else {
        // applicant login using email and password
        $email = strtolower(mysqli_real_escape_string($con, $username));
        $query = mysqli_query($con, "SELECT * FROM applicants WHERE email='$email'");
        $applicant = mysqli_fetch_assoc($query);

        if ($applicant && password_verify($password, $applicant["password"])) {
            $_SESSION["role"]         = "applicant";
            $_SESSION["applicant_id"] = $applicant["id"];
            $_SESSION["name"]         = $applicant["name"];
            $_SESSION["email"]        = $applicant["email"];
            $_SESSION["phone"]        = $applicant["phone"];
            header("Location: my_application.php");
            exit();
        } else {
            $error = "Wrong email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CareShield Health Insurance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=2" rel="stylesheet" type="text/css" />
    <script src="js/jquery-3.7.1.min.js"></script>
</head>
<body>

<?php include "navbar.php"; ?>

<header class="banner text-center">
    <h1 id="heading">Health Insurance Application</h1>
    <p>Individual, Family and Senior Citizen plans</p>
</header>

<div class="container my-5">
    <div class="login-box" id="loginBox">
        <h3 class="text-center mb-3">Login</h3>

        <?php if ($message != "") { ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php } ?>
        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>

        <form id="loginForm" method="post" action="index.php">
            <p class="mb-2">Login as</p>
            <div class="role-options mb-3">
                <label class="role-option selected">
                    <input type="radio" name="role" value="applicant" checked> Applicant
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="admin"> Admin
                </label>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label" id="userLabel">Email</label>
                <input type="text" class="form-control" id="username" name="username" placeholder="example@gmail.com">
                <small class="error" id="usernameError"></small>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Enter password">
                <small class="error" id="passwordError"></small>
            </div>

            <input type="submit" class="btn btn-main w-100" value="Login">
        </form>

        <p class="text-center mt-3 mb-0" id="signupText">
            New applicant? <a href="signup.php">Create an account</a>
        </p>
    </div>
</div>

<footer>
    CareShield Health Insurance | Web Technology Lab Project
</footer>

<script src="js/script.js?v=1"></script>
</body>
</html>
