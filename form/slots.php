<?php
// JSON list of free time slots for a doctor on a date (used by the booking form on submit.php)
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
header('Content-Type: application/json');
echo json_encode(freeSlots($conn, (int)($_GET['doctor'] ?? 0), $_GET['date'] ?? ''));
