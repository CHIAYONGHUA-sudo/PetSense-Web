<?php
// cancels one of the customer's own forms, only while it is still Pending
require '../includes/customer-common.php';
blockGuests('../form/overview.php');
requireRole(['Customer'], '..');
requirePost('overview.php');

[, $custId] = currentIds($conn);
$apptId = (int)($_POST['appt_id'] ?? 0);
$stmt = $conn->prepare("UPDATE Appointments a JOIN Pets p ON p.pet_id = a.pet_id SET a.appt_status = 'Cancelled'
                        WHERE a.appt_id = ? AND p.customer_id = ? AND a.appt_status = 'Pending'");
$stmt->bind_param("ii", $apptId, $custId);
$stmt->execute();
if ($stmt->affected_rows) { flash('success', 'The form was cancelled.'); }
else { flash('error', 'Only forms that are still Pending can be cancelled.'); }
header('Location: overview.php');
exit();
