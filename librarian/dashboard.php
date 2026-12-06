
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Check librarian login
if (!isset($_SESSION["librarian_user_id"])) {
    header("Location: login.php");
    exit();
}

$librarianId = (int)$_SESSION["librarian_user_id"];
$librarianName = $_SESSION["librarian_name"] ?? "Librarian";

// Use Ethiopian local time for database date/time operations
try {
    $conn->exec("SET time_zone = '+03:00'");
} catch (PDOException $e) {
    // Continue using the database server's configured time zone.
}

// Today's successful check-ins
$todayQuery = $conn->prepare("
    SELECT COUNT(*) 
    FROM library_access_logs
    WHERE DATE(scanned_at) = CURDATE()
");
$todayQuery->execute();
$totalToday = (int)$todayQuery->fetchColumn();

// Unique students checked in today
$uniqueTodayQuery = $conn->prepare("
    SELECT COUNT(DISTINCT student_user_id)
    FROM library_access_logs
    WHERE DATE(scanned_at) = CURDATE()
");
$uniqueTodayQuery->execute();
$uniqueToday = (int)$uniqueTodayQuery->fetchColumn();

// All successful check-ins
$totalQuery = $conn->query("
    SELECT COUNT(*)
    FROM library_access_logs
");
$totalAllTime = (int)$totalQuery->fetchColumn();

// Recent library check-ins
$recentQuery = $conn->query("
    SELECT
        l.id,
        u.full_name,
        s.student_id,
        s.department,
        l.card_number,
        l.verification_status,
        l.scanned_at
    FROM library_access_logs l
    INNER JOIN users u
        ON u.id = l.student_user_id
    INNER JOIN students s
        ON s.user_id = u.id
    ORDER BY l.scanned_at DESC
    LIMIT 15
");

$recentCheckins = $recentQuery->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Librarian Dashboard - Raya University</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 235px;
    height: 100vh;
    background: #142b4a;
    color: white;
    padding: 22px 15px;
}

.sidebar h2 {
    text-align: center;
    font-size: 20px;
    line-height: 1.5;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px 12px;
    margin-bottom: 8px;
    border-radius: 6px;
}

.sidebar a:hover {
    background: #294d75;
}

.sidebar .logout {
    background: #c0392b;
    margin-top: 25px;
}

.main {
    margin-left: 235px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 18px 22px;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    box-shadow: 0 2px 8px #0001;
}

.topbar h2 {
    margin: 0;
    color: #142b4a;
}

.welcome {
    background: #2471a3;
    color: white;
    padding: 25px;
    border-radius: 9px;
    margin-top: 25px;
}

.welcome h2 {
    margin-top: 0;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-top: 25px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 9px;
    box-shadow: 0 2px 8px #0001;
}

.stat-card i {
    font-size: 28px;
    color: #2471a3;
    margin-bottom: 12px;
}

.stat-card h3 {
    margin: 5px 0;
    font-size: 14px;
    color: #667085;
}

.stat-card strong {
    font-size: 30px;
    color: #142b4a;
}

.scan-card {
    background: white;
    max-width: 550px;
    margin-top: 25px;
    padding: 30px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 2px 8px #0001;
}

.scan-card i {
    font-size: 55px;
    color: #2471a3;
    margin-bottom: 15px;
}

.scan-card h2 {
    color: #142b4a;
}

.scan-button {
    display: inline-block;
    background: #2471a3;
    color: white;
    text-decoration: none;
    padding: 14px 28px;
    border-radius: 7px;
    margin-top: 15px;
    font-weight: bold;
}

.scan-button:hover {
    background: #174f78;
}

.section-title {
    color: #142b4a;
    margin: 30px 0 15px;
}

.table-container {
    background: white;
    padding: 20px;
    border-radius: 9px;
    overflow-x: auto;
    box-shadow: 0 2px 8px #0001;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

th {
    background: #edf2f7;
    color: #142b4a;
}

.verified {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 5px;
    color: #166534;
    background: #dcfce7;
    font-size: 12px;
    font-weight: bold;
}

.no-data {
    text-align: center;
    color: #667085;
    padding: 25px;
}

@media(max-width:700px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .sidebar a {
        display: inline-block;
        margin: 3px;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

}

</style>

</head>

<body>

<div class="sidebar">

    <h2>
        <i class="fas fa-university"></i><br>
        RAYA UNIVERSITY
    </h2>

    <a href="dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="scan_student.php">
        <i class="fas fa-qrcode"></i> Student Scan
    </a>

    <a href="../index.php">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>

    <a href="logout.php" class="logout">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</div>

<div class="main">

    <div class="topbar">

        <h2>Librarian Dashboard</h2>

        <strong>
            <i class="fas fa-user"></i>
            <?php echo htmlspecialchars($librarianName); ?>
        </strong>

    </div>

    <div class="welcome">

        <h2>Welcome to the Library System</h2>

        <p>
            Scan a student's existing Raya University campus card
            to verify identity and record successful library check-ins.
        </p>

    </div>

    <!-- Library statistics -->
    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-qrcode"></i>
            <h3>Successful Scans Today</h3>
            <strong><?php echo $totalToday; ?></strong>
        </div>

        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3>Unique Students Today</h3>
            <strong><?php echo $uniqueToday; ?></strong>
        </div>

        <div class="stat-card">
            <i class="fas fa-chart-bar"></i>
            <h3>Total Successful Scans</h3>
            <strong><?php echo $totalAllTime; ?></strong>
        </div>

    </div>

    <!-- Student scanner -->
    <div class="scan-card">

        <i class="fas fa-qrcode"></i>

        <h2>Student Card Verification</h2>

        <p>
            Scan the student's existing campus QR code.
            Successful verification will automatically save a library check-in.
        </p>

        <a href="scan_student.php" class="scan-button">
            <i class="fas fa-camera"></i> Student Scan
        </a>

    </div>

    <!-- Recent check-ins -->
    <h2 class="section-title">Recent Library Check-ins</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Student Name</th>
                    <th>Student ID</th>
                    <th>Department</th>
                    <th>Card Number</th>
                    <th>Status</th>
                    <th>Date and Time</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($recentCheckins) > 0): ?>

                    <?php foreach ($recentCheckins as $index => $checkin): ?>

                        <tr>

                            <td><?php echo $index + 1; ?></td>

                            <td>
                                <?php echo htmlspecialchars($checkin["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($checkin["student_id"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($checkin["department"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($checkin["card_number"]); ?>
                            </td>

                            <td>
                                <span class="verified">
                                    <?php echo htmlspecialchars($checkin["verification_status"]); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($checkin["scanned_at"]); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="no-data">
                            No successful library check-ins recorded yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
