<?php
// in-page pop-up for a one-time message left in $_SESSION['popup'] by a *_process.php page
// usage: session_start() at the top of the page, then include this just before </body>
if (!empty($_SESSION['popup'])):
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']); // show it once only
    $isError = $popup['type'] == 'error';
?>
<dialog class="popup <?= $isError ? 'popup-error' : 'popup-success' ?>" id="popup">
    <h2><?= $isError ? 'Something went wrong' : 'Success' ?></h2>
    <p><?= htmlspecialchars($popup['message']) ?></p>
    <form method="dialog">
        <button type="submit" autofocus>OK</button>
    </form>
</dialog>
<script>
    const popup = document.getElementById('popup');
    popup.showModal();
    // clicking the dimmed background also closes it
    popup.addEventListener('click', (e) => { if (e.target === popup) popup.close(); });
</script>
<?php endif; ?>
