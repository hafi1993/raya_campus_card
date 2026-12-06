
<?php
session_start();
require_once "../config/database.php";

$error = "";

if (isset($_SESSION["cafeteria_user_id"])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($full_name === "" || $password === "") {
        $error = "Please enter your full name and password.";
    } else {
        $stmt = $conn->prepare("
            SELECT u.id, u.full_name, u.password_hash, u.status
            FROM users u
            INNER JOIN staff s ON s.user_id = u.id
            WHERE u.full_name = ?
              AND u.role = 'Cafeteria Staff'
              AND s.department = 'Cafeteria'
            LIMIT 1
        ");

        $stmt->execute([$full_name]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staff &&
            $staff["status"] === "Active" &&
            password_verify($password, $staff["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["cafeteria_user_id"] = $staff["id"];
            $_SESSION["cafeteria_name"] = $staff["full_name"];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid full name or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cafeteria Staff Login</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #173b63, #287c91);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 35px;
    border-radius: 14px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.logo {
    text-align: center;
    font-size: 45px;
    margin-bottom: 10px;
}

h2 {
    text-align: center;
    color: #173b63;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #287c91;
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 7px;
    background: #173b63;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #287c91;
}

.error {
    background: #ffe0e0;
    color: #a02020;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 18px;
    text-align: center;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #1769aa;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="login-box">

    <div class="logo">🍽️</div>

    <h2>Cafeteria Staff Login</h2>

    <p class="subtitle">
        Raya University Campus Card System
    </p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name</label>
        <input
            type="text"
            name="full_name"
            placeholder="Enter your registered full name"
            required
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Enter your password"
            required
        >

        <button type="submit">Login</button>

    </form>

    <a class="back" href="../index.php">
        Back to Home
    </a>

</div>

</body>
</html>
