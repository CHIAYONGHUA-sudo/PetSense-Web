<?php
session_start();
include 'db_connect.php'; // link to database

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // checking the person in database or not?
    // notice：here just showing,the real passworf need 2 encryption
    $sql = "SELECT * FROM Users WHERE username = '$username' AND password = '$password' AND role = '$role'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // sign in sucessful，jump to another file follow the person
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        
        if ($role == "Staff") {
            header("Location: staff/dashboard.php");
        } elseif ($role == "Customer") {
            header("Location: customer/login.php"); // future change 2 customer/dashboard.php
        } elseif ($role == "Admin") {
            header("Location: admin/dashboard.php");
        }
        exit();
    } else {
        // sign in failed
        echo "<script>alert('Invalid username or password!'); window.location.href='index.php';</script>";
    }
}
?>
