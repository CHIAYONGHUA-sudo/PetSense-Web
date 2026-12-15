<?php
// top of every customer page, up to and including the nav bar
// the page sets $title and $root first, and includes customer-common.php before this
/** @var string $title */
/** @var string $root */
/** @var bool $isGuest */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> - PetSense</title>
    <link rel="stylesheet" href="<?= $root ?>/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
    <link rel="stylesheet" href="<?= $root ?>/css/customer.css?v=<?= filemtime(__DIR__ . '/../css/customer.css') ?>">
</head>
<body class="<?= $isGuest ? 'guest-view' : '' ?>">
<?php include __DIR__ . '/customer-nav.php'; ?>
