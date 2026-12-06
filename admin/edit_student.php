
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// ========================================
// ACCESS CONTROL
// ========================================

$hasAccess = false;
$isStudentSubAdmin = false;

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

} elseif (isset($_SESSION["sub_admin_id"])) {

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

if (!$hasAccess) {

    if (isset($_SESSION["sub_admin_id"])) {
        header("Location: sub_admin/login.php");
    } else {
        header("Location: login.php");
    }

    exit();
}

// ========================================
// DASHBOARD AND BACK LINKS
// ========================================

$backToStudents = "students.php";

if ($isStudentSubAdmin) {
    $dashboardLink = "sub_admin/dashboard.php";
    $logoutLink = "sub_admin/logout.php";
} else {
    $dashboardLink = "dashboard.php";
    $logoutLink = "logout.php";
}

// ========================================
// GET STUDENT ID
// ========================================

$message = "";
$messageType = "error";

$user_id = (int)($_GET["user_id"] ?? $_POST["user_id"] ?? 0);

if ($user_id <= 0) {
    die("Invalid student ID.");
}

// ========================================
// GET STUDENT INFORMATION
// ========================================

$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.full_name,
        u.username,
        s.student_id,
        s.department,
        s.year_of_study,
        s.section,
        s.phone,
        s.photo
    FROM users u
    INNER JOIN students s ON s.user_id = u.id
    WHERE u.id = ?
    AND u.role = 'Student'
    LIMIT 1
");

$stmt->execute([$user_id]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Student not found.");
}

// ========================================
// UPDATE STUDENT INFORMATION
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $year_of_study = trim($_POST["year_of_study"] ?? "");
    $section = trim($_POST["section"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    $photoPath = $student["photo"];

    if (
        $full_name === "" ||
        $department === "" ||
        $year_of_study === ""
    ) {

        $message = "Please fill in all required fields.";

    } elseif (
        $section !== "" &&
        !in_array($section, ["A", "B", "C"], true)
    ) {

        $message = "Please select a valid section.";

    } else {

        // ========================================
        // PHOTO UPLOAD
        // ========================================

        if (
            isset($_FILES["photo"]) &&
            $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {

                $message = "Photo upload failed.";

            } elseif ($_FILES["photo"]["size"] > 2 * 1024 * 1024) {

                $message = "Photo must be less than 2MB.";

            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                $mime = finfo_file(
                    $finfo,
                    $_FILES["photo"]["tmp_name"]
                );

                finfo_close($finfo);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime])) {

                    $message = "Only JPG, PNG and WEBP photos are allowed.";

                } else {

                    $uploadDir = __DIR__ . "/../uploads/student_photos/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(16))
                        . "." . $allowed[$mime];

                    $destination = $uploadDir . $fileName;

                    if (move_uploaded_file(
                        $_FILES["photo"]["tmp_name"],
                        $destination
                    )) {

                        $photoPath = "uploads/student_photos/" . $fileName;

                    } else {

                        $message = "Could not save the uploaded photo.";
                    }
                }
            }
        }

        // ========================================
        // SAVE CHANGES
        // ========================================

        if ($message === "") {

            try {

                $conn->beginTransaction();

                $updateUser = $conn->prepare("
                    UPDATE users
                    SET full_name = ?
                    WHERE id = ?
                    AND role = 'Student'
                ");

                $updateUser->execute([
                    $full_name,
                    $user_id
                ]);

                $updateStudent = $conn->prepare("
                    UPDATE students
                    SET
                        department = ?,
                        year_of_study = ?,
                        section = ?,
                        phone = ?,
                        photo = ?
                    WHERE user_id = ?
                ");

                $updateStudent->execute([
                    $department,
                    $year_of_study,
                    $section !== "" ? $section : null,
                    $phone !== "" ? $phone : null,
                    $photoPath,
                    $user_id
                ]);

                $conn->commit();

                header("Location: students.php?message=student_updated");
                exit();

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                error_log($e->getMessage());

                $message = "Database update failed. Please try again.";
            }
        }
    }

    // Keep submitted values if validation fails

    $student["full_name"] = $full_name;
    $student["department"] = $department;
    $student["year_of_study"] = $year_of_study;
    $student["section"] = $section;
    $student["phone"] = $phone;
    $student["photo"] = $photoPath;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Student - Raya University</title>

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
    max-width: 700px;
    margin: 25px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
}

h2 {
    color: #123b67;
    margin-top: 0;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.student-info {
    background: #eff6ff;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 25px;
}

.student-info p {
    margin: 8px 0;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 15px;
}

input:focus, select:focus {
    outline: none;
    border-color: #2563eb;
}

.photo {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 10px;
    border: 2px solid #e2e8f0;
    margin-bottom: 12px;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 18px;
    background: #fee2e2;
    color: #991b1b;
}

.buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
}

button, .back {
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 15px;
}

button {
    background: #0f766e;
}

button:hover {
    background: #115e59;
}

.back {
    background: #475569;
}

.back:hover {
    background: #334155;
}

.dashboard-link {
    display: inline-block;
    margin-bottom: 20px;
    background: #142d4e;
    color: white;
    padding: 10px 16px;
    border-radius: 6px;
    text-decoration: none;
}

.dashboard-link:hover {
    background: #2563eb;
}

.required {
    color: red;
}

</style>

</head>

<body>

<div class="container">

    <a href="<?= htmlspecialchars($dashboardLink) ?>"
       class="dashboard-link">
        ← Back to Dashboard
    </a>

    <h2>Edit Student Information</h2>

    <p class="subtitle">
        Update student details and save the changes.
    </p>

    <div class="student-info">

        <p>
            <strong>Student ID:</strong>
            <?= htmlspecialchars($student["student_id"]) ?>
        </p>

        <p>
            <strong>Username:</strong>
            <?= htmlspecialchars($student["username"]) ?>
        </p>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden"
               name="user_id"
               value="<?= (int)$user_id ?>">

        <div class="form-group">

            <label>
                Full Name <span class="required">*</span>
            </label>

            <input type="text"
                   name="full_name"
                   value="<?= htmlspecialchars($student["full_name"]) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>
                Department <span class="required">*</span>
            </label>

            <input type="text"
                   name="department"
                   value="<?= htmlspecialchars($student["department"]) ?>"
                   required>

        </div>

        <div class="form-group">

            <label>
                Year of Study <span class="required">*</span>
            </label>

            <select name="year_of_study" required>

                <?php
                $years = [
                    "1st Year",
                    "2nd Year",
                    "3rd Year",
                    "4th Year",
                    "5th Year",
                    "6th Year"
                ];
                ?>

                <?php foreach ($years as $year): ?>

                    <option value="<?= htmlspecialchars($year) ?>"
                        <?= $student["year_of_study"] === $year
                            ? "selected" : "" ?>>

                        <?= htmlspecialchars($year) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-group">

            <label>Section</label>

            <select name="section">

                <option value="">Not Assigned</option>

                <?php foreach (["A", "B", "C"] as $sec): ?>

                    <option value="<?= $sec ?>"
                        <?= $student["section"] === $sec
                            ? "selected" : "" ?>>

                        Section <?= $sec ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-group">

            <label>Phone Number</label>

            <input type="text"
                   name="phone"
                   value="<?= htmlspecialchars($student["phone"] ?? "") ?>"
                   placeholder="Enter phone number">

        </div>

        <div class="form-group">

            <label>Current Student Photo</label>

            <?php if (!empty($student["photo"])): ?>

                <br>

                <img
                    class="photo"
                    src="../<?= htmlspecialchars($student["photo"]) ?>"
                    alt="Student photo">

            <?php else: ?>

                <p>No photo uploaded yet.</p>

            <?php endif; ?>

            <label>Upload New Photo</label>

            <input type="file"
                   name="photo"
                   accept=".jpg,.jpeg,.png,.webp">

            <small>JPG, PNG or WEBP. Maximum size: 2MB.</small>

        </div>

        <div class="buttons">

            <button type="submit">
                Update Student
            </button>

            <a href="students.php" class="back">
                Back to Students
            </a>

        </div>

    </form>

</div>

</body>
</html>
