
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Check Sub-Admin login
if (!isset($_SESSION["sub_admin_id"])) {
    header("Location: login.php");
    exit();
}

// Verify Sub-Admin account
$stmt = $conn->prepare("
    SELECT id, full_name, username, role, sub_admin_type, status
    FROM users
    WHERE id = ?
      AND role = 'Sub-Admin'
      AND status = 'Active'
    LIMIT 1
");

$stmt->execute([$_SESSION["sub_admin_id"]]);

$subAdmin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subAdmin) {
    unset(
        $_SESSION["sub_admin_id"],
        $_SESSION["sub_admin_name"],
        $_SESSION["sub_admin_type"]
    );

    header("Location: login.php?error=account");
    exit();
}

// Check assigned department
$allowedDepartments = [
    "Student",
    "Lecturer",
    "Cafeteria",
    "Library"
];

if (!in_array($subAdmin["sub_admin_type"], $allowedDepartments, true)) {
    session_destroy();
    header("Location: login.php?error=department");
    exit();
}

// Update session information
$_SESSION["sub_admin_name"] = $subAdmin["full_name"];
$_SESSION["sub_admin_type"] = $subAdmin["sub_admin_type"];
