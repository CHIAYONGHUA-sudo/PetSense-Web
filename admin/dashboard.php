<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../registration/index.php");
    exit();
}

require '../db_connect.php';

// returns a single value (COUNT, SUM, ...)
function getNumber($conn, $sql, $params = []) {
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $value = $stmt->get_result()->fetch_row()[0];
    $stmt->close();
    return $value ?? 0;
}

// colour of a status badge
function statusClass($status) {
    if ($status == 'Pending') return 'badge-warning';
    if ($status == 'Cancelled') return 'badge-danger';
    return 'badge-success'; // Confirmed, Completed
}

$today      = date('Y-m-d');
$tomorrow   = date('Y-m-d', strtotime('+1 day'));
$monthStart = date('Y-m-01');

// stat boxes
$totalUsers  = getNumber($conn, "SELECT COUNT(*) FROM Users");
$newUsers    = getNumber($conn, "SELECT COUNT(*) FROM Users WHERE created_at >= ?", [$monthStart]);
$todayCount  = getNumber($conn, "SELECT COUNT(*) FROM Appointments WHERE appt_date >= ? AND appt_date < ? AND appt_status <> 'Cancelled'", [$today, $tomorrow]);
$incomeMonth = getNumber($conn, "SELECT SUM(paid_amount) FROM Payments WHERE payment_status <> 'Refunded' AND payment_date >= ?", [$monthStart]);
$totalAppts  = getNumber($conn, "SELECT COUNT(*) FROM Appointments");

// staff: on leave today + OT this month
$doctorCount  = getNumber($conn, "SELECT COUNT(*) FROM Doctors");
$staffCount   = getNumber($conn, "SELECT COUNT(*) FROM Staffs");
$activeStaff  = $doctorCount + $staffCount;
$onEL         = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffLeaves WHERE leave_type = 'EL' AND ? BETWEEN leave_start AND leave_end", [$today]);
$onAL         = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffLeaves WHERE leave_type = 'AL' AND ? BETWEEN leave_start AND leave_end", [$today]);
$workingToday = $activeStaff - $onEL - $onAL;
$otHours      = getNumber($conn, "SELECT SUM(ot_hours) FROM StaffOvertimes WHERE ot_date >= ?", [$monthStart]);
$otPeople     = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffOvertimes WHERE ot_date >= ?", [$monthStart]);

// needs attention
$awaitingApproval = getNumber($conn, "SELECT COUNT(*) FROM Users WHERE user_approved = 0");
$paymentsToChase  = getNumber($conn, "SELECT COUNT(*) FROM Payments WHERE payment_status IN ('Pending', 'Failed')");
$amountToChase    = getNumber($conn, "SELECT SUM(cost - paid_amount) FROM Payments WHERE payment_status IN ('Pending', 'Failed')");
$formsPending     = getNumber($conn, "SELECT COUNT(*) FROM Appointments WHERE appt_status = 'Pending'");
$draftCount       = getNumber($conn, "SELECT COUNT(*) FROM StaffDrafts");
$nothingWaiting   = ($awaitingApproval + $paymentsToChase + $formsPending + $draftCount) == 0;

// today's appointments, first 5
$stmt = $conn->prepare("
    SELECT a.appt_id, a.appt_date, a.appt_serviceType, a.appt_status, p.pet_name, d.doctor_fullName
    FROM Appointments a
    JOIN Pets p ON p.pet_id = a.pet_id
    LEFT JOIN Doctors d ON d.doctor_id = a.doctor_id
    WHERE a.appt_date >= ? AND a.appt_date < ? AND a.appt_status <> 'Cancelled'
    ORDER BY a.appt_date
    LIMIT 5
");
$stmt->bind_param("ss", $today, $tomorrow);
$stmt->execute();
$todayAppts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// income, last 3 months
$months = [];
for ($i = 2; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("first day of -$i month"));
    $end   = date('Y-m-01', strtotime("$start +1 month"));
    $months[] = [
        'label'    => date('M Y', strtotime($start)),
        'visits'   => getNumber($conn, "SELECT COUNT(*) FROM Appointments WHERE appt_status = 'Completed' AND appt_date >= ? AND appt_date < ?", [$start, $end]),
        'newUsers' => getNumber($conn, "SELECT COUNT(*) FROM Users WHERE created_at >= ? AND created_at < ?", [$start, $end]),
        'income'   => getNumber($conn, "SELECT SUM(paid_amount) FROM Payments WHERE payment_status <> 'Refunded' AND payment_date >= ? AND payment_date < ?", [$start, $end]),
    ];
}

$conn->close();

// greeting by time of day
$hour = date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

// Export Report: everything on this page as [section, item, value]
$report = [
    ['Overview', 'Total registered users', $totalUsers],
    ['Overview', 'New users this month', $newUsers],
    ['Overview', 'Appointments today', $todayCount],
    ['Overview', 'Income this month (RM)', number_format($incomeMonth, 2, '.', '')],
    ['Needs attention', 'Sign-ups waiting for approval', $awaitingApproval],
    ['Needs attention', 'Payments to follow up', $paymentsToChase],
    ['Needs attention', 'Forms awaiting confirmation', $formsPending],
    ['Needs attention', 'Staff profile drafts', $draftCount],
    ['Staff status', 'Doctors', $doctorCount],
    ['Staff status', 'Other staff', $staffCount],
    ['Staff status', 'Working today', $workingToday],
    ['Staff status', 'On emergency leave (EL) today', $onEL],
    ['Staff status', 'On annual leave (AL) today', $onAL],
    ['Staff status', 'Overtime hours this month', $otHours],
    ['Staff status', 'Staff with overtime this month', $otPeople],
];
foreach ($months as $month) {
    $report[] = [$month['label'], 'Completed visits', $month['visits']];
    $report[] = [$month['label'], 'New users', $month['newUsers']];
    $report[] = [$month['label'], 'Income (RM)', number_format($month['income'], 2, '.', '')];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard (Admin)</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>

<body>
    <?php // shared nav bar, see includes/customer-nav.php
    $root = '..'; $isGuest = false; $navCurrent = '';
    include __DIR__ . '/../includes/customer-nav.php'; ?>

    <main class="adm">
        <div class="adm-head">
            <div>
                <h1><?= $greeting ?>, <?= htmlspecialchars($_SESSION['username']) ?></h1>
                <p><?= date('l, j F Y') ?></p>
            </div>
            <!-- Excel file of every figure on this page, see js/table-export.js -->
            <button type="button" class="btn btn-secondary" data-export-table="report-table" data-export-name="Dashboard Report">Export Report</button>
        </div>

        <!-- stat boxes -->
        <div class="adm-stats">
            <div class="info-box adm-stat">
                <span>Appointments today</span>
                <strong><?= $todayCount ?></strong>
            </div>
            <div class="info-box adm-stat">
                <span>Income this month</span>
                <strong>RM <?= number_format($incomeMonth, 2) ?></strong>
            </div>
            <div class="info-box adm-stat">
                <span>Registered users</span>
                <strong><?= $totalUsers ?></strong>
                <small>+<?= $newUsers ?> this month</small>
            </div>
            <div class="info-box adm-stat">
                <span>Staff working today</span>
                <strong><?= $workingToday ?> of <?= $activeStaff ?></strong>
            </div>
        </div>

        <!-- quick options: the pages an admin opens most; the orange number is how many things are waiting there -->
        <div class="adm-quick">
            <a href="add-staff.php" class="btn">Add Staff</a>
            <a href="../view/view-customer.php" class="btn">Add Customer</a>
            <a href="manage-users.php" class="btn">Manage Users
                <?php if ($awaitingApproval > 0): ?><span class="adm-badge"><?= $awaitingApproval ?></span><?php endif; ?>
            </a>
            <a href="../view/appoinment/view_appoinments.php" class="btn">Appointments
                <?php if ($todayCount > 0): ?><span class="adm-badge"><?= $todayCount ?></span><?php endif; ?>
            </a>
            <a href="payments/payment-sheet.php" class="btn">Payments
                <?php if ($paymentsToChase > 0): ?><span class="adm-badge"><?= $paymentsToChase ?></span><?php endif; ?>
            </a>
            <a href="../pets/dashboard.php" class="btn">Manage Pets</a>
        </div>

        <div class="adm-grid">
            <!-- left column -->
            <div class="adm-col">
                <div class="info-box">
                    <h2>Today's Appointments</h2>
                    <?php if (!$todayAppts): ?>
                        <p>No appointments today.</p>
                    <?php else: ?>
                        <table class="dash-table">
                            <thead><tr><th>Time</th><th>Pet</th><th>Service</th><th>Doctor</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($todayAppts as $appt): ?>
                                <tr>
                                    <td><?= date('g:i A', strtotime($appt['appt_date'])) ?></td>
                                    <td><?= htmlspecialchars($appt['pet_name']) ?></td>
                                    <td><?= htmlspecialchars($appt['appt_serviceType']) ?></td>
                                    <td><?= htmlspecialchars($appt['doctor_fullName'] ?? '-') ?></td>
                                    <td><span class="badge <?= statusClass($appt['appt_status']) ?>"><?= $appt['appt_status'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    <p class="adm-link"><a href="../view/appoinment/view_appoinments.php">View all appointments &rarr;</a></p>
                </div>

                <div class="info-box">
                    <h2>Monthly Income</h2>
                    <table class="dash-table" id="income-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Visits</th>
                                <th>New Users</th>
                                <th data-export-value="Income (RM)">Income</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($months as $month): ?>
                                <tr>
                                    <td><?= $month['label'] ?></td>
                                    <td class="num"><?= $month['visits'] ?></td>
                                    <td class="num"><?= $month['newUsers'] ?></td>
                                    <td class="num" data-export-value="<?= number_format($month['income'], 2, '.', '') ?>">RM <?= number_format($month['income'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="adm-link">
                        <button type="button" class="btn btn-small btn-secondary" data-export-table="income-table" data-export-name="Monthly Income">Export Income</button>
                    </p>
                </div>
            </div>

            <!-- right column -->
            <div class="adm-col">
                <div class="info-box">
                    <h2>Needs Attention</h2>
                    <?php if ($nothingWaiting): ?>
                        <p>All caught up, nothing is waiting for you.</p>
                    <?php else: ?>
                        <ul class="adm-list">
                            <?php if ($awaitingApproval > 0): ?>
                                <li><span class="adm-badge"><?= $awaitingApproval ?></span> sign-ups waiting for approval <a href="manage-users.php?view=users">Review</a></li>
                            <?php endif; ?>
                            <?php if ($paymentsToChase > 0): ?>
                                <li><span class="adm-badge"><?= $paymentsToChase ?></span> payments to follow up (RM <?= number_format($amountToChase, 2) ?>) <a href="payments/payment-sheet.php">Open</a></li>
                            <?php endif; ?>
                            <?php if ($formsPending > 0): ?>
                                <li><span class="adm-badge"><?= $formsPending ?></span> forms awaiting confirmation <a href="../form/staff/Staff_submitted_forms.php">Open</a></li>
                            <?php endif; ?>
                            <?php if ($draftCount > 0): ?>
                                <li><span class="adm-badge"><?= $draftCount ?></span> staff profiles saved as drafts <a href="manage-users.php">Finish</a></li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="info-box">
                    <h2>Staff Status</h2>
                    <ul>
                        <li><strong>Working today</strong>: <?= $workingToday ?> of <?= $activeStaff ?> (<?= $doctorCount ?> <?= $doctorCount == 1 ? 'doctor' : 'doctors' ?>, <?= $staffCount ?> staff)</li>
                        <li><strong>Emergency leave (EL)</strong>: <?= $onEL ?></li>
                        <li><strong>Annual leave (AL)</strong>: <?= $onAL ?></li>
                        <li><strong>Overtime (OT) this month</strong>: <?= $otHours ?> hours by <?= $otPeople ?> staff</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- never shown, only read by Export Report -->
        <table id="report-table" hidden>
            <thead><tr><th>Section</th><th>Item</th><th>Value</th></tr></thead>
            <tbody>
                <?php foreach ($report as $row): ?>
                    <tr><td><?= $row[0] ?></td><td><?= $row[1] ?></td><td><?= $row[2] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
    <script src="../js/table-export.js?v=<?= filemtime(__DIR__ . '/../js/table-export.js') ?>"></script>
</body>
</html>
