<?php
// customer home; guests see it too, read-only
require '../includes/auth.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<!-- guest-view hides everything marked class="no-guest" -->
<body class="<?= $isGuest ? 'guest-view' : '' ?>">
    <?php include '../includes/customer-nav.php'; ?>

    <main class="container">
        <h1>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h1>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
</body>
</html>
