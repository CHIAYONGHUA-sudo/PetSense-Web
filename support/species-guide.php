<?php
// Species Guide: tap an animal to see its first vaccine, services and prices, plan price and the vets
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Species Guide';
$doctors = $conn->query("SELECT doctor_fullName, doctor_specialization FROM Doctors ORDER BY doctor_fullName")->fetch_all(MYSQLI_ASSOC);
$names = array_keys($CLINIC['species']);
$first = isset($CLINIC['species'][$_GET['animal'] ?? '']) ? $_GET['animal'] : $names[0];
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <h1>Species Guide</h1>
        <p>Tap an animal to see what it needs, what it costs and who can see it.</p>
        <div class="sp-tabs">
            <?php foreach ($names as $n): ?><button type="button" data-sp="<?= h($n) ?>" aria-pressed="<?= $n === $first ? 'true' : 'false' ?>"><?= h($n) ?></button><?php endforeach; ?>
        </div>
        <?php foreach ($CLINIC['species'] as $n => $sp): ?>
        <section class="cust-card sp-panel" id="sp-<?= h($n) ?>" <?= $n === $first ? '' : 'hidden' ?>>
            <h2><?= h($n) ?></h2>
            <dl class="sp-facts">
                <dt>First vaccine</dt><dd><?= h($sp['first_vaccine']) ?></dd>
                <dt>Vaccine schedule</dt><dd><?= h($sp['schedule']) ?></dd>
                <dt>Health plan</dt><dd>From RM <?= planFigures($n, 'Small')['monthly'] ?> a month</dd>
            </dl>
            <h3>Services</h3>
            <ul><?php foreach ($CLINIC['services'] as $svc => $price): ?><li><?= h($svc) ?>: RM <?= (int)$price ?></li><?php endforeach; ?></ul>
            <h3>Our vets</h3>
            <?php if (!$doctors): ?><p>Ask the clinic who is available.</p><?php else: ?>
            <ul><?php foreach ($doctors as $d): ?><li><?= h($d['doctor_fullName']) ?> (<?= h($d['doctor_specialization']) ?>)</li><?php endforeach; ?></ul><?php endif; ?>
            <p><a href="health-plans.php?animal=<?= urlencode($n) ?>" class="btn btn-secondary">Build a plan</a> <a href="../form/submit.php" class="btn no-guest">Book a visit</a></p>
        </section>
        <?php endforeach; ?>
        <p><small>Prices and vaccine advice are sample information. The clinic can change them in includes/clinic-info.php.</small></p>
    </main>
    <script>
    // show the panel of the animal that was tapped
    document.querySelectorAll('.sp-tabs button').forEach(b => b.onclick = () => {
        document.querySelectorAll('.sp-tabs button').forEach(x => x.setAttribute('aria-pressed', x === b));
        document.querySelectorAll('.sp-panel').forEach(p => p.hidden = p.id !== 'sp-' + b.dataset.sp);
    });
    </script>
<?php include '../includes/customer-foot.php'; ?>
