
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// ========================================
// STUDENT MANAGEMENT ACCESS CONTROL
// ========================================

$hasAccess = false;
$isStudentSubAdmin = false;

// Check Super Admin access.
if (isset($_SESSION["admin_id"])) {

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'Super Admin'
        AND status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([$_SESSION["admin_id"]]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $hasAccess = true;
    }
}

// Check Student Sub-Admin access.
elseif (isset($_SESSION["sub_admin_id"])) {

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'Sub-Admin'
        AND sub_admin_type = 'Student'
        AND status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([$_SESSION["sub_admin_id"]]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $hasAccess = true;
        $isStudentSubAdmin = true;
    }
}

// Reject everyone else.
if (!$hasAccess) {

    if (isset($_SESSION["sub_admin_id"])) {
        header("Location: sub_admin/login.php");
    } else {
        header("Location: login.php");
    }

    exit();
}

// ========================================
// END ACCESS CONTROL
// ========================================

$message = "";
$message_type = "";

// Upload directory
$uploadDir = __DIR__ . "/../uploads/student_photos/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Register student
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $student_id = trim($_POST["student_id"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $year_of_study = trim($_POST["year_of_study"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    $photoPath = null;
    $uploadedFile = null;

    // Validate required fields
    if (
        $full_name === "" ||
        $username === "" ||
        $password === "" ||
        $student_id === "" ||
        $department === "" ||
        $year_of_study === ""
    ) {

        $message = "Please complete all required fields.";
        $message_type = "error";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (strlen($password) < 6) {

        $message = "Password must contain at least 6 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        // Validate optional student photo
        if (
            isset($_FILES["photo"]) &&
            $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {

                $message = "Photo upload failed.";
                $message_type = "error";

            } elseif (
                $_FILES["photo"]["size"] > 2 * 1024 * 1024
            ) {

                $message = "Photo must not exceed 2 MB.";
                $message_type = "error";

            } else {

                $tmpName = $_FILES["photo"]["tmp_name"];

                $imageInfo = getimagesize($tmpName);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $mimeType = $imageInfo["mime"] ?? "";

                if (
                    !$imageInfo ||
                    !isset($allowedTypes[$mimeType])
                ) {

                    $message = "Only JPG, PNG and WEBP photos are allowed.";
                    $message_type = "error";

                } else {

                    $extension = $allowedTypes[$mimeType];

                    $fileName = bin2hex(random_bytes(16))
                        . "." . $extension;

                    $photoPath = "uploads/student_photos/" . $fileName;

                    $uploadedFile = $uploadDir . $fileName;

                    if (!move_uploaded_file($tmpName, $uploadedFile)) {

                        $message = "Could not save student photo.";
                        $message_type = "error";
                    }
                }
            }
        }

        // Save student when validation succeeds
        if ($message === "") {

            try {

                $conn->beginTransaction();

                // Create student user account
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
                    VALUES (?, ?, ?, ?, 'Student', 'Active')
                ");

                $stmt->execute([
                    $full_name,
                    $username,
                    $email === "" ? null : $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                $user_id = $conn->lastInsertId();

                // =====================================
                // AUTOMATIC SECTION ASSIGNMENT
                // =====================================

                $countStmt = $conn->prepare("
                    SELECT section, COUNT(*) AS total
                    FROM students
                    WHERE department = ?
                    AND year_of_study = ?
                    AND section IN ('A', 'B', 'C')
                    GROUP BY section
                ");

                $countStmt->execute([
                    $department,
                    $year_of_study
                ]);

                $sectionCounts = [
                    "A" => 0,
                    "B" => 0,
                    "C" => 0
                ];

                while ($row = $countStmt->fetch(PDO::FETCH_ASSOC)) {

                    $sectionCounts[$row["section"]] =
                        (int)$row["total"];
                }

                // Select section with fewest students.
                $section = "A";

                foreach (["A", "B", "C"] as $candidate) {

                    if (
                        $sectionCounts[$candidate] <
                        $sectionCounts[$section]
                    ) {
                        $section = $candidate;
                    }
                }

                // =====================================
                // SAVE STUDENT ACADEMIC INFORMATION
                // =====================================

                $stmt = $conn->prepare("
                    INSERT INTO students
                    (
                        user_id,
                        student_id,
                        department,
                        year_of_study,
                        section,
                        phone,
                        photo
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $user_id,
                    $student_id,
                    $department,
                    $year_of_study,
                    $section,
                    $phone,
                    $photoPath
                ]);

                $conn->commit();

                $message = "Student registered successfully! "
                    . "Automatically assigned to Section "
                    . $section . ".";

                $message_type = "success";

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                if ($uploadedFile && file_exists($uploadedFile)) {
                    unlink($uploadedFile);
                }

                error_log($e->getMessage());

                if ($e->getCode() == "23000") {

                    $message = "Username, email, or student ID already exists.";

                } else {

                    $message = "Registration failed. Please try again.";
                }

                $message_type = "error";
            }
        }
    }
}

// =====================================
// GET REGISTERED STUDENTS
// =====================================

$stmt = $conn->query("
    SELECT
        u.id AS user_id,
        u.full_name,
        u.username,
        u.email,
        u.status,
        s.student_id,
        s.department,
        s.year_of_study,
        s.section,
        s.phone,
        s.photo
    FROM users u
    INNER JOIN students s ON u.id = s.user_id
    ORDER BY s.id DESC
");

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Registration - Raya University</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.header {
    background: #142d4e;
    color: white;
    padding: 20px 30px;
}

.header h2 {
    margin-bottom: 5px;
}

.container {
    width: 94%;
    max-width: 1200px;
    margin: 30px auto;
}

.top-links {
    margin-bottom: 20px;
}

.top-links a {
    display: inline-block;
    background: #142d4e;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 5px;
    margin-right: 8px;
}

.top-links a:hover {
    background: #2563eb;
}

.form-card,
.table-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
    margin-bottom: 25px;
}

h3 {
    margin-bottom: 20px;
    color: #142d4e;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    font-size: 15px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2563eb;
}

.password-box {
    display: flex;
    gap: 5px;
}

.password-box input {
    flex: 1;
}

.show-btn {
    border: none;
    background: #64748b;
    color: white;
    padding: 0 12px;
    cursor: pointer;
    border-radius: 5px;
}

.photo-help {
    color: #64748b;
    font-size: 13px;
    margin-top: 6px;
}

.section-info {
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    color: #1e40af;
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
    line-height: 1.5;
}

.register-btn {
    margin-top: 22px;
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 5px;
    background: #2563eb;
    color: white;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
}

.register-btn:hover {
    background: #142d4e;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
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
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

th {
    background: #142d4e;
    color: white;
}

tr:hover {
    background: #f8fafc;
}

.student-photo {
    width: 55px;
    height: 65px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
}

.no-photo {
    width: 55px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e2e8f0;
    border-radius: 6px;
    color: #64748b;
    font-size: 11px;
}

.issue-link {
    background: #0f766e;
    color: white;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 5px;
    display: inline-block;
}

.issue-link:hover {
    background: #115e59;
}

.edit-link {
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 5px;
    display: inline-block;
    margin-left: 5px;
}

.edit-link:hover {
    background: #1d4ed8;
}

.section-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 15px;
    font-weight: bold;
}

.section-A {
    background: #dbeafe;
    color: #1d4ed8;
}

.section-B {
    background: #dcfce7;
    color: #166534;
}

.section-C {
    background: #fef3c7;
    color: #92400e;
}

@media(max-width: 650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 18px;
    }

    .form-card,
    .table-card {
        padding: 16px;
    }
}

</style>

</head>

<body>

<div class="header">

    <h2>Raya University</h2>

    <p>Campus Card Management System - Student Registration</p>

</div>

<div class="container">

    <div class="top-links">

        <?php if ($isStudentSubAdmin): ?>

            <a href="sub_admin/dashboard.php">← Back to Dashboard</a>

        <?php else: ?>

            <a href="dashboard.php">← Back to Dashboard</a>

        <?php endif; ?>

        <a href="<?= $isStudentSubAdmin ? 'sub_admin/logout.php' : 'logout.php' ?>">
            Logout
        </a>

    </div>

    <div class="form-card">

        <h3>Register New Student</h3>

        <div class="section-info">

            <strong>Automatic Section Assignment</strong><br>

            The system automatically assigns students to
            Section A, B, or C according to their department
            and year of study.

        </div>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($message_type) ?>">

                <?= htmlspecialchars($message) ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data"
              id="studentForm">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name"
                           placeholder="Enter full name" required>
                </div>

                <div class="form-group">
                    <label>Student ID *</label>
                    <input type="text" name="student_id"
                           placeholder="Example: RU/1234/18" required>
                </div>

                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username"
                           placeholder="Create username" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email"
                           placeholder="student@gmail.com">
                </div>

                <div class="form-group">
                    <label>Password *</label>

                    <div class="password-box">
                        <input type="password" name="password"
                               id="password" minlength="6"
                               placeholder="At least 6 characters" required>

                        <button type="button" class="show-btn"
                                onclick="togglePassword('password', this)">
                            Show
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password *</label>

                    <div class="password-box">
                        <input type="password" name="confirm_password"
                               id="confirm_password"
                               placeholder="Confirm password" required>

                        <button type="button" class="show-btn"
                                onclick="togglePassword('confirm_password', this)">
                            Show
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Department *</label>

                    <select name="department" required>
                        <option value="">Select Department</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Information Technology">Information Technology</option>
                        <option value="Software Engineering">Software Engineering</option>
                        <option value="Information Systems">Information Systems</option>
                        <option value="Electrical Engineering">Electrical Engineering</option>
                        <option value="Civil Engineering">Civil Engineering</option>
                        <option value="Mechanical Engineering">Mechanical Engineering</option>
                        <option value="Accounting and Finance">Accounting and Finance</option>
                        <option value="Management">Management</option>
                        <option value="Economics">Economics</option>
                        <option value="Law">Law</option>
                        <option value="Nursing">Nursing</option>
                        <option value="Public Health">Public Health</option>
                        <option value="Agriculture">Agriculture</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Year of Study *</label>

                    <select name="year_of_study" required>
                        <option value="">Select Year</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                        <option value="5th Year">5th Year</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone"
                           placeholder="09XXXXXXXX">
                </div>

                <div class="form-group">
                    <label>Student Photograph</label>

                    <input type="file" name="photo" id="photo"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                    <p class="photo-help">
                        JPG, PNG or WEBP. Maximum size: 2 MB.
                    </p>
                </div>

            </div>

            <button type="submit" class="register-btn">
                Register Student
            </button>

        </form>

    </div>

    <!-- REGISTERED STUDENTS -->

    <div class="table-card">

        <h3>Registered Students</h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Photo</th>
                        <th>Full Name</th>
                        <th>Student ID</th>
                        <th>Username</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Section</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($students) > 0): ?>

                    <?php foreach ($students as $index => $student): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>

                                <?php if (!empty($student["photo"])): ?>

                                    <img
                                        class="student-photo"
                                        src="../<?= htmlspecialchars($student["photo"]) ?>"
                                        alt="Student photo">

                                <?php else: ?>

                                    <div class="no-photo">No Photo</div>

                                <?php endif; ?>

                            </td>

                            <td><?= htmlspecialchars($student["full_name"]) ?></td>

                            <td><?= htmlspecialchars($student["student_id"]) ?></td>

                            <td><?= htmlspecialchars($student["username"]) ?></td>

                            <td><?= htmlspecialchars($student["department"]) ?></td>

                            <td><?= htmlspecialchars($student["year_of_study"]) ?></td>

                            <td>
                                <span class="section-badge section-<?= htmlspecialchars($student["section"] ?? "") ?>">
                                    Section <?= htmlspecialchars($student["section"] ?? "Not Assigned") ?>
                                </span>
                            </td>

                            <td><?= htmlspecialchars($student["status"]) ?></td>

                            <td>

                                <a class="issue-link"
                                   href="issue_card.php?user_id=<?= (int)$student["user_id"] ?>">
                                    Issue Card
                                </a>

                                <a class="edit-link"
                                   href="edit_student.php?user_id=<?= (int)$student["user_id"] ?>">
                                    Edit
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10">No students registered yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>

function togglePassword(inputId, button) {

    const input = document.getElementById(inputId);

    if (input.type === "password") {
        input.type = "text";
        button.textContent = "Hide";
    } else {
        input.type = "password";
        button.textContent = "Show";
    }

}

document.getElementById("studentForm").addEventListener("submit", function(event) {

    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirm_password").value;

    if (password !== confirmPassword) {
        event.preventDefault();
        alert("Passwords do not match!");
        return;
    }

    const photo = document.getElementById("photo");

    if (
        photo.files.length > 0 &&
        photo.files[0].size > 2 * 1024 * 1024
    ) {
        event.preventDefault();
        alert("Photo must not exceed 2 MB.");
    }

});

</script>

</body>
</html>
