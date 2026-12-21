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

// ---------------------------------------------------------------------------
// T88: czytelne komunikaty o błędnych danych w formularzach (zamiast dymków przeglądarki).
// Pole dostaje czerwoną ramkę i opis pod spodem; pierwszy błąd jest przewijany do widoku.
// Formularz z atrybutem data-native-validation zostaje przy dymkach przeglądarki.
// ---------------------------------------------------------------------------
const fieldLabel = (input) => {
    if (input.type === 'radio') {
        const group = input.closest('[role="radiogroup"], fieldset');
        return (group?.getAttribute('aria-label') || group?.querySelector('legend')?.textContent || '').replace('*', '').trim();
    }
    const label = input.closest('label')?.querySelector(':scope > span')?.textContent
        || (input.id && document.querySelector(`label[for="${input.id}"]`)?.textContent)
        || input.getAttribute('aria-label')
        || input.placeholder
        || '';
    return label.replace('*', '').trim();
};

const messageFor = (input) => {
    const v = input.validity;
    const name = fieldLabel(input);
    const field = name ? `„${name}”` : 'to pole';

    if (v.valueMissing) {
        if (input.type === 'checkbox') return 'Zaznacz to pole, aby przejść dalej.';
        if (input.type === 'radio' || input.tagName === 'SELECT') return name ? `Wybierz opcję: ${name}.` : 'Wybierz jedną z opcji.';
        if (input.type === 'file') return 'Dodaj plik.';
        return name ? `Uzupełnij pole ${field}.` : 'Uzupełnij to pole.';
    }
    if (v.typeMismatch) {
        if (input.type === 'email') return 'Wpisz poprawny adres e-mail, np. jan@przyklad.pl.';
        if (input.type === 'url') return 'Wpisz poprawny adres strony, np. https://nestly.pl.';
        return `Pole ${field} ma nieprawidłowy format.`;
    }
    if (v.badInput) return input.type === 'number' ? `Wpisz w polu ${field} liczbę.` : `Pole ${field} ma nieprawidłowy format.`;
    if (v.rangeUnderflow) return input.type === 'date' ? `Data w polu ${field} nie może być wcześniejsza niż ${input.min}.` : `Wpisz w polu ${field} liczbę nie mniejszą niż ${input.min}.`;
    if (v.rangeOverflow) return input.type === 'date' ? `Data w polu ${field} nie może być późniejsza niż ${input.max}.` : `Wpisz w polu ${field} liczbę nie większą niż ${input.max}.`;
    if (v.stepMismatch) return `Wpisz w polu ${field} poprawną wartość (krok ${input.step}).`;
    if (v.tooShort) return `Pole ${field} jest za krótkie – co najmniej ${input.minLength} znaków (teraz ${input.value.length}).`;
    if (v.tooLong) return `Pole ${field} jest za długie – maksymalnie ${input.maxLength} znaków.`;
    if (v.patternMismatch) return input.title || `Pole ${field} ma nieprawidłowy format.`;
    return input.validationMessage;
};

const holderFor = (input) => {
    if (input.type === 'radio') {
        return input.closest('.verify-types, .icon-picker, .kind-grid, fieldset, [role="radiogroup"]') || input.closest('label') || input.parentElement;
    }
    return input.closest('.field, .form-check, .verify-statement, .mb-3, label') || input.parentElement;
};

const clearError = (input) => {
    const holder = holderFor(input);
    holder?.classList.remove('has-error');
    input.removeAttribute('aria-invalid');
    holder?.querySelector(':scope > .field-error[data-client]')?.remove();
};

const showError = (input) => {
    const holder = holderFor(input);
    if (!holder) return;
    holder.classList.add('has-error');
    input.setAttribute('aria-invalid', 'true');
    holder.querySelector(':scope > .field-error')?.remove();
    const message = document.createElement('small');
    message.className = 'field-error';
    message.dataset.client = '1';
    message.setAttribute('role', 'alert');
    message.textContent = messageFor(input);
    holder.appendChild(message);
};

document.addEventListener('invalid', (event) => {
    const input = event.target;
    const form = input.form;
    if (!form || form.hasAttribute('data-native-validation')) return;
    event.preventDefault();
    showError(input);

    // przewiń do pierwszego błędu tylko raz na próbę wysłania
    if (!form.dataset.scrolledToError) {
        form.dataset.scrolledToError = '1';
        input.focus({ preventScroll: true });
        input.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => delete form.dataset.scrolledToError, 300);
    }
}, true);

['input', 'change'].forEach((type) => {
    document.addEventListener(type, (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement || input instanceof HTMLSelectElement || input instanceof HTMLTextAreaElement)) return;
        if (input.closest('.has-error') && input.checkValidity()) clearError(input);
    });
});

// ---------------------------------------------------------------------------
// T90: licznik znaków przy polach z limitem (x-ui.field :max="…" albo data-char-limit + maxlength)
// ---------------------------------------------------------------------------
const updateCharCounter = (input) => {
    const holder = input.closest('.field') || input.parentElement;
    const counter = holder?.querySelector('[data-char-counter]');
    if (!counter) return;
    const max = parseInt(input.getAttribute('maxlength') || '0', 10);
    const length = input.value.length;
    counter.textContent = `${length} / ${max}`;
    counter.classList.toggle('near-limit', max > 0 && length > max * 0.9);
};

document.addEventListener('input', (event) => {
    if (event.target.matches?.('[data-char-limit]')) updateCharCounter(event.target);
});
document.querySelectorAll('[data-char-limit]').forEach(updateCharCounter);
