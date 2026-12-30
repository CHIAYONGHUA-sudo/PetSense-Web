<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../../registration/index.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

require '../../db_connect.php';
require '../../includes/back-link.php';
require '../../includes/staff-codes.php';

// ?id=<user_id> to edit, otherwise add
$userId = (int) ($_GET['id'] ?? 0);
$values = [];
$notFound = false;

if ($userId) {
    $stmt = $conn->prepare("
        SELECT s.staff_fullName AS fullName, s.staff_phoneNo AS phoneNumber, s.staff_position AS position,
            u.user_email AS email, u.username
        FROM Staffs s JOIN Users u ON u.user_id = s.user_id
        WHERE s.user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $values = $stmt->get_result()->fetch_assoc() ?? [];
    $stmt->close();
    $notFound = !$values; // doctors have no Staffs row
}

$positions = staffPositions($conn);
$conn->close();

// refill after an error
if (!empty($_SESSION['old'])) {
    $values = $_SESSION['old'];
}
unset($_SESSION['old']);

$formAction = "../../admin/save-staff.php";
$returnTo   = "view-staff";
// Back/Cancel and saving return to the page the user came from, e.g. the same Manage Users tab
$backLink = backUrl("../../admin/manage-users.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $userId ? 'View Staff' : 'Add Staff' ?></title>
    <link rel="stylesheet" href="../../css/style.css?v=<?= filemtime(__DIR__ . '/../../css/style.css') ?>">
</head>
<body class="full-height">
    <?php // shared nav bar: PetForm/Pets/Admin menus by role, see includes/customer-nav.php
    $root = '../..'; $isGuest = false; $navCurrent = 'admin/manage-users.php';
    include __DIR__ . '/../../includes/customer-nav.php'; ?>

    <main class="form-page">
        <div class="card form-card">
            <?php if ($notFound): ?>
                <h1>Staff Not Found</h1>
                <p>There is no staff profile for this account. Doctors can't be edited here yet.</p>
                <a href="<?= htmlspecialchars($backLink) ?>" class="btn">Back</a>
            <?php else: ?>
                <h1><?= $userId ? 'Staff Details' : 'Add Staff Details' ?></h1>
                <?php include '../../includes/staff-form.php'; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include '../../includes/popup.php'; ?>
    <script src="../../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../../js/dropdown.js') ?>"></script></body>
</html>
