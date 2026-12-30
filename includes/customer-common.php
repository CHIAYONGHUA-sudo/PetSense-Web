<?php
// helpers shared by the customer pages (customer side)
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/clinic-info.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16)); // same token name admin/add-staff.php uses
}
function h($v) { return htmlspecialchars((string)$v); }
function csrfField() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function flash(string $type, string $message) { $_SESSION['popup'] = ['type' => $type, 'message' => $message]; }

// first line of every handler after blockGuests(): only a POST with the right token gets through
function requirePost(string $backTo) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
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

// status of a form: the current step as a label and one slim progress bar; any status not in the list shows as a badge
function statusTracker(string $status): string {
    $steps = ['Pending', 'Confirmed', 'In Treatment', 'Recovering', 'Ready', 'Completed'];
    $at = array_search($status, $steps);
    if ($at === false) return statusBadge($status);
    $n = count($steps);
    $pct = (int)round(100 * ($at + 1) / $n);
    return '<div class="track-simple' . ($status === 'Pending' ? ' is-pending' : '') . '" aria-label="Status: ' . h($status) . ', step ' . ($at + 1) . ' of ' . $n . '">'
         . '<div class="track-top"><span class="track-label">' . h($status) . '</span><span class="track-step">' . ($at + 1) . '/' . $n . '</span></div>'
         . '<span class="track-bar"><span style="width:' . $pct . '%"></span></span></div>';
}

// free time slots (like "09:00") for one doctor on one date: clinic hours minus slots already booked
// a cancelled form frees its slot; past times and closed days give an empty list
function freeSlots(mysqli $conn, int $doctorId, string $date): array {
    global $CLINIC;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d < new DateTime('today') || !in_array((int)$d->format('N'), $CLINIC['days'])) return [];
    $stmt = $conn->prepare("SELECT appt_date FROM Appointments WHERE doctor_id = ? AND DATE(appt_date) = ? AND appt_status <> 'Cancelled'");
    $stmt->bind_param("is", $doctorId, $date);
    $stmt->execute();
    $taken = array_map(function ($r) { return strtotime($r['appt_date']); }, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    $stmt->close();
    $len = $CLINIC['slot_minutes'] * 60;
    $out = [];
    for ($t = strtotime("$date {$CLINIC['open']}"), $end = strtotime("$date {$CLINIC['close']}"); $t + $len <= $end; $t += $len) {
        $busy = false;
        foreach ($taken as $x) { if ($x >= $t && $x < $t + $len) $busy = true; }
        if ($t > time() && !$busy) $out[] = date('H:i', $t);
    }
    return $out;
}
