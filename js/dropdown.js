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

// a menu that would stick out past the right edge (narrow screens) opens right-aligned instead
// (closed menus are only invisible, so they'd still add a sideways scrollbar)
function fitMenus() {
    dropboxes.forEach(box => {
        const menu = box.querySelector('.dropbox-menu');
        if (!menu || box.classList.contains('profile')) return; // the profile menu is right-aligned already
        menu.classList.remove('dropbox-menu-right');
        if (menu.getBoundingClientRect().right > document.documentElement.clientWidth) {
            menu.classList.add('dropbox-menu-right');
        }
    });
}
fitMenus();
addEventListener('resize', fitMenus);
