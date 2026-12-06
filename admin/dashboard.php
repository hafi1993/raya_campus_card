
<?php
session_start();

require_once "../config/database.php";

// Check administrator login
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$adminName = $_SESSION["admin_name"] ?? "Administrator";

// Count records safely
function getCount($conn, $sql) {
    try {
        $stmt = $conn->query($sql);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

// System statistics (monitoring only)
$totalStudents = getCount($conn,
    "SELECT COUNT(*) FROM students");

$totalLecturers = getCount($conn,
    "SELECT COUNT(*) FROM lecturers");

$totalStaff = getCount($conn,
    "SELECT COUNT(*) FROM staff");

$totalLibrarians = getCount($conn,
    "SELECT COUNT(*) FROM users WHERE role = 'Librarian'");

$totalCafeteriaStaff = getCount($conn,
    "SELECT COUNT(*) FROM users WHERE role = 'Cafeteria Staff'");

$totalSubAdmins = getCount($conn,
    "SELECT COUNT(*) FROM users WHERE role = 'Sub-Admin'");

$totalCards = getCount($conn,
    "SELECT COUNT(*) FROM campus_cards");

$activeCards = getCount($conn,
    "SELECT COUNT(*) FROM campus_cards WHERE status = 'Active'");

$inactiveCards = getCount($conn,
    "SELECT COUNT(*) FROM campus_cards WHERE status = 'Inactive'");

$totalSchedules = getCount($conn,
    "SELECT COUNT(*) FROM lecturer_schedules");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Super Admin Dashboard - Raya University</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            color: #333;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #142b4a;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 20px 15px;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            font-size: 20px;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 12px;
            margin-bottom: 7px;
            border-radius: 6px;
            font-size: 14px;
            transition: 0.3s;
        }

        .sidebar a i {
            width: 25px;
        }

        .sidebar a:hover {
            background: #294d75;
            padding-left: 18px;
        }

        .sidebar a.active {
            background: #2471a3;
        }

        .logout {
            background: #c0392b;
            margin-top: 20px;
        }

        .logout:hover {
            background: #922b21 !important;
        }

        .main-content {
            margin-left: 240px;
            padding: 25px;
        }

        .topbar {
            background: white;
            padding: 18px 22px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .topbar h2 {
            color: #142b4a;
            font-size: 21px;
        }

        .admin-info {
            font-weight: bold;
            color: #2471a3;
        }

        .welcome {
            background: #2471a3;
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            margin-bottom: 10px;
        }

        .welcome p {
            line-height: 1.6;
        }

        .section-title {
            color: #142b4a;
            margin-bottom: 15px;
            font-size: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border-left: 5px solid #2471a3;
        }

        .stat-card h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 12px;
        }

        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #142b4a;
        }

        .stat-card i {
            float: right;
            font-size: 25px;
            color: #2471a3;
        }

        .system-info {
            background: white;
            padding: 22px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-top: 25px;
        }

        .system-info p {
            margin: 12px 0;
            line-height: 1.5;
        }

        .system-info i {
            color: #2471a3;
            margin-right: 8px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 15px;
            color: #777;
            font-size: 13px;
        }

        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 15px;
            }

            .sidebar h2 {
                margin-bottom: 15px;
            }

            .sidebar a {
                display: inline-block;
                margin: 3px;
                padding: 10px;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }

        @media (max-width: 360px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<!-- SUPER ADMIN SIDEBAR -->
<div class="sidebar">

    <h2>
        <i class="fas fa-university"></i><br>
        RAYA UNIVERSITY
    </h2>

    <a href="dashboard.php" class="active">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="sub_admins.php">
        <i class="fas fa-user-shield"></i> Sub-Admin Management
    </a>

    <a href="verification.php">
        <i class="fas fa-qrcode"></i> Card Verification
    </a>

    <a href="schedules.php">
        <i class="fas fa-calendar-alt"></i> Lecturer Schedule
    </a>

    <a href="reports.php">
        <i class="fas fa-chart-bar"></i> Reports
    </a>

    <a href="cards.php">
        <i class="fas fa-id-card"></i> Campus Cards
    </a>

    <a href="logout.php" class="logout">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</div>


<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="topbar">
        <h2>Super Admin Dashboard</h2>

        <div class="admin-info">
            <i class="fas fa-user-shield"></i>
            <?php echo htmlspecialchars($adminName); ?>
        </div>
    </div>


    <!-- WELCOME -->
    <div class="welcome">

        <h2>
            Welcome to Raya University Campus Card Management System
        </h2>

        <p>
            Welcome, <?php echo htmlspecialchars($adminName); ?>.
            You are responsible for managing Sub-Admin accounts,
            campus cards, card verification, lecturer schedules,
            and system reports.
            Department management is handled by the respective Sub-Admins.
        </p>

    </div>


    <!-- SYSTEM STATISTICS -->
    <h2 class="section-title">System Statistics</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <i class="fas fa-user-shield"></i>
            <h3>Total Sub-Admins</h3>
            <div class="number"><?php echo $totalSubAdmins; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-user-graduate"></i>
            <h3>Total Students</h3>
            <div class="number"><?php echo $totalStudents; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-chalkboard-teacher"></i>
            <h3>Total Lecturers</h3>
            <div class="number"><?php echo $totalLecturers; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3>Total Staff</h3>
            <div class="number"><?php echo $totalStaff; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-book"></i>
            <h3>Total Librarians</h3>
            <div class="number"><?php echo $totalLibrarians; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-utensils"></i>
            <h3>Cafeteria Staff</h3>
            <div class="number"><?php echo $totalCafeteriaStaff; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-id-card"></i>
            <h3>Total Campus Cards</h3>
            <div class="number"><?php echo $totalCards; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <h3>Active Cards</h3>
            <div class="number"><?php echo $activeCards; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-ban"></i>
            <h3>Inactive Cards</h3>
            <div class="number"><?php echo $inactiveCards; ?></div>
        </div>

        <div class="stat-card">
            <i class="fas fa-calendar-alt"></i>
            <h3>Lecturer Schedules</h3>
            <div class="number"><?php echo $totalSchedules; ?></div>
        </div>

    </div>


    <!-- SYSTEM INFORMATION -->
    <div class="system-info">

        <h2 class="section-title">System Information</h2>

        <p>
            <i class="fas fa-university"></i>
            <strong>University:</strong> Raya University
        </p>

        <p>
            <i class="fas fa-laptop"></i>
            <strong>System:</strong> Campus Card Management System
        </p>

        <p>
            <i class="fas fa-qrcode"></i>
            <strong>Card System:</strong> Unified Digital Campus Card
        </p>

        <p>
            <i class="fas fa-users-cog"></i>
            <strong>Access Control:</strong> Role-Based Access Control
        </p>

        <p>
            <i class="fas fa-user-shield"></i>
            <strong>Administrator:</strong> Single Super Administrator
        </p>

        <p>
            <i class="fas fa-calendar-check"></i>
            <strong>Schedule:</strong> Monday to Friday
        </p>

        <p>
            <i class="fas fa-building"></i>
            <strong>Department Management:</strong>
            Managed by Department Sub-Admins
        </p>

    </div>


    <div class="footer">
        &copy; <?php echo date("Y"); ?>
        Raya University. All Rights Reserved.
    </div>

</div>

</body>
</html>
