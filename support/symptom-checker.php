<?php
// rule-based symptom checker: it is NOT a diagnosis, it only suggests how urgent a visit is
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Symptom Checker';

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
$animals = array_keys($CLINIC['species']); // Cat, Dog, Rabbit, Bird
$animal = in_array($_GET['animal'] ?? '', $animals, true) ? $_GET['animal'] : '';
// rabbits and birds that stop eating need help at once
if ($animal === 'Rabbit' || $animal === 'Bird') $symptoms['eat'][1] = 3;
$level = $picked ? max(array_map(function ($k) use ($symptoms) { return $symptoms[$k][1]; }, $picked)) : 0;
$book = '../form/submit.php';
$checked = isset($_GET['sym']); // the form was sent

// two suggestions for each "see a vet soon" and "mild" sign
$tips = [
    'vomit'  => ['Keep fresh water available and offer small sips often.', 'Note how often it happens and take a photo if there is blood.'],
    'eat'    => ['Note when your pet last ate and drank.', 'Offer the usual food and fresh water, and do not force-feed.'],
    'limp'   => ['Keep your pet resting and stop jumping or running.', 'Do not give human painkillers, as many are poisonous to pets.'],
    'eye'    => ['Gently wipe away discharge with a clean, damp cloth.', 'Do not use human eye drops, and stop your pet rubbing the eye.'],
    'lump'   => ['Take a photo and note its size so you can see changes.', 'Do not squeeze or try to drain it.'],
    'itch'   => ['Check the skin and fur for fleas, redness or sores.', 'Think about any new food, shampoo or bedding.'],
    'sneeze' => ['Keep your pet away from smoke, dust and sprays.', 'Keep it apart from other pets and watch for discharge.'],
    'quiet'  => ['Give your pet a calm, comfortable place to rest.', 'Check that it is still eating, drinking and using the toilet.'],
    'nails'  => ['Brush gently, a little at a time.', 'Ask a groomer to trim nails and remove mats instead of cutting close to the skin.'],
];
// advice that differs by animal replaces the general suggestions above
$byAnimal = [
    'Dog' => [
        'limp'   => ['Walk your dog on a lead only, for toilet breaks.', 'Do not give human painkillers, as many are poisonous to dogs.'],
        'itch'   => ['Check for fleas and ticks, especially around the ears and paws.', 'Use only flea products made for dogs.'],
    ],
    'Cat' => [
        'vomit'  => ['Keep fresh water available and check the litter box.', 'Look for hairballs, string or plants, and do not pull out any string.'],
        'limp'   => ['Keep your cat indoors and stop it jumping high.', 'Never give paracetamol or other human painkillers to a cat.'],
        'itch'   => ['Check for fleas with a fine comb.', 'Never use dog flea products on a cat, as some are poisonous.'],
    ],
    'Rabbit' => [
        'vomit'  => ['Rabbits cannot vomit, so call the clinic today about diarrhoea.', 'Keep hay and fresh water available.'],
        'itch'   => ['Check for flakes, mites or sores.', 'Do not bathe your rabbit or use cat or dog flea products.'],
        'quiet'  => ['Check that it is still eating hay and passing droppings.', 'If it stops eating or passing droppings, get help at once.'],
        'nails'  => ['Brush gently and never bathe your rabbit.', 'Ask a vet or groomer to trim nails and remove mats.'],
    ],
    'Bird' => [
        'vomit'  => ['Watch the droppings and keep the cage clean.', 'Keep your bird warm and call the clinic today.'],
        'limp'   => ['Move perches lower and keep the cage quiet.', 'Do not splint the leg or give any medicine yourself.'],
        'itch'   => ['Check for bald patches, damaged feathers or mites.', 'Do not use sprays or powders unless a vet advises them.'],
        'sneeze' => ['Keep away from smoke, sprays and non-stick pan fumes.', 'Watch for tail bobbing or open-mouth breathing, which is an emergency.'],
        'quiet'  => ['Birds often hide illness, so call the clinic soon.', 'Keep your bird warm, calm and away from draughts.'],
        'nails'  => ['Check the nails and feathers without pulling anything.', 'Ask a vet to trim nails or the beak.'],
    ],
];
$tips = array_merge($tips, $byAnimal[$animal] ?? []);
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
            <label class="field"><span>Which animal? (optional)</span>
                <select name="animal"><option value="">-- Select --</option>
                <?php foreach ($animals as $a): ?><option value="<?= h($a) ?>" <?= $a === $animal ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach; ?>
                </select></label>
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
