<?php
// Include this at the top of every protected page.
// config.php must be required BEFORE this file (it starts the session).
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>
