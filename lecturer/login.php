
<?php
session_start();
require_once "../config/database.php";

if (isset($_SESSION["lecturer_user_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter your username and password.";
    } else {

        $stmt = $conn->prepare("
            SELECT *
            FROM users
            WHERE username = ?
              AND role = 'Lecturer'
              AND status = 'Active'
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $lecturer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($lecturer && password_verify($password, $lecturer["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["lecturer_user_id"] = $lecturer["id"];
            $_SESSION["lecturer_name"] = $lecturer["full_name"];

            header("Location: dashboard.php");
            exit();

        } else {
            $error = "Invalid username or password!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lecturer Login - Raya University</title>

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
    background: linear-gradient(135deg, #102b4e, #2874a6);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

/* LOGIN BOX */
.login-box {
    background: white;
    width: 100%;
    max-width: 430px;
    padding: 40px 35px;
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.25);
    animation: appear 0.6s ease;
}

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* LECTURER ICON */
.login-icon {
    width: 85px;
    height: 85px;
    background: #12345a;
    color: white;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 20px;
    font-size: 36px;
    box-shadow: 0 5px 15px rgba(18,52,90,0.3);
}

/* HEADING */
.university-name {
    text-align: center;
    color: #2563eb;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

h2 {
    text-align: center;
    color: #12345a;
    font-size: 26px;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #64748b;
    font-size: 14px;
    margin-bottom: 30px;
}

/* FORM */
.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #334155;
    font-size: 14px;
}

.input-box {
    position: relative;
}

.input-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #2563eb;
}

input {
    width: 100%;
    padding: 14px 14px 14px 43px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    outline: none;
    transition: 0.3s;
}

input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

/* LOGIN BUTTON */
.login-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #12345a;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 8px;
    transition: 0.3s;
}

.login-btn i {
    margin-right: 8px;
}

.login-btn:hover {
    background: #2563eb;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(37,99,235,0.25);
}

/* ERROR MESSAGE */
.error {
    background: #fee2e2;
    color: #b91c1c;
    border-left: 4px solid #dc2626;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 14px;
}

/* HOME BUTTON */
.home-btn {
    display: block;
    text-align: center;
    margin-top: 22px;
    padding: 13px;
    background: #e2e8f0;
    color: #12345a;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    font-size: 14px;
    transition: 0.3s;
}

.home-btn:hover {
    background: #cbd5e1;
    transform: translateY(-2px);
}

/* FOOTER */
.footer {
    text-align: center;
    margin-top: 25px;
    padding-top: 18px;
    border-top: 1px solid #e5e7eb;
    color: #94a3b8;
    font-size: 12px;
    line-height: 1.7;
}

/* MOBILE */
@media(max-width: 480px) {
    .login-box {
        padding: 30px 22px;
    }

    h2 {
        font-size: 23px;
    }
}

</style>
</head>

<body>

<div class="login-box">

    <div class="login-icon">
        <i class="fas fa-chalkboard-teacher"></i>
    </div>

    <p class="university-name">RAYA UNIVERSITY</p>

    <h2>Lecturer Login</h2>

    <p class="subtitle">
        Campus Card Management System
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Username</label>

            <div class="input-box">
                <i class="fas fa-user"></i>

                <input
                    type="text"
                    name="username"
                    placeholder="Enter your username"
                    value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="username"
                    required
                >
            </div>

        </div>

        <div class="form-group">

            <label>Password</label>

            <div class="input-box">
                <i class="fas fa-lock"></i>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

        </div>

        <button type="submit" class="login-btn">
            <i class="fas fa-sign-in-alt"></i>
            Login
        </button>

    </form>

    <a href="../index.php" class="home-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Home
    </a>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> Raya University
        <br>
        Campus Card Management System
    </div>

</div>

</body>
</html>
