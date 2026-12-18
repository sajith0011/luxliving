<?php
session_start();

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect directly to the Home Page
header("Location: index.php");
exit;
?>