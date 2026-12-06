
<?php
session_start();

require_once "../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

date_default_timezone_set("Africa/Addis_Ababa");

function respond($success, $message, $student = null) {
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "student" => $student
    ]);
    exit();
}

// Check librarian login
if (!isset($_SESSION["librarian_user_id"])) {
    http_response_code(401);
    respond(false, "Librarian login is required.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    respond(false, "Invalid request method.");
}

$data = json_decode(file_get_contents("php://input"), true);

$qrCode = trim($data["qr_code_value"] ?? "");
$librarianId = (int)$_SESSION["librarian_user_id"];

if ($qrCode === "") {
    respond(false, "No QR code was received.");
}

try {

    // Find student using the existing campus QR code
    $stmt = $conn->prepare("
        SELECT
            u.id AS student_user_id,
            u.full_name,
            u.status AS user_status,
            s.student_id,
            s.department,
            c.card_number,
            c.status AS card_status,
            c.expiry_date
        FROM campus_cards c
        INNER JOIN users u ON c.user_id = u.id
        INNER JOIN students s ON s.user_id = u.id
        WHERE c.qr_code_value = ?
          AND u.role = 'Student'
        LIMIT 1
    ");

    $stmt->execute([$qrCode]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        respond(false, "This QR code does not belong to a registered student.");
    }

    if ($record["user_status"] !== "Active") {
        respond(false, "This student's account is inactive.");
    }

    // Check card expiry
    if (
        !empty($record["expiry_date"]) &&
        strtotime($record["expiry_date"]) < strtotime(date("Y-m-d")) &&
        $record["card_status"] === "Active"
    ) {
        $update = $conn->prepare("
            UPDATE campus_cards
            SET status = 'Expired'
            WHERE card_number = ?
        ");

        $update->execute([$record["card_number"]]);

        $record["card_status"] = "Expired";
    }

    // Only active cards are accepted
    if ($record["card_status"] !== "Active") {
        respond(
            false,
            "Student card is " .
            strtolower($record["card_status"]) .
            ". Access is not allowed."
        );
    }

    // Save successful library check-in
    $logQuery = $conn->prepare("
        INSERT INTO library_access_logs
        (
            student_user_id,
            librarian_user_id,
            card_number,
            verification_status,
            scanned_at
        )
        VALUES (?, ?, ?, 'Verified', NOW())
    ");

    $logQuery->execute([
        $record["student_user_id"],
        $librarianId,
        $record["card_number"]
    ]);

    // Return successful verification and check-in
    respond(
        true,
        "Student verified successfully. Library check-in saved.",
        [
            "full_name" => $record["full_name"],
            "student_id" => $record["student_id"],
            "department" => $record["department"],
            "card_number" => $record["card_number"],
            "card_status" => $record["card_status"],
            "check_in_saved" => true
        ]
    );

} catch (PDOException $e) {

    error_log("Library verification error: " . $e->getMessage());

    http_response_code(500);
    respond(false, "A database error occurred during verification.");
}
?>
