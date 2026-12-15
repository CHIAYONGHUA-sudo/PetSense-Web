// showPopup(message, type): the same top-right toast as includes/popup.php, from JavaScript
// type 'success' (fades after 5s) or 'error' (stays until closed)
function showPopup(message, type = 'success') {
    document.getElementById('popup')?.remove(); // one at a time

    const isError = type === 'error';
    const popup = document.createElement('div');
    popup.className = 'popup ' + (isError ? 'popup-error' : 'popup-success');
    popup.id = 'popup';
    popup.setAttribute('role', isError ? 'alert' : 'status');

    const text = document.createElement('div');
    text.className = 'popup-text';
    const title = document.createElement('strong');
    title.textContent = isError ? 'Something went wrong' : 'Success';
    const body = document.createElement('span');
    body.textContent = message;
    text.append(title, body);

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'popup-close';
    closeButton.setAttribute('aria-label', 'Close');
    closeButton.innerHTML = '&times;';

    popup.append(text, closeButton);
    document.body.append(popup);

    const close = () => {
        popup.classList.add('popup-leaving');
        setTimeout(() => popup.remove(), 300); // after the slide-out
    };
    closeButton.addEventListener('click', close);

    if (!isError) {
        // pause on hover
        let timer = setTimeout(close, 5000);
        popup.addEventListener('mouseenter', () => clearTimeout(timer));
        popup.addEventListener('mouseleave', () => timer = setTimeout(close, 2000));
    }
}

// [data-copy="text"] copies that text when clicked, and says so in a pop-up
document.addEventListener('click', async (e) => {
    const target = e.target.closest('[data-copy]');
    if (!target) return;
    const value = target.dataset.copy;
    try {
        await navigator.clipboard.writeText(value);
        showPopup('Copied ' + value + ' to the clipboard.');
    } catch {
        showPopup('Could not copy ' + value + '. Please select and copy it by hand.', 'error');
    }
});
