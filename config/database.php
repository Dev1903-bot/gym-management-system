<?php
// database connection
$host = "localhost";
$user = "root";
$password = "";
$database = "gym_management";

$link = mysqli_connect($host, $user, $password, $database);
$conn = $link;

if (!$link) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($link, "utf8mb4");
?>
