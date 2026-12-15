<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../../registration/index.php");
    exit();
}

require '../../db_connect.php';

// payment -> appointment -> pet -> customer -> user (for the email)
$result = $conn->query("
    SELECT p.payment_id, CONCAT('CST-', LPAD(c.customer_id, 2, '0')) AS customer_code, u.user_email,
        p.cost, p.paid_amount, p.payment_date, p.payment_status
    FROM Payments p
    JOIN Appointments a ON a.appt_id = p.appt_id
    JOIN Pets pe        ON pe.pet_id = a.pet_id
    JOIN Customers c    ON c.customer_id = pe.customer_id
    JOIN Users u        ON u.user_id = c.user_id
    ORDER BY p.payment_id DESC
");
$paymentRows = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();

// badge colour per status
$statusBadges = [
    'Pending'  => 'badge-warning',
    'Complete' => 'badge-success',
    'Failed'   => 'badge-danger',
    'Refunded' => '',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments</title>
    <link rel="stylesheet" href="../../css/style.css?v=<?= filemtime(__DIR__ . '/../../css/style.css') ?>">
</head>
<body class="full-height">
    <nav class="nav-bar">
        <a href="../dashboard.php" class="nav-brand">PetSense</a>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">PetForm</button>
            <div class="dropbox-menu">
                <a href="../../form/overview.php">Overview</a>
                <a href="../../form/submit.php">Submit a Form</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">My Pets</button>
            <div class="dropbox-menu">
                <a href="../../pets/register-pet.php">Register a Pet</a>
                <a href="../../pets/overview.php">Overview</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle" aria-expanded="false">Support</button>
            <div class="dropbox-menu">
                <a href="../../support/contact.php">Contact Us</a>
                <a href="../../support/faq.php">FAQ</a>
            </div>
        </div>
        <div class="dropbox">
            <button type="button" class="dropbox-toggle nav-bar-highlight" aria-expanded="false">Admin</button>
            <div class="dropbox-menu">
                <a href="../manage-users.php">Manage Users</a>
                <a href="../appointments.php">Appointments</a>
                <a href="payment-sheet.php" class="drop-box-highlighted" aria-current="page">Payments</a>
            </div>
        </div>

        <div class="dropbox profile">
            <button type="button" class="dropbox-toggle" aria-expanded="false" aria-label="Profile">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zm0 14a8 8 0 0 1-6.2-2.95C7.2 15.3 9.5 14.5 12 14.5s4.8.8 6.2 2.55A8 8 0 0 1 12 20z"/>
                </svg>
            </button>
            <div class="dropbox-menu">
                <a href="../../user/settings.php">Settings</a>
                <a href="../../logout.php">Log Out</a>
            </div>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <h1>Payments</h1>
        </div>

        <div class="row">
            <div class="filter-bar" data-filter-table="payment-list">
                <input type="text" list="payment-customer-options" data-col="0" placeholder="Customer ID" aria-label="Filter by customer ID">
                <datalist id="payment-customer-options"></datalist>
                <input type="text" list="payment-email-options" data-col="1" placeholder="Email" aria-label="Filter by email">
                <datalist id="payment-email-options"></datalist>
                <select data-col="5" aria-label="Filter by status">
                    <option value="">All statuses</option>
                </select>
                <button type="button" class="btn btn-small filter-clear">Clear</button>
            </div>

            <div class="export">
                <!-- downloads the rows currently shown (after filters) as an .xlsx, columns sized to fit -->
                <button type="button" class="btn btn-small" data-export-table="payment-list" data-export-name="Payments">Export to Excel</button>
            </div>
        </div>

        <div class="table-scroll">
            <table class="dash-table table-fixed" id="payment-list">
                <colgroup>
                    <col style="width: 8em;">   <!-- Customer ID -->
                    <col>                       <!-- Email -->
                    <col style="width: 9em;">   <!-- Fee -->
                    <col style="width: 9em;">   <!-- Paid Amount -->
                    <col style="width: 9em;">   <!-- Paid Date -->
                    <col style="width: 9em;">   <!-- Status -->
                </colgroup>
                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Email</th>
                        <th class="num">Fee (RM)</th>
                        <th class="num">Paid Amount (RM)</th>
                        <th>Paid Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paymentRows as $row): ?>
                        <tr>
                            <td><?= $row['customer_code'] ?></td>
                            <!-- click to copy; js/popup.js shows the pop-up -->
                            <td data-filter-value="<?= htmlspecialchars($row['user_email']) ?>">
                                <button type="button" class="copy-text" data-copy="<?= htmlspecialchars($row['user_email']) ?>" title="Click to copy"><?= htmlspecialchars($row['user_email']) ?></button>
                            </td>
                            <td class="num"><?= number_format($row['cost'], 2) ?></td>
                            <td class="num"><?= number_format($row['paid_amount'], 2) ?></td>
                            <!-- blank until something is paid -->
                            <td><?= $row['payment_date'] ? date('d M Y', strtotime($row['payment_date'])) : '—' ?></td>
                            <td data-filter-value="<?= $row['payment_status'] ?>" style="text-align: center;">
                                <span class="badge <?= $statusBadges[$row['payment_status']] ?? '' ?>"><?= $row['payment_status'] ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$paymentRows): ?>
                        <tr class="empty-row"><td colspan="6">No payments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include '../../includes/popup.php'; ?>
    <script src="../../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../../js/dropdown.js') ?>"></script>
    <script src="../../js/table-filter.js?v=<?= filemtime(__DIR__ . '/../../js/table-filter.js') ?>"></script>
    <script src="../../js/popup.js?v=<?= filemtime(__DIR__ . '/../../js/popup.js') ?>"></script>
    <script src="../../js/table-export.js?v=<?= filemtime(__DIR__ . '/../../js/table-export.js') ?>"></script>
</body>
</html>
