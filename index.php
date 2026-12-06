
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Raya University | Campus Card System</title>

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #f3f6fb;
            color: #263445;
        }

        /* TOP NAVIGATION */
        .navbar {
            width: 100%;
            min-height: 75px;
            background: #102b4e;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 6%;
            box-shadow: 0 3px 15px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-size: 19px;
            font-weight: bold;
        }

        .logo i {
            color: #f5bd4f;
            font-size: 30px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 11px 15px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .nav-links a i {
            margin-right: 6px;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: #f5bd4f;
            color: #102b4e;
        }

        /* HERO SECTION */
        .hero {
            min-height: 430px;
            background:
                linear-gradient(rgba(10, 35, 65, 0.88),
                rgba(10, 35, 65, 0.88)),
                linear-gradient(135deg, #164b79, #287eaa);
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 65px 20px;
            color: white;
        }

        .hero-content {
            max-width: 850px;
        }

        .hero-icon {
            width: 90px;
            height: 90px;
            background: rgba(255,255,255,0.12);
            border: 2px solid #f5bd4f;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 22px;
            font-size: 42px;
            color: #f5bd4f;
        }

        .hero h1 {
            font-size: 38px;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .hero h2 {
            font-size: 22px;
            color: #f5bd4f;
            margin-bottom: 18px;
        }

        .hero p {
            font-size: 16px;
            line-height: 1.8;
            color: #e2eaf3;
            margin-bottom: 25px;
        }

        .hero-button {
            display: inline-block;
            background: #f5bd4f;
            color: #102b4e;
            text-decoration: none;
            padding: 13px 25px;
            border-radius: 7px;
            font-weight: bold;
            transition: 0.3s;
        }

        .hero-button:hover {
            background: white;
            transform: translateY(-3px);
        }

        /* LOGIN SECTION */
        .login-section {
            padding: 65px 6%;
            text-align: center;
        }

        .section-heading {
            margin-bottom: 40px;
        }

        .section-heading h2 {
            color: #102b4e;
            font-size: 30px;
            margin-bottom: 12px;
        }

        .section-heading p {
            color: #718096;
            font-size: 15px;
        }

        .section-line {
            width: 65px;
            height: 4px;
            background: #f5bd4f;
            margin: 15px auto 0;
            border-radius: 5px;
        }

        .login-container {
            max-width: 1250px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 22px;
        }

        .login-card {
            background: white;
            padding: 30px 20px;
            border-radius: 13px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
            border: 1px solid #e9eef5;
            transition: 0.3s;
        }

        .login-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.12);
        }

        .card-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 30px;
            color: white;
        }

        .admin-icon {
            background: #2471a3;
        }

        .student-icon {
            background: #198754;
        }

        .lecturer-icon {
            background: #d97706;
        }

        .librarian-icon {
            background: #8054a5;
        }

        .cafeteria-icon {
            background: #c0392b;
        }

        .login-card h3 {
            color: #102b4e;
            margin-bottom: 12px;
            font-size: 19px;
        }

        .login-card p {
            color: #718096;
            font-size: 13px;
            line-height: 1.6;
            min-height: 60px;
            margin-bottom: 20px;
        }

        .login-button {
            display: block;
            width: 100%;
            padding: 12px;
            border-radius: 7px;
            color: white;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: 0.3s;
        }

        .admin-button {
            background: #2471a3;
        }

        .student-button {
            background: #198754;
        }

        .lecturer-button {
            background: #d97706;
        }

        .librarian-button {
            background: #8054a5;
        }

        .cafeteria-button {
            background: #c0392b;
        }

        .login-button:hover {
            opacity: 0.85;
            transform: scale(1.03);
        }

        /* INFORMATION SECTION */
        .information {
            background: white;
            padding: 45px 6%;
            text-align: center;
        }

        .information h2 {
            color: #102b4e;
            margin-bottom: 15px;
        }

        .information p {
            max-width: 850px;
            margin: auto;
            color: #718096;
            line-height: 1.8;
        }

        /* FOOTER */
        .footer {
            background: #102b4e;
            color: white;
            text-align: center;
            padding: 25px 15px;
            line-height: 1.8;
        }

        .footer p {
            font-size: 13px;
            color: #d2deeb;
        }

        /* RESPONSIVE DESIGN */
        @media(max-width: 1200px) {
            .login-container {
                grid-template-columns: repeat(3, 1fr);
            }

            .navbar {
                padding: 15px 3%;
            }
        }

        @media(max-width: 1000px) {
            .login-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 650px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                justify-content: center;
                gap: 5px;
            }

            .nav-links a {
                padding: 9px;
                font-size: 12px;
            }

            .hero h1 {
                font-size: 27px;
            }

            .hero h2 {
                font-size: 18px;
            }

            .login-container {
                grid-template-columns: 1fr;
            }

            .section-heading h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<!-- TOP NAVIGATION BAR -->
<nav class="navbar">

    <div class="logo">
        <i class="fas fa-university"></i>
        <span>RAYA UNIVERSITY</span>
    </div>

    <div class="nav-links">

        <a href="index.php" class="active">
            <i class="fas fa-home"></i> Home
        </a>

        <!-- CHANGED: Opens Administrator Selection -->
        <a href="admin/index.php">
            <i class="fas fa-user-shield"></i> Administrator
        </a>

        <a href="student/login.php">
            <i class="fas fa-user-graduate"></i> Student
        </a>

        <a href="lecturer/login.php">
            <i class="fas fa-chalkboard-teacher"></i> Lecturer
        </a>

        <a href="librarian/login.php">
            <i class="fas fa-book"></i> Librarian
        </a>

        <a href="cafeteria/login.php">
            <i class="fas fa-utensils"></i> Cafeteria
        </a>

    </div>

</nav>


<!-- HERO SECTION -->
<section class="hero" id="home">

    <div class="hero-content">

        <div class="hero-icon">
            <i class="fas fa-university"></i>
        </div>

        <h1>WELCOME TO RAYA UNIVERSITY</h1>

        <h2>Campus Card Management System</h2>

        <p>
            A Unified Digital Campus Card System with Role-Based
            Access Control. One campus card provides students with
            access to different university services using the same QR code.
        </p>

        <a href="#login" class="hero-button">
            <i class="fas fa-sign-in-alt"></i>
            Get Started
        </a>

    </div>

</section>


<!-- LOGIN SECTION -->
<section class="login-section" id="login">

    <div class="section-heading">

        <h2>Access Your Account</h2>

        <p>
            Please select your role to access the campus card system.
        </p>

        <div class="section-line"></div>

    </div>


    <div class="login-container">

        <!-- ADMINISTRATOR -->
        <div class="login-card">

            <div class="card-icon admin-icon">
                <i class="fas fa-user-shield"></i>
            </div>

            <h3>Administrator</h3>

            <p>
                Manage students, lecturers, staff, campus cards,
                schedules and system reports.
            </p>

            <!-- CHANGED: Opens Administrator Selection -->
            <a href="admin/index.php"
               class="login-button admin-button">
                Administrator Login
            </a>

        </div>


        <!-- STUDENT -->
        <div class="login-card">

            <div class="card-icon student-icon">
                <i class="fas fa-user-graduate"></i>
            </div>

            <h3>Student</h3>

            <p>
                Access your student dashboard and view your
                personal campus card and QR code.
            </p>

            <a href="student/login.php"
               class="login-button student-button">
                Student Login
            </a>

        </div>


        <!-- LECTURER -->
        <div class="login-card">

            <div class="card-icon lecturer-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>

            <h3>Lecturer</h3>

            <p>
                Access your lecturer dashboard, view your schedule
                and scan student campus cards.
            </p>

            <a href="lecturer/login.php"
               class="login-button lecturer-button">
                Lecturer Login
            </a>

        </div>


        <!-- LIBRARIAN -->
        <div class="login-card">

            <div class="card-icon librarian-icon">
                <i class="fas fa-book"></i>
            </div>

            <h3>Librarian</h3>

            <p>
                Access library services and scan the same student
                campus QR code for verification.
            </p>

            <a href="librarian/login.php"
               class="login-button librarian-button">
                Librarian Login
            </a>

        </div>


        <!-- CAFETERIA STAFF -->
        <div class="login-card">

            <div class="card-icon cafeteria-icon">
                <i class="fas fa-utensils"></i>
            </div>

            <h3>Cafeteria Staff</h3>

            <p>
                Verify student campus cards and record
                breakfast, lunch and dinner check-ins.
            </p>

            <a href="cafeteria/login.php"
               class="login-button cafeteria-button">
                Cafeteria Staff Login
            </a>

        </div>

    </div>

</section>


<!-- INFORMATION SECTION -->
<section class="information">

    <h2>One Card, Multiple Campus Services</h2>

    <p>
        Raya University Campus Card Management System uses one
        unified digital card for student identification and access
        to different campus services. The same QR code is used
        for verification across the supported university services.
    </p>

</section>


<!-- FOOTER -->
<footer class="footer">

    <p>
        &copy; <?php echo date("Y"); ?>
        Raya University. All Rights Reserved.
    </p>

    <p>
        Campus Card Management System
    </p>

</footer>

</body>
</html>
