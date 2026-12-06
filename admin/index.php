
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Administrator Selection | Raya University</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    min-height: 100vh;
    background: linear-gradient(135deg, #102b4e, #287eaa);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 850px;
    background: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 12px 35px rgba(0,0,0,0.2);
    text-align: center;
}

.logo {
    width: 85px;
    height: 85px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: #102b4e;
    color: #f5bd4f;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
}

h1 {
    color: #102b4e;
    font-size: 27px;
    margin-bottom: 10px;
}

.subtitle {
    color: #718096;
    margin-bottom: 35px;
    line-height: 1.6;
}

.selection {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
}

.card {
    border: 1px solid #e5eaf0;
    border-radius: 13px;
    padding: 30px 22px;
    transition: 0.3s;
}

.card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.card-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 30px;
}

.super-icon {
    background: #2471a3;
}

.sub-icon {
    background: #198754;
}

h2 {
    color: #102b4e;
    font-size: 21px;
    margin-bottom: 12px;
}

.card p {
    color: #718096;
    font-size: 14px;
    line-height: 1.7;
    min-height: 70px;
    margin-bottom: 20px;
}

.button {
    display: block;
    width: 100%;
    padding: 13px;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
    transition: 0.3s;
}

.super-button {
    background: #2471a3;
}

.sub-button {
    background: #198754;
}

.button:hover {
    opacity: 0.85;
    transform: scale(1.02);
}

.back-home {
    display: inline-block;
    margin-top: 30px;
    color: #2471a3;
    text-decoration: none;
    font-weight: bold;
}

.back-home:hover {
    color: #102b4e;
}

.back-home i {
    margin-right: 7px;
}

.footer {
    margin-top: 25px;
    color: #718096;
    font-size: 12px;
}

@media(max-width: 600px) {
    .container {
        padding: 25px 18px;
    }

    .selection {
        grid-template-columns: 1fr;
    }

    h1 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="logo">
        <i class="fas fa-university"></i>
    </div>

    <h1>RAYA UNIVERSITY</h1>

    <p class="subtitle">
        Campus Card Management System<br>
        Please select your administrator account type.
    </p>

    <div class="selection">

        <!-- SUPER ADMIN -->
        <div class="card">

            <div class="card-icon super-icon">
                <i class="fas fa-user-shield"></i>
            </div>

            <h2>Super Admin</h2>

            <p>
                Full system administration and control.
                Manage the university campus card system,
                users, services and reports.
            </p>

            <a href="/raya_campus_card/admin/login.php"
               class="button super-button">
                <i class="fas fa-sign-in-alt"></i>
                Super Admin Login
            </a>

        </div>


        <!-- SUB ADMIN -->
        <div class="card">

            <div class="card-icon sub-icon">
                <i class="fas fa-users-cog"></i>
            </div>

            <h2>Sub-Admin</h2>

            <p>
                Manage assigned university departments
                such as Students, Lecturers, Cafeteria
                and Library services.
            </p>

            <a href="/raya_campus_card/admin/sub_admin/login.php"
               class="button sub-button">
                <i class="fas fa-sign-in-alt"></i>
                Sub-Admin Login
            </a>

        </div>

    </div>

    <a href="/raya_campus_card/index.php" class="back-home">
        <i class="fas fa-arrow-left"></i>
        Back to Home
    </a>

    <div class="footer">
        &copy; <?php echo date("Y"); ?>
        Raya University. All Rights Reserved.
    </div>

</div>

</body>
</html>
