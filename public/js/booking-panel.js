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
        };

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
