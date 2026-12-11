// tabs: .tab links with data-tab switch between .tab-panel blocks with the same data-tab, without reloading
// a green pill slides behind the active tab, and the new panel fades in
// without JavaScript the tabs still work as normal links (?view=...)
document.querySelectorAll('.tabs').forEach(tabs => {
    const tabLinks = tabs.querySelectorAll('.tab');
    const panels = document.querySelectorAll('.tab-panel');

    const pill = document.createElement('span');
    pill.className = 'tab-pill';
    tabs.prepend(pill);
    tabs.classList.add('has-pill');

    function movePill(tab) {
        pill.style.width = tab.offsetWidth + 'px';
        pill.style.transform = 'translateX(' + (tab.offsetLeft - 4) + 'px)'; // 4px: the .tabs padding
    }

    // place the pill under the active tab without animating on page load
    pill.style.transition = 'none';
    movePill(tabs.querySelector('.tab-active') || tabLinks[0]);
    pill.offsetWidth; // apply the position before turning the transition back on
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

            // keep the address in step, so a refresh or bookmark opens this tab
            history.replaceState(null, '', tab.getAttribute('href'));
        });
    });

    // the pill's size depends on the text, so re-measure if the window changes
    window.addEventListener('resize', () => movePill(tabs.querySelector('.tab-active')));
});
