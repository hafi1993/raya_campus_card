
<?php
session_start();
require_once "../config/database.php";

// ==========================================
// 1. CHECK SUPER ADMIN LOGIN SESSION
// ==========================================

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$adminId = (int) $_SESSION["admin_id"];
$adminName = $_SESSION["admin_name"] ?? "Super Admin";

$message = "";
$messageType = "";

// ==========================================
// 2. VERIFY SUPER ADMIN ACCOUNT
// ==========================================

$stmt = $conn->prepare("
    SELECT id
    FROM users
    WHERE id = ?
      AND role = 'Super Admin'
      AND status = 'Active'
    LIMIT 1
");

$stmt->execute([$adminId]);

$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}

// ==========================================
// 3. GET EXISTING SECURITY QUESTION
// ==========================================

$stmt = $conn->prepare("
    SELECT security_question
    FROM admin_security_questions
    WHERE admin_user_id = ?
    LIMIT 1
");

$stmt->execute([$adminId]);

$existing = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// 4. SAVE SECURITY QUESTION AND ANSWER
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $question = trim($_POST["security_question"] ?? "");
    $answer = trim($_POST["security_answer"] ?? "");
    $confirmAnswer = trim($_POST["confirm_answer"] ?? "");

    if (strlen($question) < 5 || strlen($question) > 255) {

        $message = "Security question must contain 5 to 255 characters.";
        $messageType = "error";

    } elseif (strlen($answer) < 8 || strlen($answer) > 255) {

        $message = "Security answer must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($answer !== $confirmAnswer) {

        $message = "Security answers do not match.";
        $messageType = "error";

    } else {

        try {

            $answerHash = password_hash(
                $answer,
                PASSWORD_DEFAULT
            );

            if ($existing) {

                // Update existing security question

                $stmt = $conn->prepare("
                    UPDATE admin_security_questions
                    SET security_question = ?,
                        answer_hash = ?,
                        failed_attempts = 0,
                        locked_until = NULL
                    WHERE admin_user_id = ?
                ");

                $stmt->execute([
                    $question,
                    $answerHash,
                    $adminId
                ]);

                $message = "Security question updated successfully!";

            } else {

                // Create new security question

                $stmt = $conn->prepare("
                    INSERT INTO admin_security_questions
                    (
                        admin_user_id,
                        security_question,
                        answer_hash
                    )
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $adminId,
                    $question,
                    $answerHash
                ]);

                $message = "Security question created successfully!";
            }

            $messageType = "success";

            // Refresh saved question

            $stmt = $conn->prepare("
                SELECT security_question
                FROM admin_security_questions
                WHERE admin_user_id = ?
                LIMIT 1
            ");

            $stmt->execute([$adminId]);

            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {

            $message = "Unable to save your security question. Please try again.";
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

<title>Super Admin Security Setup - Raya University</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f4f9;
    padding: 20px;
    color: #333;
}

.container {
    width: 100%;
    max-width: 650px;
    margin: 35px auto;
    background: white;
    padding: 32px;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.09);
}

.header {
    text-align: center;
    margin-bottom: 25px;
}

.header i {
    font-size: 48px;
    color: #2471a3;
    margin-bottom: 15px;
}

.header h2 {
    color: #123b66;
    margin-bottom: 10px;
}

.header p {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
}

.admin-name {
    background: #e8f3ff;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 22px;
    color: #123b66;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.information {
    background: #eef6ff;
    color: #17609a;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
    line-height: 1.5;
    font-size: 14px;
}

.form-group {
    margin-bottom: 22px;
}

label {
    display: block;
    margin-bottom: 9px;
    font-weight: bold;
    color: #333;
    line-height: 1.6;
}

label .number {
    display: inline-flex;
    width: 27px;
    height: 27px;
    align-items: center;
    justify-content: center;
    background: #123b66;
    color: white;
    border-radius: 50%;
    margin-right: 7px;
    font-size: 13px;
}

textarea,
input {
    display: block;
    width: 100%;
    padding: 14px;
    border: 1px solid #ccc;
    border-radius: 7px;
    outline: none;
    font-size: 15px;
    background: white;
}

textarea {
    min-height: 95px;
    resize: vertical;
}

textarea:focus,
input:focus {
    border-color: #2471a3;
    box-shadow: 0 0 5px rgba(36,113,163,0.2);
}

.help {
    color: #777;
    font-size: 12px;
    margin-top: 7px;
    line-height: 1.5;
}

button {
    width: 100%;
    padding: 15px;
    margin-top: 8px;
    background: #123b66;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

button:hover {
    background: #2471a3;
}

.security-note {
    margin-top: 22px;
    padding: 14px;
    background: #fff3cd;
    color: #856404;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.6;
}

.back {
    display: block;
    text-align: center;
    margin-top: 22px;
    color: #2471a3;
    text-decoration: none;
}

.back:hover {
    text-decoration: underline;
}

@media(max-width: 600px) {

    body {
        padding: 10px;
    }

    .container {
        margin: 15px auto;
        padding: 22px;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <i class="fas fa-shield-alt"></i>

        <h2>Super Admin Security Setup</h2>

        <p>
            Create a personal security question to recover
            your Super Admin password if you forget it.
        </p>

    </div>

    <div class="admin-name">

        <i class="fas fa-user-shield"></i>

        Super Admin:

        <strong>
            <?php echo htmlspecialchars($adminName); ?>
        </strong>

    </div>

    <?php if ($message): ?>

        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($existing): ?>

        <div class="information">

            <i class="fas fa-check-circle"></i>

            Your security question is already configured.
            You can update it below.

        </div>

    <?php else: ?>

        <div class="information">

            <i class="fas fa-info-circle"></i>

            Please complete all three steps to configure
            your Super Admin password recovery.

        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <!-- STEP 1: SECURITY QUESTION -->

        <div class="form-group">

            <label for="security_question">

                <span class="number">1</span>

                Enter your own security question.

            </label>

            <textarea
                id="security_question"
                name="security_question"
                placeholder="Example: What is the name of my first school?"
                maxlength="255"
                required
            ><?php echo htmlspecialchars($existing["security_question"] ?? ""); ?></textarea>

            <p class="help">
                Choose a question that only you can answer.
            </p>

        </div>

        <!-- STEP 2: SECURITY ANSWER -->

        <div class="form-group">

            <label for="security_answer">

                <span class="number">2</span>

                Enter an answer of at least 8 characters.

            </label>

            <input
                type="password"
                id="security_answer"
                name="security_answer"
                placeholder="Enter your security answer"
                minlength="8"
                maxlength="255"
                autocomplete="new-password"
                required
            >

            <p class="help">
                Your answer must contain at least 8 characters.
                Remember your answer exactly.
            </p>

        </div>

        <!-- STEP 3: CONFIRM ANSWER -->

        <div class="form-group">

            <label for="confirm_answer">

                <span class="number">3</span>

                Confirm your security answer.

            </label>

            <input
                type="password"
                id="confirm_answer"
                name="confirm_answer"
                placeholder="Enter the same answer again"
                minlength="8"
                maxlength="255"
                autocomplete="new-password"
                required
            >

        </div>

        <button type="submit">

            <i class="fas fa-save"></i>

            Save Security Question

        </button>

    </form>

    <div class="security-note">

        <i class="fas fa-exclamation-triangle"></i>

        <strong>Security Notice:</strong>

        Keep your answer private. The system stores a secure
        password hash instead of your original answer.

    </div>

    <a href="dashboard.php" class="back">

        <i class="fas fa-arrow-left"></i>

        Back to Super Admin Dashboard

    </a>

</div>

</body>
</html>
