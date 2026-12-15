// nav dropdowns, one open at a time
const dropboxes = document.querySelectorAll('.dropbox');

function closeAll(except) {
    dropboxes.forEach(box => {
        if (box !== except) {
            box.classList.remove('open');
            box.querySelector('.dropbox-toggle').setAttribute('aria-expanded', 'false');
        }
    });
}

dropboxes.forEach(box => {
    const toggle = box.querySelector('.dropbox-toggle');
    toggle.addEventListener('click', () => {
        const isOpen = box.classList.toggle('open');
        toggle.setAttribute('aria-expanded', isOpen);
        closeAll(box);
    });
});

// click outside or Esc to close
document.addEventListener('click', (e) => {
    if (!e.target.closest('.dropbox')) closeAll();
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAll();
});
