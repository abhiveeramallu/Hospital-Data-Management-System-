<?php
// Database connection configuration for the HDMS
// Server side requires WAMP server (Window, Apache, MySQL, and PHP) 

// Use 'localhost' as the server since you are using MAMP/WAMP/XAMPP
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default username for local development
define('DB_PASSWORD', 'root'); // Default password for MAMP (can be empty for XAMPP)
define('DB_NAME', 'hospital_db'); // The name of your database in phpMyAdmin

// 1. Establish the connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// 2. Check connection
if ($conn->connect_error) {
    die("ERROR: Could not connect to the database. " . $conn->connect_error);
}

// Start a session to manage user login state and roles
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HDMS Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    </body>
</html>