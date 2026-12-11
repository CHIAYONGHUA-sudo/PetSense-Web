<?php
session_start();
include 'db_connect.php'; // link to database

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // look up the user with a prepared statement (prevents SQL injection)
    // usernames are unique, so the role comes from the database instead of the form
    $stmt = $conn->prepare("SELECT user_password, user_role, user_emailVerified, user_approved FROM Users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // check the typed password against the stored hash
    if ($user && password_verify($password, $user['user_password'])) {
        // the right password, but the account isn't ready yet (checked only after the password, so it reveals nothing to others)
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
