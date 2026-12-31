<?php
// the logged-in user's own details; saved by save-settings.php
// staff and doctors can't change what an admin set for them (name, position, licence...), those show as read-only
require '../includes/auth.php';
requireRole(['Customer', 'Staff', 'Doctor', 'Admin'], '..'); // guests have no account to change
require '../db_connect.php';
require '../includes/back-link.php';
require '../includes/avatar.php';
require '../includes/id-codes.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$stmt = $conn->prepare("
    SELECT u.user_id, u.username, u.user_email, u.user_role, u.created_at, u.user_avatar,
           c.cust_fullName, c.cust_phoneNo, c.cust_address,
           s.staff_fullName, s.staff_position, s.staff_phoneNo,
           d.doctor_fullName, d.doctor_specialization, d.doctor_licenseNo,
           " . accountCodeSql() . " AS code
    FROM Users u
    LEFT JOIN Customers c ON c.user_id = u.user_id
    LEFT JOIN Staffs s    ON s.user_id = u.user_id
    LEFT JOIN Doctors d   ON d.user_id = u.user_id
    WHERE u.username = ?
");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) { // account deleted while logged in
    session_destroy();
    header("Location: ../registration/index.php");
    exit();
}

$role = $user['user_role'];
$root = '..';
$navCurrent = 'user/settings.php';
$backLink = backUrl($root . '/' . ([
    'Admin' => 'admin/dashboard.php',
    'Staff' => 'staff/dashboard.php',
][$role] ?? 'customer/dashboard.php'));

// what the last failed save typed, put back by js/confirm-changes.js (so Revert still goes to the saved values)
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

// every detail on the account: [label, name, value, editable, input attributes]
// name '' = shown only, never sent; Account ID, Role and Member Since are on the profile card
$account = [
    ['Username', 'username', $user['username'],   true, 'maxlength="50" autocomplete="username" required'],
    ['Email',    'email',    $user['user_email'], true, 'type="email" maxlength="100" autocomplete="email" required'],
];

$phoneAttrs = 'type="tel" inputmode="tel" pattern="\+?[0-9 \-]{7,19}" maxlength="20" autocomplete="tel" '
            . 'title="Digits only, optionally starting with + (spaces and dashes allowed)"';
$profile = match (true) {
    $user['cust_fullName'] !== null => [
        ['Full Name',    'fullName',    $user['cust_fullName'], true, 'maxlength="100" autocomplete="name" required'],
        ['Phone Number', 'phoneNumber', $user['cust_phoneNo'],  true, $phoneAttrs . ' required'],
        ['Address',      'address',     $user['cust_address'],  true, 'maxlength="200" autocomplete="street-address" required'],
    ],
    $user['staff_fullName'] !== null => [
        ['Full Name',    '',            $user['staff_fullName'], false, ''],
        ['Position',     '',            $user['staff_position'], false, ''],
        ['Phone Number', 'phoneNumber', $user['staff_phoneNo'],  true,  $phoneAttrs],
    ],
    $user['doctor_fullName'] !== null => [
        ['Full Name',      '', $user['doctor_fullName'],       false, ''],
        ['Specialization', '', $user['doctor_specialization'], false, ''],
        ['Licence No.',    '', $user['doctor_licenseNo'],      false, ''],
    ],
    default => [],
};
$isStaffSide = in_array($role, ['Staff', 'Doctor'], true);
$displayName = $user['cust_fullName'] ?? $user['staff_fullName'] ?? $user['doctor_fullName'] ?? $user['username'];
$subtitle    = $user['staff_position'] ?? $user['doctor_specialization'] ?? null; // e.g. Receptionist
$_SESSION['avatar'] = $user['user_avatar']; // keeps the nav bar's picture current

// one label + input; read-only ones are never named, so they can't be posted
$field = function (array $f) use ($old) {
    [$label, $name, $value, $editable, $attrs] = $f;
    $value = htmlspecialchars($value ?? '');
    if (!$editable) {
        echo "<label class=\"field\"><span>$label</span>"
           . "<input type=\"text\" value=\"$value\" readonly tabindex=\"-1\" class=\"read-only\" title=\"Can't be changed here\"></label>";
        return;
    }
    $oldAttr = isset($old[$name]) ? ' data-old="' . htmlspecialchars($old[$name]) . '"' : '';
    $type = str_contains($attrs, 'type=') ? '' : 'type="text" ';
    echo "<label class=\"field\"><span>$label</span>"
       . "<input {$type}name=\"$name\" value=\"$value\" data-label=\"$label\" $attrs$oldAttr></label>";
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - PetSense</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="full-height">
    <?php include '../includes/customer-nav.php'; ?>

    <main class="center-body">
      <div class="settings-layout">
        <!-- profile card: picture and who you are -->
        <aside class="info-box profile-card">
            <form action="save-avatar.php" method="POST" enctype="multipart/form-data" class="avatar-form" data-avatar-picker>
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <input type="hidden" name="back" value="<?= htmlspecialchars($backLink) ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= AVATAR_MAX_SIZE ?>">

                <div class="avatar-frame">
                    <?= avatarHtml($root, $user['user_avatar'], $displayName, 'avatar-large') ?>
                    <img alt="" class="avatar avatar-large" data-preview hidden>
                </div>

                <h2><?= htmlspecialchars($displayName) ?></h2>
                <?php if ($subtitle): ?>
                    <p class="profile-sub"><?= htmlspecialchars($subtitle) ?></p>
                <?php endif; ?>

                <!-- the label opens the file picker; Save/Cancel appear once a picture is chosen -->
                <input type="file" name="avatar" id="avatarFile" accept="image/jpeg,image/png,image/gif,image/webp" class="visually-hidden">
                <div class="avatar-actions" data-idle>
                    <label for="avatarFile" class="btn btn-small"><?= $user['user_avatar'] ? 'Change Picture' : 'Add Picture' ?></label>
                    <?php if ($user['user_avatar']): ?>
                        <button type="submit" name="action" value="remove" class="btn btn-small btn-secondary" formnovalidate data-remove>Remove</button>
                    <?php endif; ?>
                </div>
                <div class="avatar-actions" data-chosen hidden>
                    <button type="submit" name="action" value="upload" class="btn btn-small">Save Picture</button>
                    <button type="button" class="btn btn-small btn-secondary" data-cancel>Cancel</button>
                </div>
                <p class="settings-hint">JPG, PNG, GIF or WebP, up to 2 MB.</p>
            </form>

            <dl class="profile-details">
                <dt>Account ID</dt>   <dd><?= htmlspecialchars($user['code']) ?></dd>
                <dt>Role</dt>         <dd><?= htmlspecialchars($role) ?></dd>
                <dt>Member Since</dt> <dd><?= date('d M Y', strtotime($user['created_at'])) ?></dd>
            </dl>
        </aside>

        <form action="save-settings.php" method="POST" class="info-box settings-box" data-confirm-changes>
            <h1>Settings</h1>
            <p>
                Your account details.
                <?php if ($isStaffSide): ?>
                    Greyed-out details are set by an admin; ask one if they need changing.
                <?php endif; ?>
            </p>

            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="back" value="<?= htmlspecialchars($backLink) ?>">

            <h2>Account</h2>
            <div class="form-grid">
                <?php foreach ($account as $f) $field($f); ?>
            </div>

            <?php if ($profile): ?>
                <h2>Profile</h2>
                <div class="form-grid">
                    <?php foreach ($profile as $f) $field($f); ?>
                </div>
            <?php endif; ?>

            <h2>Change Password</h2>
            <p class="settings-hint">Leave these blank to keep your current password.</p>
            <div class="form-grid">
                <label class="field">
                    <span>Current Password</span>
                    <input type="password" name="currentPassword" autocomplete="current-password" data-label="Password" data-password>
                </label>
                <span></span>
                <label class="field">
                    <span>New Password</span>
                    <input type="password" name="newPassword" minlength="8" autocomplete="new-password" placeholder="At least 8 characters" data-label="Password" data-password>
                </label>
                <label class="field">
                    <span>Confirm New Password</span>
                    <input type="password" name="confirmPassword" autocomplete="new-password" data-label="Password" data-password>
                </label>
            </div>

            <!-- shown after the first press of Save Changes -->
            <p class="confirm-note" role="status" hidden></p>

            <div class="form-actions">
                <!-- Back until Save Changes is pressed once, then Revert Changes -->
                <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary form-back" data-back>Back</a>
                <button type="button" class="btn btn-secondary form-back" data-revert hidden>Revert Changes</button>
                <button type="submit" class="btn" data-save disabled>Save Changes</button>
            </div>
        </form>
      </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
    <script src="../js/confirm-changes.js?v=<?= filemtime(__DIR__ . '/../js/confirm-changes.js') ?>"></script>
    <script src="../js/popup.js?v=<?= filemtime(__DIR__ . '/../js/popup.js') ?>"></script>
    <script src="../js/avatar-picker.js?v=<?= filemtime(__DIR__ . '/../js/avatar-picker.js') ?>"></script>
</body>
</html>
