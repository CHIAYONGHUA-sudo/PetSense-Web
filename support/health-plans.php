<?php
// Health Plans: pick an animal and size to see the monthly price and the yearly saving
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Health Plans';
$names = array_keys($CLINIC['species']);
$start = isset($CLINIC['species'][$_GET['animal'] ?? '']) ? $_GET['animal'] : $names[0];
$data = [];
foreach ($CLINIC['species'] as $n => $sp) {
    $data[$n] = ['weights' => $sp['weights'], 'plans' => []];
    foreach (array_keys($CLINIC['sizes']) as $size) { $data[$n]['plans'][$size] = planFigures($n, $size); }
}
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <h1>Health Plans</h1>
        <p>Pick your animal and its size to see the monthly price and what you save compared with paying per visit.</p>
        <div class="cust-card">
            <label class="field"><span>Animal</span>
                <select id="pl-animal"><?php foreach ($names as $n): ?><option <?= $n === $start ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Size</span><select id="pl-size"></select></label>
            <div class="plan-box" aria-live="polite">
                <p class="plan-price">RM <strong id="pl-monthly"></strong> a month</p>
                <p>You save about RM <strong id="pl-save"></strong> a year compared with paying per visit (RM <span id="pl-payg"></span>).</p>
            </div>
            <h2>Every plan includes</h2>
            <ul><?php foreach ($CLINIC['plan_includes'] as $svc => $n): ?><li><?= (int)$n ?> x <?= h($svc) ?> a year</li><?php endforeach; ?></ul>
            <p><a href="../form/submit.php" class="btn no-guest">Book a Check-Up</a> <a href="contact.php" class="btn btn-secondary">Ask the clinic to join</a></p>
            <p><small>Prices are samples and plans are signed up for at the clinic.</small></p>
        </div>

        <h2>All plans (per month)</h2>
        <div class="cust-scroll"><table class="dash-table">
            <thead><tr><th>Animal</th><?php foreach (array_keys($CLINIC['sizes']) as $size): ?><th><?= h($size) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($data as $n => $d): ?><tr><td><?= h($n) ?></td><?php foreach ($d['plans'] as $p): ?><td>RM <?= $p['monthly'] ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
        </table></div>
    </main>
    <script>
    const PLANS = <?= json_encode($data) ?>;
    const animal = document.getElementById('pl-animal'), size = document.getElementById('pl-size');
    function sizes() { // refill the size list with this animal's weight bands, keeping the chosen size
        const keep = size.selectedIndex > -1 ? size.selectedIndex : 0, d = PLANS[animal.value];
        size.innerHTML = Object.keys(d.plans).map((s, i) => '<option value="' + s + '">' + s + ' (' + d.weights[i] + ')</option>').join('');
        size.selectedIndex = keep; show();
    }
    function show() {
        const p = PLANS[animal.value].plans[size.value];
        document.getElementById('pl-monthly').textContent = p.monthly;
        document.getElementById('pl-save').textContent = p.saving;
        document.getElementById('pl-payg').textContent = p.payg;
    }
    animal.onchange = sizes; size.onchange = show; sizes();
    </script>
<?php include '../includes/customer-foot.php'; ?>
