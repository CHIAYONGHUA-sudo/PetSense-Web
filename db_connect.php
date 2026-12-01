<?php
// here will fill up the real database detail
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "petsense_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
