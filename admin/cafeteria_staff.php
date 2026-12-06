
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

$success = "";
$error = "";
$dashboardLink = "";

/* =====================================
   CHECK SUPER ADMIN OR CAFETERIA SUB-ADMIN
===================================== */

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

    if (!$check->fetch()) {
        unset($_SESSION["admin_id"], $_SESSION["admin_name"]);
        header("Location: login.php");
        exit();
    }

    // Super Admin dashboard
    $dashboardLink = "dashboard.php";

} elseif (isset($_SESSION["sub_admin_id"])) {

    $check = $conn->prepare("
        SELECT id, full_name, sub_admin_type
        FROM users
        WHERE id = ?
          AND role = 'Sub-Admin'
          AND sub_admin_type = 'Cafeteria'
          AND status = 'Active'
        LIMIT 1
    ");

    $check->execute([$_SESSION["sub_admin_id"]]);

    $subAdmin = $check->fetch(PDO::FETCH_ASSOC);

    if (!$subAdmin) {

        unset(
            $_SESSION["sub_admin_id"],
            $_SESSION["sub_admin_name"],
            $_SESSION["sub_admin_type"]
        );

        header("Location: sub_admin/login.php?error=account");
        exit();
    }

    // Cafeteria Sub-Admin dashboard
    $dashboardLink = "sub_admin/dashboard.php";

} else {

    header("Location: sub_admin/login.php");
    exit();
}

/* =====================================
   CSRF SECURITY TOKEN
===================================== */

if (empty($_SESSION["cafeteria_csrf"])) {
    $_SESSION["cafeteria_csrf"] = bin2hex(random_bytes(32));
}

/* =====================================
   REGISTER CAFETERIA STAFF
===================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["register_staff"])
) {

    if (
        !hash_equals(
            $_SESSION["cafeteria_csrf"],
            $_POST["csrf_token"] ?? ""
        )
    ) {

        $error = "Invalid request. Please try again.";

    } else {

        $full_name = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $phone = trim($_POST["phone"] ?? "");

        if (
            $full_name === "" ||
            $email === "" ||
            $password === "" ||
            $phone === ""
        ) {

            $error = "Please fill in all fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } elseif (strlen($password) < 6) {

            $error = "Password must contain at least 6 characters.";

        } elseif (!preg_match('/^09[0-9]{8}$/', $phone)) {

            $error = "Phone number must start with 09 and contain 10 digits.";

        } else {

            try {

                $conn->beginTransaction();

                // Check duplicate email or username
                $check = $conn->prepare("
                    SELECT id
                    FROM users
                    WHERE email = ? OR username = ?
                    LIMIT 1
                ");

                $check->execute([$email, $email]);

                if ($check->fetch()) {
                    throw new Exception(
                        "This email is already registered."
                    );
                }

                $username = $email;

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Create user account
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
                    VALUES (?, ?, ?, ?, 'Cafeteria Staff', 'Active')
                ");

                $stmt->execute([
                    $full_name,
                    $username,
                    $email,
                    $password_hash
                ]);

                $user_id = $conn->lastInsertId();

                // Generate cafeteria staff ID
                $staff_id = "CAF-" . strtoupper(
                    bin2hex(random_bytes(4))
                );

                // Create staff record
                $staff = $conn->prepare("
                    INSERT INTO staff
                    (
                        user_id,
                        staff_id,
                        department,
                        position,
                        phone
                    )
                    VALUES (?, ?, 'Cafeteria', 'Cafeteria Staff', ?)
                ");

                $staff->execute([
                    $user_id,
                    $staff_id,
                    $phone
                ]);

                $conn->commit();

                $success = "Cafeteria staff registered successfully. Staff ID: " . $staff_id;

                $_POST = [];

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                if ($e->getCode() === "23000") {
                    $error = "This email or username is already registered.";
                } else {
                    $error = "Database error. Please check your database tables.";
                }

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

/* =====================================
   GET CAFETERIA STAFF LIST
===================================== */

$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.full_name,
        u.email,
        u.status,
        u.created_at,
        s.staff_id,
        s.phone,
        s.department,
        s.position
    FROM users u
    INNER JOIN staff s ON s.user_id = u.id
    WHERE u.role = 'Cafeteria Staff'
      AND s.department = 'Cafeteria'
    ORDER BY u.id DESC
");

$stmt->execute();

$staff_members = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cafeteria Staff Management - Raya University</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263445;
    padding: 25px;
}

.container {
    max-width: 1200px;
    margin: auto;
}

.header {
    background: #123d70;
    color: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.header h1 {
    font-size: 25px;
    margin-bottom: 8px;
}

.header p {
    font-size: 14px;
    color: #e1eaf5;
}

.top-link {
    display: inline-block;
    margin-bottom: 20px;
    background: #123d70;
    color: white;
    padding: 11px 17px;
    text-decoration: none;
    border-radius: 6px;
}

.top-link:hover {
    background: #0b2b50;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.card h2 {
    margin-bottom: 20px;
    color: #123d70;
    font-size: 21px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 7px;
    font-weight: bold;
    font-size: 14px;
}

.form-group input {
    padding: 12px;
    border: 1px solid #ccd5df;
    border-radius: 6px;
    font-size: 15px;
    width: 100%;
}

.form-group input:focus {
    outline: none;
    border-color: #1768ad;
}

.full-width {
    grid-column: 1 / -1;
}

button {
    background: #1266a8;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    cursor: pointer;
    margin-top: 5px;
}

button:hover {
    background: #0b477a;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.success {
    background: #d9f5e3;
    color: #176b36;
    border: 1px solid #a9e5bd;
}

.error {
    background: #ffe1e1;
    color: #a32323;
    border: 1px solid #f2baba;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e2e7ed;
    text-align: left;
    font-size: 14px;
}

th {
    background: #123d70;
    color: white;
}

tr:hover td {
    background: #f5f8fc;
}

.status {
    display: inline-block;
    padding: 5px 10px;
    background: #d9f5e3;
    color: #176b36;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #777;
}

@media (max-width: 700px) {

    body {
        padding: 12px;
    }

    .header {
        padding: 18px;
    }

    .header h1 {
        font-size: 21px;
    }

    .card {
        padding: 17px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: auto;
    }

    button {
        width: 100%;
    }

}

</style>

</head>

<body>

<div class="container">

    <!-- CORRECTED DASHBOARD LINK -->

    <a class="top-link"
       href="<?= htmlspecialchars($dashboardLink, ENT_QUOTES, 'UTF-8') ?>">
        &larr; Back to Dashboard
    </a>

    <div class="header">

        <h1>Raya University</h1>

        <p>Cafeteria Staff Management</p>

    </div>

    <!-- REGISTER STAFF -->

    <div class="card">

        <h2>Register New Cafeteria Staff</h2>

        <?php if ($success !== ""): ?>

            <div class="message success">
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="message error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["cafeteria_csrf"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label>Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter full name"
                        value="<?= htmlspecialchars($_POST["full_name"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter email address"
                        value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Minimum 6 characters"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        placeholder="09XXXXXXXX"
                        maxlength="10"
                        value="<?= htmlspecialchars($_POST["phone"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                </div>

                <div class="form-group full-width">

                    <button type="submit" name="register_staff">
                        Register Cafeteria Staff
                    </button>

                </div>

            </div>

        </form>

    </div>

    <!-- STAFF LIST -->

    <div class="card">

        <h2>Registered Cafeteria Staff</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Staff ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($staff_members) > 0): ?>

                    <?php foreach ($staff_members as $index => $member): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($member["staff_id"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($member["full_name"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($member["email"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($member["phone"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($member["department"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars($member["status"], ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No cafeteria staff registered yet.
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
