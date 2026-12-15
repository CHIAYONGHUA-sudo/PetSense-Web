// .tab[data-tab] switches .tab-panel without reloading; falls back to ?view= links
document.querySelectorAll('.tabs').forEach(tabs => {
    const tabLinks = tabs.querySelectorAll('.tab');
    const panels = document.querySelectorAll('.tab-panel');

    const pill = document.createElement('span');
    pill.className = 'tab-pill';
    tabs.prepend(pill);
    tabs.classList.add('has-pill');

    function movePill(tab) {
        pill.style.width = tab.offsetWidth + 'px';
        pill.style.transform = 'translateX(' + (tab.offsetLeft - 4) + 'px)'; // minus .tabs padding
    }

    // no animation on load
    pill.style.transition = 'none';
    movePill(tabs.querySelector('.tab-active') || tabLinks[0]);
    pill.offsetWidth; // force reflow
    pill.style.transition = '';

    tabLinks.forEach(tab => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            if (tab.classList.contains('tab-active')) return;

            tabLinks.forEach(t => t.classList.toggle('tab-active', t === tab));
            movePill(tab);

            panels.forEach(panel => {
                const show = panel.dataset.tab === tab.dataset.tab;
                panel.hidden = !show;
                panel.classList.toggle('tab-panel-enter', show);
            });

            // keep the tab on refresh
            history.replaceState(null, '', tab.getAttribute('href'));
        });
    });

    // re-measure on resize
    window.addEventListener('resize', () => movePill(tabs.querySelector('.tab-active')));
});
