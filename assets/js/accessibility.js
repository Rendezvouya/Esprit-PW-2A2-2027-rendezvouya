(function () {
    'use strict';

    var STORAGE_KEY = 'rdv_a11y_prefs';
    var DEFAULT_PREFS = {
        textSize: 'normal', // 'normal' | 'lg' | 'xl'
        highContrast: false,
        dyslexia: false,
        reducedMotion: false,
        deafVisual: false
    };

    function loadPrefs() {
        try {
            var raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) {
                return Object.assign({}, DEFAULT_PREFS);
            }
            var parsed = JSON.parse(raw);
            return Object.assign({}, DEFAULT_PREFS, parsed || {});
        } catch (err) {
            return Object.assign({}, DEFAULT_PREFS);
        }
    }

    function savePrefs(prefs) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs));
        } catch (err) {
            // Storage unavailable (private mode / quota)
        }
    }

    function applyPrefs(prefs) {
        var body = document.body;
        if (!body) {
            return;
        }
        body.classList.toggle('a11y-text-lg', prefs.textSize === 'lg');
        body.classList.toggle('a11y-text-xl', prefs.textSize === 'xl');
        body.classList.toggle('a11y-high-contrast', Boolean(prefs.highContrast));
        body.classList.toggle('a11y-dyslexia', Boolean(prefs.dyslexia));
        body.classList.toggle('a11y-reduced-motion', Boolean(prefs.reducedMotion));
        body.classList.toggle('a11y-deaf-visual', Boolean(prefs.deafVisual));
    }

    function speakFrench(text, onStart, onEnd) {
        if (!text || typeof window.speechSynthesis === 'undefined') {
            if (typeof onEnd === 'function') {
                onEnd();
            }
            return false;
        }
        try {
            window.speechSynthesis.cancel();
            var utter = new window.SpeechSynthesisUtterance(text);
            utter.lang = 'fr-FR';
            utter.rate = 0.96;
            utter.pitch = 1.0;

            var voices = window.speechSynthesis.getVoices() || [];
            for (var i = 0; i < voices.length; i++) {
                if (voices[i].lang && voices[i].lang.toLowerCase().indexOf('fr') === 0) {
                    utter.voice = voices[i];
                    break;
                }
            }
            utter.onstart = function () {
                if (typeof onStart === 'function') {
                    onStart();
                }
            };
            utter.onend = function () {
                if (typeof onEnd === 'function') {
                    onEnd();
                }
            };
            utter.onerror = function () {
                if (typeof onEnd === 'function') {
                    onEnd();
                }
            };
            window.speechSynthesis.speak(utter);
            return true;
        } catch (err) {
            if (typeof onEnd === 'function') {
                onEnd();
            }
            return false;
        }
    }

    function initDrawer(prefs) {
        var fab = document.getElementById('a11y-fab');
        var drawer = document.getElementById('a11y-drawer');
        var closeBtn = document.getElementById('a11y-drawer-close');
        if (!fab || !drawer) {
            return;
        }

        function setOpen(open) {
            drawer.classList.toggle('is-open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            fab.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        fab.addEventListener('click', function () {
            setOpen(!drawer.classList.contains('is-open'));
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
                fab.focus();
            });
        }

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && drawer.classList.contains('is-open')) {
                setOpen(false);
                fab.focus();
            }
        });

        var sizeButtons = drawer.querySelectorAll('[data-a11y-size]');
        function syncControls() {
            sizeButtons.forEach(function (btn) {
                var active = btn.getAttribute('data-a11y-size') === prefs.textSize;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            var toggles = drawer.querySelectorAll('[data-a11y-toggle]');
            toggles.forEach(function (input) {
                var key = input.getAttribute('data-a11y-toggle');
                input.checked = Boolean(prefs[key]);
            });
        }

        sizeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                prefs.textSize = btn.getAttribute('data-a11y-size') || 'normal';
                applyPrefs(prefs);
                savePrefs(prefs);
                syncControls();
            });
        });

        drawer.querySelectorAll('[data-a11y-toggle]').forEach(function (input) {
            input.addEventListener('change', function () {
                var key = input.getAttribute('data-a11y-toggle');
                prefs[key] = Boolean(input.checked);
                applyPrefs(prefs);
                savePrefs(prefs);
            });
        });

        var readPageBtn = document.getElementById('a11y-read-page');
        if (readPageBtn) {
            readPageBtn.addEventListener('click', function () {
                if (typeof window.speechSynthesis !== 'undefined' && window.speechSynthesis.speaking) {
                    window.speechSynthesis.cancel();
                    readPageBtn.innerHTML = '<i class="fa-solid fa-volume-high" aria-hidden="true"></i> Lire la page à haute voix';
                    return;
                }
                var mainEl = document.querySelector('main') || document.body;
                var text = (mainEl.innerText || '').replace(/\s+/g, ' ').trim().slice(0, 2500);
                if (!text) {
                    return;
                }
                speakFrench(
                    text,
                    function () {
                        readPageBtn.innerHTML = '<i class="fa-solid fa-stop" aria-hidden="true"></i> Arrêter la lecture';
                    },
                    function () {
                        readPageBtn.innerHTML = '<i class="fa-solid fa-volume-high" aria-hidden="true"></i> Lire la page à haute voix';
                    }
                );
            });
        }

        var resetBtn = document.getElementById('a11y-reset-btn');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                Object.assign(prefs, DEFAULT_PREFS);
                applyPrefs(prefs);
                savePrefs(prefs);
                syncControls();
            });
        }

        syncControls();
    }

    function initBookingAccessibilityPills() {
        var pills = document.querySelectorAll('.js-a11y-booking-pill');
        var notesEl = document.getElementById('dp_notes');
        if (!pills.length || !notesEl) {
            return;
        }

        var prefixRegex = /\[Accessibilité\s*:\s*[^\]]*\]\s*/g;

        function syncNotes() {
            var selected = [];
            pills.forEach(function (cb) {
                if (cb.checked) {
                    selected.push(cb.value);
                }
            });
            var baseText = (notesEl.value || '').replace(prefixRegex, '').trim();
            if (selected.length > 0) {
                var tag = '[Accessibilité : ' + selected.join(' · ') + ']';
                notesEl.value = baseText ? tag + ' ' + baseText : tag;
            } else {
                notesEl.value = baseText;
            }
        }

        pills.forEach(function (cb) {
            cb.addEventListener('change', syncNotes);
        });
    }

    function initAccessibilityHub() {
        var captionsBox = document.getElementById('a11y-captions-box');
        var startBtn = document.getElementById('a11y-stt-start');
        var stopBtn = document.getElementById('a11y-stt-stop');
        var clearBtn = document.getElementById('a11y-stt-clear');
        var copyBtn = document.getElementById('a11y-stt-copy');
        var statusBadge = document.getElementById('a11y-stt-status');
        var fallbackNotice = document.getElementById('a11y-stt-fallback');

        // 1. Live Speech-to-Text Captions (Doctor -> Deaf/HoH Patient)
        if (captionsBox && startBtn && stopBtn) {
            var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            var finalTranscript = '';
            var recognition = null;
            var listening = false;

            function renderCaptions(interimText) {
                if (!finalTranscript && !interimText) {
                    captionsBox.innerHTML = '<span class="a11y-captions-placeholder">Appuyez sur « Démarrer les sous-titres » pour transcrire la voix du médecin en temps réel…</span>';
                    return;
                }
                captionsBox.textContent = finalTranscript;
                if (interimText) {
                    var span = document.createElement('span');
                    span.className = 'a11y-captions-interim';
                    span.textContent = (finalTranscript ? ' ' : '') + interimText;
                    captionsBox.appendChild(span);
                }
                captionsBox.scrollTop = captionsBox.scrollHeight;
            }

            if (!SpeechRecognition) {
                startBtn.disabled = true;
                stopBtn.disabled = true;
                if (fallbackNotice) {
                    fallbackNotice.hidden = false;
                }
                if (statusBadge) {
                    statusBadge.textContent = 'Non supporté par ce navigateur';
                }
            } else {
                recognition = new SpeechRecognition();
                recognition.lang = 'fr-FR';
                recognition.continuous = true;
                recognition.interimResults = true;

                recognition.onstart = function () {
                    listening = true;
                    startBtn.disabled = true;
                    stopBtn.disabled = false;
                    if (statusBadge) {
                        statusBadge.classList.add('is-listening');
                        statusBadge.innerHTML = '<i class="fa-solid fa-circle-dot" aria-hidden="true"></i> Écoute en cours (fr-FR)';
                    }
                };

                recognition.onresult = function (event) {
                    var interim = '';
                    for (var i = event.resultIndex; i < event.results.length; i++) {
                        var chunk = event.results[i][0].transcript;
                        if (event.results[i].isFinal) {
                            finalTranscript += (finalTranscript ? ' ' : '') + chunk.trim();
                        } else {
                            interim += chunk;
                        }
                    }
                    renderCaptions(interim);
                };

                var hadError = false;
                recognition.onerror = function (event) {
                    hadError = true;
                    if (statusBadge) {
                        statusBadge.classList.remove('is-listening');
                        statusBadge.textContent = 'Erreur micro : ' + (event.error || 'inconnue');
                    }
                };

                recognition.onend = function () {
                    listening = false;
                    startBtn.disabled = false;
                    stopBtn.disabled = true;
                    if (statusBadge) {
                        statusBadge.classList.remove('is-listening');
                        if (!hadError) {
                            statusBadge.textContent = 'En pause';
                        }
                    }
                    hadError = false;
                };

                startBtn.addEventListener('click', function () {
                    if (!listening) {
                        try {
                            recognition.start();
                        } catch (err) {
                            // Already started
                        }
                    }
                });

                stopBtn.addEventListener('click', function () {
                    if (listening) {
                        recognition.stop();
                    }
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    finalTranscript = '';
                    renderCaptions('');
                });
            }

            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    var toCopy = finalTranscript.trim();
                    if (!toCopy || !navigator.clipboard) {
                        return;
                    }
                    navigator.clipboard.writeText(toCopy).then(function () {
                        var prev = copyBtn.innerHTML;
                        copyBtn.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Copié !';
                        window.setTimeout(function () {
                            copyBtn.innerHTML = prev;
                        }, 1800);
                    }).catch(function () {});
                });
            }
        }

        // 2. 12-Card Visual Medical Pictogram Board + Custom TTS (Patient -> Doctor)
        var pictoCards = document.querySelectorAll('.js-a11y-picto');
        var spokenBanner = document.getElementById('a11y-spoken-banner');
        var ttsInput = document.getElementById('a11y-tts-input');
        var ttsSpeakBtn = document.getElementById('a11y-tts-speak');

        function clearActivePictos() {
            pictoCards.forEach(function (card) {
                card.classList.remove('is-speaking');
            });
        }

        function triggerSpeech(sentence, activeCard) {
            if (!sentence) {
                return;
            }
            clearActivePictos();
            if (activeCard) {
                activeCard.classList.add('is-speaking');
            }
            if (spokenBanner) {
                spokenBanner.textContent = '« ' + sentence + ' »';
            }
            speakFrench(
                sentence,
                null,
                function () {
                    if (activeCard) {
                        activeCard.classList.remove('is-speaking');
                    }
                }
            );
        }

        pictoCards.forEach(function (card) {
            card.addEventListener('click', function () {
                var phrase = card.getAttribute('data-phrase') || '';
                triggerSpeech(phrase, card);
            });
        });

        if (ttsSpeakBtn && ttsInput) {
            ttsSpeakBtn.addEventListener('click', function () {
                var customText = (ttsInput.value || '').trim();
                if (customText) {
                    triggerSpeech(customText, null);
                }
            });

            ttsInput.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') {
                    ev.preventDefault();
                    var customText = (ttsInput.value || '').trim();
                    if (customText) {
                        triggerSpeech(customText, null);
                    }
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var prefs = loadPrefs();
        applyPrefs(prefs);
        initDrawer(prefs);
        initBookingAccessibilityPills();
        initAccessibilityHub();
    });
})();
