<?php
// one-time pop-up from $_SESSION['popup'], include just before </body>
// success fades after 5s, errors stay until closed
if (!empty($_SESSION['popup'])):
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']); // show once
    $isError = $popup['type'] == 'error';
?>
<div class="popup <?= $isError ? 'popup-error' : 'popup-success' ?>" id="popup" role="<?= $isError ? 'alert' : 'status' ?>">
    <div class="popup-text">
        <strong><?= $isError ? 'Something went wrong' : 'Success' ?></strong>
        <span><?= htmlspecialchars($popup['message']) ?></span>
        <?php if (!empty($popup['link'])): // optional link ?>
            <a href="<?= htmlspecialchars($popup['link']) ?>" class="popup-link"><?= htmlspecialchars($popup['linkText'] ?? 'Open link') ?></a>
        <?php endif; ?>
    </div>
    <button type="button" class="popup-close" aria-label="Close">&times;</button>
</div>
<script>
    (() => {
        const popup = document.getElementById('popup');
        const close = () => {
            popup.classList.add('popup-leaving');
            setTimeout(() => popup.remove(), 300); // after the slide-out
        };
        popup.querySelector('.popup-close').addEventListener('click', close);
        <?php if (!$isError && empty($popup['link'])): // stays open if it has a link ?>
        // pause on hover
        let timer = setTimeout(close, 5000);
        popup.addEventListener('mouseenter', () => clearTimeout(timer));
        popup.addEventListener('mouseleave', () => timer = setTimeout(close, 2000));
        <?php endif; ?>
    })();
</script>
<?php endif; ?>
