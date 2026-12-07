<?php
$host = "localhost";
$username = "root";
$password = ""; // WAMP default has no password for root
$database = "it_compliance_db";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>