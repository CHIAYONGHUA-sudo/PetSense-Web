// profile picture card on user/settings.php: <form data-avatar-picker>
//   choosing a file shows it in the circle straight away, with Save Picture / Cancel
//   Remove needs two presses: "Remove" -> "Confirm Remove" (goes back after 4 seconds)
document.querySelectorAll('form[data-avatar-picker]').forEach(form => {
    const input   = form.querySelector('input[type=file]');
    const preview = form.querySelector('[data-preview]');
    const current = preview.previousElementSibling; // the saved picture or initials
    const idle    = form.querySelector('[data-idle]');
    const chosen  = form.querySelector('[data-chosen]');
    const remove  = form.querySelector('[data-remove]');
    const MAX     = 2 * 1024 * 1024; // same as AVATAR_MAX_SIZE in includes/avatar.php
    let url = null;

    const reset = () => {
        input.value = '';
        if (url) URL.revokeObjectURL(url);
        url = null;
        preview.hidden = true;
        current.hidden = false;
        idle.hidden = false;
        chosen.hidden = true;
    };

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return reset();
        // checked again on the server; this just saves a wasted upload
        if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) {
            reset();
            return showPopup('Please choose a JPG, PNG, GIF or WebP picture.', 'error');
        }
        if (file.size > MAX) {
            reset();
            return showPopup('That picture is too big. Please choose one under 2 MB.', 'error');
        }
        if (url) URL.revokeObjectURL(url);
        url = URL.createObjectURL(file);
        preview.src = url;
        preview.hidden = false;
        current.hidden = true;
        idle.hidden = true;
        chosen.hidden = false;
    });

    form.querySelector('[data-cancel]').addEventListener('click', reset);

    if (remove) {
        remove.addEventListener('click', e => {
            if (remove.dataset.armed) return; // 2nd press: sends the form
            e.preventDefault();
            remove.dataset.armed = '1';
            remove.textContent = 'Confirm Remove';
            remove.classList.add('btn-danger');
            setTimeout(() => {
                delete remove.dataset.armed;
                remove.textContent = 'Remove';
                remove.classList.remove('btn-danger');
            }, 4000);
        });
    }
});
