<?php
session_start();
include 'db_connect.php'; // link to database
include 'config.php';     // $signupCodes for Staff and Admin

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role      = $_POST['role'] ?? '';
    $email     = trim($_POST['mail']);
    $fullName  = trim($_POST['firstName']) . " " . trim($_POST['lastName']);
    $username  = trim($_POST['userName']);
    $password  = $_POST['password'];

    // role-specific fields, only sent for the role that needs them
    $phone     = trim($_POST['phoneNumber'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $position  = trim($_POST['position'] ?? '');
    $code      = $_POST['accessCode'] ?? '';

    // the form checks these too, but the browser can be bypassed
    if (!in_array($role, ['Customer', 'Staff', 'Admin'])) {
        fail("Please select your role.");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail("Please enter a valid email address.");
    }
    if (strlen($password) < 8) {
        fail("Password must be at least 8 characters.");
    }
    if ($role == "Customer") {
        if (!preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
            fail("Please enter a valid phone number.");
        }
        if ($address == "") {
            fail("Please enter your address.");
        }
    }
    if ($role == "Staff" && $position == "") {
        fail("Please enter your position.");
    }
    // Staff and Admin need the access code, so nobody can just pick a higher role
    if ($role != "Customer" && !hash_equals($signupCodes[$role], $code)) {
        fail("The access code is not correct.");
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // the user and their profile are saved together, or not at all
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO Users (username, user_email, user_password, user_role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $email, $hash, $role);
        $stmt->execute();
        $userId = $conn->insert_id;
        $stmt->close();

        if ($role == "Customer") {
            $stmt = $conn->prepare("INSERT INTO Customers (user_id, cust_fullName, cust_phoneNo, cust_address) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $userId, $fullName, $phone, $address);
            $stmt->execute();
            $stmt->close();
        } elseif ($role == "Staff") {
            $stmt = $conn->prepare("INSERT INTO Staffs (user_id, staff_fullName, staff_position) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $userId, $fullName, $position);
            $stmt->execute();
            $stmt->close();
        }
        // Admin has no profile table, the Users row is enough

        $conn->commit();
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        if ($e->getCode() == 1062) { // duplicate entry
            fail("That username or email is already registered.");
        }
        fail("Sign up failed, please try again.");
    }

    $_SESSION['popup'] = ['type' => 'success', 'message' => 'Account created! Please log in.'];
    header("Location: registration/index.php");
    exit();
}

// send the user back to the sign-up form with a pop-up, keeping what they typed (except the password and code)
function fail($message) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => $message];
    $_SESSION['old'] = array_diff_key($_POST, ['password' => '', 'accessCode' => '']);
    header("Location: registration/signup.php");
    exit();
}
?>
