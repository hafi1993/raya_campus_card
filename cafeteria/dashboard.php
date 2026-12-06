
<?php
session_start();
require_once "../config/database.php";

// Check cafeteria staff login
if (!isset($_SESSION["cafeteria_user_id"])) {
    header("Location: login.php");
    exit;
}

$staffId = (int) $_SESSION["cafeteria_user_id"];
$staffName = $_SESSION["cafeteria_name"] ?? "Cafeteria Staff";

// Ethiopian local time
$conn->exec("SET time_zone = '+03:00'");

// Today's statistics
$totalScans = 0;
$uniqueStudents = 0;
$recentRecords = [];

try {
    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM cafeteria_access_logs
        WHERE cafeteria_staff_user_id = ?
          AND DATE(scanned_at) = CURDATE()
          AND verification_status = 'Verified'
    ");
    $stmt->execute([$staffId]);
    $totalScans = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT student_user_id)
        FROM cafeteria_access_logs
        WHERE cafeteria_staff_user_id = ?
          AND DATE(scanned_at) = CURDATE()
          AND verification_status = 'Verified'
    ");
    $stmt->execute([$staffId]);
    $uniqueStudents = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT
            u.full_name,
            s.student_id,
            s.department,
            l.card_number,
            l.scanned_at
        FROM cafeteria_access_logs l
        INNER JOIN users u ON u.id = l.student_user_id
        INNER JOIN students s ON s.user_id = u.id
        WHERE l.cafeteria_staff_user_id = ?
        ORDER BY l.scanned_at DESC
        LIMIT 15
    ");
    $stmt->execute([$staffId]);
    $recentRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = "Cafeteria records are not available yet. Complete the database setup in Step 4.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cafeteria Dashboard</title>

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
}

.sidebar {
    position: fixed;
    width: 245px;
    height: 100vh;
    background: #173b63;
    color: white;
    padding: 25px 15px;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 21px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 10px;
    border-radius: 7px;
}

.sidebar a:hover {
    background: #287c91;
}

.main {
    margin-left: 245px;
    padding: 30px;
}

.header {
    background: white;
    padding: 23px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,.05);
}

.header h1 {
    color: #173b63;
    margin-bottom: 8px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,.05);
}

.stat-card h3 {
    color: #777;
    font-size: 15px;
    margin-bottom: 12px;
}

.stat-card .number {
    color: #1769aa;
    font-size: 32px;
    font-weight: bold;
}

.scanner-card, .records-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,.05);
}

.scanner-card h2, .records-card h2 {
    color: #173b63;
    margin-bottom: 12px;
}

.scanner-card p {
    color: #666;
    margin-bottom: 18px;
}

.scan-button {
    display: inline-block;
    background: #1769aa;
    color: white;
    text-decoration: none;
    padding: 13px 22px;
    border-radius: 7px;
    font-weight: bold;
}

.scan-button:hover {
    background: #104d80;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e5eaf0;
}

th {
    background: #edf3f9;
    color: #173b63;
}

.status {
    color: #176b39;
    background: #d9f5e4;
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: bold;
}

.error {
    background: #ffe0e0;
    color: #a02020;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

@media(max-width: 750px) {
    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .sidebar h2 {
        margin-bottom: 15px;
    }

    .main {
        margin-left: 0;
        padding: 17px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>🍽️ Cafeteria</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="scan_student.php">Student QR Scan</a>
    <a href="../index.php">Back to Home</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">
        <h1>Welcome, <?= htmlspecialchars($staffName) ?></h1>
        <p>Raya University Cafeteria Management System</p>
    </div>

    <?php if (isset($databaseError)): ?>
        <div class="error">
            <?= htmlspecialchars($databaseError) ?>
        </div>
    <?php endif; ?>

    <div class="stats">

        <div class="stat-card">
            <h3>Today's Successful Check-ins</h3>
            <div class="number"><?= $totalScans ?></div>
        </div>

        <div class="stat-card">
            <h3>Unique Students Served Today</h3>
            <div class="number"><?= $uniqueStudents ?></div>
        </div>

    </div>

    <div class="scanner-card">
        <h2>Student QR Verification</h2>

        <p>
            Scan the student's existing Raya University campus card
            to verify their identity and record a cafeteria check-in.
        </p>

        <a href="scan_student.php" class="scan-button">
            Start Student Scan
        </a>
    </div>

    <div class="records-card">
        <h2>Recent Cafeteria Check-ins</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Department</th>
                        <th>Card Number</th>
                        <th>Scan Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($recentRecords) > 0): ?>

                    <?php foreach ($recentRecords as $index => $record): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($record["full_name"]) ?></td>
                        <td><?= htmlspecialchars($record["student_id"]) ?></td>
                        <td><?= htmlspecialchars($record["department"]) ?></td>
                        <td><?= htmlspecialchars($record["card_number"]) ?></td>
                        <td><?= htmlspecialchars($record["scanned_at"]) ?></td>
                        <td><span class="status">Verified</span></td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7">No cafeteria check-ins recorded yet.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
