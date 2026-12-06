
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

$message = "";
$security_question = "";
$verified = false;

// Clear old recovery authorization when opening the page
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    unset(
        $_SESSION["recovery_admin_id"],
        $_SESSION["recovery_verified"],
        $_SESSION["recovery_expires"]
    );
}

// Step 1: Find the active Super Admin security question
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } else {

        $stmt = $conn->prepare(
            "SELECT u.id, sq.security_question
             FROM users u
             INNER JOIN admin_security_questions sq
                ON sq.admin_user_id = u.id
             WHERE u.email = ?
             AND u.role = 'Super Admin'
             AND u.status = 'Active'
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {

            $_SESSION["recovery_admin_id"] = (int)$admin["id"];
            $security_question = $admin["security_question"];

        } else {
            $message = "No eligible Super Admin account or security question was found.";
        }
    }
}

// Step 2: Verify the security answer
if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["verify_answer"])
) {

    $admin_id = (int)($_SESSION["recovery_admin_id"] ?? 0);
    $answer = trim($_POST["security_answer"] ?? "");

    if ($admin_id <= 0 || $answer === "") {
        $message = "Please enter your security answer.";
    } else {

        $stmt = $conn->prepare(
            "SELECT sq.answer_hash,
                    sq.failed_attempts,
                    sq.locked_until,
                    sq.security_question
             FROM admin_security_questions sq
             INNER JOIN users u ON u.id = sq.admin_user_id
             WHERE sq.admin_user_id = ?
             AND u.role = 'Super Admin'
             AND u.status = 'Active'
             LIMIT 1"
        );

        $stmt->execute([$admin_id]);
        $security = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$security) {

            $message = "Security question not found. Contact the system administrator.";

        } elseif (
            !empty($security["locked_until"])
            && strtotime($security["locked_until"]) > time()
        ) {

            $message = "Too many incorrect attempts. Please try again after "
                . date("H:i", strtotime($security["locked_until"])) . ".";

        } elseif (password_verify($answer, $security["answer_hash"])) {

            $stmt = $conn->prepare(
                "UPDATE admin_security_questions
                 SET failed_attempts = 0,
                     locked_until = NULL
                 WHERE admin_user_id = ?"
            );
            $stmt->execute([$admin_id]);

            $_SESSION["recovery_verified"] = true;
            $_SESSION["recovery_expires"] = time() + 600;

            header("Location: reset_password.php");
            exit();

        } else {

            $attempts = (int)$security["failed_attempts"] + 1;

            if ($attempts >= 5) {

                $locked_until = date(
                    "Y-m-d H:i:s",
                    time() + 900
                );

                $stmt = $conn->prepare(
                    "UPDATE admin_security_questions
                     SET failed_attempts = 0,
                         locked_until = ?
                     WHERE admin_user_id = ?"
                );

                $stmt->execute([$locked_until, $admin_id]);

                unset($_SESSION["recovery_admin_id"]);

                $message = "Too many incorrect answers. Recovery is locked for 15 minutes.";

            } else {

                $stmt = $conn->prepare(
                    "UPDATE admin_security_questions
                     SET failed_attempts = ?
                     WHERE admin_user_id = ?"
                );

                $stmt->execute([$attempts, $admin_id]);

                $remaining = 5 - $attempts;

                $message = "Incorrect security answer. "
                    . $remaining . " attempt(s) remaining.";
            }
        }
    }
}

// Load question again when the email has already been verified
if (
    !empty($_SESSION["recovery_admin_id"])
    && empty($_SESSION["recovery_verified"])
) {

    $stmt = $conn->prepare(
        "SELECT sq.security_question
         FROM admin_security_questions sq
         INNER JOIN users u ON u.id = sq.admin_user_id
         WHERE sq.admin_user_id = ?
         AND u.role = 'Super Admin'
         AND u.status = 'Active'
         LIMIT 1"
    );

    $stmt->execute([
        (int)$_SESSION["recovery_admin_id"]
    ]);

    $security_question = $stmt->fetchColumn() ?: "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Super Admin Password Recovery</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #eef2f7;
}

.container {
    max-width: 440px;
    margin: 65px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.10);
}

h2 {
    text-align: center;
    color: #12345a;
    margin-top: 0;
}

p {
    color: #555;
    line-height: 1.6;
}

label {
    display: block;
    margin-top: 17px;
    margin-bottom: 7px;
    font-weight: bold;
    color: #333;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 20px;
    background: #12345a;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    cursor: pointer;
}

button:hover {
    background: #2874a6;
}

.question {
    margin-top: 20px;
    padding: 15px;
    background: #e8f3ff;
    border-left: 4px solid #2874a6;
    border-radius: 5px;
    color: #12345a;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.message {
    margin-top: 15px;
    padding: 12px;
    background: #fff0f0;
    color: #a12626;
    border-radius: 6px;
    overflow-wrap: anywhere;
}

.back {
    text-align: center;
    margin-top: 22px;
}

a {
    color: #0876c9;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

    <h2>Super Admin Password Recovery</h2>

    <p>
        Enter your Super Admin email address to retrieve
        your saved security question.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($security_question === ""): ?>

        <form method="POST">

            <label>Super Admin Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your registered email"
                required
            >

            <button type="submit">
                Find Security Question
            </button>

        </form>

    <?php else: ?>

        <div class="question">
            Security Question:<br><br>
            <?php echo htmlspecialchars($security_question); ?>
        </div>

        <form method="POST">

            <label>Enter Your Security Answer</label>

            <input
                type="password"
                name="security_answer"
                placeholder="Enter your answer"
                required
                autocomplete="off"
            >

            <button type="submit" name="verify_answer">
                Verify Security Answer
            </button>

        </form>

    <?php endif; ?>

    <div class="back">
        <a href="login.php">Back to Super Admin Login</a>
    </div>

</div>

</body>
</html>
