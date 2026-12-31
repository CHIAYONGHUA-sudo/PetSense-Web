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
require '../includes/id-codes.php';

// ?id=<user_id> to edit, otherwise add
$userId = (int) ($_GET['id'] ?? 0);
$values = [];
$notFound = false;
$customerCode = '';

if ($userId) {
    $stmt = $conn->prepare("
        SELECT c.cust_fullName AS fullName, c.cust_phoneNo AS phoneNumber, c.cust_address AS address,
            u.user_email AS email, u.username, " . idCodeSql('CST', 'c.customer_id') . " AS code
        FROM Customers c JOIN Users u ON u.user_id = c.user_id
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $values = $stmt->get_result()->fetch_assoc() ?? [];
    $stmt->close();
    $notFound = !$values;
    $customerCode = $values['code'] ?? '';
}
$conn->close();

// refill after an error
if (!empty($_SESSION['old'])) {
    $values = $_SESSION['old'];
}
unset($_SESSION['old']);

$formAction = "../admin/save-customer.php";
// Back/Cancel and saving return to the page the user came from, e.g. the same Manage Users tab
$backLink = backUrl("../admin/manage-users.php?view=users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $userId ? 'View Customer' : 'Add Customer' ?></title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="full-height">
    <?php // shared nav bar: PetForm/Pets/Admin menus by role, see includes/customer-nav.php
    $root = '..'; $isGuest = false; $navCurrent = 'admin/manage-users.php';
    include __DIR__ . '/../includes/customer-nav.php'; ?>

    <main class="form-page">
        <div class="card form-card">
            <?php if ($notFound): ?>
                <h1>Customer Not Found</h1>
                <p>There is no customer profile for this account.</p>
                <a href="<?= htmlspecialchars($backLink) ?>" class="btn">Back</a>
            <?php else: ?>
                <h1><?= $userId ? "Customer Details ($customerCode)" : 'Add Customer Details' ?></h1>
                <?php include '../includes/customer-form.php'; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
</body>
</html>
