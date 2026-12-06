
<?php
require_once "../config/database.php";

$message = "";
$messageType = "";

$count = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'Administrator'"
)->fetchColumn();

if ($count > 0) {
    die("
    <!DOCTYPE html>
    <html>
    <head>
        <title>Registration Disabled</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f3f6fb;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }
            .box {
                background: white;
                padding: 40px;
                border-radius: 12px;
                text-align: center;
                box-shadow: 0 5px 20px rgba(0,0,0,.1);
                max-width: 450px;
            }
            h2 { color: #c0392b; }
            a {
                display: inline-block;
                margin-top: 15px;
                padding: 12px 20px;
                background: #2471a3;
                color: white;
                text-decoration: none;
                border-radius: 6px;
            }
        </style>
    </head>
    <body>
        <div class='box'>
            <h2>Registration Disabled</h2>
            <p>An administrator already exists. Registration is disabled.</p>
            <a href='login.php'>Administrator Login</a>
            <a href='../index.php'>Back to Home</a>
        </div>
    </body>
    </html>
    ");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($full_name == "" || $username == "" || $password == "") {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, username, email, password_hash, role)
                VALUES (?, ?, ?, ?, 'Administrator')"
            );

            $stmt->execute([
                $full_name,
                $username,
                $email ?: null,
                $hash
            ]);

            $message = "Administrator created successfully!";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Registration failed. Check your username and email.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Administrator | Raya University</title>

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
    background: linear-gradient(135deg, #102b4e, #2471a3);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
}

.container {
    width: 100%;
    max-width: 520px;
    background: #ffffff;
    padding: 38px;
    border-radius: 15px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.2);
}

.logo {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;
    background: #eaf1f8;
    color: #2471a3;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 35px;
}

h2 {
    color: #102b4e;
    text-align: center;
    font-size: 25px;
    margin-bottom: 8px;
}

.subtitle {
    color: #718096;
    text-align: center;
    font-size: 14px;
    margin-bottom: 28px;
    line-height: 1.6;
}

.form-group {
    margin-bottom: 19px;
}

label {
    display: block;
    color: #263445;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
}

.input-box {
    position: relative;
}

.input-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #718096;
}

input {
    width: 100%;
    padding: 13px 14px 13px 42px;
    border: 1px solid #d8e0e9;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
    transition: 0.3s;
}

input:focus {
    border-color: #2471a3;
    box-shadow: 0 0 0 3px rgba(36,113,163,0.12);
}

.submit-button {
    width: 100%;
    border: none;
    padding: 14px;
    background: #2471a3;
    color: white;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    margin-top: 5px;
}

.submit-button:hover {
    background: #102b4e;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    text-align: center;
    font-size: 14px;
}

.success {
    background: #e5f7ed;
    color: #198754;
    border: 1px solid #b7e4c7;
}

.error {
    background: #fdeaea;
    color: #c0392b;
    border: 1px solid #f5c2c7;
}

.navigation {
    display: flex;
    gap: 12px;
    margin-top: 22px;
}

.navigation a {
    flex: 1;
    text-align: center;
    padding: 12px 8px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    background: #eaf1f8;
    color: #2471a3;
    transition: 0.3s;
}

.navigation a:hover {
    background: #d6e5f2;
}

footer {
    text-align: center;
    color: #999;
    font-size: 12px;
    margin-top: 25px;
}

@media(max-width: 500px) {

    .container {
        padding: 25px 18px;
    }

    h2 {
        font-size: 21px;
    }

    .navigation {
        flex-direction: column;
    }
}

</style>
</head>

<body>

<div class="container">

    <div class="logo">
        <i class="fas fa-user-shield"></i>
    </div>

    <h2>Create First Administrator</h2>

    <p class="subtitle">
        Raya University Campus Card Management System<br>
        Register the initial administrator account.
    </p>

    <?php if ($message != ""): ?>

        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <?php if ($messageType == "success"): ?>

        <div class="navigation">

            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i>
                Next: Administrator Login
            </a>

            <a href="../index.php">
                <i class="fas fa-home"></i>
                Back to Home
            </a>

        </div>

    <?php else: ?>

        <form method="POST">

            <div class="form-group">

                <label>Full Name</label>

                <div class="input-box">
                    <i class="fas fa-user"></i>

                    <input type="text"
                           name="full_name"
                           placeholder="Enter full name"
                           required>
                </div>

            </div>


            <div class="form-group">

                <label>Username</label>

                <div class="input-box">
                    <i class="fas fa-user-tag"></i>

                    <input type="text"
                           name="username"
                           placeholder="Enter username"
                           required>
                </div>

            </div>


            <div class="form-group">

                <label>Email Address</label>

                <div class="input-box">
                    <i class="fas fa-envelope"></i>

                    <input type="email"
                           name="email"
                           placeholder="Enter email address">
                </div>

            </div>


            <div class="form-group">

                <label>Password</label>

                <div class="input-box">
                    <i class="fas fa-lock"></i>

                    <input type="password"
                           name="password"
                           placeholder="Create password"
                           required>
                </div>

            </div>


            <button type="submit" class="submit-button">

                <i class="fas fa-user-plus"></i>
                Create Administrator

            </button>

        </form>


        <div class="navigation">

            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i>
                Administrator Login
            </a>

            <a href="../index.php">
                <i class="fas fa-home"></i>
                Back to Home
            </a>

        </div>

    <?php endif; ?>


    <footer>
        &copy; <?php echo date("Y"); ?>
        Raya University. All Rights Reserved.
    </footer>

</div>

</body>
</html>
