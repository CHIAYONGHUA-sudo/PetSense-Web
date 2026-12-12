// nav bar dropdowns: click a .dropbox-toggle to open its menu, only one menu open at a time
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

// clicking anywhere else, or pressing Esc, closes the open menu
document.addEventListener('click', (e) => {
    if (!e.target.closest('.dropbox')) closeAll();
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAll();
});
