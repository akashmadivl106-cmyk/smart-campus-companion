<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include('config.php');

// AUTO UPDATE BASED ON TIMETABLE
date_default_timezone_set("Asia/Kolkata");
$currentDay = date('l'); // Example: Monday, Tuesday...
$currentTime = date('H:i:s');

// Get all timetable records
$timetableQuery = $conn->query("
    SELECT faculty_name, day, start_time, end_time
    FROM timetable
");

// Loop through each faculty’s timetable entry
while ($row = $timetableQuery->fetch_assoc()) {
    $faculty_name = $row['faculty_name'];
    $classDay = $row['day'];
    $start = $row['start_time'];
    $end = $row['end_time'];

    // Determine status (Busy if current time matches timetable)
    if ($classDay === $currentDay && $currentTime >= $start && $currentTime <= $end) {
        $status = 'Busy';
    } else {
        $status = 'Available';
    }

    // Update or insert into faculty_availability table
    $check = $conn->prepare("SELECT * FROM faculty_availability WHERE faculty_name=?");
    $check->bind_param("s", $faculty_name);
    $check->execute();
    $exists = $check->get_result();

    if ($exists->num_rows > 0) {
        $update = $conn->prepare("UPDATE faculty_availability SET status=?, updated_at=NOW() WHERE faculty_name=?");
        $update->bind_param("ss", $status, $faculty_name);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare("INSERT INTO faculty_availability (faculty_name, status) VALUES (?, ?)");
        $insert->bind_param("ss", $faculty_name, $status);
        $insert->execute();
        $insert->close();
    }

    $check->close();
}

$message = "";
$userRole = $_SESSION['role'];
$userName = $_SESSION['name'];

// Manual Update for Faculty
if ($userRole === 'faculty' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];

    $check = $conn->prepare("SELECT * FROM faculty_availability WHERE faculty_name = ?");
    $check->bind_param("s", $userName);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE faculty_availability SET status = ? WHERE faculty_name = ?");
        $stmt->bind_param("ss", $status, $userName);
    } else {
        $stmt = $conn->prepare("INSERT INTO faculty_availability (faculty_name, status) VALUES (?, ?)");
        $stmt->bind_param("ss", $userName, $status);
    }

    if ($stmt->execute()) {
        $message = "✅ Status updated successfully!";
    } else {
        $message = "❌ Error updating status.";
    }

    $stmt->close();
    $check->close();
}

// Fetch all availability data
$listQuery = $conn->query("SELECT * FROM faculty_availability ORDER BY updated_at DESC");
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Availability</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #eef3fb;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 720px;
            text-align: center;
        }
        h2 {
            color: #0066cc;
            font-size: 24px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }
        th {
            background: #0078D7;
            color: white;
        }
        .message {
            margin: 10px 0;
            color: green;
            font-weight: bold;
        }
        select, button {
            padding: 8px;
            margin-top: 10px;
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
        a {
            display: inline-block;
            margin-top: 20px;
            color: #0078D7;
            text-decoration: none;
        }
        td span {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 12px;
            font-weight: bold;
            background-color: rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
<div class="container">
    <h2>👨‍🏫 Faculty Availability</h2>

    <?php if ($_SESSION['role'] == 'faculty'): ?>
        <?php if ($message): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="status"><strong>Update Your Availability:</strong></label>
            <select name="status" required>
                <option value="">Select Status</option>
                <option value="Available">Available</option>
                <option value="Busy">Busy</option>
                <option value="On Leave">On Leave</option>
            </select>
            <button type="submit">Update</button>
        </form>
    <?php endif; ?>

    <table>
        <tr>
            <th>Faculty Name</th>
            <th>Status</th>
            <th>Last Updated</th>
        </tr>
        <?php while ($row = $listQuery->fetch_assoc()): ?>
            <?php 
                $status = $row['status'];
                $color = $status === 'Available' ? 'green' : ($status === 'Busy' ? 'red' : 'orange');
                $icon = $status === 'Available' ? '🟢' : ($status === 'Busy' ? '🔴' : '🟡');
            ?>
            <tr>
                <td><?= htmlspecialchars($row['faculty_name']) ?></td>
                <td><span style="color:<?= $color ?>; font-weight:bold;"><?= $icon . ' ' . $status ?></span></td>
                <td><?= $row['updated_at'] ?></td>
            </tr>
        <?php endwhile; ?>
    </table>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>

<!-- Auto refresh every minute -->
<script>
setInterval(() => {
    location.reload();
}, 60000);
</script>
</body>
</html>
