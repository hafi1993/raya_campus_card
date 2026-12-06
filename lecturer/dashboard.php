
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Check lecturer login
if (!isset($_SESSION["lecturer_user_id"])) {
    header("Location: login.php");
    exit();
}

$lecturerId = (int) $_SESSION["lecturer_user_id"];
$today = date("Y-m-d");
$todayName = date("l");

// Get lecturer information
$stmt = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.status,
        l.department,
        l.phone
    FROM users u
    INNER JOIN lecturers l ON l.user_id = u.id
    WHERE u.id = ?
      AND u.role = 'Lecturer'
    LIMIT 1
");
$stmt->execute([$lecturerId]);
$lecturer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecturer || $lecturer["status"] !== "Active") {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$lecturerName = $lecturer["full_name"];
$department = $lecturer["department"];

// Get lecturer schedules
$scheduleQuery = $conn->prepare("
    SELECT id, day_of_week, session
    FROM lecturer_schedules
    WHERE lecturer_user_id = ?
    ORDER BY
        FIELD(day_of_week,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday'
        ),
        FIELD(session, 'Morning', 'Afternoon')
");
$scheduleQuery->execute([$lecturerId]);
$schedules = $scheduleQuery->fetchAll(PDO::FETCH_ASSOC);

// Get today's open attendance sessions
$scanQuery = $conn->prepare("
    SELECT
        a.id AS session_id,
        s.session,
        s.day_of_week
    FROM attendance_sessions a
    INNER JOIN lecturer_schedules s
        ON s.id = a.schedule_id
    WHERE a.lecturer_user_id = ?
      AND s.lecturer_user_id = ?
      AND a.attendance_date = ?
      AND s.day_of_week = ?
      AND a.status = 'Open'
    ORDER BY FIELD(s.session, 'Morning', 'Afternoon')
");
$scanQuery->execute([
    $lecturerId,
    $lecturerId,
    $today,
    $todayName
]);
$scanSessions = $scanQuery->fetchAll(PDO::FETCH_ASSOC);

// Count lecturer schedules
$totalSchedules = count($schedules);

// Ethiopian clock session times
function getSessionTime($session) {
    if ($session === "Morning") {
        return "2:30 - 4:30 (Ethiopian time)";
    }

    return "8:30 - 10:30 (Ethiopian time)";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lecturer Dashboard - Raya University</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #263238;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: #142b4a;
    color: white;
    padding: 25px 15px;
}

.logo {
    text-align: center;
    font-size: 20px;
    font-weight: bold;
    padding-bottom: 25px;
    border-bottom: 1px solid #40536c;
    margin-bottom: 25px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 7px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #24558b;
}

.sidebar .logout {
    background: #c0392b;
    margin-top: 30px;
}

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.topbar h1 {
    color: #142b4a;
    margin-bottom: 8px;
}

.topbar p {
    color: #667085;
}

.profile-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.profile-card h2 {
    color: #142b4a;
    margin-bottom: 15px;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.profile-item {
    background: #f4f6fa;
    padding: 15px;
    border-radius: 7px;
}

.profile-item strong {
    display: block;
    margin-bottom: 7px;
    color: #526174;
}

.section-title {
    color: #142b4a;
    margin: 25px 0 15px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.card h3 {
    color: #142b4a;
    margin-bottom: 12px;
}

.card p {
    color: #667085;
    line-height: 1.6;
    margin-bottom: 15px;
}

.btn {
    display: inline-block;
    padding: 11px 16px;
    background: #1d65a6;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    margin: 5px 5px 5px 0;
    font-size: 14px;
    border: none;
    cursor: pointer;
}

.btn:hover {
    background: #154b7d;
}

.btn-green {
    background: #198754;
}

.btn-green:hover {
    background: #146c43;
}

.btn-red {
    background: #c0392b;
}

.schedule-list {
    margin-top: 10px;
}

.schedule-item {
    background: #f4f6fa;
    border-left: 4px solid #1d65a6;
    padding: 13px;
    border-radius: 5px;
    margin-bottom: 10px;
}

.schedule-item strong {
    color: #142b4a;
}

.status-open {
    color: #198754;
    font-weight: bold;
}

.no-data {
    background: #fff4e5;
    color: #8a5700;
    padding: 13px;
    border-radius: 6px;
}

footer {
    margin-top: 35px;
    text-align: center;
    color: #8490a0;
    font-size: 13px;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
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

    <div class="logo">
        RAYA UNIVERSITY<br>
        <small>Lecturer Portal</small>
    </div>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="attendance.php">Student Attendance</a>
    <a href="scan_student.php">Student Scan</a>
    <a href="../index.php">Back to Home</a>
    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h1>Welcome, <?php echo htmlspecialchars($lecturerName); ?></h1>
        <p>Raya University Campus Card Management System</p>
        <p>
            Today: <?php echo htmlspecialchars($todayName); ?> |
            Date: <?php echo htmlspecialchars($today); ?>
        </p>
    </div>

    <div class="profile-card">
        <h2>Lecturer Information</h2>

        <div class="profile-grid">
            <div class="profile-item">
                <strong>Full Name</strong>
                <?php echo htmlspecialchars($lecturerName); ?>
            </div>

            <div class="profile-item">
                <strong>Email</strong>
                <?php echo htmlspecialchars($lecturer["email"]); ?>
            </div>

            <div class="profile-item">
                <strong>Department</strong>
                <?php echo htmlspecialchars($department); ?>
            </div>

            <div class="profile-item">
                <strong>Phone</strong>
                <?php echo htmlspecialchars($lecturer["phone"] ?? "Not provided"); ?>
            </div>
        </div>
    </div>

    <h2 class="section-title">Lecturer Services</h2>

    <div class="cards">

        <div class="card">
            <h3>Student Attendance</h3>
            <p>
                View students in your department, start attendance,
                and mark students Present or Absent.
            </p>
            <a href="attendance.php" class="btn">
                Open Attendance
            </a>
        </div>

        <div class="card">
            <h3>Student Scan</h3>
            <p>
                Scan the student's existing campus QR card.
                A successful scan records the student as Present.
            </p>

            <?php if (count($scanSessions) > 0): ?>

                <strong>Open Attendance Sessions</strong>

                <?php foreach ($scanSessions as $scanSession): ?>
                    <div class="schedule-item">
                        <strong>
                            <?php echo htmlspecialchars($scanSession["session"]); ?>
                            Session
                        </strong>

                        <p>
                            <?php echo htmlspecialchars($scanSession["day_of_week"]); ?>
                        </p>

                        <a
                            class="btn btn-green"
                            href="scan_student.php?session_id=<?php
                                echo (int)$scanSession["session_id"];
                            ?>"
                        >
                            Scan Students
                        </a>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="no-data">
                    No open attendance session for today.
                    Start attendance first.
                </div>

                <a href="attendance.php" class="btn">
                    Start Attendance
                </a>

            <?php endif; ?>
        </div>

        <div class="card">
            <h3>My Schedule</h3>
            <p>
                View the teaching sessions assigned to you
                by the administrator.
            </p>

            <strong>Total Assigned Sessions: <?php echo $totalSchedules; ?></strong>

            <div class="schedule-list">

                <?php if (count($schedules) > 0): ?>

                    <?php foreach ($schedules as $schedule): ?>
                        <div class="schedule-item">
                            <strong>
                                <?php echo htmlspecialchars($schedule["day_of_week"]); ?>
                            </strong>

                            <p>
                                <?php echo htmlspecialchars($schedule["session"]); ?>
                                Session
                            </p>

                            <p>
                                <?php echo htmlspecialchars(
                                    getSessionTime($schedule["session"])
                                ); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="no-data">
                        No schedule has been assigned to you yet.
                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Raya University.
        Campus Card Management System.
    </footer>

</div>

</body>
</html>
