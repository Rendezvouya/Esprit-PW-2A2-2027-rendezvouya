/**
 * Rendezvouya — Cartes interactives Tunisie (Leaflet + OpenStreetMap) & Geo-Radar Haversine
 * Palette : Blanc clinique & Rouge médical (#B91C1C / #DC2626), Bleu ardoise (#1E3A5F) pour laboratoires
 * 100% CSP-compliant (aucun script inline)
 */
document.addEventListener('DOMContentLoaded', () => {
    const TUNIS_DEFAULT = { lat: 36.8065, lng: 10.1815 };
    const TUNISIA_CENTER = { lat: 35.8256, lng: 10.1815 };

    const haversineKm = (lat1, lon1, lat2, lon2) => {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    };

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    };

    const formatDist = (km) => {
        if (km < 1) return `${Math.round(km * 1000)} m`;
        return `${km.toFixed(1)} km`;
    };

    const googleMapsDirUrl = (lat, lng) =>
        `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${lat},${lng}`)}`;

    // ------------------------------------------------------------------
    // ICONES SVG PERSONNALISEES (RENDEZVOUYA MEDICAL RED & SLATE-BLUE)
    // ------------------------------------------------------------------
    const createPinIcon = (variant = 'doctor') => {
        if (typeof L === 'undefined') return null;

        // Pulsing coral-red beacon for night-duty pharmacies (pharmacies de garde de nuit)
        if (variant === 'pharmacy_nuit') {
            const svg = `
                <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44" aria-hidden="true">
                    <circle cx="22" cy="22" r="10" fill="#EF4444" fill-opacity="0.35">
                        <animate attributeName="r" from="10" to="21" dur="1.6s" repeatCount="indefinite"/>
                        <animate attributeName="fill-opacity" from="0.55" to="0" dur="1.6s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="22" cy="22" r="12" fill="#DC2626" stroke="#FFFFFF" stroke-width="2.5"/>
                    <path d="M22 15.5v13M15.5 22h13" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round"/>
                </svg>`;
            return L.divIcon({
                className: 'rdv-map-pin rdv-map-pin--nuit',
                html: svg,
                iconSize: [44, 44],
                iconAnchor: [22, 22],
                popupAnchor: [0, -18],
            });
        }

        // User GPS beacon (contrasting deep slate + pulse)
        if (variant === 'user') {
            const svg = `
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="7" fill="#0F172A" fill-opacity="0.25">
                        <animate attributeName="r" from="7" to="15" dur="1.8s" repeatCount="indefinite"/>
                        <animate attributeName="fill-opacity" from="0.35" to="0" dur="1.8s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="16" cy="16" r="7" fill="#0F172A" stroke="#FFFFFF" stroke-width="2.5"/>
                    <circle cx="16" cy="16" r="2.5" fill="#FFFFFF"/>
                </svg>`;
            return L.divIcon({
                className: 'rdv-map-pin rdv-map-pin--user',
                html: svg,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                popupAnchor: [0, -12],
            });
        }

        // Teardrop pins: Doctor (#B91C1C), Pharmacy (#DC2626), Clinic (#991B1B), Laboratory (#1E3A5F)
        const palette = {
            doctor:     { fill: '#B91C1C', glyph: '<path d="M16 10.5v9M11.5 15h9" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>' },
            pharmacy:   { fill: '#DC2626', glyph: '<path d="M16 10.5v9M11.5 15h9" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round"/>' },
            clinic:     { fill: '#991B1B', glyph: '<path d="M12.5 10.5v9M19.5 10.5v9M12.5 15h7" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>' },
            laboratory: { fill: '#1E3A5F', glyph: '<path d="M14 10h4M15 10v4.2l-3.2 4.8a1 1 0 0 0 .83 1.5h6.74a1 1 0 0 0 .83-1.5L17 14.2V10" fill="none" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' },
        };

        const cfg = palette[variant] || palette.doctor;
        const svg = `
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="42" viewBox="0 0 32 42" aria-hidden="true">
                <path d="M16 1.5C8.54 1.5 2.5 7.54 2.5 15c0 9.85 11.78 23.06 12.28 23.62a1.62 1.62 0 0 0 2.44 0C17.72 38.06 29.5 24.85 29.5 15 29.5 7.54 23.46 1.5 16 1.5Z"
                      fill="${cfg.fill}" stroke="#FFFFFF" stroke-width="2.2"/>
                ${cfg.glyph}
            </svg>`;
        return L.divIcon({
            className: `rdv-map-pin rdv-map-pin--${variant}`,
            html: svg,
            iconSize: [32, 42],
            iconAnchor: [16, 40],
            popupAnchor: [0, -36],
        });
    };

    const addTiles = (map) => {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);
    };

    const wireCollapsibleMap = (toggleBtnId, panelId, map) => {
        const btn = document.getElementById(toggleBtnId);
        const panel = document.getElementById(panelId);
        if (!btn || !panel) return;

        btn.addEventListener('click', () => {
            const isHidden = panel.hasAttribute('hidden');
            if (isHidden) {
                panel.removeAttribute('hidden');
                btn.setAttribute('aria-expanded', 'true');
                const labelEl = btn.querySelector('.js-toggle-label');
                if (labelEl) labelEl.textContent = 'Masquer la carte';
                setTimeout(() => map.invalidateSize(), 60);
            } else {
                panel.setAttribute('hidden', '');
                btn.setAttribute('aria-expanded', 'false');
                const labelEl = btn.querySelector('.js-toggle-label');
                if (labelEl) labelEl.textContent = 'Afficher la carte';
            }
        });
    };

    // ------------------------------------------------------------------
    // 1. CARTE ANNUAIRE MEDECINS (#doctors-mini-map / #doctors-map)
    // ------------------------------------------------------------------
    const dirMapEl = document.getElementById('doctors-mini-map') || document.getElementById('doctors-map');
    if (dirMapEl && typeof L !== 'undefined') {
        let doctors = [];
        try {
            doctors = JSON.parse(dirMapEl.dataset.doctors || '[]');
        } catch (err) {
            doctors = [];
        }

        const map = L.map(dirMapEl).setView([TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng], 11);
        addTiles(map);

        let userMarker = null;
        const statusEl = document.getElementById('map-location-status');
        const doctorIcon = createPinIcon('doctor');
        const doctorMarkers = [];

        doctors.forEach((doc) => {
            if (doc.lat === null || doc.lng === null || doc.lat === undefined || doc.lng === undefined) return;
            const lat = parseFloat(doc.lat);
            const lng = parseFloat(doc.lng);
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const marker = L.marker([lat, lng], { icon: doctorIcon }).addTo(map);
            const cnamHtml = doc.cnam
                ? `<span style="display:inline-block;margin-top:4px;padding:1px 7px;border-radius:999px;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:0.74rem;font-weight:600;">${escapeHtml(doc.cnam)}</span>`
                : '';

            marker.bindPopup(
                `<div style="min-width:215px;font-family:inherit;line-height:1.45;">
                    <strong style="font-size:0.95rem;color:#0f172a;">${escapeHtml(doc.name)}</strong><br>
                    <span style="color:#b91c1c;font-weight:700;font-size:0.82rem;">${escapeHtml(doc.specialty)}</span>
                    ${doc.governorate ? ` &bull; <span style="color:#475569;font-size:0.82rem;">${escapeHtml(doc.governorate)}</span>` : ''}<br>
                    ${doc.fee ? `<strong style="font-size:0.84rem;color:#0f172a;">${escapeHtml(doc.fee)} TND</strong> <span style="color:#64748b;font-size:0.76rem;">(Tarif CNOM)</span><br>` : ''}
                    ${cnamHtml}
                    ${doc.address ? `<div style="color:#475569;font-size:0.78rem;margin-top:4px;">${escapeHtml(doc.address)}</div>` : ''}
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                        <a href="index.php?action=doctor_profile&id=${encodeURIComponent(doc.id)}#reserver"
                           style="display:inline-block;padding:4px 9px;border-radius:6px;background:#b91c1c;color:#ffffff;font-weight:600;font-size:0.78rem;text-decoration:none;">
                            Prendre RDV
                        </a>
                        <a href="${googleMapsDirUrl(lat, lng)}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-block;padding:4px 9px;border-radius:6px;border:1px solid #cbd5e1;color:#0f172a;font-weight:600;font-size:0.78rem;text-decoration:none;">
                            Itinéraire &rarr;
                        </a>
                    </div>
                </div>`
            );
            doctorMarkers.push({ lat, lng, marker });
        });

        const updateDistances = (coords, isRealGps) => {
            if (userMarker) {
                userMarker.setLatLng([coords.lat, coords.lng]);
            } else {
                userMarker = L.marker([coords.lat, coords.lng], { icon: createPinIcon('user') })
                    .addTo(map)
                    .bindPopup('<strong>Votre position</strong>');
            }

            if (statusEl) {
                statusEl.textContent = isRealGps
                    ? 'Position GPS détectée — distances calculées depuis votre position.'
                    : 'Position par défaut (Tunis) — cliquez sur « Me localiser » pour votre position GPS.';
            }

            const cards = document.querySelectorAll('.doctor-card[data-lat][data-lng]');
            cards.forEach((card) => {
                const lat = parseFloat(card.dataset.lat || '');
                const lng = parseFloat(card.dataset.lng || '');
                const badge = card.querySelector('.js-distance-badge');
                if (!Number.isNaN(lat) && !Number.isNaN(lng) && badge) {
                    const km = haversineKm(coords.lat, coords.lng, lat, lng);
                    card.dataset.distanceKm = km.toFixed(3);
                    badge.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> à ${formatDist(km)} de vous`;
                    badge.classList.remove('is-hidden');
                }
            });

            if (isRealGps) {
                map.setView([coords.lat, coords.lng], 12);
            } else if (doctorMarkers.length > 0) {
                const bounds = L.latLngBounds([[coords.lat, coords.lng]]);
                doctorMarkers.forEach(({ lat, lng }) => bounds.extend([lat, lng]));
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
            }
        };

        const serverLat = parseFloat(dirMapEl.dataset.userLat || String(TUNIS_DEFAULT.lat));
        const serverLng = parseFloat(dirMapEl.dataset.userLng || String(TUNIS_DEFAULT.lng));
        const serverHasGps = dirMapEl.dataset.hasGps === '1';

        const redirectWithCoords = (lat, lng) => {
            const url = new URL(window.location.href);
            url.searchParams.set('action', 'directory');
            url.searchParams.set('lat', lat.toFixed(6));
            url.searchParams.set('lng', lng.toFixed(6));
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        };

        const locateUser = (forceReload = false) => {
            if (!navigator.geolocation) {
                updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    if (forceReload || !serverHasGps) {
                        redirectWithCoords(lat, lng);
                        return;
                    }
                    updateDistances({ lat, lng }, true);
                },
                () => updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps),
                { enableHighAccuracy: false, timeout: 5000 }
            );
        };

        updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps);
        const currentPageNum = Number(new URLSearchParams(window.location.search).get('page') || '1');
        if (!serverHasGps && currentPageNum <= 1) {
            locateUser(false);
        }

        const locateBtn = document.getElementById('btn-locate-me');
        if (locateBtn) {
            locateBtn.addEventListener('click', () => locateUser(true));
        }

        const sortBtn = document.getElementById('btn-sort-nearest');
        const gridEl = document.getElementById('doctors-cards-grid');
        if (sortBtn && gridEl) {
            sortBtn.addEventListener('click', () => {
                const cards = Array.from(gridEl.querySelectorAll('.doctor-card'));
                cards.sort((a, b) => {
                    const da = parseFloat(a.dataset.distanceKm || '99999');
                    const db = parseFloat(b.dataset.distanceKm || '99999');
                    return da - db;
                });
                cards.forEach((c) => gridEl.appendChild(c));
                sortBtn.classList.add('btn-primary');
                sortBtn.classList.remove('btn-outline');
            });
        }
    }

    // ------------------------------------------------------------------
    // 2. MINI-CARTE SUR LE PROFIL PUBLIC D'UN MEDECIN (#doctor-single-map)
    // ------------------------------------------------------------------
    const singleMapEl = document.getElementById('doctor-single-map');
    if (singleMapEl && typeof L !== 'undefined') {
        const lat = parseFloat(singleMapEl.dataset.lat || '');
        const lng = parseFloat(singleMapEl.dataset.lng || '');
        const label = singleMapEl.dataset.label || 'Cabinet médical';
        if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
            const sMap = L.map(singleMapEl).setView([lat, lng], 14);
            addTiles(sMap);

            L.marker([lat, lng], { icon: createPinIcon('doctor') })
                .addTo(sMap)
                .bindPopup(
                    `<div style="min-width:190px;line-height:1.45;">
                        <strong style="color:#0f172a;">${escapeHtml(label)}</strong><br>
                        <a href="${googleMapsDirUrl(lat, lng)}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-block;margin-top:6px;padding:4px 9px;border-radius:6px;background:#b91c1c;color:#ffffff;font-weight:600;font-size:0.78rem;text-decoration:none;">
                            Itinéraire Google Maps &rarr;
                        </a>
                    </div>`
                )
                .openPopup();

            const distEl = document.getElementById('single-doc-distance');
            if (distEl) {
                const applySingleDist = (uLat, uLng) => {
                    const km = haversineKm(uLat, uLng, lat, lng);
                    distEl.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> à ${formatDist(km)} de vous`;
                    distEl.classList.remove('is-hidden');
                };
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => applySingleDist(pos.coords.latitude, pos.coords.longitude),
                        () => applySingleDist(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng),
                        { timeout: 4000 }
                    );
                } else {
                    applySingleDist(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng);
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // 3. CARTE PHARMACIES DE GARDE (#pharmacies-map) + GEO-RADAR GPS
    // ------------------------------------------------------------------
    const pharmaciesMapEl = document.getElementById('pharmacies-map');
    if (pharmaciesMapEl && typeof L !== 'undefined') {
        const pMap = L.map(pharmaciesMapEl).setView([TUNISIA_CENTER.lat, TUNISIA_CENTER.lng], 7);
        addTiles(pMap);

        const dutyCards = Array.from(document.querySelectorAll('.duty-card'));
        const statusEl = document.getElementById('pharmacies-map-status');
        const gridEl = document.getElementById('pharmacies-cards-grid');
        const boundsPoints = [];
        let userMarker = null;

        const jourIcon = createPinIcon('pharmacy');
        const nuitIcon = createPinIcon('pharmacy_nuit');

        dutyCards.forEach((card) => {
            const lat = parseFloat(card.dataset.lat || '');
            const lng = parseFloat(card.dataset.lng || '');
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const name = card.dataset.name || 'Pharmacie de garde';
            const dutyType = (card.dataset.type || '').toLowerCase();
            const isNight = dutyType === 'nuit';
            const typeBadge = isNight ? 'Garde de nuit' : 'Garde de jour';
            const phone = card.dataset.phone || '';
            const hours = card.dataset.hours || '';
            const addr = card.dataset.addr || '';

            const marker = L.marker([lat, lng], {
                icon: isNight ? nuitIcon : jourIcon,
            }).addTo(pMap);

            marker.bindPopup(
                `<div style="min-width:215px;line-height:1.45;">
                    <span style="display:inline-block;padding:1px 7px;border-radius:999px;background:${isNight ? '#dc2626' : '#fef2f2'};color:${isNight ? '#ffffff' : '#b91c1c'};border:1px solid #fecaca;font-size:0.72rem;font-weight:700;margin-bottom:4px;">
                        ${escapeHtml(typeBadge)}
                    </span><br>
                    <strong style="font-size:0.94rem;color:#0f172a;">${escapeHtml(name)}</strong><br>
                    ${hours ? `<span style="font-size:0.8rem;color:#b91c1c;font-weight:600;">${escapeHtml(hours)}</span><br>` : ''}
                    ${addr ? `<small style="color:#475569;">${escapeHtml(addr)}</small><br>` : ''}
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                        ${phone ? `<a href="tel:+216${escapeHtml(phone.replace(/\D+/g, ''))}" style="display:inline-block;padding:4px 9px;border-radius:6px;background:#b91c1c;color:#ffffff;font-weight:600;font-size:0.78rem;text-decoration:none;">Appeler</a>` : ''}
                        <a href="${googleMapsDirUrl(lat, lng)}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-block;padding:4px 9px;border-radius:6px;border:1px solid #cbd5e1;color:#0f172a;font-weight:600;font-size:0.78rem;text-decoration:none;">
                            Itinéraire &rarr;
                        </a>
                    </div>
                </div>`
            );

            boundsPoints.push([lat, lng]);
        });

        if (boundsPoints.length > 0) {
            pMap.fitBounds(L.latLngBounds(boundsPoints), { padding: [32, 32], maxZoom: 13 });
        }

        wireCollapsibleMap('btn-toggle-pharmacies-map', 'pharmacies-map-panel', pMap);

        const sortPharmaciesByCoords = (uLat, uLng, isRealGps) => {
            if (userMarker) {
                userMarker.setLatLng([uLat, uLng]);
            } else {
                userMarker = L.marker([uLat, uLng], { icon: createPinIcon('user') })
                    .addTo(pMap)
                    .bindPopup('<strong>Votre position</strong>');
            }

            dutyCards.forEach((card) => {
                const lat = parseFloat(card.dataset.lat || '');
                const lng = parseFloat(card.dataset.lng || '');
                const badge = card.querySelector('.js-distance-badge');
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    const km = haversineKm(uLat, uLng, lat, lng);
                    card.dataset.distanceKm = km.toFixed(3);
                    if (badge) {
                        badge.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> ${formatDist(km)}`;
                        badge.classList.remove('is-hidden');
                    }
                } else {
                    card.dataset.distanceKm = '99999';
                }
            });

            if (gridEl) {
                const sorted = [...dutyCards].sort((a, b) => {
                    const da = parseFloat(a.dataset.distanceKm || '99999');
                    const db = parseFloat(b.dataset.distanceKm || '99999');
                    return da - db;
                });
                sorted.forEach((c) => gridEl.appendChild(c));
            }

            if (statusEl) {
                statusEl.textContent = isRealGps
                    ? 'Triées du plus proche au plus loin depuis votre position GPS.'
                    : 'GPS indisponible — triées depuis le centre de Tunis.';
            }

            pMap.setView([uLat, uLng], 12);
        };

        const locateBtn = document.getElementById('btn-pharmacies-locate');
        if (locateBtn) {
            locateBtn.addEventListener('click', () => {
                if (statusEl) statusEl.textContent = 'Recherche de votre position GPS…';
                if (!navigator.geolocation) {
                    sortPharmaciesByCoords(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng, false);
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        sortPharmaciesByCoords(pos.coords.latitude, pos.coords.longitude, true);
                        locateBtn.classList.add('btn-primary');
                        locateBtn.classList.remove('btn-outline');
                    },
                    () => sortPharmaciesByCoords(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng, false),
                    { enableHighAccuracy: false, timeout: 6000 }
                );
            });
        }
    }

    // ------------------------------------------------------------------
    // 4. CARTE ETABLISSEMENTS (#facilities-map) + GEO-RADAR GPS
    // ------------------------------------------------------------------
    const facilitiesMapEl = document.getElementById('facilities-map');
    if (facilitiesMapEl && typeof L !== 'undefined') {
        const fMap = L.map(facilitiesMapEl).setView([TUNISIA_CENTER.lat, TUNISIA_CENTER.lng], 7);
        addTiles(fMap);

        const facilityCards = Array.from(document.querySelectorAll('#facility-list .item-card'));
        const statusEl = document.getElementById('facilities-map-status');
        const listEl = document.getElementById('facility-list');
        const boundsPoints = [];
        let userMarker = null;

        const iconsByType = {
            clinic:     createPinIcon('clinic'),
            pharmacy:   createPinIcon('pharmacy'),
            laboratory: createPinIcon('laboratory'),
        };

        facilityCards.forEach((card) => {
            const lat = parseFloat(card.dataset.lat || '');
            const lng = parseFloat(card.dataset.lng || '');
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const name = card.dataset.name || 'Établissement de santé';
            const typeKey = (card.dataset.type || 'clinic').toLowerCase();
            const typeLabel = card.dataset.typeLabel || typeKey;
            const gov = card.dataset.gov || '';
            const phone = card.dataset.phone || '';
            const hours = card.dataset.hours || '';
            const addr = card.dataset.addr || '';
            const isCnam = card.dataset.cnam === '1';
            const is247 = card.dataset.open247 === '1';
            const hasEmergency = card.dataset.emergency === '1';

            const badgeBg = typeKey === 'laboratory' ? '#eff6ff' : '#fef2f2';
            const badgeFg = typeKey === 'laboratory' ? '#1e3a5f' : '#b91c1c';
            const badgeBorder = typeKey === 'laboratory' ? '#bfdbfe' : '#fecaca';

            const extraBadges = [
                isCnam ? '<span style="padding:1px 6px;border-radius:999px;background:#f0fdf4;color:#15803d;font-size:0.7rem;font-weight:600;">CNAM</span>' : '',
                is247 ? '<span style="padding:1px 6px;border-radius:999px;background:#f0f9ff;color:#0369a1;font-size:0.7rem;font-weight:600;">24h/24</span>' : '',
                hasEmergency ? '<span style="padding:1px 6px;border-radius:999px;background:#fef2f2;color:#b91c1c;font-size:0.7rem;font-weight:600;">Urgences</span>' : '',
            ].filter(Boolean).join(' ');

            const marker = L.marker([lat, lng], {
                icon: iconsByType[typeKey] || iconsByType.clinic,
            }).addTo(fMap);

            marker.bindPopup(
                `<div style="min-width:215px;line-height:1.45;">
                    <div style="display:flex;gap:4px;flex-wrap:wrap;margin-bottom:4px;">
                        <span style="padding:1px 7px;border-radius:999px;background:${badgeBg};color:${badgeFg};border:1px solid ${badgeBorder};font-size:0.72rem;font-weight:700;">
                            ${escapeHtml(typeLabel)}
                        </span>
                        ${extraBadges}
                    </div>
                    <strong style="font-size:0.94rem;color:#0f172a;">${escapeHtml(name)}</strong><br>
                    ${gov ? `<span style="font-size:0.78rem;color:#64748b;">${escapeHtml(gov)}</span><br>` : ''}
                    ${hours ? `<span style="font-size:0.78rem;color:#0f172a;font-weight:600;">${escapeHtml(hours)}</span><br>` : ''}
                    ${addr ? `<small style="color:#475569;">${escapeHtml(addr)}</small><br>` : ''}
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                        ${phone ? `<a href="tel:+216${escapeHtml(phone.replace(/\D+/g, ''))}" style="display:inline-block;padding:4px 9px;border-radius:6px;background:${typeKey === 'laboratory' ? '#1e3a5f' : '#b91c1c'};color:#ffffff;font-weight:600;font-size:0.78rem;text-decoration:none;">Appeler</a>` : ''}
                        <a href="${googleMapsDirUrl(lat, lng)}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-block;padding:4px 9px;border-radius:6px;border:1px solid #cbd5e1;color:#0f172a;font-weight:600;font-size:0.78rem;text-decoration:none;">
                            Itinéraire &rarr;
                        </a>
                    </div>
                </div>`
            );

            boundsPoints.push([lat, lng]);
        });

        if (boundsPoints.length > 0) {
            fMap.fitBounds(L.latLngBounds(boundsPoints), { padding: [32, 32], maxZoom: 13 });
        }

        wireCollapsibleMap('btn-toggle-facilities-map', 'facilities-map-panel', fMap);

        const sortFacilitiesByCoords = (uLat, uLng, isRealGps) => {
            if (userMarker) {
                userMarker.setLatLng([uLat, uLng]);
            } else {
                userMarker = L.marker([uLat, uLng], { icon: createPinIcon('user') })
                    .addTo(fMap)
                    .bindPopup('<strong>Votre position</strong>');
            }

            facilityCards.forEach((card) => {
                const lat = parseFloat(card.dataset.lat || '');
                const lng = parseFloat(card.dataset.lng || '');
                const badge = card.querySelector('.js-distance-badge');
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    const km = haversineKm(uLat, uLng, lat, lng);
                    card.dataset.distanceKm = km.toFixed(3);
                    if (badge) {
                        badge.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> ${formatDist(km)}`;
                        badge.classList.remove('is-hidden');
                    }
                } else {
                    card.dataset.distanceKm = '99999';
                }
            });

            if (listEl) {
                const sorted = [...facilityCards].sort((a, b) => {
                    const da = parseFloat(a.dataset.distanceKm || '99999');
                    const db = parseFloat(b.dataset.distanceKm || '99999');
                    return da - db;
                });
                sorted.forEach((c) => listEl.appendChild(c));
            }

            if (statusEl) {
                statusEl.textContent = isRealGps
                    ? 'Triés du plus proche au plus loin depuis votre position GPS.'
                    : 'GPS indisponible — triés depuis le centre de Tunis.';
            }

            fMap.setView([uLat, uLng], 12);
        };

        const locateBtn = document.getElementById('btn-facilities-locate');
        if (locateBtn) {
            locateBtn.addEventListener('click', () => {
                if (statusEl) statusEl.textContent = 'Recherche de votre position GPS…';
                if (!navigator.geolocation) {
                    sortFacilitiesByCoords(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng, false);
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        sortFacilitiesByCoords(pos.coords.latitude, pos.coords.longitude, true);
                        locateBtn.classList.add('btn-primary');
                        locateBtn.classList.remove('btn-outline');
                    },
                    () => sortFacilitiesByCoords(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng, false),
                    { enableHighAccuracy: false, timeout: 6000 }
                );
            });
        }
    }

    // ------------------------------------------------------------------
    // 5. BOUTON "UTILISER MA POSITION" DANS MON PROFIL (MEDECIN)
    // ------------------------------------------------------------------
    const useCoordsBtn = document.getElementById('btn-use-my-coords');
    if (useCoordsBtn) {
        useCoordsBtn.addEventListener('click', () => {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition((pos) => {
                const latInput = document.getElementById('prof_lat');
                const lngInput = document.getElementById('prof_lng');
                if (latInput) latInput.value = pos.coords.latitude.toFixed(6);
                if (lngInput) lngInput.value = pos.coords.longitude.toFixed(6);
            });
        });
    }
});
