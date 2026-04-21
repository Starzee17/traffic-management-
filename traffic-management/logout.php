
<?php
require_once 'config.php';

// Destroy session
session_destroy();

// Clear session variables
$_SESSION = [];

// Redirect to login
header('Location: login.php');
exit();
?>
