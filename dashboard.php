<?php
// dashboard.php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION["role"];

if ($role === "admin") {
    header("Location: admin.php");
    exit();
} else {
    header("Location: home.php");
    exit();
}
?>