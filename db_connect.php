<?php
$host = "localhost";
$user = "root"; // Change if different
$pass = "";     // Change if your MySQL has password
$dbname = "electronicShop";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
