(() => {
    const money = value => `${new Intl.NumberFormat('pl-PL', { maximumFractionDigits: 0 }).format(value)} zł`;
    const nightsBetween = (start, end) => {
        if (!start || !end) return 0;
        const nights = (Date.parse(`${end}T00:00:00Z`) - Date.parse(`${start}T00:00:00Z`)) / 86400000;
        return Number.isFinite(nights) && nights > 0 ? nights : 0;
    };
    const nightsLabel = nights => `${nights} ${nights === 1 ? 'noc' : nights < 5 ? 'noce' : 'nocy'}`;

    document.querySelectorAll('[data-booking-panel]').forEach(panel => {
        const select = panel.querySelector('[data-room-select]');
        const checkIn = panel.querySelector('[data-check-in]');
        const checkOut = panel.querySelector('[data-check-out]');
        const guestsInput = panel.querySelector('[data-guests-value]');
        const guestsLabel = panel.querySelector('[data-guests-label]');
        const link = panel.querySelector('[data-booking-link]');
        if (!select || !checkIn || !checkOut || !guestsInput || !link) return;

        // ---- kalendarz zajętych dat (#22) ----
        const calendar = panel.querySelector('[data-booking-calendar]');
        const conflict = panel.querySelector('[data-booking-conflict]');
        const today = new Date().toISOString().slice(0, 10);
        const months = ['Styczeń', 'Luty', 'Marzec', 'Kwiecień', 'Maj', 'Czerwiec', 'Lipiec', 'Sierpień', 'Wrzesień', 'Październik', 'Listopad', 'Grudzień'];
        const iso = date => date.toISOString().slice(0, 10);
        const addDays = (value, days) => iso(new Date(Date.parse(`${value}T00:00:00Z`) + days * 86400000));
        let viewMonth = new Date(`${(checkIn.value || today).slice(0, 7)}-01T00:00:00Z`);

        const bookedSet = () => {
            try {
                return new Set(JSON.parse(select.selectedOptions[0].dataset.booked || '[]'));
            } catch {
                return new Set();
            }
        };
        const rangeIsFree = (start, end, booked) => {
            for (let day = start; day && end && day < end; day = addDays(day, 1)) {
                if (booked.has(day)) return false;
            }
            return true;
        };

        const renderCalendar = () => {
            if (!calendar) return;
            const booked = bookedSet();
            const grid = calendar.querySelector('[data-calendar-grid]');
            const year = viewMonth.getUTCFullYear();
            const month = viewMonth.getUTCMonth();
            calendar.querySelector('[data-calendar-title]').textContent = `${months[month]} ${year}`;
            const first = new Date(Date.UTC(year, month, 1));
            const offset = (first.getUTCDay() + 6) % 7; // poniedziałek = 0
            const days = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
            const cells = ['Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'So', 'Nd'].map(d => `<span class="dow">${d}</span>`);
            for (let i = 0; i < offset; i++) cells.push('<span></span>');
            for (let d = 1; d <= days; d++) {
                const value = iso(new Date(Date.UTC(year, month, d)));
                const classes = [];
                if (value < today) classes.push('past');
                else if (booked.has(value)) classes.push('busy');
                if (checkIn.value && checkOut.value && value >= checkIn.value && value < checkOut.value) classes.push('picked');
                if (value === checkIn.value) classes.push('start');
                const disabled = value < today || booked.has(value);
                cells.push(`<button type="button" class="${classes.join(' ')}" data-day="${value}" ${disabled ? 'disabled' : ''}>${d}</button>`);
            }
            grid.innerHTML = cells.join('');
        };

        calendar?.querySelector('[data-calendar-prev]')?.addEventListener('click', () => {
            const prev = new Date(Date.UTC(viewMonth.getUTCFullYear(), viewMonth.getUTCMonth() - 1, 1));
            if (iso(prev).slice(0, 7) >= today.slice(0, 7)) viewMonth = prev;
            renderCalendar();
        });
        calendar?.querySelector('[data-calendar-next]')?.addEventListener('click', () => {
            viewMonth = new Date(Date.UTC(viewMonth.getUTCFullYear(), viewMonth.getUTCMonth() + 1, 1));
            renderCalendar();
        });
        // klik: pierwszy dzień = zameldowanie, drugi = wymeldowanie
        calendar?.addEventListener('click', event => {
            const day = event.target.closest('[data-day]')?.dataset.day;
            if (!day) return;
            if (calendar.dataset.picking !== 'end' || !checkIn.value || day <= checkIn.value) {
                checkIn.value = day;
                checkOut.value = addDays(day, 1);
                calendar.dataset.picking = 'end';
            } else {
                checkOut.value = day;
                calendar.dataset.picking = 'start';
            }
            update();
        });

        const update = () => {
            const option = select.selectedOptions[0];
            const price = Number(option.dataset.price || 0);
            const capacity = Number(option.dataset.capacity || 1);
            const guests = Math.min(capacity, Math.max(1, Number(guestsInput.value) || 1));
            const nights = nightsBetween(checkIn.value, checkOut.value);
            guestsInput.value = guests;
            if (guestsLabel) guestsLabel.textContent = `${guests} ${guests === 1 ? 'gość' : 'gości'}`;
            panel.querySelector('[data-room-price]').textContent = money(price);
            panel.querySelector('[data-rate]').textContent = money(price);
            panel.querySelector('[data-nights]').textContent = nightsLabel(nights);
            panel.querySelector('[data-total]').textContent = money(price * nights);
            panel.querySelector('[data-grand-total]').textContent = money(price * nights);
            checkOut.min = checkIn.value ? new Date(Date.parse(`${checkIn.value}T00:00:00Z`) + 86400000).toISOString().slice(0, 10) : '';

            const url = new URL(panel.dataset.authenticated === 'true'
                ? panel.dataset.routeTemplate.replace('ROOM_ID', option.value)
                : panel.dataset.loginUrl, window.location.origin);
            if (panel.dataset.authenticated === 'true') {
                url.searchParams.set('check_in', checkIn.value);
                url.searchParams.set('check_out', checkOut.value);
                url.searchParams.set('guests', guests);
            }
            link.href = url;

            const free = rangeIsFree(checkIn.value, checkOut.value, bookedSet());
            if (conflict) conflict.hidden = free;
            link.classList.toggle('is-disabled', !free);
            link.setAttribute('aria-disabled', free ? 'false' : 'true');
            renderCalendar();
        };

        link.addEventListener('click', event => {
            if (link.getAttribute('aria-disabled') === 'true') event.preventDefault();
        });

        panel.querySelector('[data-guests-minus]')?.addEventListener('click', () => {
            guestsInput.value = Math.max(1, Number(guestsInput.value) - 1);
            update();
        });
        panel.querySelector('[data-guests-plus]')?.addEventListener('click', () => {
            guestsInput.value = Math.min(Number(select.selectedOptions[0].dataset.capacity), Number(guestsInput.value) + 1);
            update();
        });
        [select, checkIn, checkOut].forEach(input => input.addEventListener('change', update));
        update();
    });

    document.querySelectorAll('[data-booking-form]').forEach(form => {
        const update = () => {
            const checkIn = form.querySelector('[name="check_in"]').value;
            const checkOut = form.querySelector('[name="check_out"]').value;
            const nights = nightsBetween(checkIn, checkOut);
            const extras = [...form.querySelectorAll('[data-extra-price]:checked')]
                .reduce((sum, input) => sum + Number(input.dataset.extraPrice || 0), 0);
            const total = Number(form.dataset.roomRate) * nights + extras;
            form.querySelector('[data-nights]').textContent = nights ? nightsLabel(nights) : '—';
            form.querySelector('[data-room-total]').textContent = nights ? money(Number(form.dataset.roomRate) * nights) : '—';
            form.querySelector('[data-booking-total]').textContent = nights ? money(total) : '—';
            form.querySelector('[data-extra-total]').textContent = money(extras);
        };

        form.addEventListener('change', update);
        update();
    });
})();
