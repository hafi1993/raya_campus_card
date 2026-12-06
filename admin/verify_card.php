
<?php
session_start();

header("Content-Type: application/json");

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

function respond($success, $message, $extra = [], $statusCode = 200) {
    http_response_code($statusCode);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

if (!isset($_SESSION["admin_id"])) {
    respond(false, "Please log in as administrator.", [], 401);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Invalid request method.", [], 405);
}

$searchType = $_POST["search_type"] ?? "";
$searchValue = trim($_POST["search_value"] ?? "");

$allowedTypes = [
    "student_id",
    "full_name",
    "card_number",
    "qr_code_value"
];

if (!in_array($searchType, $allowedTypes, true)) {
    respond(false, "Invalid search option.");
}

if ($searchValue === "") {
    respond(false, "Please enter a search value.");
}

$columns = [
    "student_id"    => "s.student_id",
    "full_name"     => "u.full_name",
    "card_number"   => "cc.card_number",
    "qr_code_value" => "cc.qr_code_value"
];

$column = $columns[$searchType];

try {

    $sql = "
        SELECT
            u.id AS student_user_id,
            u.full_name,
            u.status AS user_status,

            s.student_id,
            s.department,
            s.year_of_study,
            s.phone,
            s.photo,

            cc.id AS campus_card_id,
            cc.card_number,
            cc.issue_date,
            cc.expiry_date,
            cc.qr_code_value,
            cc.status AS card_status,
            cc.created_at

        FROM campus_cards cc

        INNER JOIN users u
            ON u.id = cc.user_id

        INNER JOIN students s
            ON s.user_id = u.id

        WHERE $column LIKE ?
          AND u.role = 'Student'

        LIMIT 2
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(["%" . $searchValue . "%"]);

    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("Card verification search error: " . $e->getMessage());

    respond(false, "Database search failed. Check your database connection and table columns.");
}

if (count($students) === 0) {
    respond(false, "No student or campus card found.");
}

if (count($students) > 1) {
    respond(false, "More than one student was found. Please enter a more specific search value.");
}

$student = $students[0];

$today = date("Y-m-d");

$isExpired = (
    !empty($student["expiry_date"]) &&
    $student["expiry_date"] < $today
);

if ($isExpired && $student["card_status"] === "Active") {

    try {
        $update = $conn->prepare("
            UPDATE campus_cards
            SET status = 'Expired'
            WHERE id = ?
        ");

        $update->execute([
            $student["campus_card_id"]
        ]);

        $student["card_status"] = "Expired";

    } catch (PDOException $e) {
        error_log("Card expiry update error: " . $e->getMessage());
    }
}

$valid = (
    $student["user_status"] === "Active" &&
    $student["card_status"] === "Active" &&
    !$isExpired
);

if ($student["user_status"] !== "Active") {

    $verificationMessage = "INVALID: Student account is inactive.";

} elseif ($isExpired) {

    $verificationMessage = "INVALID: Student campus card has expired.";

} elseif ($student["card_status"] !== "Active") {

    $verificationMessage = "INVALID: Student campus card is not active.";

} else {

    $verificationMessage = "VALID: Student campus card is active and can be used.";

}

respond(true, $verificationMessage, [
    "valid" => $valid,

    "student" => [
        "full_name" => $student["full_name"],
        "student_id" => $student["student_id"],
        "department" => $student["department"],
        "year_of_study" => $student["year_of_study"],
        "phone" => $student["phone"],

        // Student's real photo path
        "photo" => $student["photo"],

        "card_number" => $student["card_number"],
        "issue_date" => $student["issue_date"],
        "expiry_date" => $student["expiry_date"],

        // Reuse the existing campus QR code
        "qr_code_value" => $student["qr_code_value"],

        "card_status" => $student["card_status"],
        "user_status" => $student["user_status"]
    ]
]);
