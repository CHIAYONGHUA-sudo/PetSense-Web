// two presses to save a form: <form data-confirm-changes> (see user/settings.php)
//   1st press of [data-save]  "Save Changes"    -> lists what changed, becomes "Confirm Changes"
//                                                  and [data-back] "Back" becomes [data-revert] "Revert Changes"
//   2nd press                 "Confirm Changes" -> sends the form
//   "Revert Changes"                            -> puts every field back to its saved value
// typing again after the 1st press asks for the first press again, so the list is never out of date
// inputs with data-old (from a failed save) start with that value, but Revert still goes to the saved one
document.querySelectorAll('form[data-confirm-changes]').forEach(form => {
    const save   = form.querySelector('[data-save]');
    const back   = form.querySelector('[data-back]');
    const revert = form.querySelector('[data-revert]');
    const note   = form.querySelector('.confirm-note');
    const inputs = [...form.querySelectorAll('input[data-label]')];
    let confirming = false;

    // labels of the changed fields, each once (the three password boxes count as one)
    const changed = () => [...new Set(inputs.filter(i => i.value !== i.defaultValue).map(i => i.dataset.label))];

    const setConfirming = on => {
        confirming = on;
        save.textContent = on ? 'Confirm Changes' : 'Save Changes';
        save.classList.toggle('btn-confirm', on);
        back.hidden = on;
        revert.hidden = !on;
        note.hidden = !on;
        if (on) {
            note.textContent = 'Press Confirm Changes again to save: ' + changed().join(', ') + '.';
        }
    };

    const refresh = () => {
        if (confirming) setConfirming(false);
        save.disabled = changed().length == 0;
    };

    inputs.forEach(i => {
        if (i.dataset.old !== undefined) i.value = i.dataset.old;
        i.addEventListener('input', refresh);
    });

    form.addEventListener('submit', e => {
        if (!confirming) {
            e.preventDefault();
            if (changed().length) setConfirming(true);
            save.focus();
        }
        // 2nd press: the browser has already checked required/pattern before this runs
    });

    revert.addEventListener('click', () => {
        form.reset(); // back to each input's value="" from the page
        refresh();
        back.focus();
    });

    refresh();
});
