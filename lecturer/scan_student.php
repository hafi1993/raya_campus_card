
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

if (!isset($_SESSION["lecturer_user_id"])) {
    header("Location: login.php");
    exit;
}

$lecturerId = (int)$_SESSION["lecturer_user_id"];
$today = date("Y-m-d");
$todayName = date("l");

// Get lecturer information
$lecturerQuery = $conn->prepare("
    SELECT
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
    session_destroy();
    header("Location: login.php");
    exit;
}

// Get today's open attendance sessions
$sessionQuery = $conn->prepare("
    SELECT
        a.id AS session_id,
        a.attendance_date,
        a.status,
        s.day_of_week,
        s.session,
        s.department,
        s.academic_year,
        s.section,
        s.course_name,
        s.start_time,
        s.end_time
    FROM attendance_sessions a
    INNER JOIN lecturer_schedules s
        ON s.id = a.schedule_id
    WHERE a.lecturer_user_id = ?
      AND s.lecturer_user_id = ?
      AND a.attendance_date = ?
      AND s.day_of_week = ?
      AND a.status = 'Open'
    ORDER BY s.start_time ASC
");

$sessionQuery->execute([
    $lecturerId,
    $lecturerId,
    $today,
    $todayName
]);

$openSessions = $sessionQuery->fetchAll(PDO::FETCH_ASSOC);

// Validate selected session
$selectedSessionId = (int)($_GET["session_id"] ?? 0);

$validSelectedSession = false;

foreach ($openSessions as $openSession) {

    if (
        (int)$openSession["session_id"] ===
        $selectedSessionId
    ) {
        $validSelectedSession = true;
        break;
    }
}

// Automatically select if there is only one open session
if (!$validSelectedSession && count($openSessions) === 1) {

    $selectedSessionId = (int)$openSessions[0]["session_id"];
    $validSelectedSession = true;
}

$lecturerName = $lecturer["full_name"];

function getEthiopianTime($session)
{
    if ($session === "Morning") {
        return "2:30 - 5:30 Ethiopian time (08:30 - 11:30 computer time)";
    }

    return "8:30 - 11:30 Ethiopian time (14:30 - 17:30 computer time)";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student QR Attendance</title>

<script src="https://unpkg.com/html5-qrcode"></script>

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
    max-width: 900px;
    margin: 20px auto;
    background: white;
    padding: 28px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
}

h2 {
    margin-top: 0;
    color: #123b67;
}

.subtitle {
    color: #64748b;
    margin-bottom: 20px;
}

.lecturer-info {
    background: #eff6ff;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.class-info {
    background: #f8fafc;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin: 15px 0;
}

.class-info p {
    margin: 8px 0;
}

.session-select {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    margin: 10px 0 20px;
    font-size: 15px;
}

#reader {
    width: 100%;
    max-width: 480px;
    margin: 15px auto;
    border: 2px solid #cbd5e1;
    border-radius: 10px;
    overflow: hidden;
    min-height: 100px;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 18px;
}

button, .back-button {
    border: none;
    padding: 12px 18px;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-size: 15px;
    text-decoration: none;
}

.start-button {
    background: #0f766e;
}

.stop-button {
    background: #dc2626;
}

.back-button {
    display: inline-block;
    background: #475569;
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.result {
    display: none;
    margin-top: 22px;
    padding: 20px;
    border-radius: 10px;
    background: #ecfdf5;
    border: 1px solid #86efac;
}

.result.error {
    background: #fef2f2;
    border-color: #fca5a5;
}

.result h3 {
    margin-top: 0;
}

.present {
    color: #15803d;
    font-size: 22px;
    font-weight: bold;
}

.info-row {
    margin: 10px 0;
}

.notice {
    padding: 15px;
    border-radius: 8px;
    background: #fff7ed;
    color: #9a3412;
    margin: 15px 0;
}

.success-notice {
    background: #ecfdf5;
    color: #166534;
}

@media(max-width: 600px) {

    body {
        padding: 10px;
    }

    .container {
        padding: 18px;
    }

    button, .back-button {
        width: 100%;
        text-align: center;
    }

}

</style>

</head>

<body>

<div class="container">

    <h2>Student QR Attendance</h2>

    <p class="subtitle">
        Scan the student's existing Raya University campus QR card.
    </p>

    <div class="lecturer-info">

        <strong>Lecturer:</strong>
        <?php echo htmlspecialchars($lecturerName); ?>

        <br><br>

        <strong>Department:</strong>
        <?php echo htmlspecialchars($lecturer["department"]); ?>

    </div>

    <?php if (count($openSessions) === 0): ?>

        <div class="notice">

            <strong>No open attendance session found.</strong>

            <br><br>

            Please return to Student Attendance and click
            Start Attendance before scanning students.

        </div>

    <?php else: ?>

        <label for="sessionSelect">

            <strong>Select Open Attendance Session</strong>

        </label>

        <select id="sessionSelect" class="session-select">

            <option value="">
                -- Select attendance session --
            </option>

            <?php foreach ($openSessions as $session): ?>

                <option
                    value="<?php echo (int)$session["session_id"]; ?>"
                    <?php
                    echo (
                        $selectedSessionId ===
                        (int)$session["session_id"]
                    ) ? "selected" : "";
                    ?>
                >

                    <?php
                    echo htmlspecialchars(
                        $session["course_name"] ?: "Unnamed Course"
                    );

                    echo " | ";
                    echo htmlspecialchars($session["academic_year"]);
                    echo " | Section ";
                    echo htmlspecialchars($session["section"]);
                    echo " | ";
                    echo htmlspecialchars($session["session"]);
                    ?>

                </option>

            <?php endforeach; ?>

        </select>

        <div id="selectedClassInfo" class="class-info">

            <?php if ($validSelectedSession): ?>

                <?php foreach ($openSessions as $session): ?>

                    <?php if (
                        (int)$session["session_id"] ===
                        $selectedSessionId
                    ): ?>

                        <p>
                            <strong>Course:</strong>
                            <?php echo htmlspecialchars($session["course_name"] ?: "Not specified"); ?>
                        </p>

                        <p>
                            <strong>Department:</strong>
                            <?php echo htmlspecialchars($session["department"]); ?>
                        </p>

                        <p>
                            <strong>Academic Year:</strong>
                            <?php echo htmlspecialchars($session["academic_year"]); ?>
                        </p>

                        <p>
                            <strong>Section:</strong>
                            <?php echo htmlspecialchars($session["section"]); ?>
                        </p>

                        <p>
                            <strong>Day:</strong>
                            <?php echo htmlspecialchars($session["day_of_week"]); ?>
                        </p>

                        <p>
                            <strong>Session:</strong>
                            <?php echo htmlspecialchars($session["session"]); ?>
                        </p>

                        <p>
                            <strong>Time:</strong>
                            <?php echo htmlspecialchars(getEthiopianTime($session["session"])); ?>
                        </p>

                    <?php endif; ?>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Please select an attendance session.</p>

            <?php endif; ?>

        </div>

        <div id="reader"></div>

        <div class="actions">

            <button
                type="button"
                class="start-button"
                id="startButton"
                onclick="startScanner()"
            >
                Start Camera
            </button>

            <button
                type="button"
                class="stop-button"
                id="stopButton"
                onclick="stopScanner()"
                disabled
            >
                Stop Camera
            </button>

            <a href="attendance.php" class="back-button">
                Back to Student Attendance
            </a>

        </div>

        <div id="resultBox" class="result">

            <h3 id="resultTitle">Attendance Result</h3>

            <div class="info-row">
                <strong>Student Name:</strong>
                <span id="studentName"></span>
            </div>

            <div class="info-row">
                <strong>Student ID:</strong>
                <span id="studentId"></span>
            </div>

            <div class="info-row">
                <strong>Department:</strong>
                <span id="department"></span>
            </div>

            <div class="info-row">
                <strong>Card Number:</strong>
                <span id="cardNumber"></span>
            </div>

            <div class="info-row">
                <strong>Attendance:</strong>
                <span class="present" id="attendanceStatus"></span>
            </div>

            <p id="resultMessage"></p>

        </div>

        <div
            id="cameraMessage"
            class="notice"
            style="display:none;"
        ></div>

    <?php endif; ?>

</div>

<?php if (count($openSessions) > 0): ?>

<script>

let html5QrCode = null;
let cameraRunning = false;
let processingScan = false;

const cameraMessage = document.getElementById("cameraMessage");
const resultBox = document.getElementById("resultBox");

const openSessions = <?php
    echo json_encode(
        $openSessions,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    );
?>;

function showCameraMessage(message) {

    cameraMessage.style.display = "block";
    cameraMessage.textContent = message;

}

function getSelectedSession() {

    return document.getElementById("sessionSelect").value;

}

function updateClassInformation() {

    const sessionId = getSelectedSession();

    const session = openSessions.find(
        item => String(item.session_id) === String(sessionId)
    );

    const info = document.getElementById("selectedClassInfo");

    if (!session) {
        info.textContent = "Please select an attendance session.";
        return;
    }

    const time = session.session === "Morning"
        ? "2:30 - 5:30 Ethiopian time (08:30 - 11:30 computer time)"
        : "8:30 - 11:30 Ethiopian time (14:30 - 17:30 computer time)";

    info.replaceChildren();

    const details = [
        ["Course", session.course_name || "Not specified"],
        ["Department", session.department || ""],
        ["Academic Year", session.academic_year || ""],
        ["Section", session.section || ""],
        ["Day", session.day_of_week || ""],
        ["Session", session.session || ""],
        ["Time", time]
    ];

    details.forEach(([label, value]) => {

        const paragraph = document.createElement("p");
        const strong = document.createElement("strong");

        strong.textContent = label + ": ";

        paragraph.appendChild(strong);
        paragraph.appendChild(document.createTextNode(value));

        info.appendChild(paragraph);

    });

}

async function startScanner() {

    const sessionId = getSelectedSession();

    if (!sessionId) {
        alert("Please select an open attendance session first.");
        return;
    }

    if (cameraRunning) {
        return;
    }

    if (!window.isSecureContext) {

        showCameraMessage(
            "Camera access requires HTTPS. Open this page using your configured HTTPS address or localhost."
        );

        return;
    }

    if (typeof Html5Qrcode === "undefined") {

        showCameraMessage(
            "QR scanner library could not load. Check your internet connection."
        );

        return;
    }

    try {

        html5QrCode = new Html5Qrcode("reader");

        await html5QrCode.start(

            { facingMode: "environment" },

            {
                fps: 10,
                qrbox: {
                    width: 250,
                    height: 250
                }
            },

            async function(decodedText) {

                if (processingScan) {
                    return;
                }

                processingScan = true;

                await saveAttendance(decodedText, sessionId);

            },

            function(errorMessage) {
                // Normal scanning messages are ignored.
            }

        );

        cameraRunning = true;

        document.getElementById("startButton").disabled = true;
        document.getElementById("stopButton").disabled = false;

        cameraMessage.style.display = "none";

    } catch (error) {

        showCameraMessage(
            "Camera error: " + (error.message || error)
        );

    }

}

async function stopScanner() {

    if (html5QrCode && cameraRunning) {

        try {

            await html5QrCode.stop();
            await html5QrCode.clear();

        } catch (error) {

            console.log(error);

        }

    }

    cameraRunning = false;

    document.getElementById("startButton").disabled = false;
    document.getElementById("stopButton").disabled = true;

}

async function saveAttendance(qrCodeValue, sessionId) {

    try {

        const response = await fetch("verify_student.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({

                qr_code_value: qrCodeValue,
                session_id: sessionId

            })

        });

        const data = await response.json();

        resultBox.style.display = "block";
        resultBox.classList.remove("error");

        if (data.success) {

            document.getElementById("resultTitle").textContent =
                "Student Attendance Result";

            document.getElementById("studentName").textContent =
                data.student.full_name;

            document.getElementById("studentId").textContent =
                data.student.student_id;

            document.getElementById("department").textContent =
                data.student.department;

            document.getElementById("cardNumber").textContent =
                data.student.card_number;

            document.getElementById("attendanceStatus").textContent =
                data.attendance_status;

            document.getElementById("resultMessage").textContent =
                data.message;

            // Stop camera after successful scan.
            await stopScanner();

            processingScan = false;

        } else {

            resultBox.classList.add("error");

            document.getElementById("resultTitle").textContent =
                "Attendance Not Recorded";

            document.getElementById("studentName").textContent = "-";
            document.getElementById("studentId").textContent = "-";
            document.getElementById("department").textContent = "-";
            document.getElementById("cardNumber").textContent = "-";

            document.getElementById("attendanceStatus").textContent =
                "Not Recorded";

            document.getElementById("resultMessage").textContent =
                data.message;

            // Allow another scan after an invalid QR code.
            processingScan = false;

        }

    } catch (error) {

        resultBox.style.display = "block";
        resultBox.classList.add("error");

        document.getElementById("resultTitle").textContent =
            "Error";

        document.getElementById("resultMessage").textContent =
            "Could not contact the server. " + error.message;

        processingScan = false;

    }

}

document.getElementById("sessionSelect").addEventListener(
    "change",
    async function() {

        if (cameraRunning) {
            await stopScanner();
        }

        resultBox.style.display = "none";
        processingScan = false;

        updateClassInformation();

    }
);

</script>

<?php endif; ?>

</body>
</html>
