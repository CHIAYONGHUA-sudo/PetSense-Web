// smooth open/close for <details class="faq-item"> (normally they snap open)
// clicking again mid-way reverses from where it is; skipped if the user prefers reduced motion
document.querySelectorAll('details.faq-item').forEach(details => {
    const summary = details.querySelector('summary');
    let animation = null;

    summary.addEventListener('click', (e) => {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return; // plain toggle
        e.preventDefault();

        const opening = !details.open || details.classList.contains('closing');
        const start = details.offsetHeight; // current height, even mid-animation
        animation?.cancel();

        details.style.overflow = 'hidden';
        if (opening) {
            details.classList.remove('closing');
            details.open = true;
        } else {
            details.classList.add('closing'); // turns the arrow back and fades the answer now
        }

        // closed = just the question (+ the bottom border)
        const end = opening
            ? details.offsetHeight
            : summary.offsetHeight + (details.offsetHeight - details.clientHeight);

        const current = details.animate({ height: [start + 'px', end + 'px'] }, { duration: 250, easing: 'ease' });
        animation = current;
        current.finished.then(() => {
            if (animation !== current) return; // a newer click took over
            animation = null;
            details.style.overflow = '';
            if (!opening) {
                details.open = false;
                details.classList.remove('closing');
            }
        }, () => {}); // cancelled by a newer click: nothing to tidy
    });
});
