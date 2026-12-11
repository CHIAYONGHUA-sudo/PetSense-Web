<?php
// Database connection settings (tables are defined in database/schema.sql)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "petsense_db";

try {
    $conn = new mysqli($host, $user, $pass, $dbname);
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
