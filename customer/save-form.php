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
$when     = DateTime::createFromFormat('Y-m-d\TH:i', $_POST['appt_date'] ?? '');

// the pet must belong to this customer, and the doctor must exist
$pet = rows($conn, "SELECT pet_name FROM Pets WHERE customer_id = $custId AND pet_id = ?", $petId);
$doc = rows($conn, "SELECT doctor_id FROM Doctors WHERE doctor_id = ?", $doctorId);

if (!$pet || !$doc || !in_array($service, ['Vaccination', 'Check-Up', 'Grooming'], true) || !$when || $when < new DateTime()) {
    flash('error', 'Choose your pet, a service, a doctor and a date and time in the future.');
    header('Location: submit.php');
    exit();
}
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
