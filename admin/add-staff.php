<?php
session_start();

// only a logged-in Admin may see this page
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../registration/index.php");
    exit();
}

// token for the form, so other sites can't submit it
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

require '../db_connect.php';

$positions = array_column($conn->query("SELECT DISTINCT staff_position FROM Staffs ORDER BY staff_position")->fetch_all(), 0);

// ?draft=<draft_id> continues a saved draft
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
        $draftId = 0; // deleted or never existed: start a new profile instead
    }
}
$conn->close();

$formAction = "save-staff.php";
$returnTo   = "add-staff";
$userId     = 0;
// after an error, show what was typed instead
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
    <nav class="nav-bar">
        <a href="dashboard.php" class="nav-brand">PetSense</a>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">PetForm</button>
            <div class="dropbox-menu">
                <a href="../form/overview.php">Overview</a>
                <a href="../form/submit.php">Submit a Form</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">My Pets</button>
            <div class="dropbox-menu">
                <a href="../pets/register-pet.php">Register a Pet</a>
                <a href="../pets/overview.php">Overview</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">Support</button>
            <div class="dropbox-menu">
                <a href="../support/contact.php">Contact Us</a>
                <a href="../support/faq.php">FAQ</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle nav-bar-highlight" aria-expanded="false">Admin</button>
            <div class="dropbox-menu">
                <a href="manage-users.php" aria-current="page">Manage Users</a>
                <a href="appointments.php">Appointments</a>
                <a href="payments/payment-sheet.php">Payments</a>
            </div>
        </div>

        <div class="dropbox profile">
            <button type="button" class="dropbox-toggle" aria-expanded="false" aria-label="Profile">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zm0 14a8 8 0 0 1-6.2-2.95C7.2 15.3 9.5 14.5 12 14.5s4.8.8 6.2 2.55A8 8 0 0 1 12 20z"/>
                </svg>
            </button>
            <div class="dropbox-menu">
                <a href="../user/settings.php">Settings</a>
                <a href="../logout.php">Log Out</a>
            </div>
        </div>
    </nav>

    <main class="form-page">
        <div class="card form-card">
            <h1><?= $draftId ? 'Continue Staff Draft' : 'Add Staff Details' ?></h1>
            <!-- the same form is used on view/admin/view-staff.php -->
            <?php include '../includes/staff-form.php'; ?>
        </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script></body>
</html>