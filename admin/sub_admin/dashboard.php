
<?php
require_once "auth.php";

$department = $subAdmin["sub_admin_type"];

$departmentPages = [
    "Student" => [
        "title" => "Student Management",
        "description" => "Register, view and manage student information.",
        "link" => "../students.php",
        "button" => "Manage Students"
    ],

    "Lecturer" => [
        "title" => "Lecturer Management",
        "description" => "Register, view and manage lecturer information.",
        "link" => "../lecturers.php",
        "button" => "Manage Lecturers"
    ],

    "Cafeteria" => [
        "title" => "Cafeteria Staff Management",
        "description" => "Register and view Cafeteria Staff accounts.",
        "link" => "../cafeteria_staff.php",
        "button" => "Manage Cafeteria Staff"
    ],

    "Library" => [
        "title" => "Library Management",
        "description" => "Register, view and manage library staff information.",
        "link" => "../librarians.php",
        "button" => "Manage Library Staff"
    ]
];

if (!isset($departmentPages[$department])) {
    die("Invalid Sub-Admin department.");
}

$page = $departmentPages[$department];

$pageTitle = $page["title"];
$pageLink = $page["link"];
$buttonText = $page["button"];
$pageDescription = $page["description"];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sub-Admin Dashboard | Raya University</title>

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

header {
    background: #123b70;
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

header h2 {
    margin: 0;
}

header a {
    color: white;
    background: #24558d;
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 6px;
}

header a:hover {
    background: #0d2b50;
}

.container {
    max-width: 1000px;
    margin: 35px auto;
    padding: 0 15px;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.panel h2 {
    color: #123b70;
}

.department {
    display: inline-block;
    background: #dbeafe;
    color: #1d4ed8;
    padding: 8px 14px;
    border-radius: 20px;
    font-weight: bold;
}

.management-box {
    margin-top: 25px;
    padding: 22px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.management-box h3 {
    color: #123b70;
    margin-top: 0;
}

.management-box p {
    line-height: 1.6;
    color: #475569;
}

.manage-button {
    display: inline-block;
    margin-top: 12px;
    padding: 13px 22px;
    background: #1266a8;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.manage-button:hover {
    background: #0b477a;
}

.notice {
    margin-top: 25px;
    padding: 16px;
    background: #eff6ff;
    border-left: 4px solid #1763b1;
    border-radius: 5px;
    line-height: 1.6;
}

@media(max-width: 600px) {

    header h2 {
        font-size: 18px;
    }

    .panel {
        padding: 18px;
    }

    .manage-button {
        display: block;
        text-align: center;
    }

}

</style>

</head>

<body>

<header>

    <h2>Raya University - Sub-Admin</h2>

    <a href="logout.php">Logout</a>

</header>

<div class="container">

    <div class="panel">

        <h2>
            Welcome,
            <?= htmlspecialchars($subAdmin["full_name"], ENT_QUOTES, "UTF-8") ?>
        </h2>

        <p>You are logged in as a Sub-Admin.</p>

        <p class="department">
            <?= htmlspecialchars($department, ENT_QUOTES, "UTF-8") ?> Sub-Admin
        </p>

        <div class="management-box">

            <h3>
                <?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?>
            </h3>

            <p>
                <?= htmlspecialchars($pageDescription, ENT_QUOTES, "UTF-8") ?>
            </p>

            <a class="manage-button"
               href="<?= htmlspecialchars($pageLink, ENT_QUOTES, "UTF-8") ?>">
                <?= htmlspecialchars($buttonText, ENT_QUOTES, "UTF-8") ?>
            </a>

        </div>

        <div class="notice">
            Your account is active. You can access only the management
            section assigned to your Sub-Admin account.
        </div>

    </div>

</div>

</body>
</html>
