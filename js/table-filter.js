// table filters: each .filter-bar[data-filter-table] filters the rows of the table with that id
// each control has data-col, the column it filters (0 = first)
// text boxes match any part of the value; dropdowns match it exactly
// every control only offers values found in the rows that the other filters leave visible
document.querySelectorAll('.filter-bar').forEach(bar => {
    const table = document.getElementById(bar.dataset.filterTable);
    const body = table.tBodies[0];
    const rows = [...body.rows].filter(row => !row.classList.contains('empty-row'));
    const controls = [...bar.querySelectorAll('[data-col]')];
    table.classList.add('filtered'); // stripes now follow the visible rows, see style.css

    // hovering a cell shows its full text, for values cut off with "..."
    rows.forEach(row => [...row.cells].forEach(td => {
        if (!td.classList.contains('actions')) td.title = td.textContent.trim();
    }));

    // shown when the filters hide every row
    const noMatch = body.insertRow();
    noMatch.className = 'empty-row';
    noMatch.hidden = true;
    const cell = noMatch.insertCell();
    cell.colSpan = table.tHead.rows[0].cells.length;
    cell.textContent = 'No matching rows.';

    // a cell's value for filtering: data-filter-value if it has one, else its text
    function cellValue(row, col) {
        const td = row.cells[col];
        return (td.dataset.filterValue ?? td.textContent).trim();
    }

    // does the row pass every filter, apart from `skip`?
    function passes(row, skip) {
        return controls.every(control => {
            const wanted = control.value.trim();
            if (control === skip || wanted === '') return true;
            const value = cellValue(row, control.dataset.col);
            return control.tagName === 'SELECT'
                ? value === wanted
                : value.toLowerCase().includes(wanted.toLowerCase());
        });
    }

    // refill a dropdown or suggestion list, keeping the first option of a dropdown ("All ...")
    function setOptions(control, values) {
        const isSelect = control.tagName === 'SELECT';
        const list = isSelect ? control : document.getElementById(control.getAttribute('list'));
        const chosen = control.value;
        // a dropdown keeps its current choice, even if the other filters have just ruled it out
        if (isSelect && chosen !== '' && !values.includes(chosen)) values.push(chosen);
        // keep a dropdown's first option ("All ..."), replace everything else
        const first = isSelect ? [list.options[0]] : [];
        list.replaceChildren(...first, ...values.map(value => new Option(value, value)));
        if (isSelect) control.value = chosen;
    }

    function update() {
        let shown = 0;
        rows.forEach(row => {
            const show = passes(row);
            row.hidden = !show;
            row.classList.toggle('row-odd', show && shown % 2 === 0); // keeps the stripes even with hidden rows
            if (show) shown++;
        });
        noMatch.hidden = shown > 0 || rows.length === 0;

        controls.forEach(control => {
            let values = [...new Set(rows.filter(row => passes(row, control)).map(row => cellValue(row, control.dataset.col)))];
            if (control.dataset.sort !== 'none') {
                values.sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
            }
            setOptions(control, values);
        });
    }

    controls.forEach(control => control.addEventListener('input', update));
    bar.querySelector('.filter-clear')?.addEventListener('click', () => {
        controls.forEach(control => control.value = '');
        update();
    });

    update();
});
