<?php
session_start();
include('config.php');

// Allow only faculty or admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'faculty' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit;
}

$message = "";

// Handle new timetable entry
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $faculty_name = $_POST['faculty_name'];
    $subject = $_POST['subject'];
    $day = $_POST['day'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room = $_POST['room'];

    $stmt = $conn->prepare("INSERT INTO timetable (faculty_name, subject, day, start_time, end_time, room)
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $faculty_name, $subject, $day, $start_time, $end_time, $room);
    if ($stmt->execute()) {
        $message = "✅ Timetable entry added successfully!";
    } else {
        $message = "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch timetable
$list = $conn->query("SELECT * FROM timetable ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), start_time ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Timetable</title>
<style>
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #eef3fb;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }
    .container {
        background: white;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        width: 750px;
        text-align: center;
    }
    h2 {
        color: #0078D7;
    }
    input, select, button {
        padding: 10px;
        margin: 8px;
        border-radius: 6px;
        border: 1px solid #0078D7;
    }
    button {
        background: #0078D7;
        color: white;
        cursor: pointer;
    }
    button:hover {
        background: #005fa3;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    th, td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: center;
    }
    th {
        background: #0078D7;
        color: white;
    }
</style>
</head>
<body>
<div class="container">
    <h2>📚 Faculty Timetable</h2>
    <?php if ($message) echo "<p><b>$message</b></p>"; ?>

    <form method="POST">
        <input type="text" name="faculty_name" placeholder="Faculty Name" required>
        <input type="text" name="subject" placeholder="Subject" required>
        <select name="day" required>
            <option value="">Select Day</option>
            <option>Monday</option>
            <option>Tuesday</option>
            <option>Wednesday</option>
            <option>Thursday</option>
            <option>Friday</option>
            <option>Saturday</option>
        </select>
        <input type="time" name="start_time" required>
        <input type="time" name="end_time" required>
        <input type="text" name="room" placeholder="Room No" required>
        <button type="submit">Add Timetable</button>
    </form>

    <table>
        <tr>
            <th>Faculty</th><th>Subject</th><th>Day</th><th>Start</th><th>End</th><th>Room</th>
        </tr>
        <?php while($row = $list->fetch_assoc()): ?>
        <tr>
            <td><?= $row['faculty_name'] ?></td>
            <td><?= $row['subject'] ?></td>
            <td><?= $row['day'] ?></td>
            <td><?= $row['start_time'] ?></td>
            <td><?= $row['end_time'] ?></td>
            <td><?= $row['room'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>
