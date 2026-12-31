/**
 * Rendezvouya — Validation Client JavaScript + Interactions UI
 */
document.addEventListener('DOMContentLoaded', () => {
    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');

    const setFieldError = (input, message) => {
        input.classList.add('input-invalid');
        if (!supportsUserInvalid) {
            input.classList.add('user-invalid-fallback');
            input.classList.remove('user-valid-fallback');
        }
        input.setAttribute('aria-invalid', 'true');
        const group = input.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error') : null;
        if (errEl) {
            errEl.textContent = message;
        }
    };

    const clearFieldError = (input) => {
        input.classList.remove('input-invalid', 'user-invalid-fallback');
        if (!supportsUserInvalid) {
            input.classList.add('user-valid-fallback');
        }
        input.setAttribute('aria-invalid', 'false');
        const group = input.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error') : null;
        if (errEl) {
            errEl.textContent = '';
        }
    };

    // Mêmes règles que Controller::checkFormat() ; le type vient du nom du champ, ou de data-validate-type
    const FORMAT_BY_NAME = {
        full_name: 'name', applicant_name: 'name', customer_name: 'name', card_holder: 'name',
        emergency_contact_name: 'contact_name',
        title: 'label', clinic_name: 'label', specialty: 'label', contract_type: 'label', cnam_status: 'label',
        address: 'label', delivery_address: 'label', cert_title: 'label', cert_institution: 'label', active_ingredient: 'label', laboratory: 'label', form_name: 'label', cat_name: 'label',
        salary_range: 'chars', dosage: 'chars', opening_hours: 'chars', vitals: 'chars',
        visit_reason: 'text', motivation: 'text', bio: 'text', diagnosis: 'text', ordonnance: 'text', comment: 'text',
        body: 'text', answer_body: 'text', medical_context: 'text', indications: 'text', contraindications: 'text', side_effects: 'text',
        cat_description: 'text', symptoms: 'text', allergies: 'text', chronic_conditions: 'text', current_medications: 'text', admin_notes: 'text', notes: 'text',
    };
    const validateFormat = (type, val) => {
        const minLetters = type === 'text' ? 3 : 2;
        if (type === 'name' && !/^[\p{L}\p{M} .'’-]+$/u.test(val)) return 'Nom invalide : lettres, espaces, tirets et apostrophes uniquement (aucun chiffre ni caractère spécial).';
        if (type === 'contact_name' && !/^[\p{L}\p{M} .'’()-]+$/u.test(val)) return 'Nom de contact invalide : lettres, espaces, parenthèses, tirets et apostrophes uniquement (aucun chiffre ni caractère spécial).';
        if ((type === 'label' || type === 'chars') && /[<>{}[\]\\|^~$`=*_@!?#;"%]/.test(val)) return 'Caractères spéciaux non autorisés (< > @ # $ * ! ? ...).';
        if (type !== 'chars' && (val.match(/\p{L}/gu) || []).length < minLetters) return `Écrivez au moins ${minLetters} lettres.`;
        if (/(\p{L})\1{4,}/iu.test(val)) return 'Une même lettre est répétée trop de fois.';
        return '';
    };

    const validateInput = (input) => {
        clearFieldError(input);
        const val = input.value.trim();

        if (input.hasAttribute('required') && val === '') {
            setFieldError(input, 'Ce champ est obligatoire.');
            return false;
        }

        // Obligatoire seulement si un autre champ est rempli (mot de passe actuel / nouveau)
        const requiredWith = document.getElementById(input.dataset.validateRequiredWith || '');
        if (requiredWith && requiredWith.value !== '' && val === '') {
            setFieldError(input, 'Saisissez votre mot de passe actuel pour le modifier.');
            return false;
        }

        const vType = input.dataset.validateType || '';
        if (vType === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            setFieldError(input, 'Adresse email invalide.');
            return false;
        }
        if (vType === 'username' && val !== '' && !/^[a-zA-Z0-9_-]{3,50}$/.test(val)) {
            setFieldError(input, '3 à 50 caractères sans espaces (lettres, chiffres, _ ou -).');
            return false;
        }
        const cleanPhone = val.replace(/[\s-]+/g, '');
        if (vType === 'phone' && !/^[2-9][0-9]{7}$/.test(cleanPhone)) {
            setFieldError(input, 'Numéro tunisien invalide (8 chiffres, commençant par 2 à 9).');
            return false;
        }
        if (vType === 'phone_optional' && val !== '' && !/^[2-9][0-9]{7}$/.test(cleanPhone)) {
            setFieldError(input, 'Téléphone invalide (8 chiffres, commençant par 2 à 9).');
            return false;
        }
        if (vType === 'password' && val !== '') {
            if (input.value.length > 128) {
                setFieldError(input, '128 caractères maximum pour le mot de passe.');
                return false;
            }
            if (!/^(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9]).{8,}$/u.test(input.value)) {
                setFieldError(input, '8 caractères minimum, dont une majuscule, une minuscule et un chiffre.');
                return false;
            }
        }
        const format = ['name', 'contact_name', 'label', 'chars', 'text'].includes(vType) ? vType : FORMAT_BY_NAME[input.name];
        if (format && val !== '' && input.type !== 'hidden' && input.tagName !== 'SELECT') {
            const message = validateFormat(format, val);
            if (message) {
                setFieldError(input, message);
                return false;
            }
        }
        if (vType === 'future_date' && val !== '') {
            const today = new Date().toLocaleDateString('en-CA');
            if (val < today) {
                setFieldError(input, 'Veuillez choisir aujourd\'hui ou une date future.');
                return false;
            }
            const maxYear = new Date().getFullYear() + 2;
            if (val > `${maxYear}-12-31`) {
                setFieldError(input, `Veuillez choisir une date raisonnable (au plus tard en ${maxYear}).`);
                return false;
            }
        }
        if (vType === 'past_or_today' && val !== '') {
            const today = new Date().toLocaleDateString('en-CA');
            if (val > today || val < '1900-01-01') {
                setFieldError(input, 'La date ne peut pas être dans le futur (entre 1900 et aujourd\'hui).');
                return false;
            }
        }

        // Donneur de sang : 18 à 65 ans le jour de la collecte (fallback sur aujourd'hui si min/max absents)
        if (vType === 'donor_birth' && val !== '') {
            const now = new Date();
            const minDate = input.min || `${now.getFullYear() - 65}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            const maxDate = input.max || `${now.getFullYear() - 18}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            if (val < minDate || val > maxDate) {
                setFieldError(input, 'Le donneur doit avoir entre 18 et 65 ans le jour de la collecte.');
                return false;
            }
        }

        // Carte simulée : mêmes règles que FrontController::checkoutOrder()
        if (vType === 'card_number') {
            const digits = val.replace(/[\s-]+/g, '');
            const sum = [...digits].reverse().reduce((total, digit, i) => {
                const value = Number(digit) * (i % 2 === 0 ? 1 : 2);
                return total + (value > 9 ? value - 9 : value);
            }, 0);
            if (!/^[0-9]{12,19}$/.test(digits) || /^(.)\1+$/.test(digits) || sum % 10 !== 0) {
                setFieldError(input, 'Numéro de carte invalide : vérifiez les chiffres.');
                return false;
            }
        }
        if (vType === 'card_expiry') {
            const [, month, year] = /^(0[1-9]|1[0-2])\/([0-9]{2})$/.exec(val) || [];
            if (!month) {
                setFieldError(input, 'Format MM/AA requis.');
                return false;
            }
            const nowYm = new Date().toLocaleDateString('en-CA').slice(0, 7);
            const expYear = Number(`20${year}`);
            if (`20${year}-${month}` < nowYm) {
                setFieldError(input, 'Cette carte est expirée.');
                return false;
            }
            if (expYear > new Date().getFullYear() + 15) {
                setFieldError(input, 'Année d\'expiration irréaliste.');
                return false;
            }
        }
        if (vType === 'card_cvv' && !/^[0-9]{3,4}$/.test(val)) {
            setFieldError(input, '3 ou 4 chiffres requis.');
            return false;
        }
        if (vType === 'code6' && val !== '' && !/^[0-9]{6}$/.test(val.replace(/\s+/g, ''))) {
            setFieldError(input, 'Code de retrait invalide (6 chiffres requis).');
            return false;
        }
        if (vType === 'code8' && val !== '' && !/^[A-Za-z0-9]{8}$/.test(val)) {
            setFieldError(input, 'Code invalide (8 caractères alphanumériques).');
            return false;
        }

        // Produit : mêmes règles que AdminController::readProduct() et handleImageUpload()
        if (vType === 'sku' && val !== '' && !/^[A-Za-z0-9-]+$/.test(val)) {
            setFieldError(input, 'Lettres sans accent, chiffres et tirets uniquement.');
            return false;
        }
        if (vType === 'integer' && val !== '' && !/^[0-9]+$/.test(val)) {
            setFieldError(input, 'Écrivez un nombre entier positif, sans virgule.');
            return false;
        }
        if (vType === 'image' && input.files.length > 0) {
            const [file] = input.files;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                setFieldError(input, 'Choisissez une image JPG, PNG ou WEBP.');
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                setFieldError(input, 'Cette image dépasse 2 Mo.');
                return false;
            }
        }

        const minLen = Number(input.dataset.validateMinlen || 0);
        if (minLen > 0 && val !== '' && val.length < minLen) {
            setFieldError(input, `Minimum ${minLen} caractères requis.`);
            return false;
        }

        const maxLen = Number(input.dataset.validateMaxlen || (input.maxLength > 0 ? input.maxLength : 0));
        if (maxLen > 0 && val.length > maxLen) {
            setFieldError(input, `Maximum ${maxLen} caractères (actuellement ${val.length}).`);
            return false;
        }

        // Bornes numériques : data-validate-range ou fallback sur min/max natifs de type="number"
        if (val !== '' && (input.dataset.validateRange || (input.type === 'number' && (input.min !== '' || input.max !== '')))) {
            const number = Number(val);
            const [rMin, rMax] = input.dataset.validateRange
                ? input.dataset.validateRange.split(',').map(Number)
                : [input.min !== '' ? Number(input.min) : -Infinity, input.max !== '' ? Number(input.max) : Infinity];
            if (Number.isNaN(number) || number < rMin || number > rMax) {
                if (Number.isFinite(rMin) && Number.isFinite(rMax)) {
                    setFieldError(input, `Valeur attendue entre ${rMin} et ${rMax}.`);
                } else if (Number.isFinite(rMin)) {
                    setFieldError(input, `Valeur minimale : ${rMin}.`);
                } else {
                    setFieldError(input, `Valeur maximale : ${rMax}.`);
                }
                return false;
            }
        }

        // Ordre horaire : data-validate-after="id_heure_debut"
        if (input.dataset.validateAfter && val !== '') {
            const startEl = document.getElementById(input.dataset.validateAfter);
            const startVal = startEl ? startEl.value.trim() : '';
            if (startVal !== '') {
                const allowOvernightId = input.dataset.validateOvernightSelect || '';
                const overnightSel = allowOvernightId ? document.getElementById(allowOvernightId) : null;
                const isOvernight = overnightSel && overnightSel.value === 'nuit';
                if (val === startVal) {
                    setFieldError(input, 'L\'heure de fin doit être différente de l\'heure de début.');
                    return false;
                }
                if (!isOvernight && val < startVal) {
                    setFieldError(input, 'L\'heure de fin doit être postérieure à l\'heure de début.');
                    return false;
                }
            }
        }

        // Coordonnées GPS appairées : data-validate-pair="id_autre_coord"
        if (input.dataset.validatePair) {
            const other = document.getElementById(input.dataset.validatePair);
            if (other && other.value.trim() !== '' && val === '') {
                setFieldError(input, 'Renseignez les deux coordonnées GPS (latitude et longitude) ensemble.');
                return false;
            }
        }

        const matchId = input.dataset.validateMatch || '';
        if (matchId) {
            const target = document.getElementById(matchId);
            if (target && input.value !== target.value) {
                setFieldError(input, 'Les mots de passe ne correspondent pas.');
                return false;
            }
        }

        return true;
    };

    // Validation après interaction (blur) puis à la saisie si déjà touché, et à la soumission
    document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach((input) => {
            input.setAttribute('aria-invalid', 'false');
            let touched = false;
            input.addEventListener('blur', () => {
                touched = true;
                validateInput(input);
            });
            input.addEventListener('input', () => {
                if (touched || input.classList.contains('input-invalid')) {
                    validateInput(input);
                }
                if (input.id) {
                    form.querySelectorAll(`[data-validate-match="${input.id}"]`).forEach((dep) => {
                        if (dep.value !== '') validateInput(dep);
                    });
                }
            });
        });

        form.addEventListener('submit', (event) => {
            let valid = true;
            let firstInvalid = null;

            inputs.forEach((input) => {
                if (input.matches(':disabled')) return; // y compris dans un <fieldset disabled>
                if (!validateInput(input)) {
                    valid = false;
                    if (!firstInvalid) firstInvalid = input;
                }
            });

            if (!valid) {
                event.preventDefault();
                if (firstInvalid && firstInvalid.type === 'hidden') {
                    // Un champ caché (créneau) ne reçoit pas le focus : on montre son groupe
                    firstInvalid.closest('.form-group')?.scrollIntoView({ block: 'center' });
                } else if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    });

    // Menu mobile responsive
    const navToggle = document.getElementById('nav-toggle');
    const siteHeader = document.getElementById('site-header');
    if (navToggle && siteHeader) {
        navToggle.addEventListener('click', () => {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            siteHeader.classList.toggle('is-open', !expanded);
        });
    }

    // Confirmation avant suppression
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Panneau d'édition utilisateur (Back Office)
    const editPanel = document.getElementById('edit-user-panel');
    const closeEditBtn = document.getElementById('close-edit-panel');
    if (editPanel) {
        document.querySelectorAll('.js-edit-user').forEach((btn) => {
            btn.addEventListener('click', () => {
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = el.defaultValue = val || '';
                };
                setVal('edit_user_id', btn.dataset.id);
                setVal('edit_username', btn.dataset.username);
                setVal('edit_full_name', btn.dataset.fullname);
                setVal('edit_email', btn.dataset.email);
                setVal('edit_role', btn.dataset.role);
                setVal('edit_employer', btn.dataset.employer);
                setVal('edit_doctor_title', btn.dataset.doctortitle || 'Dr.');
                setVal('edit_phone', btn.dataset.phone);
                setVal('edit_governorate', btn.dataset.governorate);
                setVal('edit_specialty', btn.dataset.specialty);
                setVal('edit_fee', btn.dataset.fee);

                const badge = document.getElementById('edit-user-badge');
                if (badge) badge.textContent = '#' + (btn.dataset.id || '') + ' ' + (btn.dataset.username || '');

                editPanel.classList.remove('is-hidden');
                editPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (closeEditBtn) {
            closeEditBtn.addEventListener('click', () => {
                editPanel.classList.add('is-hidden');
            });
        }
    }

    // Connexion : pré-remplir l'email dans "Mot de passe oublié ?"
    const forgotLink = document.getElementById('forgot-password-link');
    const loginEmail = document.getElementById('login_email');
    if (forgotLink && loginEmail) {
        forgotLink.addEventListener('click', () => {
            const val = loginEmail.value.trim();
            forgotLink.href = val
                ? 'index.php?action=forgot_password&email=' + encodeURIComponent(val)
                : 'index.php?action=forgot_password';
        });
    }
});
