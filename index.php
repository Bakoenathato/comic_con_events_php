<?php
// index.php
session_start();
header('Location: ' . (isset($_SESSION['user_id']) ? 'events.php' : 'login.php'));
exit;
