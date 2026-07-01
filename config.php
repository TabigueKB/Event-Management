<?php
// ==========================================================
// Database Connection Config
// XAMPP defaults: host=localhost, user=root, password=""
// ==========================================================
session_start();

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "events_registration_db";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error .
        "<br>Make sure XAMPP's Apache and MySQL are running, and that you imported database.sql.");
}

$conn->set_charset("utf8mb4");
?>
