<?php
session_start();

// only a logged-in Admin may add or change staff, and only from the staff form
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php");
    exit();
}

require '../db_connect.php';

$userId   = (int) ($_POST['userId'] ?? 0); // 0: new staff, otherwise the staff member being edited
$fullName = trim($_POST['fullName'] ?? '');
$phone    = trim($_POST['phoneNumber'] ?? '');
$position = trim($_POST['position'] ?? '');
$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$draftId  = (int) ($_POST['draftId'] ?? 0); // the draft being continued, if any

// "Draft Staff Profile": save whatever is typed so far (never the password) and go back to the table
if (($_POST['action'] ?? '') == 'draft' && $userId == 0) {
    if ($fullName . $phone . $position . $email . $username == "") {
        fail("Type at least one detail before saving a draft.");
    }
    if ($draftId) {
        $stmt = $conn->prepare("UPDATE StaffDrafts SET draft_fullName = ?, draft_phoneNo = ?, draft_position = ?, draft_email = ?, draft_username = ? WHERE draft_id = ?");
        $stmt->bind_param("sssssi", $fullName, $phone, $position, $email, $username, $draftId);
    } else {
        $stmt = $conn->prepare("INSERT INTO StaffDrafts (draft_fullName, draft_phoneNo, draft_position, draft_email, draft_username) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $fullName, $phone, $position, $email, $username);
    }
    $stmt->execute();
    $stmt->close();
    $_SESSION['popup'] = ['type' => 'success', 'message' => 'Draft saved. You can finish it from the Staff table.'];
    header("Location: manage-users.php");
    exit();
}

// the form checks these too, but the browser can be bypassed
if ($fullName == "" || $position == "" || $username == "") {
    fail("Please fill in every field.");
}
if (!preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
    fail("Please enter a valid phone number.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail("Please enter a valid email address.");
}
// a new staff member needs a password; when editing, blank keeps the current one
if (($userId == 0 || $password != "") && strlen($password) < 8) {
    fail("Password must be at least 8 characters.");
}

$conn->begin_transaction();
try {
    if ($userId == 0) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO Users (username, user_email, user_password, user_role) VALUES (?, ?, ?, 'Staff')");
        $stmt->bind_param("sss", $username, $email, $hash);
        $stmt->execute();
        $userId = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO Staffs (user_id, staff_fullName, staff_position, staff_phoneNo) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $userId, $fullName, $position, $phone);
        $stmt->execute();
        $stmt->close();

        // the draft it came from is finished, so it leaves the table
        if ($draftId) {
            $stmt = $conn->prepare("DELETE FROM StaffDrafts WHERE draft_id = ?");
            $stmt->bind_param("i", $draftId);
            $stmt->execute();
            $stmt->close();
        }
        $message = "Staff profile created for $fullName.";
    } else {
        // only staff accounts are edited here (the JOIN skips anyone without a Staffs row)
        $stmt = $conn->prepare("
            UPDATE Users u JOIN Staffs s ON s.user_id = u.user_id
            SET u.username = ?, u.user_email = ?, s.staff_fullName = ?, s.staff_position = ?, s.staff_phoneNo = ?
            WHERE u.user_id = ?
        ");
        $stmt->bind_param("sssssi", $username, $email, $fullName, $position, $phone, $userId);
        $stmt->execute();
        $stmt->close();

        if ($password != "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE Users SET user_password = ? WHERE user_id = ? AND user_id IN (SELECT user_id FROM Staffs)");
            $stmt->bind_param("si", $hash, $userId);
            $stmt->execute();
            $stmt->close();
        }
        // the staff ID as the Staff table shows it, e.g. STF-02 (variable names are case-sensitive: $userId, not $userID)
        $stmt = $conn->prepare("SELECT CONCAT('STF-', LPAD(staff_id, 2, '0')) FROM Staffs WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $staffCode = $stmt->get_result()->fetch_row()[0] ?? "staff #$userId";
        $stmt->close();
        $message = "Changes to $staffCode saved.";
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
header("Location: manage-users.php");
exit();

// back to the form with a pop-up, keeping what was typed (except the password)
function fail($message) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => $message];
    $_SESSION['old'] = array_diff_key($_POST, ['password' => '', 'csrf' => '']);
    $userId  = (int) ($_POST['userId'] ?? 0);
    $draftId = (int) ($_POST['draftId'] ?? 0);
    header("Location: " . (($_POST['returnTo'] ?? '') == 'view-staff'
        ? "../view/admin/view-staff.php" . ($userId ? "?id=$userId" : "")
        : "add-staff.php" . ($draftId ? "?draft=$draftId" : "")));
    exit();
}
?>
