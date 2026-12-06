
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Addis_Ababa");

// Check student login
if (!isset($_SESSION["student_user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["student_user_id"];

// Get student information and existing campus card
$stmt = $conn->prepare("
    SELECT
        u.full_name,
        u.username,
        u.email,
        u.status AS account_status,

        s.student_id,
        s.department,
        s.year_of_study,
        s.phone,
        s.photo,

        c.card_number,
        c.issue_date,
        c.expiry_date,
        c.qr_code_value,
        c.status AS card_status

    FROM users u

    INNER JOIN students s ON u.id = s.user_id

    LEFT JOIN campus_cards c ON u.id = c.user_id

    WHERE u.id = ?
      AND u.role = 'Student'

    LIMIT 1
");

$stmt->execute([$user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Check account
if (!$student || $student["account_status"] !== "Active") {
    $_SESSION = [];
    session_destroy();

    header("Location: login.php");
    exit();
}

// Check card expiry
if (
    !empty($student["card_number"]) &&
    !empty($student["expiry_date"]) &&
    $student["card_status"] === "Active" &&
    strtotime($student["expiry_date"]) < strtotime(date("Y-m-d"))
) {
    $update = $conn->prepare("
        UPDATE campus_cards
        SET status = 'Expired'
        WHERE user_id = ?
    ");

    $update->execute([$user_id]);

    $student["card_status"] = "Expired";
}

// Photo path
$photoPath = "";

if (!empty($student["photo"])) {
    $relativePhoto = ltrim($student["photo"], "/");
    $photoFile = dirname(__DIR__) . "/" . $relativePhoto;

    if (is_file($photoFile)) {
        $photoPath = "../" . $relativePhoto;
    }
}

// Safe output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$hasCard = !empty($student["card_number"]);
$cardStatus = $student["card_status"] ?? "";
$qrValue = $student["qr_code_value"] ?? "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard - Raya University</title>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f4f9;
    color: #333;
}

/* HEADER */

.header {
    background: #123b66;
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h2 {
    font-size: 22px;
}

.logout-btn {
    background: #dc3545;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 5px;
}

.logout-btn:hover {
    background: #b02a37;
}

/* CONTAINER */

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}

/* WELCOME */

.welcome {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.welcome h2 {
    color: #123b66;
    margin-bottom: 10px;
}

/* INFORMATION */

.info-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.info-card h3 {
    color: #123b66;
    margin-bottom: 20px;
    border-bottom: 2px solid #1976d2;
    padding-bottom: 10px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.info-item {
    padding: 12px;
    background: #f7f9fc;
    border-radius: 6px;
    overflow-wrap: anywhere;
}

.info-item strong {
    color: #123b66;
}

/* STUDENT PHOTO */

.student-photo-section {
    text-align: center;
    margin-bottom: 25px;
}

.student-photo {
    width: 130px;
    height: 130px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #1976d2;
}

.photo-placeholder {
    width: 130px;
    height: 130px;
    margin: auto;
    border-radius: 50%;
    background: #dce8f5;
    color: #123b66;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 45px;
    font-weight: bold;
    border: 4px solid #1976d2;
}

/* ATM CAMPUS CARD */

.campus-card {
    position: relative;
    width: 100%;
    max-width: 760px;
    min-height: 390px;
    margin: 20px auto;
    padding: 28px;
    overflow: hidden;
    border-radius: 22px;
    color: white;
    background: linear-gradient(
        125deg,
        #071b35,
        #123b66 55%,
        #0873a5
    );
    box-shadow: 0 15px 35px rgba(0,0,0,0.28);
    border: 1px solid #4e8ab5;
}

.campus-card::before {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    border: 35px solid rgba(255,255,255,0.06);
    border-radius: 50%;
    right: -80px;
    top: -100px;
}

.campus-card::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    background: rgba(255,255,255,0.04);
    border-radius: 50%;
    right: 80px;
    bottom: -160px;
}

/* CARD HEADER */

.card-university {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255,255,255,0.3);
    padding-bottom: 17px;
    margin-bottom: 22px;
}

.card-university h2 {
    color: white;
    font-size: 23px;
    letter-spacing: 2px;
    margin-bottom: 5px;
}

.card-university p {
    color: #b8d9f5;
    font-size: 11px;
    letter-spacing: 2px;
}

.card-type {
    color: #d9eaff;
    font-size: 12px;
    font-weight: bold;
    text-align: right;
    line-height: 1.5;
}

/* CARD BODY */

.card-body {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 125px 1fr 145px;
    gap: 20px;
    align-items: center;
}

.card-photo,
.card-photo-placeholder {
    width: 120px;
    height: 145px;
    object-fit: cover;
    border: 3px solid #d8e8f5;
    border-radius: 9px;
    background: white;
}

.card-photo-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #123b66;
    font-size: 45px;
    font-weight: bold;
}

.card-details {
    min-width: 0;
}

.card-details p {
    color: white;
    margin: 9px 0;
    font-size: 13px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.card-details strong {
    display: block;
    color: #9ecbf0;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 3px;
}

/* GOLD ATM CHIP */

.card-chip {
    width: 43px;
    height: 32px;
    margin-bottom: 12px;
    border-radius: 7px;
    background: linear-gradient(135deg, #f9df8b, #b88a32);
    border: 1px solid #fff0b5;
    position: relative;
}

.card-chip::before,
.card-chip::after {
    content: "";
    position: absolute;
    background: transparent;
    border: 1px solid rgba(100,70,20,0.6);
}

.card-chip::before {
    left: 13px;
    right: 13px;
    top: 0;
    bottom: 0;
}

.card-chip::after {
    top: 10px;
    bottom: 10px;
    left: 0;
    right: 0;
}

/* QR CODE */

.card-qr {
    position: relative;
    z-index: 2;
    background: white;
    padding: 9px;
    border-radius: 9px;
    text-align: center;
    width: 145px;
}

#qrcode {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 125px;
    min-width: 125px;
}

#qrcode img,
#qrcode canvas {
    max-width: 125px;
    height: auto;
}

.card-qr p {
    color: #123b66;
    font-size: 10px;
    font-weight: bold;
    margin-top: 5px;
}

/* CARD FOOTER */

.card-bottom {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    border-top: 1px solid rgba(255,255,255,0.25);
    padding-top: 14px;
    margin-top: 22px;
    color: #d7eaff;
    font-size: 11px;
}

.card-active {
    color: #7dffb0;
    font-weight: bold;
}

.card-inactive {
    color: #ffaaaa;
    font-weight: bold;
}

/* BUTTON */

.print-btn {
    display: block;
    margin: 22px auto 0;
    padding: 12px 25px;
    background: #1976d2;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 15px;
}

.print-btn:hover {
    background: #123b66;
}

/* MESSAGES */

.message {
    padding: 22px;
    margin-top: 20px;
    border-radius: 8px;
    text-align: center;
}

.inactive-message {
    background: #ffe5e5;
    border: 1px solid #dc3545;
    color: #b02a37;
}

.lost-message {
    background: #fff3cd;
    border: 1px solid #ffc107;
    color: #856404;
}

.expired-message {
    background: #f8d7da;
    border: 1px solid #dc3545;
    color: #842029;
}

.not-issued {
    background: #e8f1ff;
    border: 1px solid #1976d2;
    color: #123b66;
}

.message h3 {
    margin-bottom: 12px;
}

/* FOOTER */

.footer {
    text-align: center;
    padding: 25px;
    color: #777;
    margin-top: 25px;
}

/* RESPONSIVE */

@media(max-width: 650px) {

    .info-grid {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 18px;
    }

    .container {
        padding: 12px;
    }

    .campus-card {
        padding: 18px;
    }

    .card-body {
        grid-template-columns: 100px 1fr;
        gap: 14px;
    }

    .card-photo,
    .card-photo-placeholder {
        width: 95px;
        height: 120px;
    }

    .card-qr {
        grid-column: 1 / -1;
        width: 155px;
        margin: 10px auto 0;
    }

    .card-university h2 {
        font-size: 18px;
    }

    .card-bottom {
        font-size: 10px;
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
    }

    .header,
    .welcome,
    .student-information-card,
    .footer,
    .print-btn {
        display: none !important;
    }

    .container {
        margin: 0;
        padding: 0;
        max-width: none;
    }

    .campus-card-wrapper {
        display: block !important;
        padding: 0 !important;
        box-shadow: none !important;
        border: none !important;
        margin: 0 !important;
    }

    .campus-card-wrapper > h3 {
        display: none !important;
    }

    .campus-card {
        width: 760px;
        max-width: 100%;
        margin: 20px auto;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
        box-shadow: none;
        break-inside: avoid;
    }

    .message {
        display: none !important;
    }
}

</style>

</head>

<body>

<!-- HEADER -->

<div class="header">

    <h2>Raya University</h2>

    <a href="logout.php" class="logout-btn">Logout</a>

</div>

<div class="container">

    <!-- WELCOME -->

    <div class="welcome">

        <h2>
            Welcome, <?php echo e($student["full_name"]); ?>!
        </h2>

        <p>
            Welcome to your Raya University Student Dashboard.
        </p>

    </div>

    <!-- STUDENT INFORMATION -->

    <div class="info-card student-information-card">

        <h3>My Student Information</h3>

        <div class="student-photo-section">

            <?php if ($photoPath !== ""): ?>

                <img
                    src="<?php echo e($photoPath); ?>"
                    alt="Student Photo"
                    class="student-photo"
                >

            <?php else: ?>

                <div class="photo-placeholder">
                    <?php echo strtoupper(substr($student["full_name"], 0, 1)); ?>
                </div>

                <p>No student photo available</p>

            <?php endif; ?>

        </div>

        <div class="info-grid">

            <div class="info-item">
                <strong>Full Name:</strong><br>
                <?php echo e($student["full_name"]); ?>
            </div>

            <div class="info-item">
                <strong>Student ID:</strong><br>
                <?php echo e($student["student_id"]); ?>
            </div>

            <div class="info-item">
                <strong>Username:</strong><br>
                <?php echo e($student["username"]); ?>
            </div>

            <div class="info-item">
                <strong>Email:</strong><br>
                <?php echo e($student["email"] ?: "Not provided"); ?>
            </div>

            <div class="info-item">
                <strong>Department:</strong><br>
                <?php echo e($student["department"]); ?>
            </div>

            <div class="info-item">
                <strong>Year of Study:</strong><br>
                <?php echo e($student["year_of_study"] ?: "Not provided"); ?>
            </div>

            <div class="info-item">
                <strong>Phone:</strong><br>
                <?php echo e($student["phone"] ?: "Not provided"); ?>
            </div>

        </div>

    </div>

    <!-- CAMPUS CARD -->

    <div class="info-card campus-card-wrapper">

        <h3>My ATM-Style Campus Card</h3>

        <?php if ($hasCard): ?>

            <div class="campus-card">

                <!-- UNIVERSITY BRANDING -->

                <div class="card-university">

                    <div>
                        <h2>RAYA UNIVERSITY</h2>
                        <p>UNIFIED DIGITAL CAMPUS CARD</p>
                    </div>

                    <div class="card-type">
                        OFFICIAL<br>
                        STUDENT CARD
                    </div>

                </div>

                <!-- CARD BODY -->

                <div class="card-body">

                    <!-- STUDENT PHOTO -->

                    <div>

                        <?php if ($photoPath !== ""): ?>

                            <img
                                src="<?php echo e($photoPath); ?>"
                                alt="Student Photo"
                                class="card-photo"
                            >

                        <?php else: ?>

                            <div class="card-photo-placeholder">
                                <?php echo strtoupper(substr($student["full_name"], 0, 1)); ?>
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- STUDENT DETAILS -->

                    <div class="card-details">

                        <div class="card-chip"></div>

                        <p>
                            <strong>Card Holder</strong>
                            <?php echo e($student["full_name"]); ?>
                        </p>

                        <p>
                            <strong>Student ID</strong>
                            <?php echo e($student["student_id"]); ?>
                        </p>

                        <p>
                            <strong>Department</strong>
                            <?php echo e($student["department"]); ?>
                        </p>

                        <p>
                            <strong>Card Number</strong>
                            <?php echo e($student["card_number"]); ?>
                        </p>

                    </div>

                    <!-- EXISTING QR CODE -->

                    <?php if ($cardStatus === "Active" && !empty($qrValue)): ?>

                        <div class="card-qr">

                            <div id="qrcode"></div>

                            <p>SCAN FOR CAMPUS SERVICES</p>

                        </div>

                    <?php endif; ?>

                </div>

                <!-- CARD FOOTER -->

                <div class="card-bottom">

                    <div>
                        YEAR: <?php echo e($student["year_of_study"]); ?>
                    </div>

                    <div>
                        ISSUED: <?php echo e($student["issue_date"]); ?>
                    </div>

                    <div>
                        EXPIRES: <?php echo e($student["expiry_date"] ?: "NOT SET"); ?>
                    </div>

                    <div class="<?php echo $cardStatus === 'Active' ? 'card-active' : 'card-inactive'; ?>">
                        <?php echo e(strtoupper($cardStatus)); ?>
                    </div>

                </div>

            </div>

            <?php if ($cardStatus === "Active" && !empty($qrValue)): ?>

                <button
                    class="print-btn"
                    onclick="window.print()"
                >
                    Print Campus Card
                </button>

            <?php elseif ($cardStatus === "Inactive"): ?>

                <div class="message inactive-message">
                    <h3>Campus Card Deactivated!</h3>
                    <p>Your card is inactive. Contact the administrator.</p>
                </div>

            <?php elseif ($cardStatus === "Lost"): ?>

                <div class="message lost-message">
                    <h3>Campus Card Reported Lost!</h3>
                    <p>Your card has been reported lost. Contact the administrator.</p>
                </div>

            <?php elseif ($cardStatus === "Expired"): ?>

                <div class="message expired-message">
                    <h3>Campus Card Expired!</h3>
                    <p>Your card has expired. Contact the administrator.</p>
                </div>

            <?php endif; ?>

        <?php else: ?>

            <div class="message not-issued">

                <h3>Campus Card Not Issued</h3>

                <p>
                    Your campus card has not been issued yet.
                    Please contact the university administrator.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- FOOTER -->

<div class="footer">

    <p>
        &copy; 2026 Raya University Campus Card Management System.
        All Rights Reserved.
    </p>

</div>

<!-- GENERATE EXISTING QR CODE -->

<?php if ($hasCard && $cardStatus === "Active" && !empty($qrValue)): ?>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const qrContainer = document.getElementById("qrcode");

    const qrValue = <?php echo json_encode($qrValue); ?>;

    if (
        qrContainer &&
        qrValue &&
        typeof QRCode !== "undefined"
    ) {

        new QRCode(qrContainer, {
            text: qrValue,
            width: 125,
            height: 125,
            correctLevel: QRCode.CorrectLevel.H
        });

    } else if (qrContainer) {

        qrContainer.innerHTML =
            "<p>QR library unavailable. Check your internet connection.</p>";

    }

});

</script>

<?php endif; ?>

</body>
</html>
