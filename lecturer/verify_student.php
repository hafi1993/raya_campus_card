
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");
header("Content-Type: application/json; charset=UTF-8");

function sendResponse($success, $message, $data = [])
{
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $data));
    exit;
}

if (!isset($_SESSION["lecturer_user_id"])) {
    sendResponse(false, "Please log in as a lecturer.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(false, "Invalid request method.");
}

$input = json_decode(file_get_contents("php://input"), true);

$qrCode = trim($input["qr_code_value"] ?? "");
$sessionId = (int)($input["session_id"] ?? 0);

if ($qrCode === "" || $sessionId <= 0) {
    sendResponse(false, "QR code or attendance session is missing.");
}

$lecturerId = (int)$_SESSION["lecturer_user_id"];
$today = date("Y-m-d");
$todayName = date("l");

try {

    // 1. Check lecturer account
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
        sendResponse(false, "Lecturer account is not active.");
    }

    // 2. Get the exact attendance session and class assignment
    $sessionQuery = $conn->prepare("
        SELECT
            a.id,
            a.status,
            a.attendance_date,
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
        WHERE a.id = ?
          AND a.lecturer_user_id = ?
          AND s.lecturer_user_id = ?
        LIMIT 1
    ");

    $sessionQuery->execute([
        $sessionId,
        $lecturerId,
        $lecturerId
    ]);

    $attendanceSession = $sessionQuery->fetch(PDO::FETCH_ASSOC);

    if (!$attendanceSession) {
        sendResponse(false, "Attendance session not found.");
    }

    if ($attendanceSession["attendance_date"] !== $today) {
        sendResponse(false, "This attendance session is not for today.");
    }

    if ($attendanceSession["day_of_week"] !== $todayName) {
        sendResponse(false, "This schedule does not match today's day.");
    }

    if ($attendanceSession["status"] !== "Open") {
        sendResponse(false, "This attendance session is already closed.");
    }

    // Ensure schedule information is complete
    if (
        empty($attendanceSession["department"]) ||
        empty($attendanceSession["academic_year"]) ||
        empty($attendanceSession["section"])
    ) {
        sendResponse(
            false,
            "This class assignment is incomplete. Please ask the administrator to update its department, academic year, and section."
        );
    }

    // Ensure schedule belongs to lecturer's department
    if (
        strcasecmp(
            trim($attendanceSession["department"]),
            trim($lecturer["department"])
        ) !== 0
    ) {
        sendResponse(false, "This class is not assigned to your department.");
    }

    // 3. Find student using the existing unified campus QR code
    $studentQuery = $conn->prepare("
        SELECT
            u.id AS student_user_id,
            u.full_name,
            u.email,
            u.status AS user_status,
            st.student_id,
            st.department,
            st.year_of_study,
            st.section,
            c.card_number,
            c.status AS card_status,
            c.expiry_date
        FROM campus_cards c
        INNER JOIN users u ON u.id = c.user_id
        INNER JOIN students st ON st.user_id = u.id
        WHERE c.qr_code_value = ?
          AND u.role = 'Student'
        LIMIT 1
    ");

    $studentQuery->execute([$qrCode]);
    $student = $studentQuery->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        sendResponse(false, "Invalid QR code. Student card not found.");
    }

    // 4. Check student account
    if ($student["user_status"] !== "Active") {
        sendResponse(false, "This student account is inactive.");
    }

    // 5. Check exact department
    if (
        strcasecmp(
            trim($student["department"]),
            trim($attendanceSession["department"])
        ) !== 0
    ) {
        sendResponse(false, "This student is not in the assigned department.");
    }

    // 6. Check exact academic year
    if (
        trim((string)$student["year_of_study"]) !==
        trim((string)$attendanceSession["academic_year"])
    ) {
        sendResponse(false, "This student is not in the assigned academic year.");
    }

    // 7. Check exact section
    if (
        strcasecmp(
            trim((string)$student["section"]),
            trim((string)$attendanceSession["section"])
        ) !== 0
    ) {
        sendResponse(false, "This student is not in the assigned section.");
    }

    // 8. Check card expiry
    if (
        !empty($student["expiry_date"]) &&
        $student["expiry_date"] < $today &&
        $student["card_status"] === "Active"
    ) {
        $updateCard = $conn->prepare("
            UPDATE campus_cards
            SET status = 'Expired'
            WHERE user_id = ?
        ");

        $updateCard->execute([$student["student_user_id"]]);
        $student["card_status"] = "Expired";
    }

    if ($student["card_status"] !== "Active") {
        sendResponse(
            false,
            "Student campus card is not active: " . $student["card_status"]
        );
    }

    // 9. Check existing attendance record
    $existingQuery = $conn->prepare("
        SELECT attendance_status
        FROM attendance_records
        WHERE attendance_session_id = ?
          AND student_user_id = ?
        LIMIT 1
    ");

    $existingQuery->execute([
        $sessionId,
        $student["student_user_id"]
    ]);

    $existing = $existingQuery->fetch(PDO::FETCH_ASSOC);

    $alreadyPresent = (
        $existing &&
        $existing["attendance_status"] === "Present"
    );

    // 10. Save attendance as Present
    // A previous Absent record can be corrected by a valid QR scan
    $saveAttendance = $conn->prepare("
        INSERT INTO attendance_records (
            attendance_session_id,
            student_user_id,
            attendance_status,
            attendance_method,
            marked_by_lecturer_id
        )
        VALUES (?, ?, 'Present', 'QR Scan', ?)
        ON DUPLICATE KEY UPDATE
            attendance_status = 'Present',
            attendance_method = 'QR Scan',
            marked_by_lecturer_id = VALUES(marked_by_lecturer_id),
            marked_at = CURRENT_TIMESTAMP
    ");

    $saveAttendance->execute([
        $sessionId,
        $student["student_user_id"],
        $lecturerId
    ]);

    // 11. Return successful result
    sendResponse(
        true,
        $alreadyPresent
            ? "This student was already marked Present."
            : "Student successfully marked Present.",
        [
            "student" => [
                "full_name" => $student["full_name"],
                "student_id" => $student["student_id"],
                "department" => $student["department"],
                "academic_year" => $student["year_of_study"],
                "section" => $student["section"],
                "card_number" => $student["card_number"]
            ],
            "attendance_status" => "Present",
            "attendance_method" => "QR Scan",
            "already_recorded" => (bool)$alreadyPresent,
            "session_id" => $sessionId
        ]
    );

} catch (PDOException $e) {

    error_log("QR attendance database error: " . $e->getMessage());

    sendResponse(
        false,
        "A database error occurred while saving attendance."
    );

} catch (Exception $e) {

    error_log("QR attendance error: " . $e->getMessage());

    sendResponse(
        false,
        "An error occurred while verifying the student."
    );
}
?>
