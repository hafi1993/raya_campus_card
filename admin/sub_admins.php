
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Only an active Super Admin can access this page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$checkAdmin = $conn->prepare("
    SELECT id
    FROM users
    WHERE id = ?
    AND role = 'Super Admin'
    AND status = 'Active'
    LIMIT 1
");
$checkAdmin->execute([$_SESSION["admin_id"]]);

if (!$checkAdmin->fetch(PDO::FETCH_ASSOC)) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$types = ["Student", "Lecturer", "Cafeteria", "Library"];

$message = "";
$messageType = "success";

if (empty($_SESSION["sub_admin_csrf"])) {
    $_SESSION["sub_admin_csrf"] = bin2hex(random_bytes(32));
}

// Handle form submissions.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["sub_admin_csrf"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    try {

        // CREATE SUB-ADMIN
        if ($action === "create") {

            $fullName = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $password = $_POST["password"] ?? "";
            $type = $_POST["sub_admin_type"] ?? "";

            if ($fullName === "" || $username === "" || $password === "") {
                throw new Exception("Please fill in all required fields.");
            }

            if (!in_array($type, $types, true)) {
                throw new Exception("Please select a valid Sub-Admin type.");
            }

            if (strlen($password) < 8) {
                throw new Exception("Password must contain at least 8 characters.");
            }

            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $emailValue = ($email === "") ? null : $email;

            // Save the ID of the Super Admin who creates this account.
            $stmt = $conn->prepare("
                INSERT INTO users
                (
                    full_name,
                    username,
                    email,
                    password_hash,
                    role,
                    sub_admin_type,
                    status,
                    created_by
                )
                VALUES (?, ?, ?, ?, 'Sub-Admin', ?, 'Active', ?)
            ");

            $stmt->execute([
                $fullName,
                $username,
                $emailValue,
                $passwordHash,
                $type,
                $_SESSION["admin_id"]
            ]);

            header("Location: sub_admins.php?success=created");
            exit();
        }

        // UPDATE SUB-ADMIN
        if ($action === "update") {

            $id = (int)($_POST["id"] ?? 0);
            $fullName = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $password = $_POST["password"] ?? "";
            $type = $_POST["sub_admin_type"] ?? "";

            if ($id <= 0 || $fullName === "" || $username === "") {
                throw new Exception("Please provide all required information.");
            }

            if (!in_array($type, $types, true)) {
                throw new Exception("Please select a valid Sub-Admin type.");
            }

            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }

            $emailValue = ($email === "") ? null : $email;

            // Confirm that this is a Sub-Admin account.
            $check = $conn->prepare("
                SELECT id
                FROM users
                WHERE id = ?
                AND role = 'Sub-Admin'
            ");
            $check->execute([$id]);

            if (!$check->fetch()) {
                throw new Exception("Sub-Admin account not found.");
            }

            if ($password !== "") {

                if (strlen($password) < 8) {
                    throw new Exception("New password must contain at least 8 characters.");
                }

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("
                    UPDATE users
                    SET full_name = ?,
                        username = ?,
                        email = ?,
                        password_hash = ?,
                        sub_admin_type = ?
                    WHERE id = ?
                    AND role = 'Sub-Admin'
                ");

                $stmt->execute([
                    $fullName,
                    $username,
                    $emailValue,
                    $passwordHash,
                    $type,
                    $id
                ]);

            } else {

                $stmt = $conn->prepare("
                    UPDATE users
                    SET full_name = ?,
                        username = ?,
                        email = ?,
                        sub_admin_type = ?
                    WHERE id = ?
                    AND role = 'Sub-Admin'
                ");

                $stmt->execute([
                    $fullName,
                    $username,
                    $emailValue,
                    $type,
                    $id
                ]);
            }

            header("Location: sub_admins.php?success=updated");
            exit();
        }

        // ACTIVATE OR DEACTIVATE
        if ($action === "toggle") {

            $id = (int)($_POST["id"] ?? 0);

            $stmt = $conn->prepare("
                UPDATE users
                SET status = CASE
                    WHEN status = 'Active' THEN 'Inactive'
                    ELSE 'Active'
                END
                WHERE id = ?
                AND role = 'Sub-Admin'
            ");

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Sub-Admin not found or status unchanged.");
            }

            header("Location: sub_admins.php?success=status");
            exit();
        }

        throw new Exception("Invalid action.");

    } catch (PDOException $e) {

        if ($e->getCode() === "23000") {
            $message = "Username or email already exists. Please use different details.";
        } else {
            $message = "Database error. Please check your information and try again.";
        }

        $messageType = "error";

    } catch (Exception $e) {

        $message = $e->getMessage();
        $messageType = "error";
    }
}

// Success messages.
if (isset($_GET["success"])) {

    switch ($_GET["success"]) {

        case "created":
            $message = "Sub-Admin account created successfully.";
            break;

        case "updated":
            $message = "Sub-Admin account updated successfully.";
            break;

        case "status":
            $message = "Sub-Admin account status updated.";
            break;
    }
}

// Load account for editing.
$editAdmin = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare("
        SELECT id, full_name, username, email, sub_admin_type
        FROM users
        WHERE id = ?
        AND role = 'Sub-Admin'
        LIMIT 1
    ");

    $stmt->execute([$editId]);
    $editAdmin = $stmt->fetch(PDO::FETCH_ASSOC);
}

// GET ALL SUB-ADMINS AND THEIR CREATORS.
$stmt = $conn->query("
    SELECT
        sa.id,
        sa.full_name,
        sa.username,
        sa.email,
        sa.sub_admin_type,
        sa.status,
        sa.created_at,
        sa.created_by,
        creator.full_name AS creator_name

    FROM users sa

    LEFT JOIN users creator
        ON creator.id = sa.created_by

    WHERE sa.role = 'Sub-Admin'

    ORDER BY sa.created_at DESC, sa.id DESC
");

$subAdmins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HTML escaping function.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sub-Admin Management | Raya University</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.header {
    background: #123b70;
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.header h2 {
    margin: 0;
    font-size: 22px;
}

.header a {
    color: white;
    text-decoration: none;
    background: #24558d;
    padding: 10px 15px;
    border-radius: 6px;
}

.container {
    max-width: 1200px;
    margin: 25px auto;
    padding: 0 15px;
}

.welcome {
    margin-bottom: 20px;
}

.welcome h2 {
    margin-bottom: 6px;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.panel h3 {
    margin-top: 0;
    color: #123b70;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
}

.full-width {
    grid-column: 1 / -1;
}

.btn {
    border: none;
    padding: 11px 17px;
    border-radius: 6px;
    cursor: pointer;
    color: white;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #1763b1;
}

.btn-edit {
    background: #d97706;
}

.btn-status {
    background: #475569;
}

.btn-cancel {
    background: #64748b;
}

.message {
    padding: 13px;
    margin-bottom: 18px;
    border-radius: 6px;
    background: #dcfce7;
    color: #166534;
}

.message.error {
    background: #fee2e2;
    color: #991b1b;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th, td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

th {
    background: #eaf1f8;
    color: #123b70;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.active {
    background: #dcfce7;
    color: #166534;
}

.inactive {
    background: #fee2e2;
    color: #991b1b;
}

.action-buttons {
    display: flex;
    gap: 7px;
    align-items: center;
}

.action-buttons form {
    margin: 0;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

.note {
    color: #64748b;
    font-size: 13px;
    margin-top: 7px;
}

@media(max-width: 650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: auto;
    }

    .header h2 {
        font-size: 18px;
    }

    .panel {
        padding: 15px;
    }
}

</style>

</head>

<body>

<div class="header">

    <h2>Raya University - Super Admin</h2>

    <a href="dashboard.php">← Back to Dashboard</a>

</div>

<div class="container">

    <div class="welcome">

        <h2>Sub-Admin Management</h2>

        <p>Create and manage the four Sub-Admin departments.</p>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message <?= $messageType === "error" ? "error" : "" ?>">

            <?= e($message) ?>

        </div>

    <?php endif; ?>


    <!-- CREATE OR EDIT SUB-ADMIN -->

    <div class="panel">

        <h3>
            <?= $editAdmin ? "Edit Sub-Admin Account" : "Create New Sub-Admin" ?>
        </h3>

        <form method="POST" action="sub_admins.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["sub_admin_csrf"]) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editAdmin ? "update" : "create" ?>"
            >

            <?php if ($editAdmin): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int)$editAdmin["id"] ?>"
                >

            <?php endif; ?>


            <div class="form-grid">

                <div class="form-group">

                    <label>Full Name *</label>

                    <input
                        type="text"
                        name="full_name"
                        required
                        maxlength="100"
                        value="<?= e($editAdmin["full_name"] ?? "") ?>"
                    >

                </div>


                <div class="form-group">

                    <label>Username *</label>

                    <input
                        type="text"
                        name="username"
                        required
                        maxlength="50"
                        value="<?= e($editAdmin["username"] ?? "") ?>"
                    >

                </div>


                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        value="<?= e($editAdmin["email"] ?? "") ?>"
                    >

                </div>


                <div class="form-group">

                    <label>
                        <?= $editAdmin ? "New Password (optional)" : "Password *" ?>
                    </label>

                    <input
                        type="password"
                        name="password"
                        <?= $editAdmin ? "" : "required" ?>
                        minlength="8"
                        autocomplete="new-password"
                    >

                    <?php if ($editAdmin): ?>

                        <div class="note">
                            Leave blank to keep the existing password.
                        </div>

                    <?php else: ?>

                        <div class="note">
                            Password must contain at least 8 characters.
                        </div>

                    <?php endif; ?>

                </div>


                <div class="form-group full-width">

                    <label>Sub-Admin Department *</label>

                    <select name="sub_admin_type" required>

                        <option value="">
                            -- Select Sub-Admin Type --
                        </option>

                        <?php foreach ($types as $type): ?>

                            <option
                                value="<?= e($type) ?>"
                                <?= (($editAdmin["sub_admin_type"] ?? "") === $type)
                                    ? "selected" : "" ?>
                            >
                                <?= e($type) ?> Sub-Admin
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group full-width">

                    <button type="submit" class="btn btn-primary">

                        <?= $editAdmin ? "Update Sub-Admin" : "Create Sub-Admin" ?>

                    </button>


                    <?php if ($editAdmin): ?>

                        <a href="sub_admins.php" class="btn btn-cancel">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>


    <!-- REGISTERED SUB-ADMINS -->

    <div class="panel">

        <h3>Registered Sub-Admins</h3>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Full Name</th>

                        <th>Username</th>

                        <th>Email</th>

                        <th>Department</th>

                        <th>Status</th>

                        <th>Created</th>

                        <th>Created By</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                <?php if (count($subAdmins) > 0): ?>

                    <?php foreach ($subAdmins as $index => $admin): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td><?= e($admin["full_name"]) ?></td>

                            <td><?= e($admin["username"]) ?></td>

                            <td><?= e($admin["email"] ?? "-") ?></td>

                            <td><?= e($admin["sub_admin_type"]) ?></td>


                            <td>

                                <span class="status <?= $admin["status"] === "Active" ? "active" : "inactive" ?>">

                                    <?= e($admin["status"]) ?>

                                </span>

                            </td>


                            <td>

                                <?= e($admin["created_at"]) ?>

                            </td>


                            <!-- SHOW WHO CREATED THIS SUB-ADMIN -->

                            <td>

                                <?= e($admin["creator_name"] ?? "Not recorded") ?>

                            </td>


                            <td>

                                <div class="action-buttons">

                                    <a
                                        class="btn btn-edit"
                                        href="sub_admins.php?edit=<?= (int)$admin["id"] ?>"
                                    >
                                        Edit
                                    </a>


                                    <form
                                        method="POST"
                                        action="sub_admins.php"
                                        onsubmit="return confirm('Are you sure you want to change this account status?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION["sub_admin_csrf"]) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$admin["id"] ?>"
                                        >

                                        <button type="submit" class="btn btn-status">

                                            <?= $admin["status"] === "Active"
                                                ? "Deactivate" : "Activate" ?>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>

                    <tr>

                        <td colspan="9" class="empty">

                            No Sub-Admin accounts have been created yet.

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
