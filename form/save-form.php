<?php
// saves a booking from submit.php as a Pending appointment, and leaves the customer a notification
require '../includes/customer-common.php';
blockGuests('../form/overview.php');
requireRole(['Customer'], '..');
requirePost('submit.php');

[$userId, $custId] = currentIds($conn);
$petId    = (int)($_POST['pet_id'] ?? 0);
$doctorId = (int)($_POST['doctor_id'] ?? 0);
$service  = $_POST['service'] ?? '';
$day      = $_POST['appt_date'] ?? '';
$slot     = $_POST['slot'] ?? '';

// the pet must belong to this customer, the doctor must exist, and the slot must still be free
$pet = rows($conn, "SELECT pet_name FROM Pets WHERE customer_id = $custId AND pet_id = ?", $petId);
$doc = rows($conn, "SELECT doctor_id FROM Doctors WHERE doctor_id = ?", $doctorId);

if (!$pet || !$doc || !isset($CLINIC['services'][$service]) || !in_array($slot, freeSlots($conn, $doctorId, $day), true)) {
    flash('error', 'Choose your pet, a service, a doctor, a date and a free time. The time may have just been taken.');
    header('Location: submit.php');
    exit();
}
$when = DateTime::createFromFormat('Y-m-d H:i', "$day $slot");
$date = $when->format('Y-m-d H:i:s');
$stmt = $conn->prepare("INSERT INTO Appointments (pet_id, doctor_id, appt_date, appt_serviceType) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $petId, $doctorId, $date, $service);
$stmt->execute();

$msg = "Your $service form for {$pet[0]['pet_name']} on " . $when->format('j M Y, g:i A') . " was received.";
$stmt = $conn->prepare("INSERT INTO Notifications (user_id, notif_message) VALUES (?, ?)");
$stmt->bind_param("is", $userId, $msg);
$stmt->execute();

flash('success', 'Form sent. The clinic will confirm it.');
header('Location: overview.php');
exit();
