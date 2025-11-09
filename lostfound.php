<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";

// Handle new lost item post
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $item_name = $_POST['item_name'];
    $description = $_POST['description'];
    $status = $_POST['status'];
    $user_id = $_SESSION['user_id'];
    $image_path = null;

    // Handle image upload
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $target_file = $target_dir . time() . "_" . basename($_FILES["item_image"]["name"]);
        if (move_uploaded_file($_FILES["item_image"]["tmp_name"], $target_file)) {
            $image_path = $target_file;
        }
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO lost_found (user_id, item_name, description, image_path, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $item_name, $description, $image_path, $status);
    if ($stmt->execute()) {
        $message = "✅ Item record added successfully!";
    } else {
        $message = "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}

// Handle status update (faculty only)
if (isset($_GET['update']) && $_SESSION['role'] == 'faculty') {
    $id = $_GET['update'];
    $new_status = $_GET['status'];
    $conn->query("UPDATE lost_found SET status='$new_status' WHERE item_id=$id");
    $message = "✅ Status updated successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lost & Found</title>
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
        width: 750px;
        text-align: center;
    }
    input, textarea, select, button {
        padding: 10px;
        margin: 10px;
        border-radius: 6px;
        border: 1px solid #0078D7;
        width: 90%;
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
        color: #0078D7;
        text-decoration: none;
    }
    img {
        border-radius: 8px;
        width: 70px;
        height: 70px;
        object-fit: cover;
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    img:hover {
        transform: scale(1.1);
    }

    /* Lightbox popup overlay */
    #lightbox {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.8);
        justify-content: center;
        align-items: center;
        flex-direction: column;
        color: white;
    }
    #lightbox img {
        max-width: 80%;
        max-height: 80%;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(255,255,255,0.3);
        animation: zoomIn 0.3s ease;
    }
    #caption {
        margin-top: 15px;
        font-size: 18px;
        text-align: center;
        color: #f1f1f1;
    }

    @keyframes zoomIn {
        from {
            transform: scale(0.8);
            opacity: 0;
        }
        to {
            transform: scale(1);
            opacity: 1;
        }
    }
</style>
</head>
<body>
<div class="container">
    <h2>🎒 Lost & Found</h2>
    <?php if ($message) echo "<p><b>$message</b></p>"; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="item_name" placeholder="Item Name" required>
        <textarea name="description" placeholder="Describe the item..." required></textarea>
        <input type="file" name="item_image" accept="image/*">
        <select name="status" required>
            <option value="">Select Status</option>
            <option value="Lost">Lost</option>
            <option value="Found">Found</option>
        </select>
        <button type="submit">Add Record</button>
    </form>

    <table>
        <tr>
            <th>Item</th>
            <th>Description</th>
            <th>Image</th>
            <th>Posted By</th>
            <th>Status</th>
            <th>Posted At</th>
            <?php if ($_SESSION['role'] == 'faculty') echo "<th>Action</th>"; ?>
        </tr>

        <?php
        $list = $conn->query("SELECT l.*, u.name FROM lost_found l LEFT JOIN users u ON l.user_id=u.user_id ORDER BY l.posted_at DESC");
        while ($row = $list->fetch_assoc()) {
            $color = match($row['status']) {
                'Lost' => 'red',
                'Found' => 'green',
                'Returned' => 'gray',
                default => 'black'
            };

            echo "<tr>
                    <td>{$row['item_name']}</td>
                    <td>{$row['description']}</td>
                    <td>";
            if (!empty($row['image_path'])) {
                echo "<img src='{$row['image_path']}' alt='{$row['item_name']}' class='item-thumb' data-caption='📦 {$row['item_name']} ({$row['status']})'>";
            } else {
                echo "—";
            }
            echo "</td>
                    <td>{$row['name']}</td>
                    <td style='color:$color; font-weight:bold;'>{$row['status']}</td>
                    <td>{$row['posted_at']}</td>";

            if ($_SESSION['role'] == 'faculty') {
                echo "<td>
                        <a href='?update={$row['item_id']}&status=Found'>Mark Found</a> |
                        <a href='?update={$row['item_id']}&status=Returned'>Mark Returned</a>
                      </td>";
            }

            echo "</tr>";
        }
        ?>
    </table>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>

<!-- Lightbox for image preview -->
<div id="lightbox">
  <img src="" alt="Preview">
  <div id="caption"></div>
</div>

<script>
  const lightbox = document.getElementById('lightbox');
  const lightImg = lightbox.querySelector('img');
  const caption = document.getElementById('caption');

  document.querySelectorAll('.item-thumb').forEach(img => {
    img.addEventListener('click', () => {
      lightImg.src = img.src;
      caption.textContent = img.dataset.caption;
      lightbox.style.display = 'flex';
    });
  });

  lightbox.addEventListener('click', () => {
    lightbox.style.display = 'none';
  });
</script>

</body>
</html>
