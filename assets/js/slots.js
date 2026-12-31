/**
 * Rendezvouya — Sélecteur dynamique des créneaux disponibles par médecin & spécialité
 * Charge les créneaux réels (libres / occupés) depuis index.php?action=doctor_slots
 * La date vient d'un <input type="date"> (annuaire) ou des 14 jours à cocher (profil médecin).
 */
document.addEventListener('DOMContentLoaded', () => {
    const showMessage = (grid, text) => {
        grid.innerHTML = '<span class="muted" style="font-size:0.82rem;"></span>';
        grid.firstChild.textContent = text;
    };

    // Récapitulatif « mardi 29 décembre 2026 à 10:00, Téléconsultation » (profil médecin)
    const updateSummary = (form) => {
        const summary = form.querySelector('.js-booking-summary');
        if (!summary) return;
        const time = form.elements.appointment_time ? form.elements.appointment_time.value : '';
        const checkedDay = form.querySelector('input[name="appointment_date"]:checked');
        const day = checkedDay?.dataset?.label || form.elements.appointment_date?.value || '';
        const checkedType = form.querySelector('input[name="visit_type"]:checked');
        const type = checkedType?.dataset?.label || '';
        summary.textContent = time ? `${day} à ${time}${type ? ', ' + type : ''}` : 'Choisissez un créneau libre.';
    };

    const loadSlots = async (picker, form) => {
        const timeInput = form.elements.appointment_time;
        const durationLabel = form.querySelector('.js-slot-duration');
        const grid = picker.querySelector('.js-slot-grid');
        const dateVal = form.elements.appointment_date.value;
        if (!grid || !dateVal || !picker.dataset.doctorId) return;

        const selectSlot = (button, time) => {
            grid.querySelectorAll('.slot-chip').forEach((chip) => {
                chip.classList.toggle('slot-chip--selected', chip === button);
                chip.setAttribute('aria-pressed', String(chip === button));
            });
            timeInput.value = time;
            timeInput.dispatchEvent(new Event('input')); // efface l'erreur « champ obligatoire »
            updateSummary(form);
        };

        // Garde le jour choisi au milieu du bandeau (profil médecin)
        const pill = picker.querySelector('.date-pill:has(input:checked)');
        if (pill) {
            const strip = pill.parentElement;
            strip.scrollLeft = pill.offsetLeft - (strip.clientWidth - pill.offsetWidth) / 2;
        }

        showMessage(grid, 'Chargement des créneaux...');
        timeInput.value = '';
        updateSummary(form);

        try {
            const resp = await fetch(
                `index.php?action=doctor_slots&doctor_id=${encodeURIComponent(picker.dataset.doctorId)}&date=${encodeURIComponent(dateVal)}`,
                { credentials: 'same-origin' }
            );
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            // L'utilisateur a changé de date pendant le chargement : cette réponse est périmée
            if (form.elements.appointment_date.value !== dateVal) return;

            if (durationLabel && data.duration) {
                durationLabel.textContent = `Séance : ${data.duration} min`;
            }

            const slots = Array.isArray(data.slots) ? data.slots : [];
            // Back Office, modification : le créneau actuel du rendez-vous reste disponible pour lui-même
            const [ownDoctor, ownDate, ownTime] = (picker.dataset.keep || '').split('|');
            if (ownTime && ownDoctor === picker.dataset.doctorId && ownDate === dateVal) {
                const own = slots.find((slot) => slot.time === ownTime);
                if (own) own.available = true;
                else slots.push({ time: ownTime, available: true });
            }
            const freeSlots = slots.filter((slot) => slot.available);
            if (!freeSlots.length) {
                showMessage(grid, 'Aucun créneau libre à cette date. Choisissez un autre jour.');
                return;
            }
            // Créneau présélectionné : celui déjà choisi avant une erreur, sinon le premier libre
            const preferred = freeSlots.find((slot) => slot.time === picker.dataset.selectedTime) || freeSlots[0];

            grid.innerHTML = '';
            slots.forEach((slot) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'slot-chip' + (slot.available ? '' : ' slot-chip--booked');
                btn.textContent = slot.time;
                btn.disabled = !slot.available;
                grid.appendChild(btn);

                if (slot.available) {
                    btn.addEventListener('click', () => selectSlot(btn, slot.time));
                    if (slot === preferred) selectSlot(btn, slot.time);
                } else {
                    btn.title = 'Déjà réservé';
                    btn.setAttribute('aria-label', `${slot.time}, déjà réservé`);
                }
            });
        } catch (err) {
            showMessage(grid, 'Impossible de charger les créneaux. Rechargez la page.');
        }
    };

    document.querySelectorAll('.js-slot-picker[data-doctor-id]').forEach((picker) => {
        const form = picker.closest('form');
        if (!form) return;

        form.addEventListener('change', (event) => {
            // Back Office : le médecin se choisit dans une liste
            if (event.target.name === 'doctor_id') {
                picker.dataset.doctorId = event.target.value;
                loadSlots(picker, form);
            }
            if (event.target.name === 'appointment_date') loadSlots(picker, form);
            if (event.target.name === 'visit_type') updateSummary(form);
        });

        // Formulaire replié (« Déplacer ce rendez-vous ») : on charge seulement à l'ouverture
        const details = picker.closest('details');
        if (details && !details.open) {
            details.addEventListener('toggle', () => loadSlots(picker, form), { once: true });
        } else {
            loadSlots(picker, form);
        }
    });
});
