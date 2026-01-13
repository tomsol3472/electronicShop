

<?php
// logout.php
session_start();

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to login with success message
$_SESSION['logout_success'] = "✅ Logged out successfully!";
header("Location: login.php");
exit();
?>