<?php
$secrets = require __DIR__ . '/secrets.php';

$conn = new mysqli($secrets['db_host'], $secrets['db_user'], $secrets['db_password'], $secrets['db_name']);

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Database connection failed");
}
?>
