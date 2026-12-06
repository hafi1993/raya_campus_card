
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

$message = "";
$success = false;

// Check whether the security answer was verified
$admin_id = (int)($_SESSION["recovery_admin_id"] ?? 0);

$recovery_authorized =
    !empty($_SESSION["recovery_verified"])
    && $_SESSION["recovery_verified"] === true
    && !empty($_SESSION["recovery_expires"])
    && time() <= (int)$_SESSION["recovery_expires"]
    && $admin_id > 0;

if (!$recovery_authorized) {

    unset(
        $_SESSION["recovery_admin_id"],
        $_SESSION["recovery_verified"],
        $_SESSION["recovery_expires"]
    );

    $message = "Unauthorized access. Please verify your security answer first.";

} else {

    // Confirm that this is still the active Super Admin
    $stmt = $conn->prepare(
        "SELECT id
         FROM users
         WHERE id = ?
         AND role = 'Super Admin'
         AND status = 'Active'
         LIMIT 1"
    );

    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {

        unset(
            $_SESSION["recovery_admin_id"],
            $_SESSION["recovery_verified"],
            $_SESSION["recovery_expires"]
        );

        $message = "Super Admin account was not found or is inactive.";

    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } else {

            try {

                $conn->beginTransaction();

                // Lock and verify the same Super Admin account
                $stmt = $conn->prepare(
                    "SELECT id
                     FROM users
                     WHERE id = ?
                     AND role = 'Super Admin'
                     AND status = 'Active'
                     FOR UPDATE"
                );

                $stmt->execute([$admin_id]);
                $valid_admin = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$valid_admin) {
                    throw new Exception(
                        "Super Admin account is no longer available."
                    );
                }

                // Hash the new password
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Update only the verified Super Admin
                $stmt = $conn->prepare(
                    "UPDATE users
                     SET password_hash = ?
                     WHERE id = ?
                     AND role = 'Super Admin'
                     AND status = 'Active'"
                );

                $stmt->execute([
                    $password_hash,
                    $admin_id
                ]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception(
                        "Password could not be updated. Please try again."
                    );
                }

                $conn->commit();

                // Remove recovery authorization
                unset(
                    $_SESSION["recovery_admin_id"],
                    $_SESSION["recovery_verified"],
                    $_SESSION["recovery_expires"]
                );

                $success = true;

                $message =
                    "Password changed successfully! You can now log in.";

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reset Super Admin Password</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #eef2f7;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 430px;
    margin: 70px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

h2 {
    text-align: center;
    color: #12345a;
}

p {
    color: #555;
    line-height: 1.5;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
    color: #333;
}

input {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #12345a;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #2874a6;
}

.message {
    padding: 13px;
    margin: 18px 0;
    background: #e8f3ff;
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

    <h2>Reset Super Admin Password</h2>

    <p>
        Enter your new password below.
        Your password must contain at least 8 characters.
    </p>

    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>

    <?php if ($recovery_authorized && !$success && isset($admin)): ?>

        <form method="POST">

            <label>New Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter new password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm new password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Change Password
            </button>

        </form>

    <?php endif; ?>

    <div class="back">
        <a href="login.php">Back to Super Admin Login</a>
    </div>

</div>

</body>
</html>
