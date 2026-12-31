<?php
// rule-based symptom checker: it is NOT a diagnosis, it only suggests how urgent a visit is
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Symptom Checker';
[, $custId] = currentIds($conn);
$pets = rows($conn, "SELECT pet_id, pet_name FROM Pets WHERE customer_id = ? ORDER BY pet_name", $custId);

// level 3 = emergency, 2 = see a vet soon, 1 = mild
$symptoms = [
    'breathe' => ['Struggling to breathe, or blue or pale gums', 3], 'collapse' => ['Collapsed or cannot stand', 3],
    'seizure' => ['Seizure or fits', 3], 'bleed' => ['Heavy bleeding or a deep wound', 3], 'poison' => ['May have eaten something poisonous', 3],
    'vomit' => ['Vomiting or diarrhoea for more than a day', 2], 'eat' => ['Not eating or drinking for 24 hours', 2],
    'limp' => ['Limping, or in pain when touched', 2], 'eye' => ['Red, swollen or runny eye', 2], 'lump' => ['New lump or swelling', 2],
    'itch' => ['Scratching or licking more than usual', 1], 'sneeze' => ['Occasional sneezing or coughing', 1],
    'quiet' => ['A little quieter than usual', 1], 'nails' => ['Overgrown nails or matted fur', 1],
];
$groups = [3 => 'Emergency signs', 2 => 'Needs a vet soon', 1 => 'Mild signs'];
$picked = array_intersect(array_keys($symptoms), (array)($_GET['sym'] ?? []));
$level = $picked ? max(array_map(function ($k) use ($symptoms) { return $symptoms[$k][1]; }, $picked)) : 0;
$petId = (int)($_GET['pet'] ?? 0);
$book = '../form/submit.php' . ($petId ? '?pet=' . $petId : '');
$checked = isset($_GET['sym']); // the form was sent
$tips = [
    'vomit'  => ['Keep fresh water available and offer small sips often.', 'Note how often it happens and take a photo if there is blood.'],
    'eat'    => ['Note when your pet last ate and drank.', 'For rabbits and birds, call the clinic today without waiting.'],
    'limp'   => ['Keep your pet resting and stop jumping or running.', 'Do not give human painkillers, as many are poisonous to pets.'],
    'eye'    => ['Gently wipe away discharge with a clean, damp cloth.', 'Do not use human eye drops, and stop your pet rubbing the eye.'],
    'lump'   => ['Take a photo and note its size so you can see changes.', 'Do not squeeze or try to drain it.'],
    'itch'   => ['Check the skin and fur for fleas, redness or sores.', 'Think about any new food, shampoo or bedding.'],
    'sneeze' => ['Keep your pet away from smoke, dust and sprays.', 'Keep it apart from other pets and watch for discharge.'],
    'quiet'  => ['Give your pet a calm, comfortable place to rest.', 'Check that it is still eating, drinking and using the toilet.'],
    'nails'  => ['Brush gently, a little at a time.', 'Ask a groomer to trim nails and remove mats instead of cutting close to the skin.'],
];
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <h1>Symptom Checker</h1>
        <p>Tick what you can see in your pet. This is not a diagnosis, it only suggests how quickly to see a vet.</p>

        <?php if ($checked && !$picked): ?><p class="empty-note">Tick at least one sign, then press Check.</p><?php endif; ?>
        <?php if ($level === 3): ?>
            <div class="sym-result sym-3"><strong>Emergency: act now.</strong> Call the clinic straight away or go to the nearest emergency vet. Do not wait for an online booking.<br><a href="contact.php" class="btn">Contact Us</a></div>
        <?php elseif ($level === 2): ?>
            <div class="sym-result sym-2"><strong>See a vet soon.</strong> Book a visit within a day or two. If it gets worse, call the clinic.<br><a href="<?= h($book) ?>" class="btn no-guest">Book a Check-Up</a></div>
        <?php elseif ($level === 1): ?>
            <div class="sym-result sym-1"><strong>Mild for now.</strong> Watch your pet for 2 to 3 days. If it continues or gets worse, book a check-up.<br><a href="<?= h($book) ?>" class="btn no-guest">Book a Check-Up</a></div>
        <?php endif; ?>
<?php if ($level === 1 || $level === 2): ?>
    <div class="cust-card">
        <h2>Suggestions</h2>
        <?php foreach ($picked as $k): ?>
            <p><strong><?= h($symptoms[$k][0]) ?></strong></p>
            <ul><?php foreach ($tips[$k] as $tip): ?><li><?= h($tip) ?></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
        <form method="get" class="cust-card">
            <?php if ($pets): ?>
                <label class="field"><span>Which pet? (optional)</span>
                    <select name="pet"><option value="0">-- Select --</option>
                    <?php foreach ($pets as $p): ?><option value="<?= (int)$p['pet_id'] ?>" <?= $p['pet_id'] == $petId ? 'selected' : '' ?>><?= h($p['pet_name']) ?></option><?php endforeach; ?>
                    </select></label>
            <?php endif; ?>
            <?php foreach ($groups as $lv => $label): ?>
                <fieldset class="sym-group"><legend><?= h($label) ?></legend>
                <?php foreach ($symptoms as $key => [$text, $l]): if ($l !== $lv) continue; ?>
                    <label class="check"><input type="checkbox" name="sym[]" value="<?= h($key) ?>" <?= in_array($key, $picked) ? 'checked' : '' ?>> <?= h($text) ?></label>
                <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <div class="form-actions"><button type="submit" class="btn">Check</button></div>
        </form>
    </main>
<?php include '../includes/customer-foot.php'; ?>
