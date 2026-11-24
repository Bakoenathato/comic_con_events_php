<?php
// db.php
$server = "localhost";
$user = "root";
$password = "root";
$db = "comic_con_event_booking";

$d = mysqli_connect($server, $user, $password, $db);

if (!$d)
{
    die("failed: " . mysqli_connect_error());
}
