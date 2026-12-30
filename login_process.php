<?php
session_start();
include 'db_connect.php'; // link to database

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // role comes from the DB, not the form
    $stmt = $conn->prepare("SELECT user_password, user_role, user_emailVerified, user_approved, user_avatar FROM Users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['user_password'])) {
        // checked after the password so it leaks nothing
        if (!$user['user_emailVerified']) {
            $_SESSION['popup'] = ['type' => 'error', 'message' => "Please verify your email first: open the link we sent you.",
                'link' => 'resend-verification.php', 'linkText' => 'Resend verification email'];
            header("Location: registration/index.php");
            exit();
        }
        if (!$user['user_approved']) {
            $_SESSION['popup'] = ['type' => 'error', 'message' => "Your account is waiting for an admin to approve it. Please try again later."];
            header("Location: registration/index.php");
            exit();
        }

        // sign in sucessful，jump to another file follow the person
        session_regenerate_id(true);
        $role = $user['user_role'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['user_role'] = $role; // staff pages check this name
        $_SESSION['avatar'] = $user['user_avatar']; // nav bar picture, see includes/avatar.php

        if ($role == "Staff") {
            header("Location: staff/dashboard.php");
        } elseif ($role == "Customer") {
            header("Location: customer/dashboard.php");
        } elseif ($role == "Admin") {
            header("Location: admin/dashboard.php");
        }
        exit();
    } else {
        // sign in failed
        $_SESSION['popup'] = ['type' => 'error', 'message' => 'Invalid username or password!'];
        header("Location: registration/index.php");
        exit();
    }
}
?>
