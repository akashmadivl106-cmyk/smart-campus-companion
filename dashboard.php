<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = isset($_SESSION['name']) ? ucfirst($_SESSION['name']) : 'User';
$role = isset($_SESSION['role']) ? ucfirst($_SESSION['role']) : 'Unknown';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Smart Campus Companion</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: "Segoe UI", Arial, sans-serif;
    }

    body {
        background: #f0f4ff;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    /* 🔷 Top Navbar */
    header {
        background: #0078D7;
        color: white;
        padding: 18px 40px;
        text-align: left;
        font-size: 22px;
        font-weight: 600;
        letter-spacing: 0.5px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.1);
    }

    .brand {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .brand span {
        font-size: 26px;
    }

    /* 💠 Dashboard Card */
    .dashboard {
        background: white;
        width: 420px;
        margin: 60px auto;
        padding: 40px 30px;
        border-radius: 18px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        text-align: center;
        transition: all 0.3s ease;
    }

    .dashboard:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.15);
    }

    h2 {
        color: #0078D7;
        margin-bottom: 20px;
        font-size: 22px;
    }

    .welcome-box {
        background: #f7f9ff;
        border-left: 5px solid #0078D7;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
    }

    .welcome-box p {
        margin: 5px 0;
        font-size: 15px;
        color: #333;
    }

    /* 📘 Buttons */
    .btn {
        display: block;
        width: 100%;
        background: #0078D7;
        color: white;
        padding: 12px;
        margin: 10px 0;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn:hover {
        background: #005fa3;
        transform: scale(1.02);
    }

    .logout-btn {
        background: #ff4d4d;
    }

    .logout-btn:hover {
        background: #d93636;
    }

    footer {
        text-align: center;
        color: #666;
        margin-top: auto;
        padding: 15px;
        font-size: 13px;
        background: #f8f9ff;
    }
</style>
</head>
<body>

<header>
    <div class="brand">
        <span>🎓</span> Smart Campus Companion
    </div>
</header>

<div class="dashboard">
    <h2>Welcome Dashboard</h2>

    <div class="welcome-box">
        <p>Welcome, <b><?php echo htmlspecialchars($username); ?></b> 👋</p>
        <p>Role: <b><?php echo htmlspecialchars($role); ?></b></p>
    </div>

    <a href="auditorium.php" class="btn">🏛️ Auditorium Booking</a>
    <a href="ground.php" class="btn">⚽ Ground Booking</a>
    <a href="faculty_availability.php" class="btn">👩‍🏫 Faculty Availability</a>
    <a href="timetable.php" class="btn">🗓 Faculty Timetable</a>
    <a href="lostfound.php" class="btn">🎒 Lost & Found</a>

    <a href="logout.php" class="btn logout-btn">🚪 Logout</a>
</div>

<footer>
    © 2025 Smart Campus Companion. All rights reserved.
</footer>

</body>
</html>
