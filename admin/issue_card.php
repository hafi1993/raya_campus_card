
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// ========================================
// ACCESS CONTROL
// ========================================

$hasAccess = false;
$isStudentSubAdmin = false;

if (isset($_SESSION["admin_id"])) {

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'Super Admin'
        AND status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([$_SESSION["admin_id"]]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $hasAccess = true;
    }

} elseif (isset($_SESSION["sub_admin_id"])) {

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'Sub-Admin'
        AND sub_admin_type = 'Student'
        AND status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([$_SESSION["sub_admin_id"]]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $hasAccess = true;
        $isStudentSubAdmin = true;
    }
}

if (!$hasAccess) {

    if (isset($_SESSION["sub_admin_id"])) {
        header("Location: sub_admin/login.php");
    } else {
        header("Location: login.php");
    }

    exit();
}

// ========================================
// NAVIGATION
// ========================================

$studentsLink = "students.php";

if ($isStudentSubAdmin) {
    $dashboardLink = "sub_admin/dashboard.php";
    $logoutLink = "sub_admin/logout.php";
} else {
    $dashboardLink = "dashboard.php";
    $logoutLink = "logout.php";
}

// ========================================
// VALIDATE STUDENT ID
// ========================================

if (
    !isset($_GET["user_id"]) ||
    !ctype_digit($_GET["user_id"])
) {
    die("Invalid student ID.");
}

$userId = (int)$_GET["user_id"];

try {

    // ========================================
    // GET STUDENT DETAILS
    // ========================================

    $stmt = $conn->prepare("
        SELECT
            u.id AS user_id,
            u.full_name,
            u.username,
            u.email,
            u.status AS user_status,
            s.student_id,
            s.department,
            s.year_of_study,
            s.phone,
            s.photo
        FROM users u
        INNER JOIN students s ON s.user_id = u.id
        WHERE u.id = ?
        AND u.role = 'Student'
        LIMIT 1
    ");

    $stmt->execute([$userId]);

    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        die("Student not found.");
    }

    // ========================================
    // GET EXISTING CAMPUS CARD
    // ========================================

    $cardQuery = $conn->prepare("
        SELECT *
        FROM campus_cards
        WHERE user_id = ?
        LIMIT 1
    ");

    $cardQuery->execute([$userId]);

    $card = $cardQuery->fetch(PDO::FETCH_ASSOC);

    // ========================================
    // CREATE CARD ONLY IF ONE DOES NOT EXIST
    // ========================================

    if (!$card) {

        $conn->beginTransaction();

        // Generate unique campus card number.
        $cardNumber = "RU-" . date("Y") . "-" .
            str_pad($userId, 6, "0", STR_PAD_LEFT) .
            "-" . strtoupper(bin2hex(random_bytes(2)));

        // Generate the student's ONE campus QR code.
        $qrValue = bin2hex(random_bytes(24));

        $insert = $conn->prepare("
            INSERT INTO campus_cards
            (
                user_id,
                card_number,
                issue_date,
                expiry_date,
                qr_code_value,
                status
            )
            VALUES (?, ?, CURDATE(), NULL, ?, 'Active')
        ");

        $insert->execute([
            $userId,
            $cardNumber,
            $qrValue
        ]);

        $conn->commit();

        // Retrieve the newly created card.
        $cardQuery->execute([$userId]);

        $card = $cardQuery->fetch(PDO::FETCH_ASSOC);
    }

    if (!$card) {
        throw new Exception("Campus card could not be retrieved.");
    }

    // ========================================
    // RESOLVE STUDENT PHOTO
    // ========================================

    $photoPath = "";

    if (!empty($student["photo"])) {

        $relativePath = ltrim($student["photo"], "/\\");
        $relativePath = str_replace("\\", "/", $relativePath);

        if (
            strpos($relativePath, "uploads/student_photos/") === 0 &&
            !preg_match('/(^|\/)\.\.(\/|$)/', $relativePath)
        ) {

            $fullPath = dirname(__DIR__) .
                DIRECTORY_SEPARATOR .
                str_replace("/", DIRECTORY_SEPARATOR, $relativePath);

            if (is_file($fullPath)) {
                $photoPath = "../" . $relativePath;
            }
        }
    }

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    die("Database error. Please check your database tables.");

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    die("Unable to create campus card.");
}

// ========================================
// HELPER FUNCTION
// ========================================

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$qrValue = $card["qr_code_value"] ?? "";

$cardStatus = $card["status"] ?? "Inactive";

$expiryDate = !empty($card["expiry_date"])
    ? $card["expiry_date"]
    : "No expiry";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Raya University Campus Card</title>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #edf1f7;
    font-family: Arial, sans-serif;
    color: #172b46;
}

.container {
    max-width: 1050px;
    margin: auto;
}

.page-header {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.page-header h2 {
    margin: 0;
    color: #102c4c;
}

.buttons {
    display: flex;
    gap: 10px;
}

.buttons a,
.buttons button {
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    color: white;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
    font-size: 14px;
}

.back {
    background: #475569;
}

.print {
    background: #1769aa;
}

/* CAMPUS CARD */

.card-wrapper {
    display: flex;
    justify-content: center;
    margin: 35px 0;
}

.campus-card {
    position: relative;
    width: 760px;
    max-width: 100%;
    min-height: 405px;
    padding: 25px;
    overflow: hidden;
    border-radius: 22px;
    color: white;
    background:
        radial-gradient(circle at 95% 95%, rgba(35,130,180,.35), transparent 35%),
        linear-gradient(125deg, #061c38, #0c3d68 65%, #12628a);
    box-shadow: 0 15px 35px rgba(0,0,0,.25);
}

.campus-card::before {
    content: "";
    position: absolute;
    width: 330px;
    height: 330px;
    border: 35px solid rgba(255,255,255,.045);
    border-radius: 50%;
    right: -120px;
    top: 90px;
}

.campus-card::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 2px solid rgba(255,255,255,.06);
    border-radius: 50%;
    right: -65px;
    top: 140px;
}

.card-header {
    display: flex;
    align-items: center;
    gap: 15px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255,255,255,.3);
    position: relative;
    z-index: 2;
}

.university-logo {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: white;
    color: #123b61;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
    font-weight: bold;
    border: 3px solid #d6a943;
    flex-shrink: 0;
}

.university-name {
    font-size: 23px;
    font-weight: bold;
    letter-spacing: 2px;
}

.card-subtitle {
    font-size: 10px;
    letter-spacing: 2px;
    margin-top: 6px;
    color: #dbeafe;
}

/* CARD CONTENT */

.card-content {
    display: grid;
    grid-template-columns: 125px 1fr 135px;
    gap: 20px;
    margin-top: 22px;
    position: relative;
    z-index: 2;
    align-items: start;
}

.student-photo,
.photo-placeholder {
    width: 120px;
    height: 150px;
    object-fit: cover;
    border: 3px solid white;
    border-radius: 9px;
    background: #e2e8f0;
}

.photo-placeholder {
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 55px;
    color: #123b61;
}

.student-details {
    min-width: 0;
}

.student-details h3 {
    font-size: 21px;
    margin: 0 0 16px;
    color: white;
    overflow-wrap: anywhere;
}

.detail {
    font-size: 12px;
    margin: 11px 0;
    color: #dbeafe;
}

.detail strong {
    color: white;
}

/* GOLD CHIP */

.card-chip {
    width: 53px;
    height: 40px;
    border-radius: 7px;
    margin: 16px 0 0;
    background: linear-gradient(
        135deg,
        #f9e4a2,
        #c89c3d,
        #f5d778
    );
    border: 1px solid #f8e3a1;
    position: relative;
}

.card-chip::before,
.card-chip::after {
    content: "";
    position: absolute;
    background: rgba(100,70,15,.45);
}

.card-chip::before {
    width: 100%;
    height: 1px;
    top: 50%;
}

.card-chip::after {
    height: 100%;
    width: 1px;
    left: 50%;
}

/* QR CODE */

.card-qr-area {
    background: white;
    padding: 9px;
    border-radius: 9px;
    width: 125px;
    text-align: center;
    position: relative;
    z-index: 3;
}

#cardQRCode {
    width: 105px;
    height: 105px;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: auto;
}

#cardQRCode img,
#cardQRCode canvas {
    max-width: 100%;
    max-height: 100%;
}

.qr-label {
    color: #102c4c;
    font-size: 9px;
    font-weight: bold;
    margin-top: 6px;
}

/* CARD FOOTER */

.card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    position: absolute;
    left: 25px;
    right: 25px;
    bottom: 18px;
    border-top: 1px solid rgba(255,255,255,.3);
    padding-top: 13px;
    z-index: 3;
}

.card-number {
    font-size: 13px;
    letter-spacing: 2px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.card-type {
    font-size: 9px;
    letter-spacing: 1.5px;
    color: #dbeafe;
    margin-top: 5px;
}

.card-status {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1px;
    text-align: right;
}

.status-active {
    color: #86efac;
}

.status-inactive {
    color: #fca5a5;
}

.card-expiry {
    font-size: 10px;
    color: #dbeafe;
    margin-top: 5px;
    text-align: right;
}

/* INFORMATION */

.card-information {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-top: 25px;
    line-height: 1.8;
}

.card-information h3 {
    color: #102c4c;
    margin-top: 0;
}

.card-information p {
    margin: 8px 0;
}

/* MOBILE */

@media(max-width: 650px) {

    body {
        padding: 10px;
    }

    .page-header {
        padding: 15px;
    }

    .page-header h2 {
        font-size: 18px;
    }

    .campus-card {
        padding: 16px;
        min-height: 390px;
    }

    .card-content {
        grid-template-columns: 85px 1fr;
        gap: 12px;
    }

    .student-photo,
    .photo-placeholder {
        width: 82px;
        height: 110px;
    }

    .student-details h3 {
        font-size: 15px;
    }

    .detail {
        font-size: 10px;
        margin: 8px 0;
    }

    .card-qr-area {
        grid-column: 1 / 3;
        width: 105px;
        padding: 6px;
        margin: 0 auto;
    }

    #cardQRCode {
        width: 90px;
        height: 90px;
    }

    .card-header {
        gap: 10px;
    }

    .university-logo {
        width: 45px;
        height: 45px;
        font-size: 16px;
    }

    .university-name {
        font-size: 15px;
    }

    .card-subtitle {
        font-size: 8px;
    }

    .card-chip {
        display: none;
    }

    .card-bottom {
        left: 16px;
        right: 16px;
        bottom: 13px;
    }

    .card-number {
        font-size: 10px;
    }

    .card-status {
        font-size: 9px;
    }

    .card-expiry {
        font-size: 9px;
    }
}

/* PRINT */

@media print {

    @page {
        size: landscape;
        margin: 10mm;
    }

    body {
        background: white;
        padding: 0;
    }

    .page-header,
    .card-information,
    .no-print {
        display: none !important;
    }

    .container {
        width: 100%;
        max-width: none;
    }

    .card-wrapper {
        margin: 0;
        display: flex;
        justify-content: center;
    }

    .campus-card {
        width: 760px;
        min-height: 405px;
        box-shadow: none;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
        break-inside: avoid;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="page-header no-print">

        <h2>Student Campus Card</h2>

        <div class="buttons">

            <a href="<?= h($studentsLink) ?>" class="back">
                Back to Students
            </a>

            <button class="print" onclick="printCard()">
                Print Card
            </button>

        </div>

    </div>

    <!-- CAMPUS CARD -->

    <div class="card-wrapper">

        <div class="campus-card" id="campusCard">

            <div class="card-header">

                <div class="university-logo">
                    RU
                </div>

                <div>

                    <div class="university-name">
                        RAYA UNIVERSITY
                    </div>

                    <div class="card-subtitle">
                        UNIFIED DIGITAL CAMPUS IDENTITY CARD
                    </div>

                </div>

            </div>

            <div class="card-content">

                <!-- STUDENT PHOTO -->

                <div>

                    <?php if ($photoPath !== ""): ?>

                        <img
                            src="<?= h($photoPath) ?>"
                            class="student-photo"
                            alt="Student Photo"
                        >

                    <?php else: ?>

                        <div class="photo-placeholder">
                            👤
                        </div>

                    <?php endif; ?>

                    <div class="card-chip"></div>

                </div>

                <!-- STUDENT DETAILS -->

                <div class="student-details">

                    <h3>
                        <?= h($student["full_name"]) ?>
                    </h3>

                    <div class="detail">
                        <strong>STUDENT ID:</strong>
                        <?= h($student["student_id"]) ?>
                    </div>

                    <div class="detail">
                        <strong>DEPARTMENT:</strong>
                        <?= h($student["department"]) ?>
                    </div>

                    <div class="detail">
                        <strong>YEAR OF STUDY:</strong>
                        <?= h($student["year_of_study"]) ?>
                    </div>

                    <div class="detail">
                        <strong>PHONE:</strong>
                        <?= h($student["phone"]) ?>
                    </div>

                </div>

                <!-- EXISTING QR CODE -->

                <div class="card-qr-area">

                    <div id="cardQRCode"></div>

                    <div class="qr-label">
                        CAMPUS QR CODE
                    </div>

                </div>

            </div>

            <!-- CARD FOOTER -->

            <div class="card-bottom">

                <div>

                    <div class="card-number">
                        <?= h($card["card_number"]) ?>
                    </div>

                    <div class="card-type">
                        RAYA UNIVERSITY CAMPUS CARD
                    </div>

                </div>

                <div>

                    <div class="card-status <?= strtolower($cardStatus) === 'active' ? 'status-active' : 'status-inactive' ?>">
                        <?= h(strtoupper($cardStatus)) ?>
                    </div>

                    <div class="card-expiry">
                        EXP: <?= h($expiryDate) ?>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- CARD INFORMATION -->

    <div class="card-information no-print">

        <h3>Campus Card Information</h3>

        <p>
            <strong>Student Name:</strong>
            <?= h($student["full_name"]) ?>
        </p>

        <p>
            <strong>Student ID:</strong>
            <?= h($student["student_id"]) ?>
        </p>

        <p>
            <strong>Department:</strong>
            <?= h($student["department"]) ?>
        </p>

        <p>
            <strong>Card Number:</strong>
            <?= h($card["card_number"]) ?>
        </p>

        <p>
            <strong>Issue Date:</strong>
            <?= h($card["issue_date"]) ?>
        </p>

        <p>
            <strong>Expiry Date:</strong>
            <?= h($expiryDate) ?>
        </p>

        <p>
            <strong>Card Status:</strong>
            <?= h($cardStatus) ?>
        </p>

        <p>
            <strong>Student Account:</strong>
            <?= h($student["user_status"]) ?>
        </p>

    </div>

</div>

<script>

const qrValue = <?= json_encode($qrValue) ?>;

const qrContainer = document.getElementById("cardQRCode");

if (typeof QRCode !== "undefined" && qrValue) {

    new QRCode(qrContainer, {
        text: qrValue,
        width: 105,
        height: 105,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });

} else {

    qrContainer.textContent = "QR unavailable";

}

function printCard() {

    if (typeof QRCode === "undefined" || !qrValue) {
        alert("QR code is not available. Refresh the page and try again.");
        return;
    }

    window.print();
}

</script>

</body>
</html>
