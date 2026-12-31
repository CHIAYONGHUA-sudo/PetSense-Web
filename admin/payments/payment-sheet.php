<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../../registration/index.php");
    exit();
}

require '../../db_connect.php';
require '../../includes/id-codes.php';

// display only, for finance to read or export: who paid, how much, and what is still owed
// payment -> appointment -> pet -> customer -> user (for the email)
$result = $conn->query("
    SELECT p.payment_id, " . idCodeSql('CST', 'c.customer_id') . " AS customer_code, c.cust_fullName, u.user_email,
        p.cost, p.paid_amount, IF(p.payment_status = 'Refunded', 0, GREATEST(p.cost - p.paid_amount, 0)) AS balance,
        p.payment_date, p.payment_status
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
    <?php // shared nav bar: PetForm/Pets/Admin menus by role, see includes/customer-nav.php
    $root = '../..'; $isGuest = false; $navCurrent = 'admin/payments/payment-sheet.php';
    include __DIR__ . '/../../includes/customer-nav.php'; ?>

    <main class="container">
        <div class="page-header">
            <h1>Payments</h1>
        </div>

        <div class="row">
            <div class="filter-bar" data-filter-table="payment-list">
                <input type="text" list="payment-customer-options" data-col="0" data-sort="text" placeholder="Customer ID" aria-label="Filter by customer ID">
                <datalist id="payment-customer-options"></datalist>
                <input type="text" list="payment-name-options" data-col="1" placeholder="Customer name" aria-label="Filter by customer name">
                <datalist id="payment-name-options"></datalist>
                <input type="text" list="payment-email-options" data-col="2" placeholder="Email" aria-label="Filter by email">
                <datalist id="payment-email-options"></datalist>
                <select data-col="7" aria-label="Filter by status">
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
                    <col>                       <!-- Customer Name -->
                    <col>                       <!-- Email -->
                    <col style="width: 6em;">   <!-- Fee -->
                    <col style="width: 6em;">   <!-- Paid -->
                    <col style="width: 7.5em;"> <!-- Balance -->
                    <col style="width: 7em;">   <!-- Paid Date -->
                    <col style="width: 7em;">   <!-- Status -->
                </colgroup>
                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Customer Name</th>
                        <th>Email</th>
                        <th class="num">Fee (RM)</th>
                        <th class="num">Paid (RM)</th>
                        <!-- fee minus what's been paid; refunded ones owe nothing -->
                        <th class="num">Balance (RM)</th>
                        <th>Paid Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paymentRows as $row): ?>
                        <tr>
                            <td><?= $row['customer_code'] ?></td>
                            <td><?= htmlspecialchars($row['cust_fullName']) ?></td>
                            <!-- click to copy; js/popup.js shows the pop-up -->
                            <td data-filter-value="<?= htmlspecialchars($row['user_email']) ?>">
                                <button type="button" class="copy-text" data-copy="<?= htmlspecialchars($row['user_email']) ?>" title="Click to copy"><?= htmlspecialchars($row['user_email']) ?></button>
                            </td>
                            <!-- data-export-value: no thousands comma, so Excel can add them up -->
                            <td class="num" data-export-value="<?= $row['cost'] ?>"><?= number_format($row['cost'], 2) ?></td>
                            <td class="num" data-export-value="<?= $row['paid_amount'] ?>"><?= number_format($row['paid_amount'], 2) ?></td>
                            <td class="num" data-export-value="<?= $row['balance'] ?>"><?= number_format($row['balance'], 2) ?></td>
                            <!-- blank until something is paid -->
                            <td><?= $row['payment_date'] ? date('d M Y', strtotime($row['payment_date'])) : '—' ?></td>
                            <td data-filter-value="<?= $row['payment_status'] ?>" style="text-align: center;">
                                <span class="badge <?= $statusBadges[$row['payment_status']] ?? '' ?>"><?= $row['payment_status'] ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$paymentRows): ?>
                        <tr class="empty-row"><td colspan="8">No payments yet.</td></tr>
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
