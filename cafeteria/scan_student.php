
<?php
session_start();

if (!isset($_SESSION["cafeteria_user_id"])) {
    header("Location: login.php");
    exit;
}

$staffName = $_SESSION["cafeteria_name"] ?? "Cafeteria Staff";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cafeteria Student QR Scanner</title>

<script src="https://unpkg.com/html5-qrcode"></script>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #263445;
    padding: 20px;
}

.container {
    max-width: 800px;
    margin: 20px auto;
}

.header {
    background: #173b63;
    color: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 20px;
}

.header h2 {
    margin-bottom: 8px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(0,0,0,.06);
}

.card h3 {
    color: #173b63;
    margin-bottom: 15px;
}

.meal-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.meal {
    background: #edf3f9;
    padding: 16px 10px;
    text-align: center;
    border-radius: 9px;
    line-height: 1.7;
}

.meal strong {
    color: #173b63;
    display: block;
}

.meal span {
    color: #555;
    font-size: 14px;
}

#reader {
    width: 100%;
    max-width: 500px;
    margin: 20px auto;
}

.buttons {
    display: flex;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

button, .back-button {
    padding: 13px 22px;
    border: none;
    border-radius: 7px;
    color: white;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    font-size: 15px;
}

.start {
    background: #1769aa;
}

.stop {
    background: #c0392b;
}

.back-button {
    background: #555;
}

button:hover, .back-button:hover {
    opacity: .85;
}

#result {
    display: none;
    padding: 18px;
    margin-top: 20px;
    border-radius: 9px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.success {
    display: block !important;
    background: #d9f5e4;
    color: #176b39;
    border: 1px solid #a7e4bd;
}

.failure {
    display: block !important;
    background: #ffe0e0;
    color: #a02020;
    border: 1px solid #f1b5b5;
}

.info {
    display: block !important;
    background: #e4efff;
    color: #174b80;
}

.meal-result {
    font-size: 20px;
    font-weight: bold;
}

.note {
    color: #666;
    font-size: 14px;
    line-height: 1.6;
    margin-top: 12px;
}

@media(max-width: 600px) {
    .meal-grid {
        grid-template-columns: 1fr;
    }

    body {
        padding: 10px;
    }

    .card {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>🍽️ Cafeteria Student Scanner</h2>
        <p>Welcome, <?= htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8') ?></p>
        <p>Raya University Campus Card Management System</p>
    </div>

    <div class="card">

        <h3>Daily Cafeteria Meal Schedule</h3>

        <p class="note">
            Cafeteria service is available every day,
            Monday to Sunday, using Ethiopian clock (EC).
        </p>

        <div class="meal-grid">

            <div class="meal">
                <strong>🍳 Breakfast</strong>
                <span>12:30 – 2:00 EC</span>
            </div>

            <div class="meal">
                <strong>🍛 Lunch</strong>
                <span>5:30 – 7:00 EC</span>
            </div>

            <div class="meal">
                <strong>🍽️ Dinner</strong>
                <span>11:30 – 1:00 EC</span>
            </div>

        </div>

    </div>

    <div class="card">

        <h3>Student QR Code Verification</h3>

        <p class="note">
            Click Start Camera and scan the student's existing
            Raya University campus card QR code.
        </p>

        <div id="reader"></div>

        <div class="buttons">

            <button class="start" id="startButton"
                    onclick="startScanner()">
                Start Camera
            </button>

            <button class="stop" onclick="stopScanner()">
                Stop Camera
            </button>

            <a href="dashboard.php" class="back-button">
                Back to Dashboard
            </a>

        </div>

        <div id="result"></div>

    </div>

</div>

<script>
let scanner = null;
let scanning = false;
let processing = false;

const resultBox = document.getElementById("result");

function showResult(message, type) {
    resultBox.className = type;
    resultBox.innerHTML = message;
}

function escapeHtml(value) {
    const div = document.createElement("div");
    div.textContent = String(value ?? "");
    return div.innerHTML;
}

async function startScanner() {

    if (scanning) {
        return;
    }

    if (typeof Html5Qrcode === "undefined") {
        showResult(
            "QR scanner library failed to load. Check your internet connection.",
            "failure"
        );
        return;
    }

    try {

        scanner = new Html5Qrcode("reader");

        showResult("Opening rear camera...", "info");

        await scanner.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: {
                    width: 250,
                    height: 250
                },
                aspectRatio: 1.0
            },
            onScanSuccess,
            function(errorMessage) {
                // Ignore normal QR code detection messages
            }
        );

        scanning = true;

        showResult(
            "Camera started successfully. Place the student's QR code inside the scanning frame.",
            "info"
        );

    } catch (error) {

        scanning = false;

        showResult(
            "Camera could not start. Allow camera permission and use HTTPS on your phone. Error: " +
            escapeHtml(error.message || error),
            "failure"
        );
    }
}

async function stopScanner() {

    if (scanner && scanning) {

        try {
            await scanner.stop();
            await scanner.clear();

        } catch (error) {
            console.error(error);
        }
    }

    scanning = false;
    scanner = null;

    showResult("Camera stopped.", "info");
}

async function onScanSuccess(decodedText) {

    if (processing) {
        return;
    }

    processing = true;

    showResult(
        "QR code detected. Checking student card and meal service...",
        "info"
    );

    try {

        const response = await fetch("verify_student.php", {
            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                qr_code_value: decodedText
            })
        });

        const data = await response.json();

        if (data.success) {

            const student = data.student || {};

            showResult(
                "<strong>✓ STUDENT CHECK-IN SUCCESSFUL</strong><br><br>" +

                "<span class='meal-result'>" +
                "🍽️ " + escapeHtml(data.meal_type) +
                "</span><br><br>" +

                "<strong>Student Name:</strong> " +
                escapeHtml(student.full_name) + "<br>" +

                "<strong>Student ID:</strong> " +
                escapeHtml(student.student_id) + "<br>" +

                "<strong>Department:</strong> " +
                escapeHtml(student.department) + "<br>" +

                "<strong>Card Number:</strong> " +
                escapeHtml(student.card_number) + "<br><br>" +

                "<strong>Check-in saved successfully!</strong>",
                "success"
            );

        } else {

            showResult(
                "<strong>✗ CHECK-IN REJECTED</strong><br><br>" +
                escapeHtml(data.message || "Student verification failed."),
                "failure"
            );
        }

    } catch (error) {

        showResult(
            "Server connection failed. Please check your connection and try again.",
            "failure"
        );
    }

    // Prevent duplicate processing while the same QR remains in view
    setTimeout(function() {
        processing = false;

        if (scanning) {
            showResult(
                "Ready to scan the next student.",
                "info"
            );
        }
    }, 3000);
}
</script>

</body>
</html>
