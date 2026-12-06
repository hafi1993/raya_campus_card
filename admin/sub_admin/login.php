
<?php
session_start();

require_once "../../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

$error = "";

// If already logged in, go to dashboard
if (isset($_SESSION["sub_admin_id"])) {
    header("Location: dashboard.php");
    exit();
}

// Process login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Please enter your username and password.";

    } else {

        $stmt = $conn->prepare("
            SELECT
                id,
                full_name,
                username,
                password_hash,
                role,
                sub_admin_type,
                status
            FROM users
            WHERE username = ?
              AND role = 'Sub-Admin'
              AND status = 'Active'
            LIMIT 1
        ");

        $stmt->execute([$username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password_hash"])) {

            $allowedDepartments = [
                "Student",
                "Lecturer",
                "Cafeteria",
                "Library"
            ];

            if (!in_array($user["sub_admin_type"], $allowedDepartments, true)) {

                $error = "Your Sub-Admin department is not valid.";

            } else {

                // Prevent session reuse
                session_regenerate_id(true);

                // Clear other role sessions
                unset(
                    $_SESSION["admin_id"],
                    $_SESSION["admin_name"],
                    $_SESSION["student_user_id"],
                    $_SESSION["lecturer_user_id"],
                    $_SESSION["cafeteria_user_id"],
                    $_SESSION["librarian_user_id"]
                );

                // Set Sub-Admin session
                $_SESSION["sub_admin_id"] = $user["id"];
                $_SESSION["sub_admin_name"] = $user["full_name"];
                $_SESSION["sub_admin_type"] = $user["sub_admin_type"];

                header("Location: dashboard.php");
                exit();
            }

        } else {

            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sub-Admin Login | Raya University</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;

    background:
        linear-gradient(rgba(10, 35, 65, 0.88),
        rgba(10, 35, 65, 0.88)),
        linear-gradient(135deg, #164b79, #287eaa);
}

/* LOGIN CONTAINER */
.login-box {
    width: 100%;
    max-width: 450px;
    background: white;
    padding: 38px 35px;
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.22);
}

/* UNIVERSITY LOGO */
.logo {
    width: 85px;
    height: 85px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: #102b4e;
    border: 3px solid #f5bd4f;

    display: flex;
    justify-content: center;
    align-items: center;

    color: #f5bd4f;
    font-size: 38px;
}

/* HEADINGS */
h2 {
    text-align: center;
    color: #102b4e;
    font-size: 26px;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #718096;
    margin-bottom: 30px;
    font-size: 14px;
}

/* FORM LABELS */
label {
    display: block;
    font-weight: 600;
    color: #263445;
    margin-bottom: 8px;
    font-size: 14px;
}

/* INPUT FIELDS */
.input-group {
    position: relative;
    margin-bottom: 20px;
}

.input-group i {
    position: absolute;
    left: 14px;
    top: 15px;
    color: #718096;
}

input {
    width: 100%;
    padding: 14px 14px 14px 43px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 15px;
    background: #f8fafc;
    transition: 0.3s;
}

input:focus {
    outline: none;
    border-color: #2471a3;
    background: white;
    box-shadow: 0 0 0 3px rgba(36,113,163,0.12);
}

/* LOGIN BUTTON */
.login-button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 7px;
    background: #2471a3;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

.login-button i {
    margin-right: 8px;
}

.login-button:hover {
    background: #102b4e;
    transform: translateY(-2px);
}

/* ERROR MESSAGE */
.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 13px;
    border-left: 4px solid #dc2626;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.5;
}

.error i {
    margin-right: 7px;
}

/* BACK BUTTON */
.back-button {
    display: block;
    width: 100%;
    text-align: center;
    padding: 13px;
    margin-top: 14px;

    background: #eef2f7;
    color: #102b4e;
    text-decoration: none;

    border: 1px solid #d7e0eb;
    border-radius: 7px;

    font-size: 14px;
    font-weight: bold;
    transition: 0.3s;
}

.back-button i {
    margin-right: 7px;
}

.back-button:hover {
    background: #dce6f1;
}

/* FOOTER */
.footer {
    text-align: center;
    color: #718096;
    font-size: 12px;
    margin-top: 25px;
    line-height: 1.8;
}

.footer-line {
    width: 55px;
    height: 3px;
    background: #f5bd4f;
    margin: 0 auto 15px;
    border-radius: 5px;
}

/* MOBILE RESPONSIVE */
@media(max-width: 500px) {

    .login-box {
        padding: 30px 22px;
    }

    h2 {
        font-size: 23px;
    }

    .logo {
        width: 75px;
        height: 75px;
        font-size: 32px;
    }
}

</style>

</head>

<body>

<div class="login-box">

    <!-- UNIVERSITY LOGO -->
    <div class="logo">
        <i class="fas fa-university"></i>
    </div>

    <h2>RAYA UNIVERSITY</h2>

    <p class="subtitle">
        Sub-Admin Login Portal
    </p>


    <!-- ERROR MESSAGE -->
    <?php if ($error !== ""): ?>

        <div class="error">
            <i class="fas fa-exclamation-circle"></i>

            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>

    <?php endif; ?>


    <!-- LOGIN FORM -->
    <form method="POST">

        <label for="username">
            Username
        </label>

        <div class="input-group">

            <i class="fas fa-user"></i>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                autocomplete="username"
                required
            >

        </div>


        <label for="password">
            Password
        </label>

        <div class="input-group">

            <i class="fas fa-lock"></i>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

        </div>


        <button type="submit" class="login-button">

            <i class="fas fa-sign-in-alt"></i>

            Login to Sub-Admin Dashboard

        </button>

    </form>


    <!-- BACK TO ADMIN SELECTION -->
    <a href="/raya_campus_card/admin/index.php"
       class="back-button">

        <i class="fas fa-arrow-left"></i>

        Back to Administrator Selection

    </a>


    <!-- FOOTER -->
    <div class="footer">

        <div class="footer-line"></div>

        <p>
            <i class="fas fa-university"></i>
            Raya University
        </p>

        <p>
            Campus Card Management System
        </p>

        <p>
            &copy; <?= date("Y") ?> All Rights Reserved.
        </p>

    </div>

</div>

</body>
</html>
