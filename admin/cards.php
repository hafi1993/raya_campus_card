
<?php
session_start();
require_once "../config/database.php";

// Check administrator login
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";

// Activate or deactivate a card
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $card_id = (int)($_POST["card_id"] ?? 0);
    $new_status = $_POST["new_status"] ?? "";

    if ($card_id > 0 && in_array($new_status, ["Active", "Inactive"], true)) {

        try {
            $stmt = $conn->prepare(
                "UPDATE campus_cards
                 SET status = ?
                 WHERE id = ?"
            );

            $stmt->execute([$new_status, $card_id]);

            if ($stmt->rowCount() > 0) {
                $message = "Campus card status updated successfully!";
            } else {
                $message = "No change was made to the card status.";
            }

        } catch (PDOException $e) {
            $error = "Unable to update card status. Please try again.";
        }

    } else {
        $error = "Invalid card information.";
    }
}

// Get all campus cards
$stmt = $conn->query(
    "SELECT c.id AS card_id,
            c.card_number,
            c.issue_date,
            c.expiry_date,
            c.status,
            u.full_name,
            s.student_id,
            s.department
     FROM campus_cards c
     INNER JOIN users u ON c.user_id = u.id
     INNER JOIN students s ON u.id = s.user_id
     ORDER BY c.id DESC"
);

$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Card statistics
$totalCards = count($cards);
$activeCards = 0;
$inactiveCards = 0;

foreach ($cards as $card) {
    if ($card["status"] === "Active") {
        $activeCards++;
    } elseif ($card["status"] === "Inactive") {
        $inactiveCards++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Campus Card Management - Raya University</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
    padding: 25px;
}

/* MAIN CONTAINER */

.container {
    max-width: 1250px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.07);
}

/* HEADER */

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 2px solid #edf0f4;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.page-header h2 {
    color: #123b66;
    font-size: 25px;
}

.page-header p {
    color: #777;
    font-size: 14px;
    margin-top: 7px;
}

.header-icon {
    background: #e6f1fa;
    color: #1976b8;
    width: 55px;
    height: 55px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    padding: 20px;
    border-radius: 10px;
    background: #f8fafc;
    border-left: 5px solid #2471a3;
}

.stat-card h3 {
    color: #666;
    font-size: 14px;
    margin-bottom: 10px;
}

.stat-card .number {
    font-size: 27px;
    font-weight: bold;
    color: #123b66;
}

.stat-card i {
    float: right;
    font-size: 23px;
    color: #2471a3;
}

.stat-card.active-stat {
    border-left-color: #28a745;
}

.stat-card.active-stat i {
    color: #28a745;
}

.stat-card.inactive-stat {
    border-left-color: #dc3545;
}

.stat-card.inactive-stat i {
    color: #dc3545;
}

/* MESSAGE */

.message {
    background: #d1e7dd;
    color: #0f5132;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    border: 1px solid #badbcc;
}

.error {
    background: #f8d7da;
    color: #842029;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    border: 1px solid #f5c2c7;
}

/* SEARCH */

.search-area {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search-box {
    position: relative;
    width: 350px;
    max-width: 100%;
}

.search-box i {
    position: absolute;
    left: 13px;
    top: 14px;
    color: #888;
}

.search-box input {
    width: 100%;
    padding: 12px 12px 12px 38px;
    border: 1px solid #ddd;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

.search-box input:focus {
    border-color: #2471a3;
    box-shadow: 0 0 4px rgba(36,113,163,0.2);
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
}

th {
    background: #123b66;
    color: white;
    padding: 15px 12px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

tr:hover td {
    background: #f8fafc;
}

/* STATUS BADGES */

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status.active {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status.inactive {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status.other {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
}

/* ACTION BUTTONS */

button {
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    color: white;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    transition: 0.3s;
}

.deactivate {
    background: #dc3545;
}

.deactivate:hover {
    background: #b02a37;
}

.activate {
    background: #198754;
}

.activate:hover {
    background: #146c43;
}

button i {
    margin-right: 5px;
}

/* EMPTY TABLE */

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}

/* FOOTER */

.back {
    display: inline-block;
    margin-top: 25px;
    padding: 11px 18px;
    background: #2471a3;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
    transition: 0.3s;
}

.back:hover {
    background: #123b66;
}

.back i {
    margin-right: 7px;
}

/* RESPONSIVE DESIGN */

@media (max-width: 768px) {

    body {
        padding: 12px;
    }

    .container {
        padding: 18px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .page-header h2 {
        font-size: 21px;
    }

    .search-box {
        width: 100%;
    }
}

</style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <div class="page-header">

        <div>
            <h2>
                <i class="fas fa-id-card"></i>
                Campus Card Management
            </h2>

            <p>
                View and manage student campus card status.
            </p>
        </div>

        <div class="header-icon">
            <i class="fas fa-credit-card"></i>
        </div>

    </div>


    <!-- MESSAGES -->
    <?php if ($message): ?>
        <div class="message">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>


    <!-- STATISTICS -->
    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-id-card"></i>
            <h3>Total Campus Cards</h3>
            <div class="number">
                <?php echo $totalCards; ?>
            </div>
        </div>

        <div class="stat-card active-stat">
            <i class="fas fa-check-circle"></i>
            <h3>Active Cards</h3>
            <div class="number">
                <?php echo $activeCards; ?>
            </div>
        </div>

        <div class="stat-card inactive-stat">
            <i class="fas fa-ban"></i>
            <h3>Inactive Cards</h3>
            <div class="number">
                <?php echo $inactiveCards; ?>
            </div>
        </div>

    </div>


    <!-- SEARCH -->
    <div class="search-area">

        <h3 style="color:#123b66;">
            Registered Campus Cards
        </h3>

        <div class="search-box">
            <i class="fas fa-search"></i>

            <input
                type="text"
                id="searchInput"
                placeholder="Search name, student ID, department or card number..."
            >
        </div>

    </div>


    <!-- CAMPUS CARD TABLE -->
    <div class="table-container">

        <table id="cardsTable">

            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Student ID</th>
                    <th>Department</th>
                    <th>Card Number</th>
                    <th>Issue Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($cards) > 0): ?>

                <?php foreach ($cards as $card): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($card["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($card["student_id"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($card["department"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($card["card_number"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($card["issue_date"] ?? "N/A"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($card["expiry_date"] ?? "N/A"); ?>
                        </td>

                        <td>

                            <?php
                            $statusClass = "other";

                            if ($card["status"] === "Active") {
                                $statusClass = "active";
                            } elseif ($card["status"] === "Inactive") {
                                $statusClass = "inactive";
                            }
                            ?>

                            <span class="status <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($card["status"]); ?>
                            </span>

                        </td>

                        <td>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to change this card status?');">

                                <input
                                    type="hidden"
                                    name="card_id"
                                    value="<?php echo (int)$card["card_id"]; ?>"
                                >

                                <?php if ($card["status"] === "Active"): ?>

                                    <input
                                        type="hidden"
                                        name="new_status"
                                        value="Inactive"
                                    >

                                    <button type="submit" class="deactivate">
                                        <i class="fas fa-ban"></i>
                                        Deactivate
                                    </button>

                                <?php else: ?>

                                    <input
                                        type="hidden"
                                        name="new_status"
                                        value="Active"
                                    >

                                    <button type="submit" class="activate">
                                        <i class="fas fa-check"></i>
                                        Activate
                                    </button>

                                <?php endif; ?>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="empty">
                        <i class="fas fa-folder-open"></i>
                        No campus cards found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

        <p id="noResults" class="empty" style="display:none;">
            No matching campus cards found.
        </p>

    </div>


    <!-- BACK BUTTON -->
    <a class="back" href="dashboard.php">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

</div>


<!-- SEARCH SCRIPT -->
<script>

document.getElementById("searchInput").addEventListener("keyup", function() {

    let searchValue = this.value.toLowerCase();

    let rows = document.querySelectorAll("#cardsTable tbody tr");

    let visibleCount = 0;

    rows.forEach(function(row) {

        let rowText = row.textContent.toLowerCase();

        if (rowText.includes(searchValue)) {
            row.style.display = "";
            visibleCount++;
        } else {
            row.style.display = "none";
        }

    });

    let noResults = document.getElementById("noResults");

    if (visibleCount === 0 && rows.length > 0) {
        noResults.style.display = "block";
    } else {
        noResults.style.display = "none";
    }

});

</script>

</body>
</html>
