<?php
// all of the customer's forms (appointments) with status, pick-up time and fee
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'My Forms';
[, $custId] = currentIds($conn);
$forms = rows($conn, "SELECT a.appt_id, a.appt_date, a.appt_serviceType, a.appt_status, a.appt_pickUpTime, p.pet_name,
                             d.doctor_fullName, pay.cost, pay.payment_status
                      FROM Appointments a JOIN Pets p ON p.pet_id = a.pet_id
                      JOIN Doctors d ON d.doctor_id = a.doctor_id
                      LEFT JOIN Payments pay ON pay.appt_id = a.appt_id
                      WHERE p.customer_id = ? ORDER BY a.appt_date DESC", $custId);
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <div class="page-header">
            <h1>My Forms</h1>
            <a href="submit.php" class="btn no-guest">Submit a Form</a>
        </div>
        <?php if (!$forms): ?>
            <p class="empty-note">You have not submitted any forms yet.</p>
        <?php else: ?>
            <div class="cust-scroll"><table class="dash-table">
                <thead><tr><th>#</th><th>Pet</th><th>Service</th><th>Date</th><th>Doctor</th><th>Status</th><th>Pick-up</th><th>Fee</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($forms as $f): ?>
                    <tr><td><?= (int)$f['appt_id'] ?></td><td><?= h($f['pet_name']) ?></td><td><?= h($f['appt_serviceType']) ?></td>
                        <td><?= h(date('j M Y, g:i A', strtotime($f['appt_date']))) ?></td><td><?= h($f['doctor_fullName']) ?></td>
                        <td><?= statusBadge($f['appt_status']) ?></td>
                        <td><?= $f['appt_pickUpTime'] ? h(date('j M, g:i A', strtotime($f['appt_pickUpTime']))) : '-' ?></td>
                        <td><?= $f['cost'] !== null ? 'RM ' . number_format((float)$f['cost'], 2) . ' ' . statusBadge($f['payment_status']) : '-' ?></td>
                        <td><?php if ($f['appt_status'] === 'Pending'): ?>
                            <form action="cancel-form.php" method="POST" class="no-guest"><?= csrfField() ?><input type="hidden" name="appt_id" value="<?= (int)$f['appt_id'] ?>"><button type="submit" class="btn btn-small btn-danger">Cancel</button></form>
                        <?php endif; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </main>
<?php include '../includes/customer-foot.php'; ?>
