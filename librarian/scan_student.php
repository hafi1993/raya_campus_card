
<?php
session_start();

if (!isset($_SESSION["librarian_user_id"])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scan Student Card - Library</title>
<script src="https://unpkg.com/html5-qrcode"></script>
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif}
body{margin:0;background:#f4f6f9;padding:20px;color:#333}
.container{max-width:650px;margin:20px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 2px 10px #0001}
h2{text-align:center;color:#142b4a}
#reader{width:100%;max-width:450px;margin:20px auto}
.buttons{text-align:center;margin:15px 0}
button,a.button{display:inline-block;padding:12px 20px;border:0;border-radius:6px;background:#2471a3;color:white;text-decoration:none;cursor:pointer;margin:5px}
button:hover,a.button:hover{background:#174f78}
#result{padding:15px;margin-top:15px;border-radius:7px;background:#eef2f7;line-height:1.7;overflow-wrap:anywhere}
.success{background:#e8f8f0!important;color:#176b3a}
.failure{background:#fdecea!important;color:#a93226}
#message{text-align:center;color:#555}
</style>
</head>
<body>
<div class="container">
    <h2><i class="fas fa-qrcode"></i> Library Student Scan</h2>
    <p id="message">Press Start Camera to scan a student's campus QR code.</p>

    <div id="reader"></div>

    <div class="buttons">
        <button type="button" id="startButton" onclick="startCamera()">Start Camera</button>
        <button type="button" onclick="stopCamera()">Stop Camera</button>
        <button type="button" onclick="resetScanner()">Scan Again</button>
        <a class="button" href="dashboard.php">Back to Dashboard</a>
    </div>

    <div id="result">Student verification result will appear here.</div>
</div>

<script>
let scanner = null;
let scanning = false;
let processing = false;

const message = document.getElementById("message");
const result = document.getElementById("result");

async function startCamera() {
    if (scanning) return;

    if (!window.Html5Qrcode) {
        message.textContent = "QR scanner library could not load. Check your internet connection.";
        return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        message.textContent = "Camera requires HTTPS on your phone. Open this page using your trusted HTTPS address.";
        return;
    }

    try {
        scanner = new Html5Qrcode("reader");

        const cameras = await Html5Qrcode.getCameras();

        if (!cameras || cameras.length === 0) {
            throw new Error("No camera was found.");
        }

        // Prefer the rear/back camera.
        const rearCamera = cameras.find(camera =>
            /back|rear|environment|facing back/i.test(camera.label)
        );

        const cameraId = rearCamera ? rearCamera.id : cameras[cameras.length - 1].id;

        await scanner.start(
            cameraId,
            {
                fps: 10,
                qrbox: { width: 250, height: 250 }
            },
            onScanSuccess,
            function() {}
        );

        scanning = true;
        message.textContent = "Camera started. Place the student's QR code inside the scanning box.";
    } catch (error) {
        message.textContent = "Camera error: " + (error.message || error);
    }
}

async function onScanSuccess(decodedText) {
    if (processing) return;
    processing = true;

    message.textContent = "QR code detected. Checking student...";
    await stopCamera();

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

        result.className = data.success ? "success" : "failure";

        if (data.success) {
            result.textContent =
                "VALID STUDENT" +
                "\nName: " + data.student.full_name +
                "\nStudent ID: " + data.student.student_id +
                "\nDepartment: " + data.student.department +
                "\nCard Number: " + data.student.card_number +
                "\nCard Status: " + data.student.card_status;
            result.style.whiteSpace = "pre-line";
            message.textContent = "Student card verified successfully.";
        } else {
            result.textContent = "VERIFICATION FAILED\n" + data.message;
            result.style.whiteSpace = "pre-line";
            message.textContent = "This QR code could not be verified.";
        }
    } catch (error) {
        result.className = "failure";
        result.textContent = "Verification error: " + error.message;
        message.textContent = "Could not contact the server.";
    }

    processing = false;
}

async function stopCamera() {
    if (scanner && scanning) {
        try {
            await scanner.stop();
            await scanner.clear();
        } catch (error) {
            console.log(error);
        }
    }

    scanning = false;
}

async function resetScanner() {
    await stopCamera();
    processing = false;
    result.className = "";
    result.textContent = "Student verification result will appear here.";
    result.style.whiteSpace = "normal";
    message.textContent = "Press Start Camera to scan again.";
}
</script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>
