
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$adminName = $_SESSION["admin_name"] ?? "Administrator";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Card Verification - Raya University</title>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6f9;
    color: #333;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    overflow-y: auto;
    padding: 20px 15px;
    background: #142b4a;
    color: white;
}

.sidebar h2 {
    text-align: center;
    font-size: 20px;
    line-height: 1.5;
    margin-bottom: 28px;
}

.sidebar a {
    display: block;
    padding: 13px 12px;
    margin-bottom: 7px;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2471a3;
}

.sidebar a.logout {
    background: #c0392b;
    margin-top: 20px;
}

.main {
    margin-left: 240px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 18px 22px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}

.topbar h2 {
    color: #142b4a;
    font-size: 21px;
}

.admin-info {
    color: #2471a3;
    font-weight: bold;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}

.panel h2 {
    color: #142b4a;
    margin-bottom: 12px;
}

.description {
    color: #666;
    line-height: 1.6;
    margin-bottom: 20px;
}

.search-grid {
    display: grid;
    grid-template-columns: 1fr 2fr auto;
    gap: 12px;
    align-items: end;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd3dc;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}

input:focus, select:focus {
    border-color: #2471a3;
}

button {
    padding: 12px 20px;
    background: #2471a3;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
}

button:hover {
    background: #142b4a;
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.message {
    display: none;
    padding: 13px;
    margin-top: 18px;
    border-radius: 6px;
    line-height: 1.5;
}

.message.success {
    display: block;
    background: #e8f7ed;
    color: #18743b;
}

.message.error {
    display: block;
    background: #fdecea;
    color: #b42318;
}

/* ATM STYLE CAMPUS CARD */

.result {
    display: none;
}

.result-heading {
    text-align: center;
    color: #142b4a;
    margin-bottom: 20px;
}

.campus-card {
    width: 100%;
    max-width: 680px;
    min-height: 350px;
    margin: 20px auto;
    padding: 25px;
    border-radius: 20px;
    background: linear-gradient(135deg, #102c50, #176da2);
    color: white;
    box-shadow: 0 12px 28px rgba(0,0,0,.22);
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.campus-card::before {
    content: "";
    position: absolute;
    width: 300px;
    height: 300px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: -100px;
    top: -120px;
    z-index: -1;
}

.campus-card::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 1px solid rgba(255,255,255,.10);
    border-radius: 50%;
    right: -70px;
    bottom: -140px;
    z-index: -1;
}

.card-university {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 10px;
}

.university-name {
    font-size: 21px;
    font-weight: bold;
    letter-spacing: 1.5px;
}

.university-subtitle {
    font-size: 10px;
    color: #d6e9f8;
    margin-top: 6px;
    letter-spacing: 1.3px;
}

.university-symbol {
    font-size: 38px;
}

.card-main {
    display: grid;
    grid-template-columns: 105px minmax(0, 1fr) 125px;
    align-items: center;
    gap: 18px;
}

.student-photo {
    width: 105px;
    height: 125px;
    border: 2px solid rgba(255,255,255,.8);
    border-radius: 9px;
    background: #e7eef5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    color: #173d65;
    font-size: 48px;
}

.student-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: none;
}

.card-student-info {
    min-width: 0;
}

.card-student-info h3 {
    font-size: 19px;
    margin-bottom: 13px;
    overflow-wrap: anywhere;
}

.card-student-info p {
    color: #dcebf7;
    font-size: 12px;
    margin: 8px 0;
    overflow-wrap: anywhere;
}

.card-qr {
    text-align: center;
}

.qr-container {
    background: white;
    border-radius: 8px;
    padding: 9px;
    width: 125px;
    height: 125px;
    display: flex;
    align-items: center;
    justify-content: center;
}

#studentQR img,
#studentQR canvas {
    display: block;
    max-width: 100%;
    max-height: 100%;
}

.qr-caption {
    font-size: 9px;
    color: #d6e9f8;
    text-align: center;
    margin-top: 8px;
    letter-spacing: .5px;
}

.card-number-section {
    margin-top: 23px;
    padding-top: 15px;
    border-top: 1px solid rgba(255,255,255,.25);
}

.card-number-label {
    font-size: 9px;
    color: #d6e9f8;
    margin-bottom: 5px;
    letter-spacing: 1px;
}

.card-number {
    font-size: 21px;
    font-weight: bold;
    letter-spacing: 2px;
    overflow-wrap: anywhere;
}

.card-bottom {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 16px;
    color: #d6e9f8;
    font-size: 10px;
}

.card-status-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid rgba(255,255,255,.2);
    font-size: 11px;
    color: #e4eff8;
}

.verification-result {
    max-width: 680px;
    margin: 20px auto;
    padding: 15px;
    border-radius: 7px;
    text-align: center;
    font-weight: bold;
    line-height: 1.5;
}

.verification-result.valid {
    background: #e2f6e9;
    color: #18743b;
}

.verification-result.invalid {
    background: #fdecea;
    color: #b42318;
}

.print-area {
    text-align: center;
    margin: 20px 0;
}

.print-button {
    background: #142b4a;
}

.footer {
    text-align: center;
    margin-top: 30px;
    padding: 15px;
    color: #777;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 900px) {
    .search-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 700px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .sidebar a {
        display: inline-block;
        padding: 10px;
        margin: 3px;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .campus-card {
        padding: 18px;
        min-height: 0;
    }

    .university-name {
        font-size: 17px;
    }

    .card-main {
        grid-template-columns: 85px minmax(0, 1fr);
        gap: 12px;
    }

    .student-photo {
        width: 85px;
        height: 105px;
    }

    .card-qr {
        grid-column: 1 / -1;
        display: flex;
        flex-direction: column;
        align-items: center;
        margin-top: 12px;
    }

    .card-student-info h3 {
        font-size: 16px;
    }

    .card-student-info p {
        font-size: 11px;
    }

    .card-number {
        font-size: 17px;
    }

    .card-bottom {
        flex-wrap: wrap;
    }
}

/* PRINT */

@media print {
    @page {
        size: auto;
        margin: 10mm;
    }

    body {
        background: white;
    }

    .sidebar,
    .topbar,
    .search-panel,
    .footer,
    .print-area,
    .result-heading,
    .verification-result {
        display: none !important;
    }

    .main {
        margin: 0 !important;
        padding: 0 !important;
    }

    .result {
        display: block !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    .campus-card {
        max-width: 680px;
        margin: 10px auto !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <h2>🏛️<br>RAYA UNIVERSITY</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="lecturers.php">Lecturers</a>
    <a href="staff.php">Staff</a>
    <a href="librarians.php">Librarians</a>
    <a href="cafeteria_staff.php">Cafeteria Staff</a>
    <a href="schedules.php">Lecturer Schedule</a>
    <a href="cards.php">Campus Cards</a>
    <a href="verification.php" class="active">Card Verification</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h2>Admin Card Verification</h2>

        <div class="admin-info">
            Administrator:
            <?php echo htmlspecialchars($adminName); ?>
        </div>
    </div>

    <div class="panel search-panel">

        <h2>Verify Student Campus Card</h2>

        <p class="description">
            Search by Student ID, full name, card number,
            or the existing campus QR code value.
        </p>

        <form id="searchForm">

            <div class="search-grid">

                <div>
                    <label for="search_type">Search By</label>

                    <select name="search_type" id="search_type">
                        <option value="student_id">Student ID</option>
                        <option value="full_name">Student Full Name</option>
                        <option value="card_number">Card Number</option>
                        <option value="qr_code_value">QR Code Value</option>
                    </select>
                </div>

                <div>
                    <label for="search_value">Search Value</label>

                    <input
                        type="text"
                        name="search_value"
                        id="search_value"
                        placeholder="Enter student ID..."
                        autocomplete="off"
                        required
                    >
                </div>

                <button type="submit" id="searchButton">
                    Search Card
                </button>

            </div>

        </form>

        <div id="message" class="message"></div>

    </div>

    <div class="panel result" id="result">

        <h2 class="result-heading">
            Raya University Student Campus Card
        </h2>

        <div class="campus-card">

            <div class="card-university">

                <div>
                    <div class="university-name">
                        RAYA UNIVERSITY
                    </div>

                    <div class="university-subtitle">
                        UNIFIED DIGITAL CAMPUS CARD
                    </div>
                </div>

                <div class="university-symbol">🏛️</div>

            </div>

            <div class="card-main">

                <!-- REAL STUDENT PHOTO -->
                <div class="student-photo" id="photoContainer">

                    <span id="photoPlaceholder">👤</span>

                    <img
                        id="studentPhoto"
                        src=""
                        alt="Student Photo"
                    >

                </div>

                <!-- STUDENT INFORMATION -->
                <div class="card-student-info">

                    <h3 id="fullName">Student Name</h3>

                    <p>
                        Student ID:
                        <span id="studentId"></span>
                    </p>

                    <p>
                        Department:
                        <span id="department"></span>
                    </p>

                    <p>
                        Year:
                        <span id="yearOfStudy"></span>
                    </p>

                </div>

                <!-- EXISTING QR CODE -->
                <div class="card-qr">

                    <div class="qr-container">
                        <div id="studentQR"></div>
                    </div>

                    <div class="qr-caption">
                        STUDENT CAMPUS QR CODE
                    </div>

                </div>

            </div>

            <div class="card-number-section">

                <div class="card-number-label">
                    CAMPUS CARD NUMBER
                </div>

                <div class="card-number" id="cardNumber"></div>

            </div>

            <div class="card-bottom">

                <span>
                    ISSUED:
                    <span id="issueDate"></span>
                </span>

                <span>
                    EXPIRES:
                    <span id="expiryDate"></span>
                </span>

            </div>

            <div class="card-status-row">

                <span>
                    CARD STATUS:
                    <strong id="cardStatus"></strong>
                </span>

                <span>
                    ACCOUNT:
                    <strong id="userStatus"></strong>
                </span>

            </div>

        </div>

        <div id="verificationResult" class="verification-result"></div>

        <div class="print-area">

            <button
                type="button"
                class="print-button"
                onclick="window.print()">

                Print Campus Card

            </button>

        </div>

    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?>
        Raya University. All Rights Reserved.
    </div>

</div>

<script>
const searchForm = document.getElementById("searchForm");
const searchType = document.getElementById("search_type");
const searchInput = document.getElementById("search_value");
const searchButton = document.getElementById("searchButton");

const message = document.getElementById("message");
const result = document.getElementById("result");

const placeholders = {
    student_id: "Enter student ID...",
    full_name: "Enter student full name...",
    card_number: "Enter campus card number...",
    qr_code_value: "Enter existing QR code value..."
};

searchType.addEventListener("change", function() {
    searchInput.placeholder = placeholders[this.value];
    searchInput.focus();
});

function showMessage(text, type) {
    message.textContent = text;
    message.className = "message " + type;
}

function setText(id, value) {
    document.getElementById(id).textContent =
        value === null || value === undefined || value === ""
        ? "Not available"
        : value;
}

// Display the real student photo safely
function displayStudentPhoto(photoPath) {

    const photo = document.getElementById("studentPhoto");
    const placeholder = document.getElementById("photoPlaceholder");

    photo.style.display = "none";
    photo.removeAttribute("src");
    placeholder.style.display = "block";

    if (!photoPath || typeof photoPath !== "string") {
        return;
    }

    // Only allow paths inside the student photo upload folder
    const normalizedPath = photoPath.replace(/\\/g, "/");

    if (
        !normalizedPath.startsWith("uploads/student_photos/") ||
        normalizedPath.includes("..") ||
        normalizedPath.includes(":")
    ) {
        return;
    }

    photo.onload = function() {
        photo.style.display = "block";
        placeholder.style.display = "none";
    };

    photo.onerror = function() {
        photo.style.display = "none";
        placeholder.style.display = "block";
    };

    photo.src = "../" + normalizedPath;
}

searchForm.addEventListener("submit", async function(event) {

    event.preventDefault();

    result.style.display = "none";
    message.className = "message";
    message.style.display = "none";

    const searchValue = searchInput.value.trim();

    if (!searchValue) {
        showMessage("Please enter a search value.", "error");
        return;
    }

    searchButton.disabled = true;
    searchButton.textContent = "Searching...";

    try {

        const formData = new FormData(searchForm);

        const response = await fetch("verify_card.php", {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            showMessage(
                data.message || "Student card was not found.",
                "error"
            );
            return;
        }

        const student = data.student;

        // Student information
        setText("fullName", student.full_name);
        setText("studentId", student.student_id);
        setText("department", student.department);
        setText("yearOfStudy", student.year_of_study);

        // Real student photo
        displayStudentPhoto(student.photo);

        // Campus card information
        setText("cardNumber", student.card_number);
        setText("issueDate", student.issue_date);
        setText("expiryDate", student.expiry_date);

        setText("cardStatus", student.card_status);
        setText("userStatus", student.user_status);

        // Use the existing QR value from campus_cards
        const qrContainer = document.getElementById("studentQR");
        qrContainer.innerHTML = "";

        if (typeof QRCode === "undefined") {
            throw new Error(
                "QR code library did not load. Check your internet connection."
            );
        }

        if (!student.qr_code_value) {

            qrContainer.textContent = "No QR code available";

        } else {

            new QRCode(qrContainer, {
                text: student.qr_code_value,
                width: 105,
                height: 105,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });

        }

        // Verification message
        const verification = document.getElementById(
            "verificationResult"
        );

        verification.textContent = data.message;

        verification.className =
            "verification-result " +
            (data.valid ? "valid" : "invalid");

        result.style.display = "block";

        showMessage(
            "Student card information found successfully.",
            "success"
        );

    } catch (error) {

        showMessage(
            error.message || "Unable to connect to the server.",
            "error"
        );

    } finally {

        searchButton.disabled = false;
        searchButton.textContent = "Search Card";

    }

});
</script>

</body>
</html>
