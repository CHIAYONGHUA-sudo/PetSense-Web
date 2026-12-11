<?php
session_start();

// what the user typed last time, refilled after a failed sign-up (never the password)
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
function old($key) {
    global $old;
    return htmlspecialchars($old[$key] ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
    <style>
        .card {
            max-width: 480px;
        }

        .table {
            display: flex;
            gap: 10px;
            margin: 10px 0;
        }

        .table input {
            flex: 1;
            min-width: 0;
            margin: 0;
        }

        .table[hidden] {
            display: none;
        }

        .login-link {
            text-align: left;
            margin-top: 10px;
        }
    </style>
</head>
<body class="center-page">
    <div class="card">
        <h1>PetSense</h1>
        <p>Create your account.</p>
        <form action="../signup_process.php" method="POST">
            <!-- Email -->
            <div class="table">
                <input type="email" name="mail" placeholder="Enter your email" autocomplete="email" maxlength="100" value="<?= old('mail') ?>" required>
            </div>
            <!-- Full Name -->
            <div class="table">
                <input type="text" name="firstName" placeholder="Your first name" autocomplete="given-name" value="<?= old('firstName') ?>" required>
                <input type="text" name="lastName" placeholder="Your last name" autocomplete="family-name" value="<?= old('lastName') ?>" required>
            </div>
            <!-- Username | Password-->
            <div class="table">
                <input type="text" name="userName" placeholder="Enter your username" autocomplete="username" maxlength="50" value="<?= old('userName') ?>" required>
                <input type="password" name="password" placeholder="Enter your password" autocomplete="new-password" minlength="8" required>
            </div>

            <select name="role" id="role" required>
                <option value="">-- Select Your Role --</option>
                <option value="Customer" <?= old('role') == 'Customer' ? 'selected' : '' ?>>Customer</option>
                <option value="Admin" <?= old('role') == 'Admin' ? 'selected' : '' ?>>Admin</option>
            </select>

            <!-- Phone (Customer) -->
            <div class="table" data-roles="Customer">
                <!-- tel: phone keypad on mobile, no number spinner, keeps leading 0 and + -->
                <input type="tel" name="phoneNumber" placeholder="Enter your phone number" autocomplete="tel"
                    inputmode="tel" pattern="\+?[0-9 \-]{7,19}" maxlength="20"
                    title="Digits only, optionally starting with + (spaces and dashes allowed)" value="<?= old('phoneNumber') ?>" required>
            </div>
            <!-- Address (Customer) -->
            <div class="table" data-roles="Customer">
                <input type="text" name="address" placeholder="Your address" autocomplete="street-address" maxlength="200" value="<?= old('address') ?>" required>
            </div>

            <!-- unnecessary if admin registers staff profile -->
            <!-- Position (Staff) -->
            <!-- <div class="table" data-roles="Staff">
                <input type="text" name="position" placeholder="Your position, e.g. Receptionist" maxlength="100" value="<?= old('position') ?>" required>
            </div> -->

            <!-- Access code (Admin) | "admin-change-me"-->
            <div class="table" data-roles="Admin">
                <input type="password" name="accessCode" placeholder="Access code from your admin" autocomplete="one-time-code" required>
            </div>

            <button type="submit">Sign Up</button>
        </form>
        <div class="login-link">
            Already have an account? <a href="index.php">Log in</a>
        </div>
    </div>
    <?php include '../includes/popup.php'; ?>
    <script>
        // show only the div based on the chosen roles from the dropdown
        const role = document.getElementById('role');
        function showRoleRows() {
            document.querySelectorAll('[data-roles]').forEach(row => {
                const show = row.dataset.roles.split(' ').includes(role.value);
                row.hidden = !show;
                row.querySelectorAll('input').forEach(input => input.disabled = !show);
            });
        }
        role.addEventListener('change', showRoleRows);
        showRoleRows();
    </script>
</body>
</html>
