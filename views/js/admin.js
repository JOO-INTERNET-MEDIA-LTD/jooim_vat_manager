'use strict';

document.querySelectorAll('.jooim-vat-admin').forEach((root) => {
    const dialog = root.querySelector('[data-vat-delete-dialog]');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    const form = dialog.querySelector('form');
    let trigger = null;
    root.querySelectorAll('[data-vat-delete]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.defaultPrevented) {
                return;
            }
            form.elements.profile_id.value = link.dataset.vatDelete;
            form.elements.revision.value = link.dataset.vatRevision;
            dialog.showModal();
            trigger = link;
            event.preventDefault();
        });
    });
    dialog.querySelector('[data-vat-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (trigger) {
            trigger.focus();
            trigger = null;
        }
    });
});

document.querySelectorAll('.jooim-vat-editor [data-vat-group]').forEach((group) => {
    const rows = group.querySelector('[data-vat-rows]');
    const template = group.querySelector('[data-vat-row-template]');
    const add = group.querySelector('[data-vat-add-row]');
    if (rows.hasAttribute('data-vat-fallback')) {
        rows.firstElementChild.remove();
    }
    let nextIndex = rows.children.length;

    function requireCompletedRow(row) {
        const filled = Array.from(row.querySelectorAll('input, select')).some((field) => field.value.trim() !== '');
        row.querySelectorAll('select, input[name$="[from]"]').forEach((field) => {
            field.required = filled;
        });
    }

    function updateButtons() {
        add.hidden = false;
        add.disabled = rows.children.length >= Number(group.dataset.vatLimit);
        rows.querySelectorAll('[data-vat-row]').forEach((row) => {
            row.querySelector('[data-vat-remove-row]').hidden = false;
            requireCompletedRow(row);
        });
    }

    add.addEventListener('click', () => {
        if (add.disabled) {
            return;
        }
        const row = template.content.cloneNode(true);
        row.querySelectorAll('[id], [name], [for]').forEach((element) => {
            for (const attr of ['id', 'name', 'for']) {
                const value = element.getAttribute(attr);
                if (value) {
                    element.setAttribute(attr, value.replace('__INDEX__', String(nextIndex)));
                }
            }
        });
        ++nextIndex;
        const firstControl = row.querySelector('input:not([type="hidden"]), select');
        rows.append(row);
        updateButtons();
        firstControl.focus();
    });
    rows.addEventListener('input', (event) => {
        requireCompletedRow(event.target.closest('[data-vat-row]'));
    });
    rows.addEventListener('invalid', () => { group.open = true; }, true);
    rows.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-vat-remove-row]');
        if (remove) {
            remove.closest('[data-vat-row]').remove();
            updateButtons();
            add.focus();
        }
    });
    updateButtons();
});

document.querySelectorAll('.jooim-vat-editor').forEach((editor) => {
    const number = editor.elements.vatNumber;
    const country = editor.elements.seatCountry;
    const initial = [country.value, number.value];
    const status = editor.querySelector('[data-vat-number-status]');
    const changed = editor.querySelector('[data-vat-number-changed]');

    function updateVatStatus() {
        const same = initial[0] === country.value && initial[1] === number.value;
        status.hidden = !same;
        changed.hidden = same;
        editor.querySelectorAll('[data-vat-register-country]').forEach((link) => {
            link.hidden = link.dataset.vatRegisterCountry !== country.value;
        });
    }

    country.addEventListener('change', updateVatStatus);
    number.addEventListener('input', updateVatStatus);
});
