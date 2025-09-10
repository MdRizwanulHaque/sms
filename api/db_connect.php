<?php
// api/db_connect.php

$host = 'localhost';
$user = 'u855400901_smsdb'; // Default XAMPP username
$pass = '@AhRtbos%L0G#$51'; // Default XAMPP password
$db = 'u855400901_smsdb'; // Change to your database name

// Create a new mysqli connection
$conn = new mysqli($host, $user, $pass, $db);

// Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>