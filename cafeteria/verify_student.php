
<?php
session_start();

header("Content-Type: application/json");

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Set database timezone to Ethiopia (UTC+3)
$conn->exec("SET time_zone = '+03:00'");

/**
 * Return JSON response and stop execution.
 */
function respond($success, $message, $extra = []) {
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

// --------------------------------------------------
// 1. CHECK CAFETERIA STAFF LOGIN
// --------------------------------------------------

if (!isset($_SESSION["cafeteria_user_id"])) {
    respond(false, "Please log in as cafeteria staff.");
}

$staffId = (int) $_SESSION["cafeteria_user_id"];

// --------------------------------------------------
// 2. CHECK STAFF ACCOUNT
// --------------------------------------------------

$staffCheck = $conn->prepare("
    SELECT id
    FROM users
    WHERE id = ?
      AND role = 'Cafeteria Staff'
      AND status = 'Active'
    LIMIT 1
");

$staffCheck->execute([$staffId]);

if (!$staffCheck->fetch(PDO::FETCH_ASSOC)) {
    respond(false, "Invalid or inactive cafeteria staff account.");
}

// --------------------------------------------------
// 3. RECEIVE QR CODE
// --------------------------------------------------

$data = json_decode(file_get_contents("php://input"), true);

$qrCode = trim($data["qr_code_value"] ?? "");

if ($qrCode === "") {
    respond(false, "No QR code received.");
}

// --------------------------------------------------
// 4. GET CURRENT ETHIOPIAN LOCAL TIME
// --------------------------------------------------

$now = new DateTimeImmutable(
    "now",
    new DateTimeZone("Africa/Addis_Ababa")
);

$currentTime = $now->format("H:i");

$todayStart = $now->format("Y-m-d") . " 00:00:00";

$tomorrowStart = $now->modify("+1 day")->format("Y-m-d") . " 00:00:00";

// --------------------------------------------------
// 5. MEAL SERVICE TIMES
// --------------------------------------------------

// Ethiopian clock times converted to international time:
//
// Breakfast: 12:30 - 2:00 EC = 06:30 - 08:00
// Lunch:      5:30 - 7:00 EC = 11:30 - 13:00
// Dinner:    11:30 - 1:00 EC = 17:30 - 19:00

$meals = [
    [
        "name" => "Breakfast",
        "start" => "06:30",
        "end" => "08:00"
    ],
    [
        "name" => "Lunch",
        "start" => "11:30",
        "end" => "13:00"
    ],
    [
        "name" => "Dinner",
        "start" => "17:30",
        "end" => "19:00"
    ]
];

$activeMeal = null;

foreach ($meals as $meal) {

    if (
        $currentTime >= $meal["start"] &&
        $currentTime < $meal["end"]
    ) {
        $activeMeal = $meal;
        break;
    }
}

if ($activeMeal === null) {

    respond(
        false,
        "Cafeteria is closed now. Please scan during breakfast, lunch, or dinner service."
    );

}

// --------------------------------------------------
// 6. FIND STUDENT USING EXISTING CAMPUS QR CODE
// --------------------------------------------------

$stmt = $conn->prepare("
    SELECT
        u.id AS student_user_id,
        u.full_name,
        u.status AS user_status,

        s.student_id,
        s.department,

        cc.card_number,
        cc.status AS card_status,
        cc.expiry_date

    FROM campus_cards cc

    INNER JOIN users u
        ON u.id = cc.user_id

    INNER JOIN students s
        ON s.user_id = u.id

    WHERE cc.qr_code_value = ?
      AND u.role = 'Student'

    LIMIT 1
");

$stmt->execute([$qrCode]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    respond(false, "Invalid student QR code.");
}

// --------------------------------------------------
// 7. CHECK STUDENT ACCOUNT
// --------------------------------------------------

if ($student["user_status"] !== "Active") {

    respond(false, "Student account is inactive.");

}

// --------------------------------------------------
// 8. CHECK CARD EXPIRATION
// --------------------------------------------------

if (
    !empty($student["expiry_date"]) &&
    $student["expiry_date"] < $now->format("Y-m-d")
) {

    // Update card status to Expired
    if ($student["card_status"] === "Active") {

        $update = $conn->prepare("
            UPDATE campus_cards
            SET status = 'Expired'
            WHERE card_number = ?
        ");

        $update->execute([
            $student["card_number"]
        ]);

    }

    respond(false, "Student campus card has expired.");

}

// --------------------------------------------------
// 9. CHECK CARD STATUS
// --------------------------------------------------

if ($student["card_status"] !== "Active") {

    respond(
        false,
        "Student campus card is inactive, lost, or expired."
    );

}

// --------------------------------------------------
// 10. PREVENT DUPLICATE CHECK-IN
// --------------------------------------------------

$duplicateCheck = $conn->prepare("
    SELECT id
    FROM cafeteria_access_logs

    WHERE student_user_id = ?
      AND meal_type = ?
      AND scanned_at >= ?
      AND scanned_at < ?

    LIMIT 1
");

$duplicateCheck->execute([

    $student["student_user_id"],

    $activeMeal["name"],

    $todayStart,

    $tomorrowStart

]);

$existingCheckIn = $duplicateCheck->fetch(PDO::FETCH_ASSOC);

if ($existingCheckIn) {

    respond(
        false,
        "This student has already checked in for "
        . $activeMeal["name"]
        . " today.",
        [
            "meal_type" => $activeMeal["name"],
            "student" => [
                "full_name" => $student["full_name"],
                "student_id" => $student["student_id"],
                "department" => $student["department"],
                "card_number" => $student["card_number"]
            ]
        ]
    );

}

// --------------------------------------------------
// 11. SAVE SUCCESSFUL CHECK-IN
// --------------------------------------------------

try {

    $insert = $conn->prepare("
        INSERT INTO cafeteria_access_logs
        (
            student_user_id,
            cafeteria_staff_user_id,
            card_number,
            meal_type,
            verification_status,
            scanned_at
        )

        VALUES (?, ?, ?, ?, 'Verified', NOW())
    ");

    $insert->execute([

        $student["student_user_id"],

        $staffId,

        $student["card_number"],

        $activeMeal["name"]

    ]);

} catch (PDOException $e) {

    error_log("Cafeteria check-in error: " . $e->getMessage());

    respond(
        false,
        "Could not save cafeteria check-in. Please try again."
    );

}

// --------------------------------------------------
// 12. SUCCESS RESPONSE
// --------------------------------------------------

respond(
    true,
    "Student successfully checked in for "
    . $activeMeal["name"],
    [
        "meal_type" => $activeMeal["name"],

        "service_period" => $activeMeal["name"],

        "student" => [
            "full_name" => $student["full_name"],
            "student_id" => $student["student_id"],
            "department" => $student["department"],
            "card_number" => $student["card_number"]
        ]
    ]
);

?>
