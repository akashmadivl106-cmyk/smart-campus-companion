<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";

// Handle booking submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $_SESSION['role'] == 'faculty') {
    $event_name = $_POST['event_name'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $user_id = $_SESSION['user_id'];

    // Prevent overlapping bookings
    $check = $conn->prepare("SELECT * FROM auditorium_booking WHERE 
                             (start_time < ? AND end_time > ?)");
    $check->bind_param("ss", $end_time, $start_time);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "❌ Auditorium already booked for this time!";
    } else {
        $stmt = $conn->prepare("INSERT INTO auditorium_booking (event_name, booked_by, start_time, end_time) 
                                VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $event_name, $user_id, $start_time, $end_time);
        if ($stmt->execute()) {
            $message = "✅ Booking successful!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
    $check->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Auditorium Booking</title>
<style>
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f4f6f9;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }
    .container {
        background: white;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        width: 650px;
        text-align: center;
    }
    input, button {
        padding: 10px;
        margin: 10px;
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
    a {
        display: inline-block;
        margin-top: 15px;
        color: #0078D7;
        text-decoration: none;
    }
</style>
</head>
<body>
<div class="container">
    <h2>Auditorium Booking</h2>
    <?php if ($message) echo "<p><b>$message</b></p>"; ?>

    <?php if ($_SESSION['role'] == 'faculty'): ?>
    <form method="POST">
        <input type="text" name="event_name" placeholder="Event Name" required>
        <input type="datetime-local" name="start_time" required>
        <input type="datetime-local" name="end_time" required>
        <button type="submit">Book Auditorium</button>
    </form>
    <?php else: ?>
        <p style="color:#555; margin-top:10px;"><b>Students can view bookings but cannot make one.</b></p>
    <?php endif; ?>

    <table>
        <tr><th>Event Name</th><th>Booked By</th><th>Start Time</th><th>End Time</th></tr>
        <?php
        $list = $conn->query("SELECT a.event_name, u.name AS booked_by, a.start_time, a.end_time 
                              FROM auditorium_booking a
                              LEFT JOIN users u ON a.booked_by = u.user_id
                              ORDER BY a.start_time ASC");

        while ($row = $list->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['event_name']}</td>
                    <td>{$row['booked_by']}</td>
                    <td>{$row['start_time']}</td>
                    <td>{$row['end_time']}</td>
                  </tr>";
        }
        ?>
    </table>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>
