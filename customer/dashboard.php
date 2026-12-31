<?php
// customer home; guests see it too, read-only
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Dashboard';
[$userId, $custId] = currentIds($conn);

$from = "FROM Appointments a JOIN Pets p ON p.pet_id = a.pet_id";
$open = "('Pending','Confirmed','In Treatment','Recovering','Ready')";
$active    = rows($conn, "SELECT COUNT(*) n $from WHERE p.customer_id = ? AND a.appt_status IN $open", $custId)[0]['n'];
$completed = rows($conn, "SELECT COUNT(*) n $from WHERE p.customer_id = ? AND a.appt_status = 'Completed'", $custId)[0]['n'];
$feesDue   = rows($conn, "SELECT COALESCE(SUM(pay.cost - pay.paid_amount), 0) n $from JOIN Payments pay ON pay.appt_id = a.appt_id
                          WHERE p.customer_id = ? AND pay.payment_status IN ('Pending', 'Failed')", $custId)[0]['n'];
$upcoming  = rows($conn, "SELECT a.appt_date, a.appt_serviceType, a.appt_status, a.appt_pickUpTime, p.pet_name
                          $from WHERE p.customer_id = ? AND a.appt_status IN $open
                          ORDER BY a.appt_date LIMIT 5", $custId);
$notifs    = rows($conn, "SELECT notif_message, notif_sentAt FROM Notifications WHERE user_id = ? ORDER BY notif_sentAt DESC LIMIT 3", $userId);

include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <div class="page-header">
            <h1>Welcome, <?= h($_SESSION['username']) ?></h1>
            <div>
                <a href="../support/symptom-checker.php" class="btn btn-secondary">Symptom Checker</a>
                <a href="../form/submit.php" class="btn no-guest">Submit a Form</a>
            </div>
        </div>

        <div id="live"><!-- refreshed every 30 seconds by the script below -->
            <div class="dash-stats">
                <div class="dash-stat"><span class="dash-stat-number"><?= (int)$active ?></span>Active forms</div>
                <div class="dash-stat"><span class="dash-stat-number"><?= (int)$completed ?></span>Completed visits</div>
                <div class="dash-stat"><span class="dash-stat-number">RM <?= number_format((float)$feesDue, 2) ?></span>Fees due</div>
            </div>

            <h2>Upcoming visits</h2>
            <?php if (!$upcoming): ?>
                <p class="empty-note">No upcoming visits. Use Submit a Form to book one.</p>
            <?php else: ?>
                <div class="cust-scroll"><table class="dash-table">
                    <thead><tr><th>Pet</th><th>Service</th><th>Date</th><th>Progress</th><th>Pick-up</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcoming as $r): ?>
                        <tr><td><?= h($r['pet_name']) ?></td><td><?= h($r['appt_serviceType']) ?></td>
                            <td><?= h(date('j M Y, g:i A', strtotime($r['appt_date']))) ?></td><td><?= statusTracker($r['appt_status']) ?></td>
                            <td><?= $r['appt_pickUpTime'] ? h(date('j M, g:i A', strtotime($r['appt_pickUpTime']))) : 'Not set yet' ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>

        <h2>Explore</h2>
        <p><a href="../support/species-guide.php" class="btn btn-secondary">Species Guide</a> <a href="../support/health-plans.php" class="btn btn-secondary">Health Plans</a></p>

        <h2>Notifications</h2>
        <?php if (!$notifs): ?>
            <p class="empty-note">You have no notifications.</p>
        <?php else: ?>
            <ul>
            <?php foreach ($notifs as $n): ?>
                <li><?= h($n['notif_message']) ?> <small>(<?= h(date('j M, g:i A', strtotime($n['notif_sentAt']))) ?>)</small></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
    <script>
    // live status: every 30 seconds reload the stats and visits, so staff updates appear without refreshing the page
    setInterval(() => {
        if (document.hidden) return;
        fetch(location.href, {credentials: 'same-origin'}).then(r => r.text()).then(t => {
            const fresh = new DOMParser().parseFromString(t, 'text/html').getElementById('live');
            if (fresh) document.getElementById('live').innerHTML = fresh.innerHTML;
        }).catch(() => {});
    }, 30000);
    </script>
<?php include '../includes/customer-foot.php'; ?>
