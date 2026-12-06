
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

// Library Sub-Admin access
} elseif (isset($_SESSION["sub_admin_id"])) {

    $checkSubAdmin = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'Sub-Admin'
          AND sub_admin_type = 'Library'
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

// Deny unauthorized access
if (!$hasAccess) {
    header("Location: " . $loginUrl);
    exit();
}

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| REGISTER LIBRARIAN
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");

    if (
        $fullName === "" ||
        $email === "" ||
        $password === "" ||
        $phone === ""
    ) {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif (!preg_match('/^09[0-9]{8}$/', $phone)) {

        $error = "Phone number must start with 09 and contain 10 digits.";

    } else {

        try {

            $conn->beginTransaction();

            // Email is also used as username
            $username = $email;

            // Check duplicate email or username
            $check = $conn->prepare("
                SELECT id
                FROM users
                WHERE email = ? OR username = ?
                LIMIT 1
            ");

            $check->execute([$email, $username]);

            if ($check->fetch()) {

                throw new Exception(
                    "This email or username is already registered."
                );
            }

            // Hash password
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create librarian account
            $insertUser = $conn->prepare("
                INSERT INTO users
                (
                    full_name,
                    username,
                    email,
                    password_hash,
                    role,
                    status
                )
                VALUES (?, ?, ?, ?, 'Librarian', 'Active')
            ");

            $insertUser->execute([
                $fullName,
                $username,
                $email,
                $passwordHash
            ]);

            $userId = $conn->lastInsertId();

            // Generate librarian staff ID
            $staffId = "LIB-" . strtoupper(bin2hex(random_bytes(4)));

            // Create librarian staff profile
            $insertStaff = $conn->prepare("
                INSERT INTO staff
                (
                    user_id,
                    staff_id,
                    department,
                    position,
                    phone
                )
                VALUES (?, ?, 'Library', 'Librarian', ?)
            ");

            $insertStaff->execute([
                $userId,
                $staffId,
                $phone
            ]);

            $conn->commit();

            $message = "Librarian registered successfully! The email is also the login username.";

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = "Database error. Please check your database table structure.";

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

/*
|--------------------------------------------------------------------------
| GET REGISTERED LIBRARIANS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.username,
        u.status,
        s.staff_id,
        s.phone
    FROM users u
    LEFT JOIN staff s ON s.user_id = u.id
    WHERE u.role = 'Librarian'
    ORDER BY u.id DESC
");

$stmt->execute();

$librarians = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Librarian Management - Raya University</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f4f6f9;
    color: #333;
}

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}

.header {
    background: #142b4a;
    color: white;
    padding: 22px;
    border-radius: 9px;
    margin-bottom: 25px;
}

.header h2 {
    margin: 0 0 8px;
}

.header p {
    margin-bottom: 0;
}

.form-box,
.table-box {
    background: white;
    padding: 25px;
    border-radius: 9px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px #0001;
}

h3 {
    color: #142b4a;
    margin-top: 0;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #2471a3;
}

button {
    background: #2471a3;
    color: white;
    border: none;
    padding: 13px 25px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 15px;
    margin-top: 20px;
}

button:hover {
    background: #174f78;
}

.success {
    background: #e8f8f0;
    color: #176b3a;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.error {
    background: #fdecea;
    color: #a93226;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th,
td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #142b4a;
    color: white;
}

tr:hover {
    background: #f5f8fb;
}

.back {
    display: inline-block;
    background: #555;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 6px;
    margin-bottom: 20px;
}

.back:hover {
    background: #333;
}

.status {
    font-weight: bold;
    color: #176b3a;
}

@media(max-width:650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 12px;
        margin: 10px auto;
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

    <!-- BACK TO CORRECT DASHBOARD -->
    <a href="<?php echo htmlspecialchars($dashboardUrl); ?>"
       class="back">
        ← Back to Dashboard
    </a>

    <!-- HEADER -->
    <div class="header">

        <h2>Raya University</h2>

        <p>Librarian Registration and Management</p>

    </div>

    <!-- REGISTRATION FORM -->
    <div class="form-box">

        <h3>Register New Librarian</h3>

        <?php if ($message !== ""): ?>

            <div class="success">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-grid">

                <div>

                    <label>Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter librarian full name"
                        required
                    >

                </div>

                <div>

                    <label>Email</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="example@gmail.com"
                        required
                    >

                </div>

                <div>

                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        required
                    >

                </div>

                <div>

                    <label>Phone Number</label>

                    <input
                        type="tel"
                        name="phone"
                        placeholder="09XXXXXXXX"
                        pattern="09[0-9]{8}"
                        maxlength="10"
                        minlength="10"
                        title="Phone number must start with 09 and contain exactly 10 digits."
                        required
                    >

                </div>

            </div>

            <button type="submit">
                Register Librarian
            </button>

        </form>

        <p>
            <small>
                Login username will automatically be the librarian's email address.
            </small>
        </p>

    </div>

    <!-- REGISTERED LIBRARIANS -->
    <div class="table-box">

        <h3>Registered Librarians</h3>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Full Name</th>
                        <th>Email / Username</th>
                        <th>Phone</th>
                        <th>Staff ID</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($librarians) > 0): ?>

                    <?php foreach ($librarians as $index => $librarian): ?>

                        <tr>

                            <td>
                                <?php echo $index + 1; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($librarian["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($librarian["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($librarian["phone"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($librarian["staff_id"] ?? ""); ?>
                            </td>

                            <td class="status">
                                <?php echo htmlspecialchars($librarian["status"]); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            No librarians registered yet.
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
