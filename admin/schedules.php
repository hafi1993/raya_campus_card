
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set("Africa/Addis_Ababa");

$message = "";
$message_type = "";

$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];

$academicYears = [
    "1st Year",
    "2nd Year",
    "3rd Year",
    "4th Year"
];

// Computer/database time and Ethiopian clock display
$sessions = [
    "Morning" => [
        "start" => "08:30:00",
        "end" => "11:30:00",
        "display" => "2:30 - 5:30 Ethiopian time"
    ],
    "Afternoon" => [
        "start" => "14:30:00",
        "end" => "17:30:00",
        "display" => "8:30 - 11:30 Ethiopian time"
    ]
];

if (empty($_SESSION["schedule_token"])) {
    $_SESSION["schedule_token"] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// ADD, UPDATE AND DELETE
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["schedule_token"]) ||
        !hash_equals($_SESSION["schedule_token"], $_POST["schedule_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    try {

        if ($action === "add" || $action === "update") {

            $lecturer_id = (int)($_POST["lecturer_user_id"] ?? 0);
            $day = $_POST["day_of_week"] ?? "";
            $session = $_POST["session"] ?? "";
            $academic_year = $_POST["academic_year"] ?? "";
            $section = strtoupper(trim($_POST["section"] ?? ""));
            $course_name = trim($_POST["course_name"] ?? "");

            $schedule_id = (int)($_POST["schedule_id"] ?? 0);

            if (
                $lecturer_id <= 0 ||
                !in_array($day, $days, true) ||
                !isset($sessions[$session]) ||
                !in_array($academic_year, $academicYears, true) ||
                $section === "" ||
                strlen($section) > 30 ||
                $course_name === "" ||
                strlen($course_name) > 150
            ) {
                throw new Exception("Please complete all schedule fields correctly.");
            }

            // Get active lecturer and department
            $check = $conn->prepare("
                SELECT
                    u.id,
                    l.department
                FROM users u
                INNER JOIN lecturers l ON l.user_id = u.id
                WHERE u.id = ?
                  AND u.role = 'Lecturer'
                  AND u.status = 'Active'
                LIMIT 1
            ");

            $check->execute([$lecturer_id]);
            $lecturer = $check->fetch(PDO::FETCH_ASSOC);

            if (!$lecturer) {
                throw new Exception("Selected lecturer is not active or does not exist.");
            }

            $department = trim($lecturer["department"] ?? "");

            if ($department === "") {
                throw new Exception("The selected lecturer has no department. Update the lecturer profile first.");
            }

            $start_time = $sessions[$session]["start"];
            $end_time = $sessions[$session]["end"];

            // Check that lecturer has no overlapping class
            $sql = "
                SELECT id
                FROM lecturer_schedules
                WHERE lecturer_user_id = ?
                  AND day_of_week = ?
                  AND start_time IS NOT NULL
                  AND end_time IS NOT NULL
                  AND start_time < ?
                  AND end_time > ?
            ";

            $params = [
                $lecturer_id,
                $day,
                $end_time,
                $start_time
            ];

            if ($action === "update") {
                $sql .= " AND id != ?";
                $params[] = $schedule_id;
            }

            $sql .= " LIMIT 1";

            $overlap = $conn->prepare($sql);
            $overlap->execute($params);

            if ($overlap->fetch()) {
                throw new Exception("This lecturer already has another class during this time.");
            }

            // Check that the same department/year/section
            // does not have another class at the same time.
            $sql = "
                SELECT id
                FROM lecturer_schedules
                WHERE LOWER(TRIM(department)) = LOWER(TRIM(?))
                  AND academic_year = ?
                  AND LOWER(TRIM(section)) = LOWER(TRIM(?))
                  AND day_of_week = ?
                  AND start_time IS NOT NULL
                  AND end_time IS NOT NULL
                  AND start_time < ?
                  AND end_time > ?
            ";

            $params = [
                $department,
                $academic_year,
                $section,
                $day,
                $end_time,
                $start_time
            ];

            if ($action === "update") {
                $sql .= " AND id != ?";
                $params[] = $schedule_id;
            }

            $sql .= " LIMIT 1";

            $overlap = $conn->prepare($sql);
            $overlap->execute($params);

            if ($overlap->fetch()) {
                throw new Exception("This section already has another class during this time.");
            }

            if ($action === "add") {

                $stmt = $conn->prepare("
                    INSERT INTO lecturer_schedules (
                        lecturer_user_id,
                        department,
                        academic_year,
                        section,
                        course_name,
                        day_of_week,
                        session,
                        start_time,
                        end_time
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $lecturer_id,
                    $department,
                    $academic_year,
                    $section,
                    $course_name,
                    $day,
                    $session,
                    $start_time,
                    $end_time
                ]);

                $message = "Lecturer class schedule assigned successfully!";

            } else {

                if ($schedule_id <= 0) {
                    throw new Exception("Invalid schedule selected.");
                }

                $stmt = $conn->prepare("
                    UPDATE lecturer_schedules
                    SET lecturer_user_id = ?,
                        department = ?,
                        academic_year = ?,
                        section = ?,
                        course_name = ?,
                        day_of_week = ?,
                        session = ?,
                        start_time = ?,
                        end_time = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $lecturer_id,
                    $department,
                    $academic_year,
                    $section,
                    $course_name,
                    $day,
                    $session,
                    $start_time,
                    $end_time,
                    $schedule_id
                ]);

                $message = "Lecturer class schedule updated successfully!";
            }

            $message_type = "success";
        }

        elseif ($action === "delete") {

            $schedule_id = (int)($_POST["schedule_id"] ?? 0);

            if ($schedule_id <= 0) {
                throw new Exception("Invalid schedule selected.");
            }

            $stmt = $conn->prepare("
                DELETE FROM lecturer_schedules
                WHERE id = ?
            ");

            $stmt->execute([$schedule_id]);

            $message = "Schedule deleted successfully!";
            $message_type = "success";
        }

    } catch (PDOException $e) {

        if ($e->getCode() == "23000") {
            $message = "This schedule conflicts with an existing database constraint. Check the existing schedule records and indexes.";
        } else {
            $message = "Database error: " . $e->getMessage();
        }

        $message_type = "error";

    } catch (Exception $e) {

        $message = $e->getMessage();
        $message_type = "error";
    }
}

// ACTIVE LECTURERS
$lecturerQuery = $conn->query("
    SELECT
        u.id,
        u.full_name,
        l.department
    FROM users u
    INNER JOIN lecturers l ON l.user_id = u.id
    WHERE u.role = 'Lecturer'
      AND u.status = 'Active'
    ORDER BY l.department, u.full_name
");

$lecturers = $lecturerQuery->fetchAll(PDO::FETCH_ASSOC);

// SELECT SCHEDULE FOR EDITING
$editSchedule = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare("
        SELECT *
        FROM lecturer_schedules
        WHERE id = ?
    ");

    $stmt->execute([$edit_id]);
    $editSchedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editSchedule) {
        $message = "Schedule not found.";
        $message_type = "error";
    }
}

// ALL SCHEDULES
$scheduleQuery = $conn->query("
    SELECT
        s.*,
        u.full_name
    FROM lecturer_schedules s
    INNER JOIN users u ON u.id = s.lecturer_user_id
");

$allSchedules = $scheduleQuery->fetchAll(PDO::FETCH_ASSOC);

// Arrange Monday-Friday
$orderedSchedules = [];

foreach ($days as $day) {
    foreach ($allSchedules as $schedule) {
        if ($schedule["day_of_week"] === $day) {
            $orderedSchedules[] = $schedule;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lecturer Schedule Management</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #263247;
}

.container {
    max-width: 1250px;
    margin: auto;
}

.header {
    background: #102a43;
    color: white;
    padding: 23px;
    border-radius: 12px;
    margin-bottom: 22px;
}

.header h2 {
    margin: 0 0 8px;
}

.header a {
    color: white;
    text-decoration: none;
    margin-right: 20px;
    display: inline-block;
    margin-top: 10px;
}

.header a:hover {
    text-decoration: underline;
}

.panel {
    background: white;
    padding: 23px;
    border-radius: 12px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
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
    font-size: 14px;
    background: white;
}

input:focus, select:focus {
    outline: none;
    border-color: #1769aa;
}

input[readonly] {
    background: #edf2f7;
    color: #475569;
}

button, .btn {
    border: none;
    padding: 11px 16px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin-top: 17px;
    font-size: 14px;
}

.primary {
    background: #1769aa;
    color: white;
}

.edit {
    background: #e9a23b;
    color: white;
}

.delete {
    background: #d93636;
    color: white;
}

.cancel {
    background: #64748b;
    color: white;
}

.message {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.success {
    background: #d9f5e3;
    color: #176b37;
}

.error {
    background: #ffe0e0;
    color: #a32020;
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
    padding: 13px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}

th {
    background: #102a43;
    color: white;
}

tr:hover {
    background: #f7f9fc;
}

.delete-form {
    display: inline;
}

.time-note {
    color: #475569;
    background: #f1f5f9;
    padding: 13px;
    border-radius: 7px;
    margin: 15px 0;
    line-height: 1.7;
}

@media(max-width: 800px) {
    body {
        padding: 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .panel {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>Lecturer Schedule Management</h2>
        <p>Raya University Campus Card Management System</p>

        <a href="dashboard.php">Admin Dashboard</a>
        <a href="lecturers.php">Lecturers</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo h($message_type); ?>">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <div class="panel">

        <h3>
            <?php echo $editSchedule ? "Edit Class Schedule" : "Assign Lecturer to Class"; ?>
        </h3>

        <div class="time-note">
            <strong>Ethiopian University Time:</strong><br>
            Morning: 2:30 - 5:30 (08:30 - 11:30 computer time)<br>
            Afternoon: 8:30 - 11:30 (14:30 - 17:30 computer time)
        </div>

        <form method="POST">

            <input type="hidden"
                   name="schedule_token"
                   value="<?php echo h($_SESSION["schedule_token"]); ?>">

            <input type="hidden"
                   name="action"
                   value="<?php echo $editSchedule ? "update" : "add"; ?>">

            <?php if ($editSchedule): ?>
                <input type="hidden"
                       name="schedule_id"
                       value="<?php echo (int)$editSchedule["id"]; ?>">
            <?php endif; ?>

            <div class="form-grid">

                <div>
                    <label>Select Lecturer</label>

                    <select name="lecturer_user_id" id="lecturer" required>
                        <option value="">-- Select Lecturer --</option>

                        <?php foreach ($lecturers as $lecturer): ?>
                            <option
                                value="<?php echo (int)$lecturer["id"]; ?>"
                                data-department="<?php echo h($lecturer["department"]); ?>"
                                <?php
                                if (
                                    $editSchedule &&
                                    $editSchedule["lecturer_user_id"] == $lecturer["id"]
                                ) echo "selected";
                                ?>>
                                <?php echo h($lecturer["full_name"]); ?>
                                - <?php echo h($lecturer["department"]); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Department</label>
                    <input type="text"
                           id="department_display"
                           readonly
                           placeholder="Automatically selected from lecturer">
                </div>

                <div>
                    <label>Academic Year</label>

                    <select name="academic_year" required>
                        <option value="">-- Select Year --</option>

                        <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo h($year); ?>"
                                <?php
                                if (
                                    $editSchedule &&
                                    $editSchedule["academic_year"] === $year
                                ) echo "selected";
                                ?>>
                                <?php echo h($year); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Section</label>

                    <input type="text"
                           name="section"
                           maxlength="30"
                           placeholder="Example: A, B, C"
                           value="<?php echo h($editSchedule["section"] ?? ""); ?>"
                           required>
                </div>

                <div>
                    <label>Course Name</label>

                    <input type="text"
                           name="course_name"
                           maxlength="150"
                           placeholder="Example: Database Systems"
                           value="<?php echo h($editSchedule["course_name"] ?? ""); ?>"
                           required>
                </div>

                <div>
                    <label>Day of Week</label>

                    <select name="day_of_week" required>
                        <option value="">-- Select Day --</option>

                        <?php foreach ($days as $day): ?>
                            <option value="<?php echo h($day); ?>"
                                <?php
                                if (
                                    $editSchedule &&
                                    $editSchedule["day_of_week"] === $day
                                ) echo "selected";
                                ?>>
                                <?php echo h($day); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Class Session</label>

                    <select name="session" id="session" required>
                        <option value="">-- Select Session --</option>

                        <?php foreach ($sessions as $key => $time): ?>
                            <option value="<?php echo h($key); ?>"
                                <?php
                                if (
                                    $editSchedule &&
                                    $editSchedule["session"] === $key
                                ) echo "selected";
                                ?>>
                                <?php echo h($key); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Start Time (Computer Time)</label>
                    <input type="time" id="start_time" readonly>
                </div>

                <div>
                    <label>End Time (Computer Time)</label>
                    <input type="time" id="end_time" readonly>
                </div>

            </div>

            <button type="submit" class="primary">
                <?php echo $editSchedule ? "Update Schedule" : "Assign Schedule"; ?>
            </button>

            <?php if ($editSchedule): ?>
                <a href="schedules.php" class="btn cancel">Cancel</a>
            <?php endif; ?>

        </form>

    </div>

    <div class="panel">

        <h3>Weekly Lecturer Class Schedule</h3>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Session</th>
                        <th>Ethiopian Time</th>
                        <th>Lecturer</th>
                        <th>Department</th>
                        <th>Academic Year</th>
                        <th>Section</th>
                        <th>Course</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($orderedSchedules) > 0): ?>

                    <?php foreach ($orderedSchedules as $schedule): ?>

                        <tr>
                            <td><?php echo h($schedule["day_of_week"]); ?></td>

                            <td><?php echo h($schedule["session"]); ?></td>

                            <td>
                                <?php
                                echo !empty($schedule["start_time"]) &&
                                     !empty($schedule["end_time"])
                                    ? h($schedule["start_time"] . " - " . $schedule["end_time"])
                                    : "Not configured";
                                ?>
                            </td>

                            <td><?php echo h($schedule["full_name"]); ?></td>

                            <td><?php echo h($schedule["department"] ?? ""); ?></td>

                            <td><?php echo h($schedule["academic_year"] ?? "Not set"); ?></td>

                            <td><?php echo h($schedule["section"] ?? "Not set"); ?></td>

                            <td><?php echo h($schedule["course_name"] ?? "Not set"); ?></td>

                            <td>
                                <a class="btn edit"
                                   href="schedules.php?edit=<?php echo (int)$schedule["id"]; ?>">
                                    Edit
                                </a>

                                <form method="POST"
                                      class="delete-form"
                                      onsubmit="return confirm('Delete this lecturer schedule?');">

                                    <input type="hidden"
                                           name="schedule_token"
                                           value="<?php echo h($_SESSION["schedule_token"]); ?>">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden"
                                           name="schedule_id"
                                           value="<?php echo (int)$schedule["id"]; ?>">

                                    <button type="submit" class="delete">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">No lecturer schedules assigned yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

<script>
const lecturerSelect = document.getElementById("lecturer");
const departmentDisplay = document.getElementById("department_display");
const sessionSelect = document.getElementById("session");
const startTime = document.getElementById("start_time");
const endTime = document.getElementById("end_time");

const sessionTimes = {
    Morning: {
        start: "08:30",
        end: "11:30"
    },
    Afternoon: {
        start: "14:30",
        end: "17:30"
    }
};

function updateDepartment() {
    const selected = lecturerSelect.options[lecturerSelect.selectedIndex];

    departmentDisplay.value = selected
        ? selected.getAttribute("data-department") || ""
        : "";
}

function updateTimes() {
    const selectedSession = sessionSelect.value;

    if (sessionTimes[selectedSession]) {
        startTime.value = sessionTimes[selectedSession].start;
        endTime.value = sessionTimes[selectedSession].end;
    } else {
        startTime.value = "";
        endTime.value = "";
    }
}

lecturerSelect.addEventListener("change", updateDepartment);
sessionSelect.addEventListener("change", updateTimes);

updateDepartment();
updateTimes();
</script>

</body>
</html>
