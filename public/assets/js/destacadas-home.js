(() => {
    const byId = id => document.getElementById(id);
    const current = byId('featured-current');
    const replace = byId('featured-replace-form');
    const query = byId('featured-query');
    const candidate = byId('featured-candidate');
    const edit = byId('featured-edit');
    const bulk = byId('featured-bulk');
    const list = byId('featured-rows');
    const add = byId('featured-add');
    const error = byId('featured-error');
    const buttons = Array.from(current.querySelectorAll('[data-replace]'));
    const selected = buttons.map(button => button.dataset.replace);
    const limit = Number(list.dataset.limit);
    const options = Array.from(byId('featured-options').content.querySelectorAll('option'));
    let activeButton;

    const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    function showOptions(select, available, value = '') {
        const placeholder = new Option('Elegí una cerveza', '');
        placeholder.disabled = true;
        select.replaceChildren(placeholder, ...available.map(option => option.cloneNode(true)));
        select.value = available.some(option => option.value === value) ? value : '';
    }

    function searchCandidates() {
        const search = normalize(query.value.trim());
        const available = options.filter(option =>
            !selected.includes(option.value) && normalize(option.textContent).includes(search)
        );
        showOptions(candidate, available, candidate.value);
        candidate.options[0].textContent = available.length ? 'Elegí una cerveza' : 'No hay cervezas que coincidan';
        replace.querySelector('[type="submit"]').disabled = !available.length;
    }

    function closeReplace(restoreFocus = false) {
        replace.hidden = true;
        if (activeButton) {
            current.append(replace);
            byId('featured-editor-row').remove();
            activeButton.setAttribute('aria-expanded', 'false');
            activeButton.closest('tr').classList.remove('beer-featured-active');
            if (restoreFocus) activeButton.focus();
            activeButton = null;
        }
    }

    buttons.forEach(button => button.addEventListener('click', () => {
        if (activeButton === button) {
            closeReplace(true);
            return;
        }
        closeReplace();
        activeButton = button;
        button.setAttribute('aria-expanded', 'true');
        const row = button.closest('tr');
        row.classList.add('beer-featured-active');
        const editorRow = byId('featured-editor-row') || row.parentNode.insertRow();
        editorRow.id = 'featured-editor-row';
        const cell = editorRow.cells[0] || editorRow.insertCell();
        cell.colSpan = 3;
        cell.append(replace);
        row.after(editorRow);
        replace.elements.anterior.value = button.dataset.replace;
        byId('featured-replace-title').textContent = 'Reemplazar posición ' + button.dataset.position;
        query.value = '';
        candidate.value = '';
        searchCandidates();
        replace.hidden = false;
        query.focus();
    }));
    query.addEventListener('input', searchCandidates);
    byId('featured-cancel-replace').addEventListener('click', () => closeReplace(true));

    function refreshRows() {
        const rows = Array.from(list.children);
        rows.forEach((row, index) => {
            row.querySelector('select').setAttribute('aria-label', 'Cerveza para posición ' + (index + 1));
            row.querySelector('[data-move="up"]').disabled = index === 0;
            row.querySelector('[data-move="down"]').disabled = index === rows.length - 1;
        });
        add.disabled = rows.length >= Math.min(limit, options.length);
        error.textContent = '';
    }

    function appendRow(id = '') {
        const row = byId('featured-row').content.firstElementChild.cloneNode(true);
        const select = row.querySelector('select');
        showOptions(select, options, id);
        list.append(row);
        return select;
    }

    function showBulk(open) {
        closeReplace();
        current.hidden = open;
        bulk.hidden = !open;
        edit.hidden = open;
        edit.setAttribute('aria-expanded', String(open));
        if (!open) edit.focus();
    }

    edit.addEventListener('click', () => {
        list.replaceChildren();
        selected.forEach(appendRow);
        refreshRows();
        showBulk(true);
        (list.querySelector('select') || add).focus();
    });
    byId('featured-cancel-edit').addEventListener('click', () => showBulk(false));
    add.addEventListener('click', () => {
        const select = appendRow();
        refreshRows();
        select.focus();
    });
    list.addEventListener('change', () => { error.textContent = ''; });
    list.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = button.closest('li');
        if (button.hasAttribute('data-remove')) {
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            refreshRows();
            (next?.querySelector('select') || add).focus();
            return;
        }

        if (button.dataset.move === 'up') row.previousElementSibling.before(row);
        if (button.dataset.move === 'down') row.nextElementSibling.after(row);
        refreshRows();
        row.querySelector('select').focus();
    });
    bulk.addEventListener('submit', event => {
        const values = Array.from(list.querySelectorAll('select'), select => select.value);
        if (values.length > limit) {
            event.preventDefault();
            error.textContent = 'La selección admite hasta ' + limit + ' cervezas.';
        } else if (new Set(values).size !== values.length) {
            event.preventDefault();
            error.textContent = 'Cada cerveza puede ocupar una sola posición.';
        }
    });
})();
