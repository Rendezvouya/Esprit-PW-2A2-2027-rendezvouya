/**
 * Rendezvouya — 3D Interactive Z-Anatomy Clinical Atlas & Symptom Triage Studio
 * Loads Draco-compressed Z-Anatomy GLBs (skeletal.glb, visceral.glb, muscular.glb),
 * normalizes all 3 layers to 1.78m head-to-toe framing, supports per-mesh raycasting
 * across 1,000+ bones/muscles/organs, peel-away dissection, bottom-to-top muscle
 * build-up, X-Ray Bio-Scan mode, smart anatomical-name triage, and live doctor lookup.
 */
(function () {
    'use strict';

    /* =========================================================================
       1. Anatomical Triage Knowledge Base (8 Regional Zones + Structure Mapper)
       ========================================================================= */
    const ZONES = {
        head: {
            id: 'head',
            label: 'Tête & Cerveau',
            primarySpecialty: 'Neurologue',
            altSpecialties: ['Médecin Généraliste'],
            cameraPos: [0.22, 1.66, 1.05],
            cameraTarget: [0, 1.62, 0],
            symptoms: [
                { id: 'migraine', label: 'Migraine / céphalée', specialty: 'Neurologue' },
                { id: 'vertige', label: 'Vertiges / perte d\'équilibre', specialty: 'Neurologue' },
                { id: 'trouble_parole', label: 'Trouble de la parole ou faiblesse', specialty: 'Neurologue', redFlag: true },
                { id: 'fievre_tete', label: 'Fièvre + raideur nuque', specialty: 'Neurologue', redFlag: true },
                { id: 'fatigue_tete', label: 'Fatigue légère / tension', specialty: 'Médecin Généraliste' }
            ],
            guidance: {
                routine: 'Hydratez-vous, reposez-vous à l\'abri des écrans et planifiez une consultation pour identifier la cause de vos maux de tête.',
                soon: 'Des céphalées persistantes ou des vertiges méritent un avis médical rapide afin d\'écarter toute cause neurologique ou tensionnelle.',
                urgent: 'Un mal de tête brutal et intense, une raideur de la nuque ou un trouble neurologique (parole, faiblesse) impose un appel immédiat au 190 (SAMU).'
            }
        },
        ent: {
            id: 'ent',
            label: 'Yeux, Oreilles, Gorge & Mâchoire',
            primarySpecialty: 'ORL',
            altSpecialties: ['Ophtalmologue', 'Dentiste'],
            cameraPos: [0.42, 1.56, 1.0],
            cameraTarget: [0, 1.52, 0.03],
            symptoms: [
                { id: 'gorge', label: 'Mal de gorge / déglutition', specialty: 'ORL' },
                { id: 'oreille', label: 'Douleur d\'oreille / acouphènes', specialty: 'ORL' },
                { id: 'vision', label: 'Vision floue / œil rouge', specialty: 'Ophtalmologue' },
                { id: 'dents', label: 'Rage de dents / mâchoire', specialty: 'Dentiste' },
                { id: 'gonflement_gorge', label: 'Gêne respiratoire / gorge gonflée', specialty: 'ORL', redFlag: true }
            ],
            guidance: {
                routine: 'Un examen ciblé (ORL, ophtalmologique ou dentaire selon votre symptôme) permettra un traitement adapté.',
                soon: 'Consultez sous 24 à 48h, notamment en cas d\'otite douloureuse, d\'infection dentaire ou de baisse visuelle.',
                urgent: 'Un gonflement de la gorge gênant la respiration ou une perte brutale de la vision nécessite une prise en charge d\'urgence (190).'
            }
        },
        heart: {
            id: 'heart',
            label: 'Poitrine & Cœur',
            primarySpecialty: 'Cardiologue',
            altSpecialties: ['Médecin Généraliste'],
            cameraPos: [0.32, 1.3, 1.25],
            cameraTarget: [0, 1.26, 0.02],
            symptoms: [
                { id: 'oppression', label: 'Oppression thoracique', specialty: 'Cardiologue', redFlag: true },
                { id: 'palpitations', label: 'Palpitations / rythme rapide', specialty: 'Cardiologue' },
                { id: 'irradiation', label: 'Douleur irradiant bras / mâchoire', specialty: 'Cardiologue', redFlag: true },
                { id: 'essoufflement_effort', label: 'Essoufflement à l\'effort', specialty: 'Cardiologue' },
                { id: 'malaise', label: 'Sueurs froides / malaise', specialty: 'Cardiologue', redFlag: true }
            ],
            guidance: {
                routine: 'Un bilan cardiologique (ECG, tension) est recommandé pour explorer des palpitations ponctuelles ou faire un suivi préventif.',
                soon: 'Toute douleur thoracique récurrente ou essoufflement inhabituel doit faire l\'objet d\'une consultation cardiologique rapide.',
                urgent: 'ALERTE CARDIAQUE : douleur thoracique intense, oppression ou irradiation dans le bras/mâchoire. Ne conduisez pas, appelez immédiatement le 190 (SAMU).'
            }
        },
        lungs: {
            id: 'lungs',
            label: 'Thorax Supérieur & Respiration',
            primarySpecialty: 'Pneumologue',
            altSpecialties: ['Médecin Généraliste'],
            cameraPos: [-0.36, 1.34, 1.25],
            cameraTarget: [0, 1.28, 0.02],
            symptoms: [
                { id: 'toux', label: 'Toux persistante', specialty: 'Pneumologue' },
                { id: 'sifflement', label: 'Respiration sifflante / asthme', specialty: 'Pneumologue' },
                { id: 'dyspnee', label: 'Difficulté à respirer au repos', specialty: 'Pneumologue', redFlag: true },
                { id: 'douleur_inspi', label: 'Douleur à l\'inspiration profonde', specialty: 'Pneumologue', redFlag: true },
                { id: 'fievre_toux', label: 'Fièvre et expectorations', specialty: 'Pneumologue' }
            ],
            guidance: {
                routine: 'Une toux qui dure ou une gêne bronchique légère se prend en charge sereinement en consultation de pneumologie.',
                soon: 'En cas de fièvre associée, de sifflements ou de douleur respiratoire, consultez rapidement un pneumologue.',
                urgent: 'Une détresse respiratoire au repos ou une douleur thoracique aiguë à l\'inspiration impose d\'appeler le 190 sans attendre.'
            }
        },
        abdomen: {
            id: 'abdomen',
            label: 'Estomac & Abdomen',
            primarySpecialty: 'Gastro-entérologue',
            altSpecialties: ['Urologue / Néphrologue', 'Médecin Généraliste'],
            cameraPos: [0.16, 1.06, 1.3],
            cameraTarget: [0, 1.04, 0.02],
            symptoms: [
                { id: 'brulure', label: 'Brûlures d\'estomac / reflux', specialty: 'Gastro-entérologue' },
                { id: 'crampes', label: 'Crampes / ballonnements', specialty: 'Gastro-entérologue' },
                { id: 'nausees', label: 'Nausées / vomissements', specialty: 'Gastro-entérologue' },
                { id: 'douleur_fosse', label: 'Douleur aiguë en bas à droite', specialty: 'Gastro-entérologue', redFlag: true },
                { id: 'sang_dig', label: 'Saignements digestifs / fièvre élevée', specialty: 'Gastro-entérologue', redFlag: true }
            ],
            guidance: {
                routine: 'Les troubles digestifs ou viscéraux modérés relèvent d\'un suivi spécialisé et d\'ajustements hygiéno-diététiques.',
                soon: 'Des douleurs abdominales persistantes ou des vomissements répétés justifient une consultation rapide.',
                urgent: 'Une douleur abdominale brutale, un ventre dur ou des saignements digestifs nécessitent une évaluation hospitalière urgente (190).'
            }
        },
        back: {
            id: 'back',
            label: 'Colonne Vertébrale & Lombaires',
            primarySpecialty: 'Rhumatologue',
            altSpecialties: ['Orthopédiste', 'Kinésithérapeute'],
            cameraPos: [-0.42, 1.14, -1.45],
            cameraTarget: [0, 1.08, 0],
            symptoms: [
                { id: 'lombalgie', label: 'Lombalgie / blocage du dos', specialty: 'Rhumatologue' },
                { id: 'sciatique', label: 'Douleur descendant dans la jambe', specialty: 'Rhumatologue' },
                { id: 'raideur_matin', label: 'Raideur matinale prolongée', specialty: 'Rhumatologue' },
                { id: 'choc_dos', label: 'Suite à une chute / traumatisme', specialty: 'Orthopédiste', redFlag: true },
                { id: 'perte_sensib', label: 'Fourmillements / perte de force jambes', specialty: 'Orthopédiste', redFlag: true }
            ],
            guidance: {
                routine: 'Maintenez une mobilité douce sans port de charges lourdes et prenez rendez-vous pour un bilan rachidien.',
                soon: 'Une sciatique ou une douleur dorsale limitant vos mouvements nécessite un avis rhumatologique ou orthopédique rapide.',
                urgent: 'Après un traumatisme ou en cas de faiblesse brutale des jambes / perte de sensibilité, contactez immédiatement le 190.'
            }
        },
        joints: {
            id: 'joints',
            label: 'Épaules, Bras, Jambes & Articulations',
            primarySpecialty: 'Orthopédiste',
            altSpecialties: ['Kinésithérapeute', 'Rhumatologue'],
            cameraPos: [0.6, 0.72, 1.5],
            cameraTarget: [0.05, 0.65, 0],
            symptoms: [
                { id: 'entorse', label: 'Entorse / torsion récente', specialty: 'Orthopédiste' },
                { id: 'gonflement_art', label: 'Articulation gonflée ou chaude', specialty: 'Orthopédiste' },
                { id: 'tendinite', label: 'Tendinite / douleur musculaire', specialty: 'Kinésithérapeute' },
                { id: 'craquement', label: 'Blocage du genou ou de l\'épaule', specialty: 'Orthopédiste' },
                { id: 'deform_os', label: 'Déformation visible / appui impossible', specialty: 'Orthopédiste', redFlag: true }
            ],
            guidance: {
                routine: 'Repos relatif, application de froid local et bilan orthopédique ou kinésithérapique pour retrouver une mobilité complète.',
                soon: 'Un gonflement articulaire persistant ou un blocage mécanique nécessite une consultation et éventuellement une imagerie.',
                urgent: 'En cas de déformation évidente, d\'impossibilité totale de poser le pied ou de traumatisme violent, dirigez-vous vers les urgences (190).'
            }
        },
        skin: {
            id: 'skin',
            label: 'Peau & Surface Cutanée',
            primarySpecialty: 'Dermatologue',
            altSpecialties: ['Médecin Généraliste'],
            cameraPos: [-0.78, 1.15, 1.25],
            cameraTarget: [-0.12, 1.1, 0],
            symptoms: [
                { id: 'eruption', label: 'Éruption / plaques rouges', specialty: 'Dermatologue' },
                { id: 'demangeaison', label: 'Démangeaisons / eczéma', specialty: 'Dermatologue' },
                { id: 'grain_beaute', label: 'Grain de beauté qui change', specialty: 'Dermatologue' },
                { id: 'acne_inf', label: 'Acné ou lésion persistante', specialty: 'Dermatologue' },
                { id: 'oedeme_allerg', label: 'Urticaire géant + gonflement visage', specialty: 'Dermatologue', redFlag: true }
            ],
            guidance: {
                routine: 'Évitez l\'application de crèmes non prescrites avant votre rendez-vous dermatologique afin de faciliter l\'examen clinique.',
                soon: 'Une éruption étendue, douloureuse ou qui s\'aggrave rapidement mérite un examen dermatologique sous 48h.',
                urgent: 'Un gonflement brutal du visage/lèvres associé à une éruption évoque une réaction allergique sévère : appelez immédiatement le 190.'
            }
        }
    };

    const SYSTEM_LABELS = {
        skeletal: 'Système squelettique',
        muscular: 'Système musculaire',
        visceral: 'Organes internes'
    };

    const FRENCH_ANATOMY_ALIASES = [
        [/^heart$/i, 'Cœur'],
        [/^pericardium$/i, 'Péricarde'],
        [/^aorta$/i, 'Aorte'],
        [/^lung$/i, 'Poumon'],
        [/^trachea$/i, 'Trachée'],
        [/^bronchus$/i, 'Bronche'],
        [/^diaphragm$/i, 'Diaphragme'],
        [/^liver$/i, 'Foie'],
        [/^stomach$/i, 'Estomac'],
        [/^gallbladder$/i, 'Vésicule biliaire'],
        [/^spleen$/i, 'Rate'],
        [/^pancreas$/i, 'Pancréas'],
        [/^kidney$/i, 'Rein'],
        [/^urinary bladder$|^bladder$/i, 'Vessie'],
        [/^esophagus$|^oesophagus$/i, 'Œsophage'],
        [/^small intestine$/i, 'Intestin grêle'],
        [/^large intestine$|^colon$/i, 'Côlon'],
        [/^rectum$/i, 'Rectum'],
        [/^brain$/i, 'Cerveau'],
        [/^skull$|^cranium$/i, 'Crâne'],
        [/^mandible$/i, 'Mandibule (Mâchoire)'],
        [/^maxilla$/i, 'Maxillaire'],
        [/^clavicle$/i, 'Clavicule'],
        [/^scapula$/i, 'Scapula (Omoplate)'],
        [/^sternum$/i, 'Sternum'],
        [/^humerus$/i, 'Humérus'],
        [/^radius$/i, 'Radius'],
        [/^ulna$/i, 'Ulna (Cubitus)'],
        [/^femur$/i, 'Fémur'],
        [/^patella$/i, 'Patella (Rotule)'],
        [/^tibia$/i, 'Tibia'],
        [/^fibula$/i, 'Fibula (Péroné)'],
        [/^sacrum$/i, 'Sacrum'],
        [/^pelvis$|^hip bone$/i, 'Bassin (Os coxal)']
    ];

    const DEFAULT_CAMERA = {
        pos: [0.08, 0.94, 3.22],
        target: [0, 0.9, 0]
    };

    const MUSCLE_BANDS = 24;

    /* =========================================================================
       2. Application State
       ========================================================================= */
    const state = {
        selectedZone: 'heart',
        selectedStructure: null, // { mesh, displayName, rawName, system, specialty, zoneId }
        intensity: 4,
        duration: 'days',
        selectedSymptoms: new Set(),
        muscleLevel: 0.45, // 0..1
        viewMode: 'muscles', // 'skeleton' | 'organs' | 'muscles' | 'xray'
        reducedMotion: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        lastFetchedSpecialty: null,
        fetchAbortController: null
    };

    /* =========================================================================
       3. DOM References
       ========================================================================= */
    const dom = {
        stage: document.getElementById('bm-canvas-stage'),
        statusOverlay: document.getElementById('bm-stage-status'),
        statusText: document.getElementById('bm-stage-status-text'),
        tooltip: document.getElementById('bm-3d-tooltip'),
        structureSystem: document.getElementById('bm-structure-system'),
        structureName: document.getElementById('bm-structure-name'),
        peelBtn: document.getElementById('bm-peel-btn'),
        restorePeelBtn: document.getElementById('bm-restore-peel-btn'),
        peelCount: document.getElementById('bm-peel-count'),
        triageStructureBanner: document.getElementById('bm-selected-structure-banner'),
        triageStructureName: document.getElementById('bm-triage-structure-name'),
        muscleSlider: document.getElementById('bm-muscle-slider'),
        muscleValue: document.getElementById('bm-muscle-value'),
        animateBtn: document.getElementById('bm-animate-buildup'),
        resetCamBtn: document.getElementById('bm-reset-camera'),
        modePills: document.querySelectorAll('.bm-mode-pill'),
        zoneChips: document.querySelectorAll('.bm-zone-chip'),
        painSlider: document.getElementById('bm-pain-slider'),
        painBadge: document.getElementById('bm-pain-badge'),
        durationBtns: document.querySelectorAll('.bm-duration-btn'),
        symptomChipsWrap: document.getElementById('bm-symptom-chips'),
        resultCard: document.getElementById('bm-result-card'),
        urgencyBadge: document.getElementById('bm-urgency-badge'),
        specialtyTitle: document.getElementById('bm-specialty-title'),
        specialtyAlt: document.getElementById('bm-specialty-alt'),
        guidanceText: document.getElementById('bm-guidance-text'),
        urgentActions: document.getElementById('bm-urgent-actions'),
        doctorsContainer: document.getElementById('bm-doctors-list'),
        activeZonePill: document.getElementById('bm-active-zone-label')
    };

    if (!dom.stage) {
        return;
    }

    /* =========================================================================
       4. Three.js Z-Anatomy 3-Layer Atlas Engine
       ========================================================================= */
    let scene, camera, renderer, controls;
    let bodyRoot, anatomyRoot, scanRing;
    let layerGroups = { skeletal: null, visceral: null, muscular: null };
    let layerMeshes = { skeletal: [], visceral: [], muscular: [] };
    let muscleBandMats = []; // 24 crimson + 24 tendon/fascia shared band materials
    let boneMat, organMats, xrayBoneMat, xrayOrganMat, xrayMuscleMat;
    let sharedTransform = null; // { scale, offset } computed from skeletal.glb
    let hoveredMesh = null;
    let selectedMesh = null;
    let peeledMeshes = new Set();
    let raycaster, pointer;
    let lastRaycastTime = 0;
    let clock;
    let buildUpTween = null;

    function initThreeEngine() {
        if (typeof window.THREE === 'undefined') {
            showStageError('Impossible de charger le moteur 3D Three.js. Utilisez le sélecteur de zones ci-contre.');
            return false;
        }

        const width = dom.stage.clientWidth || 640;
        const height = dom.stage.clientHeight || 620;

        try {
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
        } catch (err) {
            showStageError('WebGL est indisponible sur cet appareil. Utilisez les zones anatomiques ci-contre pour lancer votre triage.');
            return false;
        }

        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.outputEncoding = THREE.sRGBEncoding;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.16;

        dom.stage.appendChild(renderer.domElement);

        scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x091311, 0.085);

        camera = new THREE.PerspectiveCamera(38, width / height, 0.04, 30);
        camera.position.set(...DEFAULT_CAMERA.pos);

        if (typeof THREE.OrbitControls === 'function') {
            controls = new THREE.OrbitControls(camera, renderer.domElement);
            controls.enableDamping = true;
            controls.dampingFactor = 0.065;
            controls.enablePan = true;
            controls.panSpeed = 0.55;
            controls.minDistance = 0.55;
            controls.maxDistance = 4.8;
            controls.minPolarAngle = 0.12;
            controls.maxPolarAngle = Math.PI * 0.58;
            controls.target.set(...DEFAULT_CAMERA.target);
            controls.update();
        }

        setupStudioLighting();
        setupClinicalPedestal();

        bodyRoot = new THREE.Group();
        scene.add(bodyRoot);

        anatomyRoot = new THREE.Group();
        bodyRoot.add(anatomyRoot);

        initClinicalMaterials();
        buildXRayScanner();

        raycaster = new THREE.Raycaster();
        pointer = new THREE.Vector2(-10, -10);
        clock = new THREE.Clock();

        bindCanvasInteractions();
        window.addEventListener('resize', handleResize);

        loadZAnatomyAtlas();
        animateLoop();
        return true;
    }

    function showStageError(message) {
        if (!dom.statusOverlay) return;
        dom.statusOverlay.classList.remove('is-hidden');
        dom.statusOverlay.innerHTML = '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-cube';
        icon.style.fontSize = '2rem';
        icon.style.color = '#79f2cf';
        const p = document.createElement('p');
        p.textContent = message;
        p.style.maxWidth = '40ch';
        dom.statusOverlay.appendChild(icon);
        dom.statusOverlay.appendChild(p);
    }

    function setupStudioLighting() {
        const hemi = new THREE.HemisphereLight(0xf1f8f5, 0x11201c, 0.68);
        scene.add(hemi);

        const keyLight = new THREE.DirectionalLight(0xfff5e8, 1.42);
        keyLight.position.set(2.8, 4.6, 3.4);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
        keyLight.shadow.bias = -0.0004;
        scene.add(keyLight);

        const fillLight = new THREE.DirectionalLight(0xd2ece4, 0.72);
        fillLight.position.set(-3.0, 2.8, 2.2);
        scene.add(fillLight);

        const emeraldRim = new THREE.DirectionalLight(0x18c494, 1.15);
        emeraldRim.position.set(-2.2, 3.2, -3.2);
        scene.add(emeraldRim);

        const warmRim = new THREE.DirectionalLight(0xf2a76d, 0.56);
        warmRim.position.set(2.4, 2.0, -2.8);
        scene.add(warmRim);
    }

    function setupClinicalPedestal() {
        const baseGroup = new THREE.Group();

        const floorGeo = new THREE.CylinderGeometry(0.76, 0.84, 0.04, 64);
        const floorMat = new THREE.MeshStandardMaterial({
            color: 0x0c1a17,
            roughness: 0.74,
            metalness: 0.25
        });
        const floor = new THREE.Mesh(floorGeo, floorMat);
        floor.position.y = -0.02;
        floor.receiveShadow = true;
        baseGroup.add(floor);

        [0.36, 0.54, 0.72].forEach((r, idx) => {
            const ringGeo = new THREE.RingGeometry(r - 0.005, r + 0.005, 72);
            const ringMat = new THREE.MeshBasicMaterial({
                color: 0x18b88c,
                transparent: true,
                opacity: 0.25 - idx * 0.05,
                side: THREE.DoubleSide
            });
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.rotation.x = -Math.PI / 2;
            ring.position.y = 0.002;
            baseGroup.add(ring);
        });

        scene.add(baseGroup);
    }

    function initClinicalMaterials() {
        // Warm clinical ivory for bones
        boneMat = new THREE.MeshStandardMaterial({
            color: 0xe9e1d2,
            roughness: 0.42,
            metalness: 0.04
        });

        // 24 vertical bands of muscle & fascia/tendon materials for silky feet-to-head build-up
        muscleBandMats = [];
        for (let i = 0; i < MUSCLE_BANDS; i++) {
            const crimson = new THREE.MeshStandardMaterial({
                color: 0xa82633,
                emissive: 0x26060a,
                emissiveIntensity: 0.18,
                roughness: 0.34,
                metalness: 0.05,
                transparent: true,
                opacity: 0,
                depthWrite: false
            });
            const fascia = new THREE.MeshStandardMaterial({
                color: 0xdfd6ca,
                emissive: 0x1a1714,
                emissiveIntensity: 0.08,
                roughness: 0.38,
                metalness: 0.04,
                transparent: true,
                opacity: 0,
                depthWrite: false
            });
            muscleBandMats.push({ crimson, fascia });
        }

        // Biomedical organ tissue palette
        organMats = {
            cardiac: new THREE.MeshStandardMaterial({ color: 0x9b1d2c, roughness: 0.3, metalness: 0.06 }),
            pulmonary: new THREE.MeshStandardMaterial({ color: 0xc9858a, roughness: 0.44, metalness: 0.04 }),
            hepatic: new THREE.MeshStandardMaterial({ color: 0x7c2d2b, roughness: 0.34, metalness: 0.06 }),
            digestive: new THREE.MeshStandardMaterial({ color: 0xc87d6b, roughness: 0.42, metalness: 0.04 }),
            neural: new THREE.MeshStandardMaterial({ color: 0xd9b9a6, roughness: 0.46, metalness: 0.03 })
        };

        // X-Ray Bio-Scan materials
        xrayBoneMat = new THREE.MeshBasicMaterial({
            color: 0x5ef2cc,
            transparent: true,
            opacity: 0.44,
            wireframe: true
        });
        xrayOrganMat = new THREE.MeshStandardMaterial({
            color: 0x2de2b8,
            emissive: 0x0f8a6e,
            emissiveIntensity: 0.55,
            roughness: 0.25,
            transparent: true,
            opacity: 0.45,
            depthWrite: false
        });
        xrayMuscleMat = new THREE.MeshBasicMaterial({
            color: 0x18b88c,
            transparent: true,
            opacity: 0.14,
            wireframe: false,
            depthWrite: false
        });
    }

    function buildXRayScanner() {
        const ringGeo = new THREE.TorusGeometry(0.38, 0.005, 8, 64);
        const ringMat = new THREE.MeshBasicMaterial({
            color: 0x3ef7ca,
            transparent: true,
            opacity: 0.85
        });
        scanRing = new THREE.Mesh(ringGeo, ringMat);
        scanRing.rotation.x = Math.PI / 2;
        scanRing.position.y = 0.9;
        scanRing.visible = false;
        bodyRoot.add(scanRing);
    }

    /* -------------------------------------------------------------------------
       Draco GLTF Progressive Loader (Skeletal first -> Visceral & Muscular)
       ------------------------------------------------------------------------- */
    function createDracoGltfLoader() {
        const loader = new THREE.GLTFLoader();
        if (typeof THREE.DRACOLoader === 'function') {
            const dracoLoader = new THREE.DRACOLoader();
            dracoLoader.setDecoderPath('https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/libs/draco/gltf/');
            loader.setDRACOLoader(dracoLoader);
        }
        return loader;
    }

    function getOrganMaterial(rawName) {
        const n = rawName.toLowerCase();
        if (/heart|card|aort|vena|arter|vein|ventric|atri|coronar/.test(n)) return organMats.cardiac;
        if (/lung|pulmon|bronch|trachea|pleur|laryn|pharyn/.test(n)) return organMats.pulmonary;
        if (/liver|hepat|spleen|splen|kidney|renal/.test(n)) return organMats.hepatic;
        if (/brain|cereb|nerv|optic|eye|bulb/.test(n)) return organMats.neural;
        return organMats.digestive;
    }

    function isFasciaOrTendon(rawName) {
        return /fascia|tendon|aponeurosis|ligament|retinaculum|sheath|bursa|cartilage|septum|band|tract/i.test(rawName);
    }

    function applySharedTransform(group) {
        if (!sharedTransform) return;
        group.scale.setScalar(sharedTransform.scale);
        group.position.copy(sharedTransform.offset);
        group.updateMatrixWorld(true);
    }

    function registerLayerMeshes(root, systemType) {
        const meshes = [];
        const tmpBox = new THREE.Box3();
        const tmpCenter = new THREE.Vector3();

        root.traverse((obj) => {
            if (!obj.isMesh) return;

            const rawName = resolveRawMeshName(obj);
            tmpBox.setFromObject(obj);
            tmpBox.getCenter(tmpCenter);
            const normY = Math.max(0, Math.min(1, tmpCenter.y / 1.78));

            let assignedMat;
            let bandIndex = 0;
            let isTendon = false;

            if (systemType === 'skeletal') {
                assignedMat = boneMat;
                obj.castShadow = true;
                obj.receiveShadow = true;
            } else if (systemType === 'visceral') {
                assignedMat = getOrganMaterial(rawName);
                obj.castShadow = false;
                obj.receiveShadow = true;
            } else {
                bandIndex = Math.min(MUSCLE_BANDS - 1, Math.floor(normY * MUSCLE_BANDS));
                isTendon = isFasciaOrTendon(rawName);
                // Hide outer opaque fascia/sheath wrappers by default so the hyper-realistic striated muscles underneath are fully visible & clickable
                const isOuterFascia = /(fascia|sheath|bursa|tunica|septum|retinaculum|membran)/i.test(rawName);
                assignedMat = isTendon ? muscleBandMats[bandIndex].fascia : muscleBandMats[bandIndex].crimson;
                obj.castShadow = false;
                obj.receiveShadow = true;
                obj.userData.hiddenFascia = isOuterFascia;
                if (isOuterFascia) {
                    obj.visible = false;
                }
            }

            obj.material = assignedMat;
            obj.userData.system = systemType;
            obj.userData.rawName = rawName;
            obj.userData.displayName = formatAnatomicalName(rawName);
            obj.userData.normY = normY;
            obj.userData.bandIndex = bandIndex;
            obj.userData.isTendon = isTendon;
            obj.userData.baseMat = assignedMat;
            obj.userData.peeled = false;
            obj.userData.worldCenter = tmpCenter.clone();

            meshes.push(obj);
        });

        layerMeshes[systemType] = meshes;
    }

    function resolveRawMeshName(mesh) {
        // Z-Anatomy often stores the clean anatomical name on the mesh or its immediate parent
        const cleanCheck = (s) => s && !/^(mesh|primitive|object|node|scene|root)[_\d]*$/i.test(s.trim());
        if (cleanCheck(mesh.name)) return mesh.name;
        if (mesh.parent && cleanCheck(mesh.parent.name)) return mesh.parent.name;
        if (mesh.parent && mesh.parent.parent && cleanCheck(mesh.parent.parent.name)) return mesh.parent.parent.name;
        return mesh.name || 'Structure anatomique';
    }

    function loadZAnatomyAtlas() {
        const skelUrl = dom.stage.dataset.skeletonUrl || 'assets/models/skeletal.glb';
        const viscUrl = dom.stage.dataset.visceralUrl || 'assets/models/visceral.glb';
        const muscUrl = dom.stage.dataset.musclesUrl || 'assets/models/muscular.glb';

        if (typeof THREE.GLTFLoader !== 'function') {
            showStageError('Chargeur GLTF indisponible. Utilisez les zones anatomiques ci-contre.');
            return;
        }

        const loader = createDracoGltfLoader();

        // 1. Load Skeletal layer FIRST for instant visual feedback & exact 1.78m normalization
        loader.load(
            skelUrl,
            (gltf) => {
                const skelRoot = gltf.scene;
                skelRoot.updateMatrixWorld(true);

                const box = new THREE.Box3().setFromObject(skelRoot);
                const size = box.getSize(new THREE.Vector3());
                const center = box.getCenter(new THREE.Vector3());
                const scaleFactor = size.y > 0.001 ? 1.78 / size.y : 1;

                sharedTransform = {
                    scale: scaleFactor,
                    offset: new THREE.Vector3(
                        -center.x * scaleFactor,
                        -box.min.y * scaleFactor,
                        -center.z * scaleFactor
                    )
                };

                applySharedTransform(skelRoot);
                anatomyRoot.add(skelRoot);
                layerGroups.skeletal = skelRoot;
                registerLayerMeshes(skelRoot, 'skeletal');

                // Hide loading overlay immediately once skeleton is rendered!
                if (dom.statusOverlay) {
                    dom.statusOverlay.classList.add('is-hidden');
                }
                applyViewMode(state.viewMode, false);

                // 2. Load Visceral & Muscular layers in parallel using the exact same transform
                loader.load(
                    viscUrl,
                    (vGltf) => {
                        const vRoot = vGltf.scene;
                        applySharedTransform(vRoot);
                        anatomyRoot.add(vRoot);
                        layerGroups.visceral = vRoot;
                        registerLayerMeshes(vRoot, 'visceral');
                        applyViewMode(state.viewMode, false);
                    },
                    undefined,
                    () => { /* Optional visceral layer */ }
                );

                loader.load(
                    muscUrl,
                    (mGltf) => {
                        const mRoot = mGltf.scene;
                        applySharedTransform(mRoot);
                        anatomyRoot.add(mRoot);
                        layerGroups.muscular = mRoot;
                        registerLayerMeshes(mRoot, 'muscular');
                        applyMuscleBuildUp(state.muscleLevel);
                        applyViewMode(state.viewMode, false);
                    },
                    undefined,
                    () => { /* Optional muscular layer */ }
                );
            },
            (xhr) => {
                if (dom.statusText && xhr.total > 0) {
                    const pct = Math.min(99, Math.round((xhr.loaded / xhr.total) * 100));
                    dom.statusText.textContent = `Chargement du squelette Z-Anatomy (${pct}%)...`;
                }
            },
            () => {
                showStageError('Impossible de charger les modèles 3D Z-Anatomy. Utilisez le sélecteur de zones ci-contre.');
            }
        );
    }

    /* =========================================================================
       5. Anatomical Name Formatting & Universal Clinical Specialty Mapper
       ========================================================================= */
    function formatAnatomicalName(rawName) {
        let name = String(rawName || 'Structure anatomique').trim();
        let side = '';

        // Strip Blender numeric suffixes like .001, _002, _primitive0
        name = name.replace(/(\.\d{3}|_\d{3}|_primitive\d+|_mesh)$/i, '');

        // Detect laterality suffixes/prefixes
        if (/([._\s-])(l|left)$/i.test(name) || /^left[._\s-]+/i.test(name)) {
            side = ' (Gauche)';
            name = name.replace(/([._\s-])(l|left)$/i, '').replace(/^left[._\s-]+/i, '');
        } else if (/([._\s-])(r|right)$/i.test(name) || /^right[._\s-]+/i.test(name)) {
            side = ' (Droit)';
            name = name.replace(/([._\s-])(r|right)$/i, '').replace(/^right[._\s-]+/i, '');
        }

        name = name.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
        if (!name) return 'Structure anatomique' + side;

        // Translate common anatomical terms cleanly while preserving clinical precision
        for (let i = 0; i < FRENCH_ANATOMY_ALIASES.length; i++) {
            const [regex, frLabel] = FRENCH_ANATOMY_ALIASES[i];
            if (regex.test(name)) {
                return frLabel + side;
            }
        }

        // Capitalize first letter
        name = name.charAt(0).toUpperCase() + name.slice(1);
        return name + side;
    }

    function mapStructureToTriage(rawName, systemType, normY) {
        const n = String(rawName || '').toLowerCase();

        // 1. Cardiology
        if (/heart|card|aort|vena|pericard|coronar|ventric|atri/.test(n)) {
            return { zoneId: 'heart', specialty: 'Cardiologue' };
        }
        // 2. Pulmonology
        if (/lung|pulmon|bronch|trachea|pleur|diaphragm/.test(n)) {
            return { zoneId: 'lungs', specialty: 'Pneumologue' };
        }
        // 3. Ophthalmology
        if (/eye|optic|orbit|cornea|retina|lacrimal|palpebr|ocul/.test(n)) {
            return { zoneId: 'ent', specialty: 'Ophtalmologue' };
        }
        // 4. Dentistry / Jaw
        if (/tooth|teeth|dent|mandib|maxill|masseter|gingiv|molar|incis|canin/.test(n)) {
            return { zoneId: 'ent', specialty: 'Dentiste' };
        }
        // 5. ENT / ORL
        if (/ear|cochle|tympan|nasal|nose|sinus|laryn|pharyn|tonsil|tongue|hyoid|thyroid|auric|buccinat|zygomat|sternocleidomastoid/.test(n)) {
            return { zoneId: 'ent', specialty: 'ORL' };
        }
        // 6. Neurology / Cranium
        if (/brain|cereb|crani|skull|frontal|parietal|temporal|occipital|sphenoid|ethmoid|mening|nerv|epicrani|frontalis/.test(n)) {
            return { zoneId: 'head', specialty: 'Neurologue' };
        }
        // 7. Urology / Nephrology
        if (/kidney|renal|ureter|bladder|prostat|urethra|uterus|ovar|testi|suprarenal|adrenal/.test(n)) {
            return { zoneId: 'abdomen', specialty: 'Urologue / Néphrologue' };
        }
        // 8. Gastroenterology
        if (/stomach|gastr|liver|hepat|intestin|colon|duoden|jejun|ileum|pancrea|spleen|gallbladder|esophag|oesophag|rectum|cecum|appendi|abdomin|oblique|transversus|pyramidal|mesenter|peritone/.test(n)) {
            return { zoneId: 'abdomen', specialty: 'Gastro-entérologue' };
        }
        // 9. Spine & Back (Rheumatology / Orthopedics)
        if (/vertebr|spine|spinal|sacrum|coccyx|disc|latissimus|erector|trapezius|rhomboid|lumbar|thoracic|cervical|multifid|splenius|iliocostal|longissimus|quadratus lumborum/.test(n)) {
            return { zoneId: 'back', specialty: systemType === 'muscular' ? 'Kinésithérapeute' : 'Rhumatologue' };
        }
        // 10. Chest wall muscles / Ribs / Sternum
        if (/pectoral|serratus|intercostal|subclavius/.test(n)) {
            return { zoneId: 'heart', specialty: systemType === 'muscular' ? 'Kinésithérapeute' : 'Orthopédiste' };
        }
        if (/rib|costa|sternum|xiphoid|manubrium/.test(n)) {
            return { zoneId: 'lungs', specialty: 'Orthopédiste' };
        }
        // 11. Limbs, Joints & Skeletal Muscles
        if (systemType === 'muscular') {
            return { zoneId: 'joints', specialty: 'Kinésithérapeute' };
        }
        if (/femur|tibia|fibula|patella|humerus|radius|ulna|clavicle|scapula|pelvis|hip|ilium|ischium|pubis|carpal|tarsal|metacarpal|metatarsal|phalan|calcaneus|talus/.test(n)) {
            return { zoneId: 'joints', specialty: 'Orthopédiste' };
        }

        // Fallback by normalized height (0.0 feet -> 1.0 head)
        if (normY >= 0.89) return { zoneId: 'head', specialty: 'Neurologue' };
        if (normY >= 0.82) return { zoneId: 'ent', specialty: 'ORL' };
        if (normY >= 0.66) return { zoneId: 'heart', specialty: 'Cardiologue' };
        if (normY >= 0.5) return { zoneId: 'abdomen', specialty: 'Gastro-entérologue' };
        return { zoneId: 'joints', specialty: 'Orthopédiste' };
    }

    /* =========================================================================
       6. Muscle Build-Up Wave, View Modes, Highlighting & Peel Dissection
       ========================================================================= */
    function applyMuscleBuildUp(level) {
        state.muscleLevel = Math.max(0, Math.min(1, level));

        if (dom.muscleSlider) {
            dom.muscleSlider.value = String(Math.round(state.muscleLevel * 100));
        }
        if (dom.muscleValue) {
            dom.muscleValue.textContent = `${Math.round(state.muscleLevel * 100)}%`;
        }

        const isXray = state.viewMode === 'xray';

        // Update the 24 vertical bands smoothly from feet (0) to head (23)
        for (let b = 0; b < MUSCLE_BANDS; b++) {
            const start = (b / MUSCLE_BANDS) * 0.78;
            const end = start + 0.24;
            const localT = Math.max(0, Math.min(1, (state.muscleLevel - start) / (end - start)));

            const pair = muscleBandMats[b];
            if (pair) {
                pair.crimson.opacity = localT * 0.94;
                pair.crimson.depthWrite = localT > 0.82;
                pair.fascia.opacity = localT * 0.92;
                pair.fascia.depthWrite = localT > 0.82;
            }
        }

        // Toggle visibility of muscular meshes per band while honoring peeled meshes
        if (layerGroups.muscular) {
            const showGroup = state.muscleLevel > 0.005 && (state.viewMode === 'muscles' || state.viewMode === 'xray');
            layerGroups.muscular.visible = showGroup;

            if (showGroup) {
                layerMeshes.muscular.forEach((mesh) => {
                    if (mesh.userData.peeled || mesh.userData.hiddenFascia) {
                        mesh.visible = false;
                        return;
                    }
                    const b = mesh.userData.bandIndex || 0;
                    const start = (b / MUSCLE_BANDS) * 0.78;
                    const visible = state.muscleLevel > start + 0.005;
                    mesh.visible = visible;

                    // Keep selected muscle's cloned material opacity synced
                    if (mesh === selectedMesh && !isXray && mesh.material) {
                        const end = start + 0.24;
                        const localT = Math.max(0, Math.min(1, (state.muscleLevel - start) / (end - start)));
                        mesh.material.opacity = Math.max(0.45, localT * 0.96);
                    }
                });
            }
        }
    }

    function animateMuscleBuildUp() {
        if (buildUpTween) {
            buildUpTween.kill();
        }
        if (state.viewMode !== 'muscles' && state.viewMode !== 'xray') {
            applyViewMode('muscles', false);
        }

        const proxy = { val: 0 };
        applyMuscleBuildUp(0);

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            buildUpTween = window.gsap.to(proxy, {
                val: 1,
                duration: 2.5,
                ease: 'power2.inOut',
                onUpdate: () => applyMuscleBuildUp(proxy.val)
            });
        } else {
            applyMuscleBuildUp(1);
        }
    }

    function getRestMaterialForMesh(mesh) {
        if (state.viewMode === 'xray') {
            if (mesh.userData.system === 'skeletal') return xrayBoneMat;
            if (mesh.userData.system === 'visceral') return xrayOrganMat;
            return xrayMuscleMat;
        }
        return mesh.userData.baseMat;
    }

    function applyHighlightMaterial(mesh, mode) {
        // mode: 'hover' | 'select' | 'none'
        if (!mesh) return;
        if (mode === 'none') {
            mesh.material = getRestMaterialForMesh(mesh);
            return;
        }

        const base = getRestMaterialForMesh(mesh);
        const clone = base.clone();
        if (clone.emissive) {
            clone.emissive.setHex(mode === 'select' ? 0xd94e34 : 0x14b88a);
            clone.emissiveIntensity = mode === 'select' ? 0.65 : 0.48;
        } else if (clone.color) {
            clone.color.setHex(mode === 'select' ? 0xd94e34 : 0x26e8b5);
        }
        if (clone.transparent) {
            clone.opacity = Math.max(clone.opacity || 0.5, 0.85);
        }
        mesh.material = clone;
    }

    function applyViewMode(mode, animateSlider) {
        state.viewMode = mode;

        dom.modePills.forEach((pill) => {
            const active = pill.dataset.mode === mode;
            pill.classList.toggle('is-active', active);
            pill.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        const isXray = mode === 'xray';
        if (scanRing) {
            scanRing.visible = isXray;
        }

        if (layerGroups.skeletal) {
            layerGroups.skeletal.visible = true;
        }
        if (layerGroups.visceral) {
            layerGroups.visceral.visible = (mode === 'organs' || mode === 'muscles' || mode === 'xray');
        }

        // Refresh materials across all 3 layers
        ['skeletal', 'visceral', 'muscular'].forEach((sys) => {
            layerMeshes[sys].forEach((mesh) => {
                if (mesh === selectedMesh) {
                    applyHighlightMaterial(mesh, 'select');
                } else if (mesh === hoveredMesh) {
                    applyHighlightMaterial(mesh, 'hover');
                } else {
                    mesh.material = getRestMaterialForMesh(mesh);
                }
            });
        });

        if (animateSlider) {
            const targetLevel = (mode === 'skeleton' || mode === 'organs') ? 0 : mode === 'muscles' ? 1 : 0.72;
            if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
                const proxy = { val: state.muscleLevel };
                window.gsap.to(proxy, {
                    val: targetLevel,
                    duration: 0.75,
                    ease: 'power2.out',
                    onUpdate: () => applyMuscleBuildUp(proxy.val)
                });
            } else {
                applyMuscleBuildUp(targetLevel);
            }
        } else {
            applyMuscleBuildUp(state.muscleLevel);
        }
    }

    function peelSelectedStructure() {
        if (!selectedMesh) return;
        const mesh = selectedMesh;
        mesh.userData.peeled = true;
        mesh.visible = false;
        mesh.material = getRestMaterialForMesh(mesh);
        peeledMeshes.add(mesh);
        selectedMesh = null;
        if (hoveredMesh === mesh) hoveredMesh = null;

        updatePeelUI();
        if (dom.structureName) {
            dom.structureName.textContent = 'Couche masquée — cliquez la structure dessous';
        }
        if (dom.peelBtn) {
            dom.peelBtn.disabled = true;
        }
    }

    function restoreAllPeeled() {
        peeledMeshes.forEach((mesh) => {
            mesh.userData.peeled = false;
            mesh.visible = true;
        });
        peeledMeshes.clear();
        applyMuscleBuildUp(state.muscleLevel);
        updatePeelUI();
    }

    function updatePeelUI() {
        const count = peeledMeshes.size;
        if (dom.peelCount) dom.peelCount.textContent = String(count);
        if (dom.restorePeelBtn) {
            dom.restorePeelBtn.style.display = count > 0 ? 'inline-flex' : 'none';
        }
    }

    /* =========================================================================
       7. Camera Glide & Per-Mesh Raycasting
       ========================================================================= */
    function focusCameraOnPoint(point, customPos) {
        if (!camera || !controls) return;
        const target = point ? [point.x, point.y, point.z] : DEFAULT_CAMERA.target;
        const pos = customPos || [
            point.x * 0.6 + (point.x >= 0 ? 0.22 : -0.22),
            Math.max(0.35, Math.min(1.7, point.y + 0.05)),
            point.z >= -0.02 ? 1.55 : -1.55
        ];

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            window.gsap.to(camera.position, {
                x: pos[0],
                y: pos[1],
                z: pos[2],
                duration: 0.85,
                ease: 'power3.out'
            });
            window.gsap.to(controls.target, {
                x: target[0],
                y: target[1],
                z: target[2],
                duration: 0.85,
                ease: 'power3.out',
                onUpdate: () => controls.update()
            });
        } else {
            camera.position.set(...pos);
            controls.target.set(...target);
            controls.update();
        }
    }

    function resetCamera() {
        if (!camera || !controls) return;
        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            window.gsap.to(camera.position, {
                x: DEFAULT_CAMERA.pos[0],
                y: DEFAULT_CAMERA.pos[1],
                z: DEFAULT_CAMERA.pos[2],
                duration: 0.85,
                ease: 'power3.out'
            });
            window.gsap.to(controls.target, {
                x: DEFAULT_CAMERA.target[0],
                y: DEFAULT_CAMERA.target[1],
                z: DEFAULT_CAMERA.target[2],
                duration: 0.85,
                ease: 'power3.out',
                onUpdate: () => controls.update()
            });
        } else {
            camera.position.set(...DEFAULT_CAMERA.pos);
            controls.target.set(...DEFAULT_CAMERA.target);
            controls.update();
        }
    }

    function raycastVisibleAnatomy(clientX, clientY) {
        const el = renderer.domElement;
        const rect = el.getBoundingClientRect();
        pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;

        const activeGroups = [];
        if (layerGroups.muscular && layerGroups.muscular.visible) activeGroups.push(layerGroups.muscular);
        if (layerGroups.visceral && layerGroups.visceral.visible) activeGroups.push(layerGroups.visceral);
        if (layerGroups.skeletal && layerGroups.skeletal.visible) activeGroups.push(layerGroups.skeletal);

        if (!activeGroups.length) return null;

        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(activeGroups, true);

        for (let i = 0; i < hits.length; i++) {
            const obj = hits[i].object;
            if (!obj.isMesh || !obj.visible || obj.userData.peeled) continue;
            if (obj.material && obj.material.transparent && obj.material.opacity <= 0.08) continue;
            return hits[i];
        }
        return null;
    }

    function bindCanvasInteractions() {
        const el = renderer.domElement;
        let pointerDownPos = { x: 0, y: 0 };

        el.addEventListener('pointerdown', (e) => {
            pointerDownPos = { x: e.clientX, y: e.clientY };
        });

        el.addEventListener('pointermove', (e) => {
            const now = performance.now();
            if (now - lastRaycastTime < 28) return;
            lastRaycastTime = now;

            const hit = raycastVisibleAnatomy(e.clientX, e.clientY);
            const rect = el.getBoundingClientRect();

            if (hit && hit.object) {
                const mesh = hit.object;
                if (hoveredMesh !== mesh) {
                    if (hoveredMesh && hoveredMesh !== selectedMesh) {
                        applyHighlightMaterial(hoveredMesh, 'none');
                    }
                    hoveredMesh = mesh;
                    if (hoveredMesh !== selectedMesh) {
                        applyHighlightMaterial(hoveredMesh, 'hover');
                    }
                }
                el.style.cursor = 'pointer';
                showTooltipForMesh(mesh, e.clientX - rect.left, e.clientY - rect.top);
            } else {
                if (hoveredMesh && hoveredMesh !== selectedMesh) {
                    applyHighlightMaterial(hoveredMesh, 'none');
                }
                hoveredMesh = null;
                el.style.cursor = 'grab';
                hideTooltip();
            }
        });

        el.addEventListener('pointerleave', () => {
            if (hoveredMesh && hoveredMesh !== selectedMesh) {
                applyHighlightMaterial(hoveredMesh, 'none');
            }
            hoveredMesh = null;
            hideTooltip();
        });

        el.addEventListener('pointerup', (e) => {
            const dx = e.clientX - pointerDownPos.x;
            const dy = e.clientY - pointerDownPos.y;
            if (Math.hypot(dx, dy) > 7) return; // Ignore orbit drags

            const hit = raycastVisibleAnatomy(e.clientX, e.clientY);
            if (hit && hit.object) {
                selectAnatomicalMesh(hit.object, hit.point);
            }
        });
    }

    function selectAnatomicalMesh(mesh, hitPoint) {
        if (selectedMesh && selectedMesh !== mesh) {
            applyHighlightMaterial(selectedMesh, 'none');
        }
        selectedMesh = mesh;
        applyHighlightMaterial(selectedMesh, 'select');

        const displayName = mesh.userData.displayName || formatAnatomicalName(mesh.name);
        const sysType = mesh.userData.system || 'skeletal';
        const normY = mesh.userData.normY ?? 0.5;
        const mapped = mapStructureToTriage(mesh.userData.rawName || mesh.name, sysType, normY);

        state.selectedStructure = {
            mesh,
            displayName,
            rawName: mesh.userData.rawName || mesh.name,
            system: sysType,
            specialty: mapped.specialty,
            zoneId: mapped.zoneId
        };

        // Update floating 3D HUD
        if (dom.structureName) dom.structureName.textContent = displayName;
        if (dom.structureSystem) dom.structureSystem.textContent = SYSTEM_LABELS[sysType] || 'Atlas 3D';
        if (dom.peelBtn) dom.peelBtn.disabled = false;

        // Update right-hand triage structure banner
        if (dom.triageStructureBanner && dom.triageStructureName) {
            dom.triageStructureName.textContent = `${displayName} (${SYSTEM_LABELS[sysType] || 'Anatomie'})`;
            dom.triageStructureBanner.style.display = 'flex';
        }

        // Sync zone + symptoms + triage
        selectZone(mapped.zoneId, false, true);

        // Smooth camera nudge toward clicked point
        const targetPt = hitPoint || mesh.userData.worldCenter;
        if (targetPt) {
            focusCameraOnPoint(targetPt);
        }
    }

    function showTooltipForMesh(mesh, x, y) {
        if (!dom.tooltip) return;
        const name = mesh.userData.displayName || formatAnatomicalName(mesh.name);
        const sysLabel = SYSTEM_LABELS[mesh.userData.system] || 'Anatomie 3D';

        dom.tooltip.innerHTML = '';
        const title = document.createElement('strong');
        title.textContent = name;
        const sub = document.createElement('span');
        sub.textContent = sysLabel;
        dom.tooltip.appendChild(title);
        dom.tooltip.appendChild(sub);

        dom.tooltip.style.left = `${x}px`;
        dom.tooltip.style.top = `${y}px`;
        dom.tooltip.classList.add('is-visible');
    }

    function hideTooltip() {
        if (dom.tooltip) {
            dom.tooltip.classList.remove('is-visible');
        }
    }

    function handleResize() {
        if (!renderer || !camera || !dom.stage) return;
        const w = dom.stage.clientWidth || 640;
        const h = dom.stage.clientHeight || 520;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    }

    function animateLoop() {
        requestAnimationFrame(animateLoop);
        const t = clock ? clock.getElapsedTime() : 0;

        if (controls) {
            controls.update();
        }

        // Subtle living breathing motion on the anatomy container
        if (!state.reducedMotion && anatomyRoot) {
            const breath = Math.sin(t * 1.35);
            anatomyRoot.scale.set(1 + breath * 0.003, 1 + breath * 0.002, 1 + breath * 0.005);
            bodyRoot.rotation.y = Math.sin(t * 0.25) * 0.025;
        }

        // X-Ray vertical bio-scan ring sweep across 1.78m height
        if (scanRing && scanRing.visible && !state.reducedMotion) {
            scanRing.position.y = 0.06 + ((Math.sin(t * 1.15) + 1) * 0.5) * 1.66;
        }

        renderer.render(scene, camera);
    }

    /* =========================================================================
       8. Smart Triage Engine & Live Doctor Fetch
       ========================================================================= */
    function selectZone(zoneId, glideCamera, keepStructureSelection) {
        if (!ZONES[zoneId]) return;
        state.selectedZone = zoneId;
        state.selectedSymptoms.clear();

        if (!keepStructureSelection) {
            state.selectedStructure = null;
            if (selectedMesh) {
                applyHighlightMaterial(selectedMesh, 'none');
                selectedMesh = null;
            }
            if (dom.peelBtn) dom.peelBtn.disabled = true;
            if (dom.structureName) dom.structureName.textContent = ZONES[zoneId].label;
            if (dom.structureSystem) dom.structureSystem.textContent = 'Zone régionale';
            if (dom.triageStructureBanner) dom.triageStructureBanner.style.display = 'none';
        }

        dom.zoneChips.forEach((chip) => {
            const active = chip.dataset.zone === zoneId;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (dom.activeZonePill) {
            dom.activeZonePill.textContent = state.selectedStructure
                ? state.selectedStructure.displayName
                : ZONES[zoneId].label;
        }

        if (glideCamera) {
            const z = ZONES[zoneId];
            focusCameraOnPoint(
                { x: z.cameraTarget[0], y: z.cameraTarget[1], z: z.cameraTarget[2] },
                z.cameraPos
            );
        }

        renderSymptomChips();
        updateTriage();
    }

    function renderSymptomChips() {
        if (!dom.symptomChipsWrap) return;
        const zone = ZONES[state.selectedZone];
        dom.symptomChipsWrap.innerHTML = '';

        zone.symptoms.forEach((sym) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bm-symptom-chip' + (sym.redFlag ? ' is-redflag' : '');
            btn.textContent = sym.label;
            btn.setAttribute('aria-pressed', 'false');
            btn.addEventListener('click', () => {
                if (state.selectedSymptoms.has(sym.id)) {
                    state.selectedSymptoms.delete(sym.id);
                    btn.classList.remove('is-selected');
                    btn.setAttribute('aria-pressed', 'false');
                } else {
                    state.selectedSymptoms.add(sym.id);
                    btn.classList.add('is-selected');
                    btn.setAttribute('aria-pressed', 'true');
                }
                updateTriage();
            });
            dom.symptomChipsWrap.appendChild(btn);
        });
    }

    function computeTriage() {
        const zone = ZONES[state.selectedZone];
        const chosenSymptoms = zone.symptoms.filter((s) => state.selectedSymptoms.has(s.id));
        const hasRedFlag = chosenSymptoms.some((s) => s.redFlag);

        // Start from exact clicked structure's specialty if present, else zone primary
        let recommendedSpecialty = (state.selectedStructure && state.selectedStructure.specialty)
            ? state.selectedStructure.specialty
            : zone.primarySpecialty;

        if (chosenSymptoms.length > 0) {
            const redFlagSym = chosenSymptoms.find((s) => s.redFlag && s.specialty);
            recommendedSpecialty = (redFlagSym || chosenSymptoms[0]).specialty || recommendedSpecialty;
        }

        let urgency = 'routine';
        const isCriticalZone = zone.id === 'heart' || zone.id === 'lungs' || zone.id === 'head';

        if (
            state.intensity >= 9 ||
            (hasRedFlag && state.intensity >= 6) ||
            (zone.id === 'heart' && state.intensity >= 8 && state.duration === 'today')
        ) {
            urgency = 'urgent';
        } else if (
            hasRedFlag ||
            state.intensity >= 6 ||
            (isCriticalZone && state.intensity >= 5) ||
            (state.duration === 'today' && state.intensity >= 5)
        ) {
            urgency = 'soon';
        }

        const urgencyMeta = {
            routine: { label: 'Routine — Consultation programmée', icon: 'fa-circle-check' },
            soon: { label: 'Consulter rapidement (24–48h)', icon: 'fa-clock' },
            urgent: { label: 'Urgence — Appelez le 190 SAMU', icon: 'fa-triangle-exclamation' }
        }[urgency];

        const altList = [zone.primarySpecialty, ...zone.altSpecialties]
            .filter((sp, idx, arr) => sp !== recommendedSpecialty && arr.indexOf(sp) === idx);

        return {
            zone,
            recommendedSpecialty,
            altList,
            urgency,
            urgencyMeta,
            guidance: zone.guidance[urgency]
        };
    }

    function updateTriage() {
        const res = computeTriage();

        if (dom.painBadge) {
            dom.painBadge.textContent = `${state.intensity} / 10`;
            dom.painBadge.classList.remove('level-mid', 'level-high');
            if (state.intensity >= 7) {
                dom.painBadge.classList.add('level-high');
            } else if (state.intensity >= 4) {
                dom.painBadge.classList.add('level-mid');
            }
        }

        if (dom.resultCard) {
            dom.resultCard.classList.remove('urgency-routine', 'urgency-soon', 'urgency-urgent');
            dom.resultCard.classList.add(`urgency-${res.urgency}`);
        }

        if (dom.urgencyBadge) {
            dom.urgencyBadge.className = `bm-urgency-badge urgency-${res.urgency}`;
            dom.urgencyBadge.innerHTML = '';
            const icon = document.createElement('i');
            icon.className = `fa-solid ${res.urgencyMeta.icon}`;
            icon.setAttribute('aria-hidden', 'true');
            const span = document.createElement('span');
            span.textContent = res.urgencyMeta.label;
            dom.urgencyBadge.appendChild(icon);
            dom.urgencyBadge.appendChild(span);
        }

        if (dom.specialtyTitle) {
            dom.specialtyTitle.textContent = res.recommendedSpecialty;
        }

        if (dom.specialtyAlt) {
            dom.specialtyAlt.textContent = res.altList.length
                ? `Alternatives possibles : ${res.altList.join(' · ')}`
                : `Zone analysée : ${res.zone.label}`;
        }

        if (dom.guidanceText) {
            dom.guidanceText.textContent = res.guidance;
        }

        if (dom.urgentActions) {
            dom.urgentActions.style.display = res.urgency === 'urgent' ? 'flex' : 'none';
        }

        if (state.lastFetchedSpecialty !== res.recommendedSpecialty) {
            state.lastFetchedSpecialty = res.recommendedSpecialty;
            fetchMatchingDoctors(res.recommendedSpecialty);
        }
    }

    async function fetchMatchingDoctors(specialty) {
        if (!dom.doctorsContainer) return;

        if (state.fetchAbortController) {
            state.fetchAbortController.abort();
        }
        state.fetchAbortController = new AbortController();

        dom.doctorsContainer.innerHTML = '';
        const loading = document.createElement('div');
        loading.className = 'bm-doctors-loading';
        loading.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i>';
        const loadTxt = document.createElement('span');
        loadTxt.textContent = `Recherche de praticiens (${specialty})...`;
        loading.appendChild(loadTxt);
        dom.doctorsContainer.appendChild(loading);

        const url = `index.php?action=api_triage_doctors&specialty=${encodeURIComponent(specialty)}`;

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: state.fetchAbortController.signal
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const payload = await response.json();
            const doctors = Array.isArray(payload)
                ? payload
                : Array.isArray(payload.doctors)
                    ? payload.doctors
                    : Array.isArray(payload.data)
                        ? payload.data
                        : [];

            renderDoctors(doctors, specialty);
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            renderDoctors([], specialty);
        }
    }

    function renderDoctors(doctors, specialty) {
        if (!dom.doctorsContainer) return;
        dom.doctorsContainer.innerHTML = '';

        if (!doctors.length) {
            const empty = document.createElement('div');
            empty.className = 'bm-doctors-empty';

            const msg = document.createElement('div');
            msg.textContent = `Aucun praticien disponible en direct pour « ${specialty} » sur ce filtre immédiat. Consultez l'annuaire complet ou les pharmacies de garde.`;
            empty.appendChild(msg);

            const actions = document.createElement('div');
            actions.style.display = 'flex';
            actions.style.flexWrap = 'wrap';
            actions.style.gap = '0.5rem';

            const dirLink = document.createElement('a');
            dirLink.className = 'bm-doctor-cta';
            dirLink.href = `index.php?action=directory&specialty=${encodeURIComponent(specialty)}`;
            dirLink.innerHTML = '<i class="fa-solid fa-user-doctor" aria-hidden="true"></i> ';
            dirLink.appendChild(document.createTextNode(`Voir l'annuaire (${specialty})`));
            actions.appendChild(dirLink);

            const pharmLink = document.createElement('a');
            pharmLink.className = 'bm-btn-pharmacy';
            pharmLink.href = 'index.php?action=pharmacies';
            pharmLink.innerHTML = '<i class="fa-solid fa-kit-medical" aria-hidden="true"></i> Pharmacies de garde';
            actions.appendChild(pharmLink);

            empty.appendChild(actions);
            dom.doctorsContainer.appendChild(empty);
            return;
        }

        doctors.slice(0, 5).forEach((doc) => {
            const id = doc.id ?? doc.doctor_id ?? '';
            const rawName = doc.display_name || doc.full_name || doc.name || 'Médecin Rendezvouya';
            const docSpec = doc.specialty || specialty;
            const gov = doc.governorate || doc.city || 'Tunisie';
            const fee = doc.fee ?? doc.consultation_fee ?? null;

            const card = document.createElement('article');
            card.className = 'bm-doctor-item';

            const meta = document.createElement('div');
            meta.className = 'bm-doctor-meta';

            const nameEl = document.createElement('h4');
            nameEl.className = 'bm-doctor-name';
            nameEl.textContent = rawName;
            meta.appendChild(nameEl);

            const subEl = document.createElement('p');
            subEl.className = 'bm-doctor-sub';
            const parts = [docSpec, gov];
            if (fee !== null && fee !== '') {
                parts.push(`${fee} DT`);
            }
            subEl.textContent = parts.join(' · ');
            meta.appendChild(subEl);

            const cta = document.createElement('a');
            cta.className = 'bm-doctor-cta';
            cta.href = id !== ''
                ? `index.php?action=doctor&id=${encodeURIComponent(String(id))}`
                : `index.php?action=directory&specialty=${encodeURIComponent(specialty)}`;
            cta.innerHTML = '<i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Prendre RDV';

            card.appendChild(meta);
            card.appendChild(cta);
            dom.doctorsContainer.appendChild(card);
        });
    }

    /* =========================================================================
       9. Bind UI Controls & Boot
       ========================================================================= */
    function bindUIControls() {
        if (dom.muscleSlider) {
            dom.muscleSlider.addEventListener('input', (e) => {
                const pct = Number(e.target.value) / 100;
                if ((state.viewMode === 'skeleton' || state.viewMode === 'organs') && pct > 0.02) {
                    applyViewMode('muscles', false);
                }
                applyMuscleBuildUp(pct);
            });
        }

        if (dom.animateBtn) {
            dom.animateBtn.addEventListener('click', animateMuscleBuildUp);
        }

        if (dom.resetCamBtn) {
            dom.resetCamBtn.addEventListener('click', resetCamera);
        }

        if (dom.peelBtn) {
            dom.peelBtn.addEventListener('click', peelSelectedStructure);
        }

        if (dom.restorePeelBtn) {
            dom.restorePeelBtn.addEventListener('click', restoreAllPeeled);
        }

        dom.modePills.forEach((pill) => {
            pill.addEventListener('click', () => {
                applyViewMode(pill.dataset.mode, true);
            });
        });

        dom.zoneChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                selectZone(chip.dataset.zone, true, false);
            });
        });

        if (dom.painSlider) {
            dom.painSlider.addEventListener('input', (e) => {
                state.intensity = Number(e.target.value);
                updateTriage();
            });
        }

        dom.durationBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                state.duration = btn.dataset.duration || 'days';
                dom.durationBtns.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                updateTriage();
            });
        });
    }

    bindUIControls();
    initThreeEngine();
    selectZone(state.selectedZone, false, false);
})();
