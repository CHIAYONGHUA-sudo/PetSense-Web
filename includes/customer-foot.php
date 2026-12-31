<?php /** @var string $root */ ?>
<?php if (in_array($_SESSION['role'] ?? '', ['Customer', 'Guest'], true)) include __DIR__ . '/customer-assistant.php'; ?>
<?php include __DIR__ . '/popup.php'; ?>
<script src="<?= $root ?>/js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
</body>
</html>
