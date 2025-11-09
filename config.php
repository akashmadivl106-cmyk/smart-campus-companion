<?php
// Database connection settings
$servername = "localhost:3307";   // MySQL is running on port 3307
$username   = "root";             // default XAMPP username
$password   = "";                 // leave empty unless you set a password
$dbname     = "campus_db";        // your existing database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// If no error:
//echo "Database connected successfully!";
?>
