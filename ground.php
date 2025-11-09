<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";

// Handle booking submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ground_name = $_POST['ground_name'];
    $date = $_POST['date'];
    $time_slot = $_POST['time_slot'];
    $user_id = $_SESSION['user_id'];

    // Check if ground is already booked
    $check = $conn->prepare("SELECT * FROM ground_booking WHERE ground_name=? AND date=? AND time_slot=?");
    $check->bind_param("sss", $ground_name, $date, $time_slot);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "❌ This ground and time slot is already booked!";
    } else {
        $stmt = $conn->prepare("INSERT INTO ground_booking (user_id, ground_name, date, time_slot, status) VALUES (?, ?, ?, ?, 'Booked')");
        $stmt->bind_param("isss", $user_id, $ground_name, $date, $time_slot);
        if ($stmt->execute()) {
            $message = "✅ Ground booked successfully!";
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
<title>Ground Booking</title>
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
        width: 600px;
        text-align: center;
    }
    input, select, button {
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
    <h2>Ground Booking</h2>
    <?php if ($message) echo "<p><b>$message</b></p>"; ?>

    <?php if ($_SESSION['role'] == 'faculty'): ?>
    <form method="POST">
        <input type="text" name="ground_name" placeholder="Ground Name" required>
        <input type="date" name="date" required>
        <select name="time_slot" required>
            <option value="">Select Time Slot</option>
            <option value="Morning">Morning</option>
            <option value="Afternoon">Afternoon</option>
            <option value="Evening">Evening</option>
        </select>
        <button type="submit">Book Ground</button>
    </form>
<?php else: ?>
    <p style="color:#555; margin-top:10px;"><b>Students can view the ground bookings but cannot make a booking.</b></p>
<?php endif; ?>


    <table>
        <tr><th>Ground Name</th><th>Booked By</th><th>Date</th><th>Time Slot</th><th>Status</th></tr>
        <?php
        $list = $conn->query("SELECT g.ground_name, u.name AS booked_by, g.date, g.time_slot, g.status 
                              FROM ground_booking g 
                              LEFT JOIN users u ON g.user_id = u.user_id 
                              ORDER BY g.date DESC");
        while ($row = $list->fetch_assoc()) {
            $color = $row['status'] == 'Booked' ? 'red' : 'green';
            $emoji = $row['status'] == 'Booked' ? '🔴' : '🟢';

            echo "<tr>
                    <td>{$row['ground_name']}</td>
                    <td>{$row['booked_by']}</td>
                    <td>{$row['date']}</td>
                    <td>{$row['time_slot']}</td>
                    <td style='color:$color; font-weight:bold;'>$emoji {$row['status']}</td>
                  </tr>";
        }
        ?>
    </table>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>
