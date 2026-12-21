<?php
// helpers shared by the customer pages (customer side)
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../db_connect.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16)); // same token name admin/add-staff.php uses
}
function h($v) { return htmlspecialchars((string)$v); }
function csrfField() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function flash(string $type, string $message) { $_SESSION['popup'] = ['type' => $type, 'message' => $message]; }

// first line of every handler after blockGuests(): only a POST with the right token gets through
function requirePost(string $backTo) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        flash('error', 'That form has expired. Please try again.');
        header("Location: $backTo");
        exit();
    }
}

// [user_id, customer_id] of the logged-in customer, or [0, 0] for a guest
function currentIds(mysqli $conn): array {
    $stmt = $conn->prepare("SELECT u.user_id, c.customer_id FROM Users u JOIN Customers c ON c.user_id = u.user_id WHERE u.username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();
    return $row ?: [0, 0];
}

// runs a SELECT with one integer parameter and returns all rows
function rows(mysqli $conn, string $sql, int $id): array {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $out = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $out;
}

function statusBadge(string $s): string {
    $class = ['Pending' => 'badge-warning', 'Unpaid' => 'badge-warning', 'Confirmed' => 'badge-ok', 'Completed' => 'badge-ok',
              'Paid' => 'badge-ok', 'Cancelled' => 'badge-bad', 'Refunded' => 'badge-bad'][$s] ?? '';
    return '<span class="badge ' . $class . '">' . h($s) . '</span>';
}
