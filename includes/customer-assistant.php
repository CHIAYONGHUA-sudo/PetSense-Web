<?php /** @var string $root */ ?>
<?php // chat button and panel, shown on every customer page; the logic is in js/customer-assistant.js and support/assistant.php ?>
<button type="button" id="ca-open" class="ca-open" aria-expanded="false" aria-controls="ca-panel">Ask PetSense</button>
<section id="ca-panel" class="ca-panel" hidden aria-label="PetSense assistant">
    <header><strong>PetSense assistant</strong><button type="button" id="ca-close" aria-label="Close chat">&times;</button></header>
    <div id="ca-log" class="ca-log" aria-live="polite"></div>
    <div class="ca-chips">
        <button type="button">When can I pick up my pet?</button>
        <button type="button">Do I owe any fees?</button>
        <button type="button">How do I book a visit?</button>
        <button type="button">My pet is sick</button>
    </div>
    <form id="ca-form"><input id="ca-input" maxlength="200" placeholder="Type your question" aria-label="Your question" autocomplete="off"><button type="submit" class="btn">Send</button></form>
</section>
<script>window.PETSENSE = {root: <?= json_encode($root) ?>, csrf: <?= json_encode($_SESSION['csrf']) ?>};</script>
<script src="<?= $root ?>/js/customer-assistant.js?v=<?= filemtime(__DIR__ . '/../js/customer-assistant.js') ?>"></script>
