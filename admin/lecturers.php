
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
$dashboardUrl = "dashboard.php";
$loginUrl = "login.php";

// Super Admin access
if (isset($_SESSION["admin_id"])) {

    $checkAdmin = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'Super Admin'
          AND status = 'Active'
        LIMIT 1
    ");

    $checkAdmin->execute([$_SESSION["admin_id"]]);

    if ($checkAdmin->fetch()) {
        $hasAccess = true;
    }

// Lecturer Sub-Admin access
} elseif (isset($_SESSION["sub_admin_id"])) {

    $checkSubAdmin = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'Sub-Admin'
          AND sub_admin_type = 'Lecturer'
          AND status = 'Active'
        LIMIT 1
    ");

    $checkSubAdmin->execute([$_SESSION["sub_admin_id"]]);

    if ($checkSubAdmin->fetch()) {
        $hasAccess = true;
        $dashboardUrl = "sub_admin/dashboard.php";
        $loginUrl = "sub_admin/login.php";
    }
}

if (!$hasAccess) {
    header("Location: " . $loginUrl);
    exit();
}

$message = "";
$messageType = "";

/*
|--------------------------------------------------------------------------
| REGISTER LECTURER
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $department = trim($_POST["department"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if (
        $full_name === "" ||
        $username === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === "" ||
        $department === "" ||
        $phone === ""
    ) {
        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (!preg_match("/^09[0-9]{8}$/", $phone)) {
        $message = "Phone number must start with 09 and contain exactly 10 digits.";
        $messageType = "error";

    } elseif (strlen($password) < 6) {
        $message = "Password must contain at least 6 characters.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        try {
            $conn->beginTransaction();

            // Check duplicate username or email
            $check = $conn->prepare("
                SELECT id
                FROM users
                WHERE username = ? OR email = ?
                LIMIT 1
            ");

            $check->execute([$username, $email]);

            if ($check->fetch()) {

                $conn->rollBack();

                $message = "Username or email already exists.";
                $messageType = "error";

            } else {

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Create lecturer account
                $stmt = $conn->prepare("
                    INSERT INTO users
                    (
                        full_name,
                        username,
                        email,
                        password_hash,
                        role,
                        status
                    )
                    VALUES (?, ?, ?, ?, 'Lecturer', 'Active')
                ");

                $stmt->execute([
                    $full_name,
                    $username,
                    $email,
                    $password_hash
                ]);

                $user_id = $conn->lastInsertId();

                // Create lecturer details
                $stmt = $conn->prepare("
                    INSERT INTO lecturers
                    (user_id, department, phone)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $user_id,
                    $department,
                    $phone
                ]);

                $conn->commit();

                $message = "Lecturer registered successfully!";
                $messageType = "success";
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Registration failed. Please check the information and try again.";
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| GET REGISTERED LECTURERS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        users.id,
        users.full_name,
        users.username,
        users.email,
        users.status,
        lecturers.department,
        lecturers.phone
    FROM users
    INNER JOIN lecturers
        ON users.id = lecturers.user_id
    WHERE users.role = 'Lecturer'
    ORDER BY users.id DESC
");

$stmt->execute();

$lecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lecturer Management | Raya University</title>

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
    max-width: 1150px;
    margin: auto;
}

h2 {
    color: #12345a;
    margin-bottom: 20px;
}

.form-box,
.table-box {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

label {
    font-weight: bold;
    margin-bottom: 7px;
}

input {
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
    width: 100%;
}

input:focus {
    outline: none;
    border-color: #2563eb;
}

.submit-btn {
    margin-top: 20px;
    padding: 12px 25px;
    border: none;
    border-radius: 6px;
    background: #12345a;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

.submit-btn:hover {
    background: #1d4e89;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

th {
    background: #12345a;
    color: white;
}

tr:hover {
    background: #f8fafc;
}

.status {
    color: #15803d;
    font-weight: bold;
}

.back-btn {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 16px;
    background: #475569;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.back-btn:hover {
    background: #334155;
}

.edit-btn {
    display: inline-block;
    padding: 7px 13px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
}

.edit-btn:hover {
    background: #1d4ed8;
}

.table-scroll {
    overflow-x: auto;
}

@media (max-width: 650px) {
    body {
        padding: 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-box,
    .table-box {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="<?php echo htmlspecialchars($dashboardUrl); ?>"
       class="back-btn">
        ← Back to Dashboard
    </a>

    <h2>Lecturer Management</h2>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- REGISTER NEW LECTURER -->
    <div class="form-box">

        <h2>Register New Lecturer</h2>

        <form method="POST" action="">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter lecturer full name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="Enter username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input
                        type="email"
                        name="email"
                        placeholder="Enter email address"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <input
                        type="text"
                        name="department"
                        placeholder="Enter department"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="Enter password"
                        minlength="6"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input
                        type="password"
                        name="confirm_password"
                        placeholder="Confirm password"
                        minlength="6"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="tel"
                        name="phone"
                        placeholder="0912345678"
                        pattern="09[0-9]{8}"
                        maxlength="10"
                        minlength="10"
                        title="Phone number must start with 09 and contain exactly 10 digits."
                        required
                    >
                </div>

            </div>

            <button type="submit" class="submit-btn">
                Register Lecturer
            </button>

        </form>

    </div>

    <!-- REGISTERED LECTURERS -->
    <div class="table-box">

        <h2>Registered Lecturers</h2>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($lecturers) > 0): ?>

                    <?php $number = 1; ?>

                    <?php foreach ($lecturers as $lecturer): ?>

                        <tr>

                            <td>
                                <?php echo $number++; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($lecturer["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($lecturer["username"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($lecturer["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($lecturer["department"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($lecturer["phone"]); ?>
                            </td>

                            <td class="status">
                                <?php echo htmlspecialchars($lecturer["status"]); ?>
                            </td>

                            <td>
                                <a
                                    class="edit-btn"
                                    href="edit_lecturer.php?user_id=<?php echo (int)$lecturer["id"]; ?>"
                                >
                                    Edit
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">
                            No lecturers registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
