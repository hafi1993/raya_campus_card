
<?php
session_start();
require_once "../config/database.php";

if (isset($_SESSION["librarian_user_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($fullName === "" || $password === "") {
        $error = "Please enter your full name and password.";
    } else {

        $stmt = $conn->prepare("
            SELECT id, full_name, username, password_hash, role, status
            FROM users
            WHERE full_name = ?
              AND role = 'Librarian'
            LIMIT 1
        ");

        $stmt->execute([$fullName]);
        $librarian = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $librarian &&
            $librarian["status"] === "Active" &&
            password_verify($password, $librarian["password_hash"])
        ) {
            session_regenerate_id(true);

            $_SESSION["librarian_user_id"] = $librarian["id"];
            $_SESSION["librarian_name"] = $librarian["full_name"];

            header("Location: dashboard.php");
            exit();

        } else {
            $error = "Invalid full name or password, or account is inactive.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Librarian Login - Raya University</title>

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
    background: linear-gradient(135deg, #172b4d, #8054a5);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

/* LOGIN CONTAINER */
.login-box {
    background: #ffffff;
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

/* ICON */
.login-icon {
    width: 85px;
    height: 85px;
    background: #8054a5;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 36px;
    box-shadow: 0 5px 15px rgba(128,84,165,0.3);
}

/* HEADINGS */
h2 {
    text-align: center;
    color: #172b4d;
    font-size: 25px;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #777;
    font-size: 14px;
    margin-bottom: 30px;
}

.university-name {
    text-align: center;
    color: #8054a5;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

/* FORM */
.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #263445;
    font-weight: 600;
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
    color: #8054a5;
}

input {
    width: 100%;
    padding: 14px 14px 14px 43px;
    border: 1px solid #d5dce5;
    border-radius: 8px;
    font-size: 15px;
    outline: none;
    transition: 0.3s;
}

input:focus {
    border-color: #8054a5;
    box-shadow: 0 0 0 3px rgba(128,84,165,0.12);
}

/* LOGIN BUTTON */
button {
    width: 100%;
    padding: 14px;
    background: #8054a5;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 8px;
    transition: 0.3s;
}

button i {
    margin-right: 8px;
}

button:hover {
    background: #633b85;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(128,84,165,0.3);
}

/* ERROR MESSAGE */
.error {
    background: #fdecea;
    color: #a93226;
    border-left: 4px solid #c0392b;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 14px;
}

/* HOME LINK */
.home {
    text-align: center;
    margin-top: 25px;
}

.home a {
    color: #8054a5;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.home a:hover {
    color: #172b4d;
    text-decoration: underline;
}

.home i {
    margin-right: 6px;
}

/* FOOTER */
.footer {
    text-align: center;
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid #eee;
    color: #999;
    font-size: 12px;
}

@media(max-width: 480px) {
    .login-box {
        padding: 30px 22px;
    }

    h2 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="login-box">

    <div class="login-icon">
        <i class="fas fa-book-reader"></i>
    </div>

    <p class="university-name">RAYA UNIVERSITY</p>

    <h2>Librarian Login</h2>

    <p class="subtitle">
        Access the University Library System
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Full Name</label>

            <div class="input-box">
                <i class="fas fa-user"></i>

                <input
                    type="text"
                    name="full_name"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    autocomplete="name"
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
                    required
                    autocomplete="current-password"
                >
            </div>

        </div>

        <button type="submit">
            <i class="fas fa-sign-in-alt"></i>
            Login
        </button>

    </form>

    <div class="home">
        <a href="../index.php">
            <i class="fas fa-arrow-left"></i>
            Back to Home
        </a>
    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> Raya University
        <br>
        Campus Card Management System
    </div>

</div>

</body>
</html>
