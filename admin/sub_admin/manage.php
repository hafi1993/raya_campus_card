
<?php
require_once "auth.php";

// Select management page according to Sub-Admin department
$departmentPages = [
    "Student" => "../students.php",
    "Lecturer" => "../lecturers.php",
    "Cafeteria" => "../cafeteria_staff.php",
    "Library" => "../librarians.php"
];

$department = $subAdmin["sub_admin_type"];

if (!isset($departmentPages[$department])) {
    http_response_code(403);
    exit("Access denied. Invalid department.");
}

// Redirect to the assigned department page
header("Location: " . $departmentPages[$department]);
exit();
