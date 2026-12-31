<?php
// chat assistant endpoint: rule-based (no outside AI service). It answers from fixed rules and the customer's own forms.
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    echo json_encode(['reply' => 'Please refresh the page and try again.']);
    exit();
}
[, $custId] = currentIds($conn);
$q = strtolower(trim($_POST['message'] ?? ''));
$has = function (array $words) use ($q) {
    foreach ($words as $w) { if (strpos($q, $w) !== false) return true; }
    return false;
};

// only this customer's own data is ever read (guests have none)
$pets  = array_column(rows($conn, "SELECT pet_name FROM Pets WHERE customer_id = ?", $custId), 'pet_name');
$forms = rows($conn, "SELECT a.appt_status st, a.appt_serviceType svc, a.appt_pickUpTime pk, p.pet_name pet, pay.cost, pay.paid_amount paid, pay.payment_status ps
                      FROM Appointments a JOIN Pets p ON p.pet_id = a.pet_id LEFT JOIN Payments pay ON pay.appt_id = a.appt_id
                      WHERE p.customer_id = ? ORDER BY a.appt_date DESC", $custId);
foreach ($pets as $p) { // if the question names one of the pets, only look at that pet
    if (strpos($q, strtolower($p)) !== false) {
        $forms = array_values(array_filter($forms, function ($f) use ($p) { return $f['pet'] === $p; }));
        break;
    }
}
$active = array_values(array_filter($forms, function ($f) { return !in_array($f['st'], ['Completed', 'Cancelled']); }));
$when  = function ($t) { return date('j M, g:i A', strtotime($t)); };
$login = 'Log in or sign up first, then I can look up your own pets, forms and fees.';
$links = [];

if ($has(['emergency', 'poison', 'bleeding', 'not breathing', "can't breathe", 'collapsed', 'seizure'])) {
    $reply = 'This sounds urgent. Please call the clinic straight away or go to the nearest emergency vet. Do not wait for an online booking.';
    $links = [['Contact Us', 'support/contact.php']];
} elseif ($has(['symptom', 'sick', 'vomit', 'limp', 'not eating', 'diarrhea', 'diarrhoea', 'cough'])) {
    $reply = 'I cannot diagnose your pet, but the Symptom Checker can tell you how urgent a visit is.';
    $links = [['Symptom Checker', 'support/symptom-checker.php']];
} elseif ($has(['pick', 'collect', 'fetch'])) {
    if (!$custId) { $reply = $login; }
    elseif (!$active) { $reply = 'You have no active forms, so there is nothing to pick up right now.'; }
    else {
        $lines = [];
        foreach ($active as $f) { $lines[] = $f['pet'] . ': ' . ($f['pk'] ? $when($f['pk']) : 'pick-up time not set yet'); }
        $reply = "Pick-up times:\n" . implode("\n", $lines);
        $links = [['My Forms', 'form/overview.php']];
    }
} elseif ($has(['fee', 'pay', 'cost', 'price', 'owe', 'bill'])) {
    if (!$custId) { $reply = $login; }
    else {
        $due = 0;
        foreach ($forms as $f) { if (in_array($f['ps'], ['Pending', 'Failed'], true)) $due += $f['cost'] - $f['paid']; }
        $reply = $due > 0 ? 'You have RM ' . number_format($due, 2) . ' in unpaid fees. Payment is made at the clinic.' : 'You have no unpaid fees.';
        $links = [['My Forms', 'form/overview.php']];
    }
} elseif ($has(['status', 'progress', 'update', 'ready', 'how is'])) {
    if (!$custId) { $reply = $login; }
    elseif (!$active) { $reply = 'You have no active forms. Use Submit a Form to book a visit.'; $links = [['Submit a Form', 'form/submit.php']]; }
    else {
        $lines = [];
        foreach ($active as $f) { $lines[] = $f['pet'] . ' (' . $f['svc'] . '): ' . $f['st']; }
        $reply = "Your active forms:\n" . implode("\n", $lines);
        $links = [['Dashboard', 'customer/dashboard.php']];
    }
} elseif ($has(['cancel'])) {
    $reply = 'You can cancel a form while it is still Pending: open My Forms and press Cancel. Once the clinic has confirmed it, please contact them.';
    $links = [['My Forms', 'form/overview.php']];
} elseif ($has(['book', 'appointment', 'visit', 'submit', 'register', 'new form'])) {
    $reply = "To book a visit:\n1. Register your pet under My Pets.\n2. Open Submit a Form and choose the service, doctor, date and time.\n3. The clinic confirms it and you get a notification.";
    $links = [['Register a Pet', 'pets/register-pet.php'], ['Submit a Form', 'form/submit.php']];
} elseif ($has(['service', 'vaccin', 'groom', 'check-up', 'checkup'])) {
    $reply = 'We offer Vaccination, Check-Up and Grooming.';
    $links = [['Submit a Form', 'form/submit.php']];
} elseif ($has(['hour', 'open', 'contact', 'phone', 'call', 'address', 'where'])) {
    $reply = 'The phone number, email, address and opening hours are on the Contact Us page.';
    $links = [['Contact Us', 'support/contact.php']];
} elseif (preg_match('/\b(hi|hello|hey|selamat|thanks?)\b/', $q)) {
    $reply = 'Hello! I can help with pick-up times, fees, form status, booking and cancelling.';
} else {
    $reply = 'I am not sure about that. I can help with pick-up times, fees, form status, booking and cancelling, or you can read the FAQ.';
    $links = [['FAQ', 'support/faq.php'], ['Contact Us', 'support/contact.php']];
}
echo json_encode(['reply' => $reply, 'links' => $links]);
