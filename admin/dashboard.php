<?php
session_start();

// only a logged-in Admin may see this page
if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../registration/index.php");
    exit();
}

require '../db_connect.php';

// runs a query that returns one number, e.g. a COUNT or SUM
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

// numbers for the three boxes
$totalUsers   = getNumber($conn, "SELECT COUNT(*) FROM Users");
$totalAppts   = getNumber($conn, "SELECT COUNT(*) FROM Appointments");
$doctorCount  = getNumber($conn, "SELECT COUNT(*) FROM Doctors");
$staffCount   = getNumber($conn, "SELECT COUNT(*) FROM Staffs");
$activeStaff  = $doctorCount + $staffCount;

// staff status: who is on leave today, and overtime this month
$today        = date('Y-m-d');
$monthStart   = date('Y-m-01');
$onEL         = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffLeaves WHERE leave_type = 'EL' AND ? BETWEEN leave_start AND leave_end", [$today]);
$onAL         = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffLeaves WHERE leave_type = 'AL' AND ? BETWEEN leave_start AND leave_end", [$today]);
$workingToday = $activeStaff - $onEL - $onAL;
$otHours      = getNumber($conn, "SELECT SUM(ot_hours) FROM StaffOvertimes WHERE ot_date >= ?", [$monthStart]);
$otPeople     = getNumber($conn, "SELECT COUNT(DISTINCT user_id) FROM StaffOvertimes WHERE ot_date >= ?", [$monthStart]);

// monthly income table: the last 3 months, oldest first
$months = [];
for ($i = 2; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("first day of -$i month"));
    $end   = date('Y-m-01', strtotime("$start +1 month"));
    $months[] = [
        'label'    => date('M Y', strtotime($start)),
        'visits'   => getNumber($conn, "SELECT COUNT(*) FROM Appointments WHERE appt_status = 'Completed' AND appt_date >= ? AND appt_date < ?", [$start, $end]),
        'newUsers' => getNumber($conn, "SELECT COUNT(*) FROM Users WHERE created_at >= ? AND created_at < ?", [$start, $end]),
        'income'   => getNumber($conn, "SELECT SUM(cost) FROM Payments WHERE payment_status = 'Paid' AND payment_date >= ? AND payment_date < ?", [$start, $end]),
    ];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard (Admin)</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>

<body class="dash-page">
    <!-- each .dropbox opens its menu on click, see js/dropdown.js -->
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
            <button type="button" class="dropbox-toggle" aria-expanded="false">Admin</button>
            <div class="dropbox-menu">
                <a href="manage-users.php">Manage Staff</a>
                <a href="manage-user.php">Manage Customers</a>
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

    <!-- add-staff.php, manage-users.php and the export pages are placeholders still to be made -->
    <main class="dash-grid">
        <section class="dash-panel">
            <div class="dash-actions">
                <a href="add-staff.php" class="dash-btn dash-btn-big">Add Staff</a>
                <a href="manage-users.php" class="dash-btn dash-btn-big">Manage Staff</a>
            </div>

            <!-- display overall user, ongoing apopintments, active staffs -->
            <div class="dash-stats">
                <div class="dash-stat">
                    <span class="dash-stat-number"><?= $totalUsers ?></span>
                    <span>Total Registered Users</span>
                </div>
                <div class="dash-stat">
                    <span class="dash-stat-number"><?= $totalAppts ?></span>
                    <span>Appointments</span>
                </div>
                <div class="dash-stat">
                    <span class="dash-stat-number"><?= $activeStaff ?></span>
                    <span>Active Staff</span>
                </div>
            </div>

            <div class="dash-box dash-box-grow">
                <h2>Staff Status</h2>
                <!-- displays the amount of staff active, EL/AL, OT -->
                <ul>
                    <li><strong>Working today</strong>: <?= $workingToday ?> of <?= $activeStaff ?> (<?= $doctorCount ?> doctors, <?= $staffCount ?> staff)</li>
                    <li><strong>Emergency leave (EL)</strong>: <?= $onEL ?></li>
                    <li><strong>Annual leave (AL)</strong>: <?= $onAL ?></li>
                    <li><strong>Overtime (OT) this month</strong>: <?= rtrim(rtrim(number_format($otHours, 1), '0'), '.') ?> hours by <?= $otPeople ?> staff</li>
                </ul>
            </div>
        </section>

        <section class="dash-panel">
            <h2 class="dash-title">Monthly Income</h2>
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Visits</th>
                        <th>New Users</th>
                        <th>Income</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($months as $month): ?>
                        <tr>
                            <td><?= $month['label'] ?></td>
                            <td class="num"><?= $month['visits'] ?></td>
                            <td class="num"><?= $month['newUsers'] ?></td>
                            <td class="num">RM <?= number_format($month['income'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="dash-box dash-box-grow">
                <h2>System Status</h2>
                <ul>
                    <li><strong>Server</strong>: online, PHP <?= PHP_VERSION ?></li>
                    <li><strong>Database</strong>: connected</li>
                </ul>
            </div>

            <div class="dash-actions">
                <a href="export-report.php" class="dash-btn">Export Report</a>
                <a href="export-income.php" class="dash-btn">Export Income</a>
            </div>
        </section>
    </main>

    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>

</body>
</html>
