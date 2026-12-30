<?php
// saves user/settings.php for the logged-in user
// only what their role may change is read from the form; read-only details (staff position, doctor licence...) are never updated here
require '../includes/auth.php';
requireRole(['Customer', 'Staff', 'Doctor', 'Admin'], '..');
require '../db_connect.php';
require '../includes/back-link.php';

if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    fail("That form has expired. Please try again.");
}

$stmt = $conn->prepare("
    SELECT u.user_id, u.username, u.user_email, u.user_password,
           c.customer_id, c.cust_fullName, c.cust_phoneNo, c.cust_address,
           s.staff_id, s.staff_phoneNo
    FROM Users u
    LEFT JOIN Customers c ON c.user_id = u.user_id
    LEFT JOIN Staffs s    ON s.user_id = u.user_id
    WHERE u.username = ?
");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    session_destroy();
    header("Location: ../registration/index.php");
    exit();
}

$isCustomer = $user['customer_id'] !== null;
$isStaff    = $user['staff_id'] !== null;

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phoneNumber'] ?? '');
$fullName = trim($_POST['fullName'] ?? '');
$address  = trim($_POST['address'] ?? '');
$current  = $_POST['currentPassword'] ?? '';
$new      = $_POST['newPassword'] ?? '';
$confirm  = $_POST['confirmPassword'] ?? '';

// server-side checks, same rules as sign-up and the admin forms
if ($username == "") {
    fail("Please enter a username.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail("Please enter a valid email address.");
}
if ($isCustomer) {
    if ($fullName == "" || $address == "") {
        fail("Please fill in your name and address.");
    }
    if (!preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
        fail("Please enter a valid phone number.");
    }
}
if ($isStaff && $phone != "" && !preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
    fail("Please enter a valid phone number.");
}
$changePassword = $current != "" || $new != "" || $confirm != "";
if ($changePassword) {
    if (!password_verify($current, $user['user_password'])) {
        fail("Your current password is incorrect.");
    }
    if (strlen($new) < 8) {
        fail("New password must be at least 8 characters.");
    }
    if ($new !== $confirm) {
        fail("The new passwords don't match.");
    }
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare("UPDATE Users SET username = ?, user_email = ? WHERE user_id = ?");
    $stmt->bind_param("ssi", $username, $email, $user['user_id']);
    $stmt->execute();
    $stmt->close();

    if ($changePassword) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE Users SET user_password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hash, $user['user_id']);
        $stmt->execute();
        $stmt->close();
    }

    if ($isCustomer) {
        $stmt = $conn->prepare("UPDATE Customers SET cust_fullName = ?, cust_phoneNo = ?, cust_address = ? WHERE customer_id = ?");
        $stmt->bind_param("sssi", $fullName, $phone, $address, $user['customer_id']);
        $stmt->execute();
        $stmt->close();
    }
    if ($isStaff) {
        // only the phone number: name, position and staff ID are the admin's to change
        $staffPhone = $phone == "" ? null : $phone;
        $stmt = $conn->prepare("UPDATE Staffs SET staff_phoneNo = ? WHERE staff_id = ?");
        $stmt->bind_param("si", $staffPhone, $user['staff_id']);
        $stmt->execute();
        $stmt->close();
    }
    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ($e->getCode() == 1062) { // duplicate entry
        fail("That username or email is already used by another account.");
    }
    fail("Saving failed, please try again.");
}

$_SESSION['username'] = $username; // the session finds the account by username
$_SESSION['popup'] = ['type' => 'success', 'message' => $changePassword ? "Settings and password saved." : "Settings saved."];
goBack();

// back to the settings page; keeps what was typed (never passwords) and where its Back button goes
function fail($message) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => $message];
    $_SESSION['old'] = array_intersect_key($_POST, array_flip(['username', 'email', 'phoneNumber', 'fullName', 'address']));
    goBack();
}

function goBack() {
    $back = safeBackUrl($_POST['back'] ?? '');
    header("Location: settings.php" . ($back !== null ? '?' . http_build_query(['back' => $back]) : ''));
    exit();
}
?>
