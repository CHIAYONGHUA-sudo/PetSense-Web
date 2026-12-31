<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../registration/index.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

require '../db_connect.php';
require '../includes/back-link.php';
require '../includes/staff-codes.php';

// Back/Cancel and saving return here, e.g. the dashboard or the Manage Users tab the user was on
$backLink = backUrl('manage-users.php');

$positions = staffPositions($conn);

// ?draft=<id> resumes a draft
$draftId = (int) ($_GET['draft'] ?? 0);
$values  = [];
if ($draftId) {
    $stmt = $conn->prepare("
        SELECT draft_fullName AS fullName, draft_phoneNo AS phoneNumber, draft_position AS position,
            draft_email AS email, draft_username AS username
        FROM StaffDrafts WHERE draft_id = ?
    ");
    $stmt->bind_param("i", $draftId);
    $stmt->execute();
    $values = $stmt->get_result()->fetch_assoc() ?? [];
    $stmt->close();
    if (!$values) {
        $draftId = 0; // draft gone, start fresh
    }
}
$conn->close();

$formAction = "save-staff.php";
$returnTo   = "add-staff";
$userId     = 0;
// refill after an error
if (!empty($_SESSION['old'])) {
    $values = $_SESSION['old'];
}
unset($_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="full-height">
    <?php // shared nav bar: PetForm/Pets/Admin menus by role, see includes/customer-nav.php
    $root = '..'; $isGuest = false; $navCurrent = 'admin/manage-users.php';
    include __DIR__ . '/../includes/customer-nav.php'; ?>

    <main class="form-page">
        <div class="card form-card">
            <h1><?= $draftId ? 'Continue Staff Draft' : 'Add Staff Details' ?></h1>
            <?php include '../includes/staff-form.php'; ?>
        </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script></body>
</html>