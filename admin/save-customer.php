<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php?view=users");
    exit();
}

require '../db_connect.php';
<<<<<<< Updated upstream
require '../includes/back-link.php';
=======
>>>>>>> Stashed changes

$userId   = (int) ($_POST['userId'] ?? 0); // 0 = new
$fullName = trim($_POST['fullName'] ?? '');
$phone    = trim($_POST['phoneNumber'] ?? '');
$address  = trim($_POST['address'] ?? '');
$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// server-side checks
if ($fullName == "" || $address == "" || $username == "") {
    fail("Please fill in every field.");
}
if (!preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
    fail("Please enter a valid phone number.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail("Please enter a valid email address.");
}
// required for new customers; blank keeps the old one when editing
if (($userId == 0 || $password != "") && strlen($password) < 8) {
    fail("Password must be at least 8 characters.");
}

$conn->begin_transaction();
try {
    if ($userId == 0) {
        // added by an admin, so already verified and approved
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO Users (username, user_email, user_password, user_role, user_emailVerified, user_approved) VALUES (?, ?, ?, 'Customer', 1, 1)");
        $stmt->bind_param("sss", $username, $email, $hash);
        $stmt->execute();
        $userId = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO Customers (user_id, cust_fullName, cust_phoneNo, cust_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $userId, $fullName, $phone, $address);
        $stmt->execute();
        $customerId = $conn->insert_id;
        $stmt->close();
        $message = sprintf("Customer profile created for %s (CST-%02d).", $fullName, $customerId);
    } else {
        // the JOIN limits this to customers
        $stmt = $conn->prepare("
            UPDATE Users u JOIN Customers c ON c.user_id = u.user_id
            SET u.username = ?, u.user_email = ?, c.cust_fullName = ?, c.cust_phoneNo = ?, c.cust_address = ?
            WHERE u.user_id = ?
        ");
        $stmt->bind_param("sssssi", $username, $email, $fullName, $phone, $address, $userId);
        $stmt->execute();
        $stmt->close();

        if ($password != "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE Users SET user_password = ? WHERE user_id = ? AND user_id IN (SELECT user_id FROM Customers)");
            $stmt->bind_param("si", $hash, $userId);
            $stmt->execute();
            $stmt->close();
        }

        // customer ID, e.g. CST-03
        $stmt = $conn->prepare("SELECT CONCAT('CST-', LPAD(customer_id, 2, '0')) FROM Customers WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $customerCode = $stmt->get_result()->fetch_row()[0] ?? "customer #$userId";
        $stmt->close();
        $message = "Changes to $customerCode saved.";
    }
    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ($e->getCode() == 1062) { // duplicate entry
        fail("That username or email is already used by another account.");
    }
    fail("Saving failed, please try again.");
}

$_SESSION['popup'] = ['type' => 'success', 'message' => $message];
<<<<<<< Updated upstream
header("Location: " . backUrl("manage-users.php?view=users")); // where the user came from
=======
header("Location: manage-users.php?view=users");
>>>>>>> Stashed changes
exit();

// back to the form, keep input (minus password)
function fail($message) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => $message];
<<<<<<< Updated upstream
    $_SESSION['old'] = array_diff_key($_POST, ['password' => '', 'csrf' => '', 'back' => '']);
    $query = [];
    if ((int) ($_POST['userId'] ?? 0)) $query['id'] = (int) $_POST['userId'];
    // keep where Back should go
    $back = safeBackUrl($_POST['back'] ?? '');
    if ($back !== null) $query['back'] = $back;
    header("Location: ../view/view-customer.php" . ($query ? '?' . http_build_query($query) : ''));
=======
    $_SESSION['old'] = array_diff_key($_POST, ['password' => '', 'csrf' => '']);
    $userId = (int) ($_POST['userId'] ?? 0);
    header("Location: ../view/view-customer.php" . ($userId ? "?id=$userId" : ""));
>>>>>>> Stashed changes
    exit();
}
?>
