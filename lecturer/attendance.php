
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Check lecturer login
if (!isset($_SESSION["lecturer_user_id"])) {
    header("Location: login.php");
    exit();
}

$lecturerId = (int)$_SESSION["lecturer_user_id"];
$today = date("Y-m-d");
$todayName = date("l");

$message = "";
$messageType = "success";

// Get lecturer information
$lecturerQuery = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.status,
        l.department
    FROM users u
    INNER JOIN lecturers l ON l.user_id = u.id
    WHERE u.id = ?
      AND u.role = 'Lecturer'
    LIMIT 1
");

$lecturerQuery->execute([$lecturerId]);
$lecturer = $lecturerQuery->fetch(PDO::FETCH_ASSOC);

if (!$lecturer || $lecturer["status"] !== "Active") {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$lecturerName = $lecturer["full_name"];
$department = $lecturer["department"];

// CSRF protection
if (empty($_SESSION["attendance_csrf"])) {
    $_SESSION["attendance_csrf"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["attendance_csrf"];

// Ethiopian session times
function getSessionTime($session)
{
    if ($session === "Morning") {
        return "2:30 - 5:30 Ethiopian time (08:30 - 11:30 computer time)";
    }

    return "8:30 - 11:30 Ethiopian time (14:30 - 17:30 computer time)";
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["attendance_csrf"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // ==========================================
        // START ATTENDANCE
        // ==========================================
        if ($action === "start") {

            $scheduleId = (int)($_POST["schedule_id"] ?? 0);

            $scheduleQuery = $conn->prepare("
                SELECT
                    id,
                    day_of_week,
                    session,
                    department,
                    academic_year,
                    section,
                    course_name
                FROM lecturer_schedules
                WHERE id = ?
                  AND lecturer_user_id = ?
                  AND day_of_week = ?
                LIMIT 1
            ");

            $scheduleQuery->execute([
                $scheduleId,
                $lecturerId,
                $todayName
            ]);

            $schedule = $scheduleQuery->fetch(PDO::FETCH_ASSOC);

            if (!$schedule) {

                $message = "This schedule is not assigned to you today.";
                $messageType = "error";

            } elseif (
                empty($schedule["department"]) ||
                empty($schedule["academic_year"]) ||
                empty($schedule["section"])
            ) {

                $message = "This schedule is incomplete. Please ask the administrator to enter its department, academic year, and section.";
                $messageType = "error";

            } elseif (
                strcasecmp(
                    trim($schedule["department"]),
                    trim($department)
                ) !== 0
            ) {

                $message = "This class does not belong to your department.";
                $messageType = "error";

            } else {

                try {

                    $startQuery = $conn->prepare("
                        INSERT INTO attendance_sessions
                            (schedule_id, lecturer_user_id, attendance_date, status)
                        VALUES (?, ?, ?, 'Open')
                        ON DUPLICATE KEY UPDATE
                            id = LAST_INSERT_ID(id)
                    ");

                    $startQuery->execute([
                        $scheduleId,
                        $lecturerId,
                        $today
                    ]);

                    $sessionId = (int)$conn->lastInsertId();

                    // Check whether an existing session is already closed
                    $statusQuery = $conn->prepare("
                        SELECT status
                        FROM attendance_sessions
                        WHERE id = ?
                          AND lecturer_user_id = ?
                        LIMIT 1
                    ");

                    $statusQuery->execute([
                        $sessionId,
                        $lecturerId
                    ]);

                    $sessionStatus = $statusQuery->fetchColumn();

                    if ($sessionStatus !== "Open") {

                        $message = "Attendance for this class has already been closed today.";
                        $messageType = "error";

                    } else {

                        header(
                            "Location: attendance.php?session_id=" .
                            $sessionId . "&started=1"
                        );

                        exit();
                    }

                } catch (PDOException $e) {

                    error_log("Start attendance error: " . $e->getMessage());

                    $message = "Could not start attendance. Please try again.";
                    $messageType = "error";
                }
            }
        }

        // ==========================================
        // FINISH ATTENDANCE
        // ==========================================
        elseif ($action === "finish") {

            $sessionId = (int)($_POST["session_id"] ?? 0);

            try {

                $conn->beginTransaction();

                // Get and lock the exact attendance session and schedule
                $sessionCheck = $conn->prepare("
                    SELECT
                        a.id,
                        a.schedule_id,
                        a.status,
                        a.attendance_date,
                        s.department,
                        s.academic_year,
                        s.section,
                        s.course_name,
                        s.day_of_week
                    FROM attendance_sessions a
                    INNER JOIN lecturer_schedules s
                        ON s.id = a.schedule_id
                    WHERE a.id = ?
                      AND a.lecturer_user_id = ?
                      AND s.lecturer_user_id = ?
                      AND a.attendance_date = ?
                      AND a.status = 'Open'
                    LIMIT 1
                    FOR UPDATE
                ");

                $sessionCheck->execute([
                    $sessionId,
                    $lecturerId,
                    $lecturerId,
                    $today
                ]);

                $classSession = $sessionCheck->fetch(PDO::FETCH_ASSOC);

                if (!$classSession) {
                    throw new Exception(
                        "Attendance session is not open, is not for today, or does not belong to you."
                    );
                }

                if ($classSession["day_of_week"] !== $todayName) {
                    throw new Exception(
                        "This schedule does not match today's day."
                    );
                }

                if (
                    empty($classSession["department"]) ||
                    empty($classSession["academic_year"]) ||
                    empty($classSession["section"])
                ) {
                    throw new Exception(
                        "This class assignment is incomplete. Ask the administrator to update it."
                    );
                }

                if (
                    strcasecmp(
                        trim($classSession["department"]),
                        trim($department)
                    ) !== 0
                ) {
                    throw new Exception(
                        "This class does not belong to your department."
                    );
                }

                // Mark only unscanned students in this exact class Absent.
                // Existing Present records are preserved.
                $absentQuery = $conn->prepare("
                    INSERT INTO attendance_records
                    (
                        attendance_session_id,
                        student_user_id,
                        attendance_status,
                        attendance_method,
                        marked_by_lecturer_id
                    )
                    SELECT
                        ?,
                        u.id,
                        'Absent',
                        'Automatic',
                        ?
                    FROM users u
                    INNER JOIN students st
                        ON st.user_id = u.id
                    WHERE u.role = 'Student'
                      AND u.status = 'Active'
                      AND LOWER(TRIM(st.department)) =
                          LOWER(TRIM(?))
                      AND TRIM(st.year_of_study) = TRIM(?)
                      AND LOWER(TRIM(st.section)) =
                          LOWER(TRIM(?))
                    ON DUPLICATE KEY UPDATE
                        attendance_status =
                            IF(
                                attendance_records.attendance_status = 'Present',
                                'Present',
                                'Absent'
                            ),
                        attendance_method =
                            IF(
                                attendance_records.attendance_status = 'Present',
                                attendance_records.attendance_method,
                                'Automatic'
                            ),
                        marked_by_lecturer_id =
                            IF(
                                attendance_records.attendance_status = 'Present',
                                attendance_records.marked_by_lecturer_id,
                                VALUES(marked_by_lecturer_id)
                            )
                ");

                $absentQuery->execute([
                    $sessionId,
                    $lecturerId,
                    $classSession["department"],
                    $classSession["academic_year"],
                    $classSession["section"]
                ]);

                // Close attendance session
                $closeQuery = $conn->prepare("
                    UPDATE attendance_sessions
                    SET status = 'Closed',
                        closed_at = NOW()
                    WHERE id = ?
                      AND lecturer_user_id = ?
                      AND status = 'Open'
                ");

                $closeQuery->execute([
                    $sessionId,
                    $lecturerId
                ]);

                if ($closeQuery->rowCount() !== 1) {
                    throw new Exception(
                        "Could not close the attendance session."
                    );
                }

                $conn->commit();

                header(
                    "Location: attendance.php?session_id=" .
                    $sessionId . "&finished=1"
                );

                exit();

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                error_log("Finish attendance error: " . $e->getMessage());

                $message = "Could not finish attendance: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Messages after redirect
if (isset($_GET["started"])) {
    $message = "Attendance session started. Students can now scan their campus QR cards.";
    $messageType = "success";
}

if (isset($_GET["finished"])) {
    $message = "Attendance finished. All unscanned students in this class have been marked Absent.";
    $messageType = "success";
}

// ==========================================
// GET TODAY'S ASSIGNED SESSIONS
// ==========================================
$scheduleQuery = $conn->prepare("
    SELECT
        s.id AS schedule_id,
        s.day_of_week,
        s.session,
        s.department,
        s.academic_year,
        s.section,
        s.course_name,
        s.start_time,
        s.end_time,
        a.id AS attendance_session_id,
        a.status AS attendance_status
    FROM lecturer_schedules s
    LEFT JOIN attendance_sessions a
        ON a.schedule_id = s.id
       AND a.attendance_date = ?
    WHERE s.lecturer_user_id = ?
      AND s.day_of_week = ?
    ORDER BY FIELD(s.session, 'Morning', 'Afternoon'),
             s.start_time ASC
");

$scheduleQuery->execute([
    $today,
    $lecturerId,
    $todayName
]);

$todaySchedules = $scheduleQuery->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// SELECTED ATTENDANCE SESSION
// ==========================================
$selectedSessionId = (int)($_GET["session_id"] ?? 0);

$selectedSession = null;
$students = [];

$totalStudents = 0;
$totalPresent = 0;
$totalAbsent = 0;
$totalNotMarked = 0;

if ($selectedSessionId > 0) {

    $selectedQuery = $conn->prepare("
        SELECT
            a.id,
            a.schedule_id,
            a.attendance_date,
            a.status,
            s.session,
            s.day_of_week,
            s.department,
            s.academic_year,
            s.section,
            s.course_name,
            s.start_time,
            s.end_time
        FROM attendance_sessions a
        INNER JOIN lecturer_schedules s
            ON s.id = a.schedule_id
        WHERE a.id = ?
          AND a.lecturer_user_id = ?
          AND s.lecturer_user_id = ?
          AND a.attendance_date = ?
        LIMIT 1
    ");

    $selectedQuery->execute([
        $selectedSessionId,
        $lecturerId,
        $lecturerId,
        $today
    ]);

    $selectedSession = $selectedQuery->fetch(PDO::FETCH_ASSOC);

    if ($selectedSession) {

        // Get ONLY active students in this exact class
        $studentQuery = $conn->prepare("
            SELECT
                u.id AS student_user_id,
                u.full_name,
                u.email,
                st.student_id,
                st.department,
                st.year_of_study,
                st.section,
                ar.attendance_status,
                ar.attendance_method
            FROM users u
            INNER JOIN students st
                ON st.user_id = u.id
            LEFT JOIN attendance_records ar
                ON ar.student_user_id = u.id
               AND ar.attendance_session_id = ?
            WHERE u.role = 'Student'
              AND u.status = 'Active'
              AND LOWER(TRIM(st.department)) =
                  LOWER(TRIM(?))
              AND TRIM(st.year_of_study) = TRIM(?)
              AND LOWER(TRIM(st.section)) =
                  LOWER(TRIM(?))
            ORDER BY u.full_name ASC
        ");

        $studentQuery->execute([
            $selectedSessionId,
            $selectedSession["department"],
            $selectedSession["academic_year"],
            $selectedSession["section"]
        ]);

        $students = $studentQuery->fetchAll(PDO::FETCH_ASSOC);

        $totalStudents = count($students);

        foreach ($students as $student) {

            if ($student["attendance_status"] === "Present") {
                $totalPresent++;

            } elseif ($student["attendance_status"] === "Absent") {
                $totalAbsent++;

            } else {
                $totalNotMarked++;
            }
        }

    } else {

        $message = "Attendance session not found or it does not belong to you today.";
        $messageType = "error";
        $selectedSessionId = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Attendance - Raya University</title>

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
    width: 240px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #142b4a;
    padding: 25px 15px;
    color: white;
}

.logo {
    text-align: center;
    font-size: 19px;
    font-weight: bold;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #40536c;
}

.logo small {
    font-size: 13px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 6px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #24558b;
}

.sidebar .logout {
    background: #c0392b;
    margin-top: 25px;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    background: white;
    padding: 22px;
    border-radius: 9px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.header h1 {
    color: #142b4a;
    margin-bottom: 8px;
}

.header p {
    color: #667085;
    margin-top: 8px;
}

.message {
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 18px;
    background: #e7f7ed;
    color: #176b38;
}

.message.error {
    background: #fdeaea;
    color: #a12626;
}

.section-title {
    color: #142b4a;
    margin: 25px 0 15px;
}

.schedule-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
}

.schedule-card {
    background: white;
    border-radius: 9px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.schedule-card h3 {
    color: #142b4a;
    margin-bottom: 12px;
}

.schedule-card p {
    margin-bottom: 10px;
    color: #667085;
    line-height: 1.5;
}

.btn {
    display: inline-block;
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    background: #1d65a6;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    margin-top: 8px;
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

.btn-red:hover {
    background: #922b21;
}

.btn-gray {
    background: #64748b;
}

.status-open {
    color: #198754;
    font-weight: bold;
}

.status-closed {
    color: #c0392b;
    font-weight: bold;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.summary-card {
    background: white;
    padding: 18px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.summary-card h3 {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 10px;
}

.summary-card strong {
    font-size: 25px;
    color: #142b4a;
}

.table-container {
    background: white;
    padding: 20px;
    border-radius: 9px;
    overflow-x: auto;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}

th {
    background: #edf2f7;
    color: #142b4a;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.present {
    color: #166534;
    background: #dcfce7;
}

.absent {
    color: #991b1b;
    background: #fee2e2;
}

.not-marked {
    color: #92400e;
    background: #fef3c7;
}

.empty {
    background: white;
    padding: 20px;
    border-radius: 8px;
    color: #667085;
}

.actions {
    margin: 15px 0;
}

.information {
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
    line-height: 1.6;
}

.class-details {
    background: #f8fafc;
    padding: 16px;
    border-radius: 8px;
    margin-top: 15px;
    line-height: 1.8;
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

    <a href="dashboard.php">Dashboard</a>

    <a href="attendance.php" class="active">
        Student Attendance
    </a>

    <a href="../index.php">Back to Home</a>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <div class="header">

        <h1>Student Attendance</h1>

        <p>
            Lecturer:
            <?php echo htmlspecialchars($lecturerName); ?>
        </p>

        <p>
            Department:
            <?php echo htmlspecialchars($department); ?>
        </p>

        <p>
            Today:
            <?php echo htmlspecialchars($todayName); ?>
            | Date:
            <?php echo htmlspecialchars($today); ?>
        </p>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message <?php echo $messageType === "error" ? "error" : ""; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <h2 class="section-title">Today's Assigned Classes</h2>

    <div class="schedule-grid">

        <?php if (count($todaySchedules) > 0): ?>

            <?php foreach ($todaySchedules as $schedule): ?>

                <div class="schedule-card">

                    <h3>
                        <?php echo htmlspecialchars($schedule["course_name"] ?: "Unnamed Course"); ?>
                    </h3>

                    <p>
                        <strong>Day:</strong>
                        <?php echo htmlspecialchars($schedule["day_of_week"]); ?>
                    </p>

                    <p>
                        <strong>Session:</strong>
                        <?php echo htmlspecialchars($schedule["session"]); ?>
                    </p>

                    <p>
                        <strong>Time:</strong>
                        <?php echo htmlspecialchars(getSessionTime($schedule["session"])); ?>
                    </p>

                    <p>
                        <strong>Department:</strong>
                        <?php echo htmlspecialchars($schedule["department"] ?? "Not assigned"); ?>
                    </p>

                    <p>
                        <strong>Academic Year:</strong>
                        <?php echo htmlspecialchars($schedule["academic_year"] ?? "Not assigned"); ?>
                    </p>

                    <p>
                        <strong>Section:</strong>
                        <?php echo htmlspecialchars($schedule["section"] ?? "Not assigned"); ?>
                    </p>

                    <?php if ($schedule["attendance_session_id"]): ?>

                        <?php if ($schedule["attendance_status"] === "Open"): ?>

                            <p class="status-open">Attendance Open</p>

                            <a
                                class="btn"
                                href="attendance.php?session_id=<?php echo (int)$schedule["attendance_session_id"]; ?>"
                            >
                                View Attendance
                            </a>

                            <a
                                class="btn btn-green"
                                href="scan_student.php?session_id=<?php echo (int)$schedule["attendance_session_id"]; ?>"
                            >
                                Scan Students
                            </a>

                        <?php else: ?>

                            <p class="status-closed">Attendance Closed</p>

                            <a
                                class="btn"
                                href="attendance.php?session_id=<?php echo (int)$schedule["attendance_session_id"]; ?>"
                            >
                                View Attendance
                            </a>

                        <?php endif; ?>

                    <?php else: ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($csrfToken); ?>"
                            >

                            <input type="hidden" name="action" value="start">

                            <input
                                type="hidden"
                                name="schedule_id"
                                value="<?php echo (int)$schedule["schedule_id"]; ?>"
                            >

                            <button type="submit" class="btn btn-green">
                                Start Attendance
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                No attendance schedule has been assigned to you for today.
            </div>

        <?php endif; ?>

    </div>

    <?php if ($selectedSession): ?>

        <h2 class="section-title">Attendance Student List</h2>

        <div class="header">

            <h3>
                <?php echo htmlspecialchars($selectedSession["course_name"] ?: "Unnamed Course"); ?>
            </h3>

            <div class="class-details">

                <p>
                    <strong>Department:</strong>
                    <?php echo htmlspecialchars($selectedSession["department"]); ?>
                </p>

                <p>
                    <strong>Academic Year:</strong>
                    <?php echo htmlspecialchars($selectedSession["academic_year"]); ?>
                </p>

                <p>
                    <strong>Section:</strong>
                    <?php echo htmlspecialchars($selectedSession["section"]); ?>
                </p>

                <p>
                    <strong>Day:</strong>
                    <?php echo htmlspecialchars($selectedSession["day_of_week"]); ?>
                </p>

                <p>
                    <strong>Session:</strong>
                    <?php echo htmlspecialchars($selectedSession["session"]); ?>
                </p>

                <p>
                    <strong>Time:</strong>
                    <?php echo htmlspecialchars(getSessionTime($selectedSession["session"])); ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($selectedSession["attendance_date"]); ?>
                </p>

                <p>
                    <strong>Session Status:</strong>

                    <?php if ($selectedSession["status"] === "Open"): ?>
                        <span class="status-open">Open</span>
                    <?php else: ?>
                        <span class="status-closed">Closed</span>
                    <?php endif; ?>

                </p>

            </div>

            <div class="actions">

                <a href="attendance.php" class="btn btn-gray">
                    Back to Today's Classes
                </a>

                <?php if ($selectedSession["status"] === "Open"): ?>

                    <a
                        href="scan_student.php?session_id=<?php echo (int)$selectedSessionId; ?>"
                        class="btn btn-green"
                    >
                        Scan Student QR
                    </a>

                    <form
                        method="POST"
                        style="display:inline;"
                        onsubmit="return confirm('Finish attendance? All students who were not scanned in this assigned class will be marked Absent.');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($csrfToken); ?>"
                        >

                        <input type="hidden" name="action" value="finish">

                        <input
                            type="hidden"
                            name="session_id"
                            value="<?php echo (int)$selectedSessionId; ?>"
                        >

                        <button type="submit" class="btn btn-red">
                            Finish Attendance
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

        <div class="information">

            <strong>QR Attendance Instructions</strong><br>

            Students are automatically marked Present when their existing
            campus QR card is successfully scanned.

            Students who have not been scanned remain Not Marked until you
            click Finish Attendance.

            When you finish, only students belonging to this department,
            academic year, and section are marked Absent.

        </div>

        <div class="summary">

            <div class="summary-card">
                <h3>Total Students</h3>
                <strong><?php echo $totalStudents; ?></strong>
            </div>

            <div class="summary-card">
                <h3>Present</h3>
                <strong><?php echo $totalPresent; ?></strong>
            </div>

            <div class="summary-card">
                <h3>Absent</h3>
                <strong><?php echo $totalAbsent; ?></strong>
            </div>

            <div class="summary-card">
                <h3>Not Marked</h3>
                <strong><?php echo $totalNotMarked; ?></strong>
            </div>

        </div>

        <div class="table-container">

            <h3 style="margin-bottom: 15px;">
                Students in This Assigned Class
            </h3>

            <?php if (count($students) > 0): ?>

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Department</th>
                            <th>Academic Year</th>
                            <th>Section</th>
                            <th>Attendance</th>
                            <th>Method</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($students as $index => $student): ?>

                            <?php

                            $status = $student["attendance_status"] ?? "Not Marked";

                            if ($status === "Present") {
                                $badgeClass = "present";

                            } elseif ($status === "Absent") {
                                $badgeClass = "absent";

                            } else {
                                $badgeClass = "not-marked";
                            }

                            ?>

                            <tr>

                                <td><?php echo $index + 1; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($student["full_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($student["student_id"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($student["department"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($student["year_of_study"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($student["section"]); ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo $badgeClass; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $student["attendance_method"] ?? "-"
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <p>
                    No active students were found in this assigned class.
                    Check the department, academic year, and section in the
                    administrator's schedule.
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
