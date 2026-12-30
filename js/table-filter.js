// .filter-bar[data-filter-table=id] filters that table; data-col = column index
// text boxes match partially, dropdowns exactly
// options are sorted with numbers in order (2 before 10); data-sort="text" sorts as plain text (hex IDs: 009, 00A, 010), "none" keeps the table's order
document.querySelectorAll('.filter-bar').forEach(bar => {
    const table = document.getElementById(bar.dataset.filterTable);
    const body = table.tBodies[0];
    const rows = [...body.rows].filter(row => !row.classList.contains('empty-row'));
    const controls = [...bar.querySelectorAll('[data-col]')];
    table.classList.add('filtered'); // restripe visible rows

    // full text on hover
    rows.forEach(row => [...row.cells].forEach(td => {
        if (!td.classList.contains('actions')) td.title = td.textContent.trim();
    }));

    // "no results" row
    const noMatch = body.insertRow();
    noMatch.className = 'empty-row';
    noMatch.hidden = true;
    const cell = noMatch.insertCell();
    cell.colSpan = table.tHead.rows[0].cells.length;
    cell.textContent = 'No matching rows.';

    // data-filter-value, else the text
    function cellValue(row, col) {
        const td = row.cells[col];
        return (td.dataset.filterValue ?? td.textContent).trim();
    }

    // passes every filter except `skip`?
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

    // only offer values still visible under the other filters
    function setOptions(control, values) {
        const isSelect = control.tagName === 'SELECT';
        const list = isSelect ? control : document.getElementById(control.getAttribute('list'));
        const chosen = control.value;
        // keep the current choice
        if (isSelect && chosen !== '' && !values.includes(chosen)) values.push(chosen);
        // keep "All ..."
        const first = isSelect ? [list.options[0]] : [];
        list.replaceChildren(...first, ...values.map(value => new Option(value, value)));
        if (isSelect) control.value = chosen;
    }

    function update() {
        let shown = 0;
        rows.forEach(row => {
            const show = passes(row);
            row.hidden = !show;
            row.classList.toggle('row-odd', show && shown % 2 === 0);
            if (show) shown++;
        });
        noMatch.hidden = shown > 0 || rows.length === 0;

        controls.forEach(control => {
            let values = [...new Set(rows.filter(row => passes(row, control)).map(row => cellValue(row, control.dataset.col)))];
            if (control.dataset.sort !== 'none') {
                values.sort((a, b) => a.localeCompare(b, undefined, { numeric: control.dataset.sort !== 'text' }));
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
