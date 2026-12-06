
<?php
session_start();

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT * FROM users
         WHERE username = ?
         AND role = 'Student'
         AND status = 'Active'
         LIMIT 1"
    );

    $stmt->execute([$username]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student && password_verify($password, $student["password_hash"])) {

        session_regenerate_id(true);

        $_SESSION["student_user_id"] = $student["id"];
        $_SESSION["student_name"] = $student["full_name"];

        header("Location: dashboard.php");
        exit();

    } else {
        $message = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Login - Raya University</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #142d4e, #2563eb);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.login-container {
    background: white;
    width: 90%;
    max-width: 430px;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

h2 {
    text-align: center;
    color: #142d4e;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #64748b;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #334155;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #2563eb;
}

.password-box {
    display: flex;
}

.password-box input {
    flex: 1;
}

.show-btn {
    border: none;
    background: #64748b;
    color: white;
    padding: 0 12px;
    cursor: pointer;
    border-radius: 5px;
}

.login-btn {
    width: 100%;
    padding: 13px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
}

.login-btn:hover {
    background: #142d4e;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 18px;
    text-align: center;
}

.back-link {
    display: block;
    text-align: center;
    margin-top: 22px;
    color: #2563eb;
    text-decoration: none;
}

.back-link:hover {
    text-decoration: underline;
}

</style>
</head>

<body>

<div class="login-container">

    <h2>RAYA UNIVERSITY</h2>

    <p class="subtitle">Student Campus Card Login</p>

    <?php if ($message !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Username</label>

            <input type="text"
                   name="username"
                   placeholder="Enter your username"
                   required>

        </div>

        <div class="form-group">

            <label>Password</label>

            <div class="password-box">

                <input type="password"
                       name="password"
                       id="password"
                       placeholder="Enter your password"
                       required>

                <button type="button"
                        class="show-btn"
                        onclick="togglePassword()">
                    Show
                </button>

            </div>

        </div>

        <button type="submit" class="login-btn">
            Student Login
        </button>

    </form>

    <a href="../index.php" class="back-link">
        Back to Home
    </a>

</div>

<script>

function togglePassword() {

    const password = document.getElementById("password");
    const button = document.querySelector(".show-btn");

    if (password.type === "password") {

        password.type = "text";
        button.textContent = "Hide";

    } else {

        password.type = "password";
        button.textContent = "Show";

    }
}

</script>

</body>
</html>
