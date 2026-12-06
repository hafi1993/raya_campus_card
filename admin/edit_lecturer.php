
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

/*
|--------------------------------------------------------------------------
| ACCESS CONTROL
|--------------------------------------------------------------------------
*/

$hasAccess = false;
$loginUrl = "login.php";
$dashboardUrl = "dashboard.php";

// Super Admin
if (isset($_SESSION["admin_id"])) {

    $check = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'Super Admin'
          AND status = 'Active'
        LIMIT 1
    ");

    $check->execute([$_SESSION["admin_id"]]);

    if ($check->fetch()) {
        $hasAccess = true;
    }

// Lecturer Sub-Admin
} elseif (isset($_SESSION["sub_admin_id"])) {

    $check = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'Sub-Admin'
          AND sub_admin_type = 'Lecturer'
          AND status = 'Active'
        LIMIT 1
    ");

    $check->execute([$_SESSION["sub_admin_id"]]);

    if ($check->fetch()) {
        $hasAccess = true;
        $loginUrl = "sub_admin/login.php";
        $dashboardUrl = "sub_admin/dashboard.php";
    }
}

if (!$hasAccess) {
    header("Location: " . $loginUrl);
    exit();
}

/*
|--------------------------------------------------------------------------
| VALIDATE LECTURER USER ID
|--------------------------------------------------------------------------
*/

if (
    !isset($_GET["user_id"]) ||
    !ctype_digit((string)$_GET["user_id"]) ||
    (int)$_GET["user_id"] < 1
) {
    die("Invalid lecturer ID.");
}

$user_id = (int)$_GET["user_id"];

$message = "";
$messageType = "";

/*
|--------------------------------------------------------------------------
| GET LECTURER INFORMATION
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.username,
        u.email,
        u.status,
        l.department,
        l.phone
    FROM users u
    INNER JOIN lecturers l
        ON u.id = l.user_id
    WHERE u.id = ?
      AND u.role = 'Lecturer'
    LIMIT 1
");

$stmt->execute([$user_id]);

$lecturer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecturer) {
    die("Lecturer not found.");
}

/*
|--------------------------------------------------------------------------
| UPDATE LECTURER INFORMATION
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $status = trim($_POST["status"] ?? "");

    if (
        $full_name === "" ||
        $username === "" ||
        $email === "" ||
        $department === "" ||
        $phone === "" ||
        $status === ""
    ) {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (!preg_match("/^09[0-9]{8}$/", $phone)) {

        $message = "Phone number must start with 09 and contain exactly 10 digits.";
        $messageType = "error";

    } elseif (!in_array($status, ["Active", "Inactive"], true)) {

        $message = "Invalid account status.";
        $messageType = "error";

    } else {

        try {

            // Check duplicate username or email
            $duplicate = $conn->prepare("
                SELECT id
                FROM users
                WHERE (username = ? OR email = ?)
                  AND id != ?
                LIMIT 1
            ");

            $duplicate->execute([
                $username,
                $email,
                $user_id
            ]);

            if ($duplicate->fetch()) {

                $message = "Username or email already belongs to another account.";
                $messageType = "error";

            } else {

                $conn->beginTransaction();

                // Update users table
                $updateUser = $conn->prepare("
                    UPDATE users
                    SET
                        full_name = ?,
                        username = ?,
                        email = ?,
                        status = ?
                    WHERE id = ?
                      AND role = 'Lecturer'
                ");

                $updateUser->execute([
                    $full_name,
                    $username,
                    $email,
                    $status,
                    $user_id
                ]);

                // Update lecturers table
                $updateLecturer = $conn->prepare("
                    UPDATE lecturers
                    SET
                        department = ?,
                        phone = ?
                    WHERE user_id = ?
                ");

                $updateLecturer->execute([
                    $department,
                    $phone,
                    $user_id
                ]);

                $conn->commit();

                $message = "Lecturer information updated successfully!";
                $messageType = "success";

                // Refresh lecturer information
                $stmt->execute([$user_id]);
                $lecturer = $stmt->fetch(PDO::FETCH_ASSOC);
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Update failed. Please check the information and try again.";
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

<title>Edit Lecturer | Raya University</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.container {
    max-width: 750px;
    margin: 30px auto;
}

.form-box {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

h2 {
    color: #12345a;
    margin-top: 0;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
}

input:focus,
select:focus {
    outline: none;
    border-color: #2563eb;
}

.username-field {
    background: #f8fafc;
}

.button-group {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.update-btn {
    padding: 12px 22px;
    background: #12345a;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 15px;
}

.update-btn:hover {
    background: #1d4e89;
}

.cancel-btn {
    padding: 12px 22px;
    background: #64748b;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.cancel-btn:hover {
    background: #475569;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.note {
    color: #64748b;
    font-size: 13px;
    margin-top: 6px;
}

@media (max-width: 600px) {

    body {
        padding: 12px;
    }

    .form-box {
        padding: 20px;
    }

    .button-group {
        flex-direction: column;
    }

    .update-btn,
    .cancel-btn {
        width: 100%;
        text-align: center;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="form-box">

        <h2>Edit Lecturer Information</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($lecturer["full_name"]); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    value="<?php echo htmlspecialchars($lecturer["username"]); ?>"
                    class="username-field"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($lecturer["email"]); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Department</label>

                <input
                    type="text"
                    name="department"
                    value="<?php echo htmlspecialchars($lecturer["department"]); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    value="<?php echo htmlspecialchars($lecturer["phone"]); ?>"
                    pattern="09[0-9]{8}"
                    maxlength="10"
                    minlength="10"
                    title="Phone number must start with 09 and contain exactly 10 digits."
                    required
                >
            </div>

            <div class="form-group">
                <label>Account Status</label>

                <select name="status" required>

                    <option
                        value="Active"
                        <?php echo $lecturer["status"] === "Active" ? "selected" : ""; ?>
                    >
                        Active
                    </option>

                    <option
                        value="Inactive"
                        <?php echo $lecturer["status"] === "Inactive" ? "selected" : ""; ?>
                    >
                        Inactive
                    </option>

                </select>
            </div>

            <p class="note">
                The lecturer's password will not be changed on this page.
            </p>

            <div class="button-group">

                <button type="submit" class="update-btn">
                    Update Lecturer
                </button>

                <a href="lecturers.php" class="cancel-btn">
                    Back to Lecturers
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
