<?php
session_start();

if (($_SESSION['role'] ?? '') != "Admin") {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in as an admin to view that page.'];
    header("Location: ../registration/index.php");
    exit();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

require '../db_connect.php';
require '../includes/staff-codes.php';

$view = ($_GET['view'] ?? '') == 'users' ? 'users' : 'staff';

fillMissingStaffCodes($conn);

$result = $conn->query("
    SELECT user_id, CONCAT('DOC-', LPAD(doctor_id, 2, '0')) AS code, doctor_fullName AS name,
        CONCAT('Doctor (', doctor_specialization, ')') AS position, 1 AS is_doctor
    FROM Doctors
    UNION ALL
    SELECT user_id, staff_code, staff_fullName, staff_position, 0
    FROM Staffs
    ORDER BY code
");
$staffRows = $result->fetch_all(MYSQLI_ASSOC);

// drafts, listed after the staff
$result = $conn->query("SELECT draft_id, draft_fullName, draft_position FROM StaffDrafts ORDER BY draft_id");
$draftRows = $result->fetch_all(MYSQLI_ASSOC);

$result = $conn->query("
    SELECT u.user_id, u.username, u.user_email, u.user_role, u.created_at, u.user_emailVerified, u.user_approved,
        COALESCE(
            s.staff_code,
            CONCAT('DOC-', LPAD(d.doctor_id, 2, '0')),
            CONCAT('CST-', LPAD(c.customer_id, 2, '0')),
            CONCAT(IF(u.user_role = 'Admin', 'ADM-', 'USR-'), LPAD(u.user_id, 2, '0'))
        ) AS code,
        s.staff_id IS NOT NULL AS is_staff, c.customer_id IS NOT NULL AS is_customer
    FROM Users u
    LEFT JOIN Staffs s    ON s.user_id = u.user_id
    LEFT JOIN Doctors d   ON d.user_id = u.user_id
    LEFT JOIN Customers c ON c.user_id = u.user_id
    ORDER BY u.user_approved, u.user_id
");
$userRows = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff</title>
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
                <a href="manage-users.php" class="drop-box-highlighted" aria-current="page">Manage Users</a>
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

    <main class="container">
        <div class="page-header">
            <div class="tabs">
                <a href="?view=staff" class="tab <?= $view == 'staff' ? 'tab-active' : '' ?>" data-tab="staff">Staff</a>
                <a href="?view=users" class="tab <?= $view == 'users' ? 'tab-active' : '' ?>" data-tab="users">All Users</a>
            </div>
            <!-- button follows the active tab -->
            <a href="add-staff.php" class="btn tab-panel" data-tab="staff" <?= $view == 'staff' ? '' : 'hidden' ?>>Add New Staff</a>
            <a href="../view/view-customer.php" class="btn tab-panel" data-tab="users" <?= $view == 'users' ? '' : 'hidden' ?>>Add New Customer</a>
        </div>

        <!-- filters changes based on the active table -->
        <div class="filter">
            <!-- Staffs filter -->
            <div class="tab-panel filter-bar" data-tab="staff" data-filter-table="staff-list" <?= $view == 'staff' ? '' : 'hidden' ?>>
                <input type="text" list="staff-id-options" data-col="0" placeholder="Staff ID" aria-label="Filter by staff ID">
                <datalist id="staff-id-options"></datalist>
                <input type="text" list="staff-name-options" data-col="1" placeholder="Staff name" aria-label="Filter by staff name">
                <datalist id="staff-name-options"></datalist>
                <select data-col="2" aria-label="Filter by position">
                    <option value="">All positions</option>
                </select>
                <button type="button" class="btn btn-small filter-clear">Clear</button>
            </div>

            <!-- Users filter -->
            <div class="tab-panel filter-bar" data-tab="users" data-filter-table="users-list" <?= $view == 'users' ? '' : 'hidden' ?>>
                <input type="text" list="user-id-options" data-col="0" placeholder="User ID" aria-label="Filter by user ID">
                <datalist id="user-id-options"></datalist>
                <input type="text" list="user-name-options" data-col="1" placeholder="Username" aria-label="Filter by username">
                <datalist id="user-name-options"></datalist>
                <input type="text" list="user-email-options" data-col="2" placeholder="Email" aria-label="Filter by email">
                <datalist id="user-email-options"></datalist>
                <select data-col="3" aria-label="Filter by role">
                    <option value="">All roles</option>
                </select>
                <select data-col="4" data-sort="none" aria-label="Filter by month joined">
                    <option value="">Any month joined</option>
                </select>
                <button type="button" class="btn btn-small filter-clear">Clear</button>
            </div>
        </div>

        <div class="staff-table table-scroll">
            <div class="tab-panel" data-tab="staff" <?= $view == 'staff' ? '' : 'hidden' ?>>
                <table class="dash-table table-fixed" id="staff-list">
                    <colgroup>
                        <col style="width: 7em;">    <!-- Staff ID -->
                        <col>                        <!-- Staff Name -->
                        <col>                        <!-- Staff Position -->
                        <col style="width: 12em;">   <!-- actions -->
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Staff ID</th>
                            <th>Staff Name</th>
                            <th>Staff Position</th>
                            <!-- leave blank -->
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staffRows as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['code']) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['position']) ?></td>
                                <td class="actions">
                                    <!-- no edit page for doctors yet -->
                                    <?php if (!$row['is_doctor']): ?>
                                        <a href="../view/admin/view-staff.php?id=<?= $row['user_id'] ?>" class="btn btn-small">Edit</a>
                                    <?php endif; ?>
                                    <form action="delete.php" method="POST"
                                        onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($row['name'])) ?>? This removes their account.');">
                                        <input type="hidden" name="type" value="staff">
                                        <input type="hidden" name="id" value="<?= $row['user_id'] ?>">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($draftRows as $draft): ?>
                            <!-- drafts have no staff ID -->
                            <tr class="draft-row">
                                <td><span class="badge">Draft</span></td>
                                <td><?= htmlspecialchars($draft['draft_fullName'] ?: '(no name yet)') ?></td>
                                <td><?= htmlspecialchars($draft['draft_position'] ?? '') ?></td>
                                <td class="actions">
                                    <a href="add-staff.php?draft=<?= $draft['draft_id'] ?>" class="btn btn-small">Edit Draft</a>
                                    <form action="delete.php" method="POST"
                                        onsubmit="return confirm('Delete this draft?');">
                                        <input type="hidden" name="type" value="draft">
                                        <input type="hidden" name="id" value="<?= $draft['draft_id'] ?>">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$staffRows && !$draftRows): ?>
                            <tr class="empty-row"><td colspan="4">No staff yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-panel" data-tab="users" <?= $view == 'users' ? '' : 'hidden' ?>>
                <table class="dash-table table-fixed" id="users-list">
                    <colgroup>
                        <col style="width: 5.5em;">  <!-- User ID -->
                        <col style="width: 18%;">    <!-- Username -->
                        <col>                        <!-- Email -->
                        <col style="width: 7em;">    <!-- Role -->
                        <col style="width: 8.5em;">  <!-- Joined -->
                        <col style="width: 10em;">   <!-- actions -->
                    </colgroup>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <!-- leave blank -->
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($userRows as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['code']) ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['user_email']) ?></td>
                                <!-- filter on the role, not the labels -->
                                <td class="wrap" data-filter-value="<?= $row['user_role'] ?>">
                                    <?= $row['user_role'] ?>
                                    <?php if (!$row['user_approved']): ?><span class="badge badge-warning">Pending</span><?php endif; ?>
                                    <?php if (!$row['user_emailVerified']): ?><span class="badge">Unverified</span><?php endif; ?>
                                </td>
                                <!-- filter by month, e.g. "Dec 2026" -->
                                <td data-filter-value="<?= date('M Y', strtotime($row['created_at'])) ?>"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                                <td class="actions">
                                    <?php if (!$row['user_approved']): ?>
                                        <!-- pending approval -->
                                        <form action="approve-user.php" method="POST">
                                            <input type="hidden" name="userId" value="<?= $row['user_id'] ?>">
                                            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-small">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-small btn-danger"
                                                    onclick="return confirm('Reject <?= htmlspecialchars(addslashes($row['username'])) ?>? This removes their sign-up.');">Reject</button>
                                        </form>
                                    <?php elseif ($row['user_role'] != 'Admin'): ?>
                                        <!-- customers use the customer pages, staff/doctors the staff pages (doctors have no edit page yet) -->
                                        <?php $isCustomer = $row['user_role'] == 'Customer'; ?>
                                        <?php if ($isCustomer && $row['is_customer']): ?>
                                            <a href="../view/view-customer.php?id=<?= $row['user_id'] ?>" class="btn btn-small">Edit</a>
                                        <?php elseif ($row['is_staff']): ?>
                                            <a href="../view/admin/view-staff.php?id=<?= $row['user_id'] ?>" class="btn btn-small">Edit</a>
                                        <?php endif; ?>
                                        <form action="delete.php" method="POST"
                                            onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($row['username'])) ?>? This removes their account.');">
                                            <input type="hidden" name="type" value="<?= $isCustomer ? 'customer' : 'staff' ?>">
                                            <input type="hidden" name="id" value="<?= $row['user_id'] ?>">
                                            <input type="hidden" name="return" value="users">
                                            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                            <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
    <script src="../js/tabs.js?v=<?= filemtime(__DIR__ . '/../js/tabs.js') ?>"></script>
    <script src="../js/table-filter.js?v=<?= filemtime(__DIR__ . '/../js/table-filter.js') ?>"></script>
</body>
</html>
