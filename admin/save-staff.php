<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php");
    exit();
}

require '../db_connect.php';
require '../includes/staff-codes.php';
require '../includes/back-link.php';

$userId   = (int) ($_POST['userId'] ?? 0); // 0 = new
$fullName = trim($_POST['fullName'] ?? '');
$phone    = trim($_POST['phoneNumber'] ?? '');
$position = trim($_POST['position'] ?? '');
$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$draftId  = (int) ($_POST['draftId'] ?? 0); // 0 = not from a draft

// typed in other capitals, e.g. "nurse": use the spelling already in the list
foreach (staffPositions($conn) as $known) {
    if (strcasecmp($known, $position) == 0) $position = $known;
}

// new doctors only: they go in the Doctors table, which has these instead of a phone number
$isNewDoctor    = $userId == 0 && isDoctorPosition($position);
$specialization = trim($_POST['specialization'] ?? '');
$licenseNo      = trim($_POST['licenseNo'] ?? '');

// save as draft (no password) and go back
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
    $message = 'Draft saved. You can finish it from the Staff table.';
    if ($isNewDoctor && $specialization . $licenseNo != "") {
        $message .= " The specialization and licence no. aren't kept in drafts, so type them again then.";
    }
    $_SESSION['popup'] = ['type' => 'success', 'message' => $message];
    header("Location: " . backUrl("manage-users.php"));
    exit();
}

// server-side checks
if ($fullName == "" || $position == "" || $username == "") {
    fail("Please fill in every field.");
}
if ($isNewDoctor) {
    if ($specialization == "" || $licenseNo == "") {
        fail("Please enter the doctor's specialization and licence number.");
    }
} elseif (!preg_match('/^\+?[0-9 \-]{7,19}$/', $phone)) {
    fail("Please enter a valid phone number.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail("Please enter a valid email address.");
}
// required for new staff; blank keeps the old one when editing
if (($userId == 0 || $password != "") && strlen($password) < 8) {
    fail("Password must be at least 8 characters.");
}

$conn->begin_transaction();
try {
    if ($userId == 0) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = $isNewDoctor ? 'Doctor' : 'Staff';
        $stmt = $conn->prepare("INSERT INTO Users (username, user_email, user_password, user_role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $email, $hash, $role);
        $stmt->execute();
        $userId = $conn->insert_id;
        $stmt->close();

        if ($isNewDoctor) {
            $stmt = $conn->prepare("INSERT INTO Doctors (user_id, doctor_fullName, doctor_specialization, doctor_licenseNo) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $userId, $fullName, $specialization, $licenseNo);
            $stmt->execute();
            $staffCode = idCode('DOC', $conn->insert_id);
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO Staffs (user_id, staff_fullName, staff_position, staff_phoneNo) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $userId, $fullName, $position, $phone);
            $stmt->execute();
            $staffCode = assignStaffCode($conn, $conn->insert_id, $position);
            $stmt->close();
        }

        // draft is done, remove it
        if ($draftId) {
            $stmt = $conn->prepare("DELETE FROM StaffDrafts WHERE draft_id = ?");
            $stmt->bind_param("i", $draftId);
            $stmt->execute();
            $stmt->close();
        }
        $message = "Staff profile created for $fullName ($staffCode).";
    } else {
        // position before the edit, to see if the staff ID needs a new prefix
        $stmt = $conn->prepare("SELECT staff_id, staff_position, staff_code FROM Staffs WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $before = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (isDoctorPosition($position) && !isDoctorPosition($before['staff_position'] ?? '')) {
            $conn->rollback();
            fail("Staff can't be changed into a doctor here. Add them as a new doctor instead.");
        }

        // the JOIN limits this to staff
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
        // staff ID, e.g. RSP-002; a new position gets the next ID for that position
        $staffCode = $before['staff_code'] ?? "staff #$userId";
        if ($before && (!$before['staff_code'] || staffCodePrefix($position) != staffCodePrefix($before['staff_position']))) {
            $staffCode = assignStaffCode($conn, $before['staff_id'], $position);
            $message = "Changes saved. New staff ID: $staffCode.";
        } else {
            $message = "Changes to $staffCode saved.";
        }
    }
    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ($e->getCode() == 1062) { // duplicate entry
        fail(str_contains($e->getMessage(), 'doctor_licenseNo')
            ? "That licence number is already used by another doctor."
            : "That username or email is already used by another account.");
    }
    fail("Saving failed, please try again.");
}

$_SESSION['popup'] = ['type' => 'success', 'message' => $message];
header("Location: " . backUrl("manage-users.php")); // where the user came from
exit();

// back to the form, keep input (minus password)
function fail($message) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => $message];
    $_SESSION['old'] = array_diff_key($_POST, ['password' => '', 'csrf' => '', 'back' => '']);
    $query = [];
    if (($_POST['returnTo'] ?? '') == 'view-staff') {
        $page = "../view/admin/view-staff.php";
        if ((int) ($_POST['userId'] ?? 0)) $query['id'] = (int) $_POST['userId'];
    } else {
        $page = "add-staff.php";
        if ((int) ($_POST['draftId'] ?? 0)) $query['draft'] = (int) $_POST['draftId'];
    }
    // keep where Back should go
    $back = safeBackUrl($_POST['back'] ?? '');
    if ($back !== null) $query['back'] = $back;
    header("Location: $page" . ($query ? '?' . http_build_query($query) : ''));
    exit();
}
?>
