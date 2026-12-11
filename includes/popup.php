<?php
// small pop-up in the top-right corner for a one-time message left in $_SESSION['popup'] by a *_process.php page
// usage: session_start() at the top of the page, then include this just before </body>
// success messages fade away by themselves after 5 seconds; errors stay until closed, so they can be read
if (!empty($_SESSION['popup'])):
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']); // show it once only
    $isError = $popup['type'] == 'error';
?>
<!-- role alert/status: screen readers announce it without moving focus -->
<div class="popup <?= $isError ? 'popup-error' : 'popup-success' ?>" id="popup" role="<?= $isError ? 'alert' : 'status' ?>">
    <div class="popup-text">
        <strong><?= $isError ? 'Something went wrong' : 'Success' ?></strong>
        <span><?= htmlspecialchars($popup['message']) ?></span>
        <?php if (!empty($popup['link'])): // optional link under the message, e.g. a verification link in test mode ?>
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
        <?php if (!$isError && empty($popup['link'])): // a pop-up with a link stays until closed ?>
        // pause the countdown while the mouse is over it
        let timer = setTimeout(close, 5000);
        popup.addEventListener('mouseenter', () => clearTimeout(timer));
        popup.addEventListener('mouseleave', () => timer = setTimeout(close, 2000));
        <?php endif; ?>
    })();
</script>
<?php endif; ?>
