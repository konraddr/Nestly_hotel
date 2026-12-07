// Nestly – rozwijane menu i okna modalne bez Reacta.
// Menu:  <div data-dropdown><button data-dropdown-toggle>…</button><div data-dropdown-menu hidden>…</div></div>
// Okno:  <button data-modal-open="id">  +  <div class="modal-backdrop" id="id" hidden>…<button data-modal-close>…</div>
document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-dropdown-menu]:not([hidden])').forEach((menu) => {
        if (!menu.closest('[data-dropdown]').contains(event.target)) {
            menu.hidden = true;
        }
    });

    const toggle = event.target.closest('[data-dropdown-toggle]');
    if (toggle) {
        const menu = toggle.closest('[data-dropdown]').querySelector('[data-dropdown-menu]');
        if (menu) menu.hidden = !menu.hidden;
    }

    const opener = event.target.closest('[data-modal-open]');
    if (opener) {
        const modal = document.getElementById(opener.dataset.modalOpen);
        if (modal) modal.hidden = false;
    }

    const closer = event.target.closest('[data-modal-close]');
    if (closer) {
        const modal = closer.closest('.modal-backdrop');
        if (modal) modal.hidden = true;
    }

    if (event.target.classList?.contains('modal-backdrop')) {
        event.target.hidden = true;
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-dropdown-menu]:not([hidden]), .modal-backdrop:not([hidden])')
        .forEach((element) => { element.hidden = true; });
});
