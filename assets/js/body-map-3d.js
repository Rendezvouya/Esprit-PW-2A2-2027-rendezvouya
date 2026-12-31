/**
 * Rendezvouya — 7-System Z-Anatomy 3D Studio & AI Clinical Assistant
 * Progressive + on-demand Draco GLB loading (skeletal, muscular, visceral,
 * nervous, cardiovascular, joints, lymphatic), instant French/Latin search,
 * multi-selection across all 7 systems, peel-away dissection, bottom-to-top
 * muscle build-up, X-Ray Bio-Scan, and POST index.php?action=api_ai_triage.
 */
(function () {
    'use strict';

    /* =========================================================================
       1. Constants, System Metadata & French-to-Anatomical Search Aliases
       ========================================================================= */
    const SYSTEMS = {
        skeletal:       { label: 'Squelette',        short: 'Os',          defaultOn: true,  bootLoad: true },
        muscular:       { label: 'Muscles',          short: 'Muscle',      defaultOn: true,  bootLoad: true },
        visceral:       { label: 'Organes',          short: 'Organe',      defaultOn: false, bootLoad: true },
        nervous:        { label: 'Cerveau & Nerfs',  short: 'Nerf/Cerveau',defaultOn: false, bootLoad: false },
        cardiovascular: { label: 'Cœur & Vaisseaux', short: 'Vasculaire',  defaultOn: false, bootLoad: false },
        joints:         { label: 'Articulations',    short: 'Articulation',defaultOn: false, bootLoad: false },
        lymphatic:      { label: 'Lymphatique',      short: 'Lymphatique', defaultOn: false, bootLoad: false }
    };

    const FRENCH_SEARCH_ALIASES = [
        { terms: ['cerveau', 'brain', 'cervelet', 'tronc cerebral', 'tete', 'crane', 'neuro'], pattern: /cerebr|brain|frontal lobe|parietal lobe|temporal lobe|occipital lobe|cerebellum|brainstem|pons|medulla|thalamus|hippocampus/i, system: 'nervous', label: 'Cerveau & Encéphale (Cerveau & Nerfs)', revealInternal: true },
        { terms: ['nerf', 'sciatique', 'sciatic', 'moelle', 'spinal cord', 'vague'], pattern: /sciatic|spinal cord|vagus|brachial plexus|nerve/i, system: 'nervous', label: 'Nerfs & Moelle épinière (Cerveau & Nerfs)', revealInternal: true },
        { terms: ['coeur', 'cœur', 'heart', 'cardiaque', 'ventricule', 'oreillette'], pattern: /heart|ventricle|atrium|pericardium|coronary|myocard/i, system: 'cardiovascular', label: 'Cœur & Coronaires (Cœur & Vaisseaux)', revealInternal: true },
        { terms: ['aorte', 'artere', 'artère', 'veine', 'carotide', 'vaisseaux'], pattern: /aorta|carotid|vena cava|jugular|femoral artery|pulmonary artery|artery|vein/i, system: 'cardiovascular', label: 'Aorte & Vaisseaux (Cœur & Vaisseaux)', revealInternal: true },
        { terms: ['poumon', 'poumons', 'lung', 'bronche', 'trachee', 'respiration'], pattern: /lung|bronch|trachea|pleura/i, system: 'visceral', label: 'Poumons & Voies respiratoires (Organes)', revealInternal: true },
        { terms: ['estomac', 'stomach', 'ventre', 'digestion', 'gastrique'], pattern: /stomach|gastr|duoden|esophag/i, system: 'visceral', label: 'Estomac & Tube digestif (Organes)', revealInternal: true },
        { terms: ['foie', 'liver', 'vesicule', 'biliaire'], pattern: /liver|hepat|gallbladder/i, system: 'visceral', label: 'Foie & Vésicule biliaire (Organes)', revealInternal: true },
        { terms: ['rein', 'reins', 'kidney', 'vessie', 'bladder', 'urinaire'], pattern: /kidney|renal|ureter|bladder/i, system: 'visceral', label: 'Reins & Vessie (Organes)', revealInternal: true },
        { terms: ['intestin', 'colon', 'côlon', 'pancreas', 'appendice'], pattern: /colon|intestin|pancreas|cecum|rectum|appendix/i, system: 'visceral', label: 'Intestins & Côlon (Organes)', revealInternal: true },
        { terms: ['genou', 'menisque', 'ménisque', 'rotule', 'patella', 'ligament croise'], pattern: /meniscus|patella|cruciate|knee|tibial collateral|fibular collateral/i, system: 'joints', label: 'Genou & Ménisques (Articulations)', revealInternal: false },
        { terms: ['disque', 'ligament', 'articulation', 'menisque', 'cartilage', 'capsule'], pattern: /disc|meniscus|ligament|capsule|cartilage|labrum/i, system: 'joints', label: 'Ligaments & Disques (Articulations)', revealInternal: false },
        { terms: ['ganglion', 'lymphatique', 'rate', 'spleen', 'thymus', 'amygdale'], pattern: /lymph|spleen|thymus|tonsil|thoracic duct/i, system: 'lymphatic', label: 'Ganglions, Rate & Thymus (Lymphatique)', revealInternal: true },
        { terms: ['femur', 'fémur', 'cuisse', 'tibia', 'perone', 'jambe'], pattern: /femur|tibia|fibula|quadriceps|rectus femoris|vastus|hamstring|biceps femoris/i, system: 'skeletal', label: 'Fémur & Membres inférieurs (Squelette)', revealInternal: false },
        { terms: ['dos', 'colonne', 'vertebre', 'vertèbre', 'lombaire', 'cervical', 'sacrum'], pattern: /vertebra|lumbar|thoracic|cervical|sacrum|latissimus|erector|trapezius/i, system: 'skeletal', label: 'Colonne vertébrale & Lombaires (Squelette)', revealInternal: false },
        { terms: ['epaule', 'épaule', 'deltoid', 'clavicule', 'omoplate', 'humerus', 'bras', 'biceps', 'triceps'], pattern: /deltoid|clavicle|scapula|humerus|biceps|triceps|rotator|supraspinatus/i, system: 'muscular', label: 'Épaule & Bras (Muscles)', revealInternal: false },
        { terms: ['pectoral', 'poitrine', 'thorax', 'cote', 'côte', 'sternum'], pattern: /pectoral|sternum|rib|costa|serratus/i, system: 'muscular', label: 'Pectoraux & Thorax (Muscles)', revealInternal: false },
        { terms: ['abdo', 'abdominaux', 'oblique', 'ventre'], pattern: /rectus abdominis|oblique|transversus abdominis/i, system: 'muscular', label: 'Abdominaux & Obliques (Muscles)', revealInternal: false },
        { terms: ['machoire', 'mâchoire', 'dents', 'mandibule', 'crane', 'crâne'], pattern: /mandible|maxilla|cranium|skull|masseter|temporalis|tooth|teeth/i, system: 'skeletal', label: 'Crâne & Mâchoire (Squelette)', revealInternal: false }
    ];

    const FRENCH_NAME_ALIASES = [
        // Heart & Cardiovascular
        [/^heart$/i, 'Cœur'],
        [/^pericardium$/i, 'Péricarde'],
        [/ventricle/i, 'Ventricule cardiaque'],
        [/atrium/i, 'Oreillette cardiaque'],
        [/coronary artery/i, 'Artère coronaire'],
        [/pulmonary trunk/i, 'Tronc pulmonaire'],
        [/pulmonary artery/i, 'Artère pulmonaire'],
        [/ascending aorta|aortic arch|descending aorta|^aorta$/i, 'Aorte'],
        [/superior vena cava/i, 'Veine cave supérieure'],
        [/inferior vena cava/i, 'Veine cave inférieure'],
        [/carotid artery/i, 'Artère carotide'],
        [/jugular vein/i, 'Veine jugulaire'],
        // Brain & Nerves
        [/^brain$|^cerebrum$/i, 'Cerveau'],
        [/frontal lobe/i, 'Lobe frontal'],
        [/parietal lobe/i, 'Lobe pariétal'],
        [/temporal lobe/i, 'Lobe temporal'],
        [/occipital lobe/i, 'Lobe occipital'],
        [/cerebellum/i, 'Cervelet'],
        [/brainstem|medulla oblongata/i, 'Tronc cérébral (Bulbe rachidien)'],
        [/^pons$/i, 'Pont de Varole (Protubérance)'],
        [/midbrain/i, 'Mésencéphale'],
        [/thalamus/i, 'Thalamus'],
        [/hippocampus/i, 'Hippocampe'],
        [/spinal cord/i, 'Moelle épinière'],
        [/sciatic nerve/i, 'Nerf sciatique'],
        [/vagus nerve/i, 'Nerf vague'],
        [/optic nerve/i, 'Nerf optique'],
        [/trigeminal nerve/i, 'Nerf trijumeau'],
        [/facial nerve/i, 'Nerf facial'],
        // Major Muscles
        [/pectoralis major/i, 'Grand pectoral'],
        [/pectoralis minor/i, 'Petit pectoral'],
        [/deltoid/i, 'Muscle deltoïde'],
        [/biceps brachii/i, 'Biceps brachial'],
        [/triceps brachii/i, 'Triceps brachial'],
        [/brachioradialis/i, 'Muscle brachio-radial'],
        [/rectus abdominis/i, 'Grand droit de l’abdomen'],
        [/external oblique/i, 'Oblique externe de l’abdomen'],
        [/internal oblique/i, 'Oblique interne de l’abdomen'],
        [/latissimus dorsi/i, 'Grand dorsal'],
        [/trapezius/i, 'Muscle trapèze'],
        [/sternocleidomastoid/i, 'Sterno-cléido-mastoïdien'],
        [/serratus anterior/i, 'Dentelé antérieur'],
        [/gluteus maximus/i, 'Grand fessier'],
        [/gluteus medius/i, 'Moyen fessier'],
        [/rectus femoris/i, 'Droit fémoral (Quadriceps)'],
        [/vastus lateralis/i, 'Vaste latéral (Quadriceps)'],
        [/vastus medialis/i, 'Vaste médial (Quadriceps)'],
        [/biceps femoris/i, 'Biceps fémoral (Ischio-jambier)'],
        [/gastrocnemius/i, 'Gastrocnémien (Mollet)'],
        [/soleus/i, 'Muscle soléaire (Mollet)'],
        [/tibialis anterior/i, 'Tibial antérieur'],
        [/masseter/i, 'Muscle masséter'],
        [/temporalis/i, 'Muscle temporal'],
        // Organs & Viscera
        [/^lung$/i, 'Poumon'],
        [/^trachea$/i, 'Trachée'],
        [/^bronchus$/i, 'Bronche'],
        [/^diaphragm$/i, 'Diaphragme'],
        [/liver/i, 'Foie'],
        [/^stomach$/i, 'Estomac'],
        [/^gallbladder$/i, 'Vésicule biliaire'],
        [/^spleen$/i, 'Rate'],
        [/pancreas/i, 'Pancréas'],
        [/kidney/i, 'Rein'],
        [/^urinary bladder$|^bladder$/i, 'Vessie'],
        [/^esophagus$|^oesophagus$/i, 'Œsophage'],
        [/duodenum/i, 'Duodénum'],
        [/jejunum/i, 'Jéjunum'],
        [/^small intestine$/i, 'Intestin grêle'],
        [/ascending colon/i, 'Côlon ascendant'],
        [/transverse colon/i, 'Côlon transverse'],
        [/descending colon/i, 'Côlon descendant'],
        [/sigmoid colon/i, 'Côlon sigmoïde'],
        [/^large intestine$|^colon$/i, 'Côlon'],
        [/appendix/i, 'Appendice'],
        [/^rectum$/i, 'Rectum'],
        [/parotid gland/i, 'Glande parotide'],
        [/thyroid gland/i, 'Glande thyroïde'],
        [/thymus/i, 'Thymus'],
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

    const CAMERA_PRESETS = {
        full: {
            pos: [0.08, 0.94, 3.22],
            target: [0, 0.9, 0],
            revealInternal: false
        },
        head: {
            pos: [0.14, 1.66, 0.92],
            target: [0, 1.62, 0],
            revealInternal: true,
            ensureLayers: ['nervous'],
            skeletonOpacity: 0.28
        },
        thorax: {
            pos: [0.16, 1.32, 1.08],
            target: [0, 1.28, 0],
            revealInternal: true,
            ensureLayers: ['cardiovascular', 'visceral'],
            skeletonOpacity: 0.30
        },
        abdomen: {
            pos: [0.12, 1.04, 1.12],
            target: [0, 1.00, 0],
            revealInternal: true,
            ensureLayers: ['visceral'],
            skeletonOpacity: 0.55
        },
        back: {
            pos: [-0.12, 1.16, -1.68],
            target: [0, 1.08, 0],
            revealInternal: false
        },
        legs: {
            pos: [0.16, 0.48, 1.48],
            target: [0, 0.44, 0],
            revealInternal: false
        }
    };

    const MUSCLE_BANDS = 24;

    /* =========================================================================
       2. Application State
       ========================================================================= */
    const state = {
        activeLayers: {
            skeletal: true,
            muscular: true,
            visceral: false,
            nervous: false,
            cardiovascular: false,
            joints: false,
            lymphatic: false
        },
        xrayMode: false,
        muscleLevel: 0.45,
        skeletonOpacity: 1.0,
        activePreset: 'full',
        intensity: 5,
        duration: 'days',
        quickSymptoms: new Set(),
        reducedMotion: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        analyzing: false,
        triageSubject: '' // ce que le patient a sélectionné ou décrit, repris dans le motif du RDV
    };

    /* =========================================================================
       3. DOM References
       ========================================================================= */
    const dom = {
        stage: document.getElementById('bm-canvas-stage'),
        statusOverlay: document.getElementById('bm-stage-status'),
        statusText: document.getElementById('bm-stage-status-text'),
        layerToast: document.getElementById('bm-layer-loading-toast'),
        layerToastText: document.getElementById('bm-layer-loading-text'),
        tooltip: document.getElementById('bm-3d-tooltip'),
        searchInput: document.getElementById('bm-part-search'),
        searchClear: document.getElementById('bm-search-clear'),
        searchDropdown: document.getElementById('bm-search-dropdown'),
        layerPills: document.querySelectorAll('.bm-layer-pill'),
        presetBtns: document.querySelectorAll('.bm-camera-preset-btn'),
        toggleHudBtn: document.getElementById('bm-toggle-hud'),
        toggleNervesBtn: document.getElementById('bm-toggle-nerves'),
        resetCamBtn: document.getElementById('bm-reset-camera'),
        muscleSlider: document.getElementById('bm-muscle-slider'),
        muscleValue: document.getElementById('bm-muscle-value'),
        skeletonOpacitySlider: document.getElementById('bm-skeleton-opacity-slider'),
        skeletonOpacityValue: document.getElementById('bm-skeleton-opacity-value'),
        animateBtn: document.getElementById('bm-animate-buildup'),
        structureSystem: document.getElementById('bm-structure-system'),
        structureName: document.getElementById('bm-structure-name'),
        hudSelCount: document.getElementById('bm-hud-sel-count'),
        hudChips: document.getElementById('bm-hud-chips'),
        peelBtn: document.getElementById('bm-peel-btn'),
        restorePeelBtn: document.getElementById('bm-restore-peel-btn'),
        peelCount: document.getElementById('bm-peel-count'),
        clearSelHud: document.getElementById('bm-clear-sel-hud'),
        aiSelCount: document.getElementById('bm-ai-sel-count'),
        panelChips: document.getElementById('bm-panel-chips'),
        clearSelPanel: document.getElementById('bm-clear-sel-panel'),
        aiInput: document.getElementById('bm-ai-input'),
        quickSymBtns: document.querySelectorAll('#bm-quick-symptoms .bm-symptom-chip'),
        painSlider: document.getElementById('bm-pain-slider'),
        painBadge: document.getElementById('bm-pain-badge'),
        durationBtns: document.querySelectorAll('.bm-duration-btn'),
        analyzeBtn: document.getElementById('bm-ai-analyze-btn'),
        resultCard: document.getElementById('bm-result-card'),
        urgencyBadge: document.getElementById('bm-urgency-badge'),
        urgentActions: document.getElementById('bm-urgent-actions'),
        specialtyTitle: document.getElementById('bm-specialty-title'),
        specialtyAlt: document.getElementById('bm-specialty-alt'),
        aiAnalysis: document.getElementById('bm-ai-analysis'),
        aiAdviceSec: document.getElementById('bm-ai-advice-section'),
        aiAdviceList: document.getElementById('bm-ai-advice-list'),
        aiQuestionsSec: document.getElementById('bm-ai-questions-section'),
        aiQuestionsList: document.getElementById('bm-ai-questions-list'),
        doctorsCard: document.getElementById('bm-doctors-card'),
        doctorsList: document.getElementById('bm-doctors-list')
    };

    if (!dom.stage) {
        return;
    }

    /* =========================================================================
       4. Three.js 7-System Z-Anatomy Engine
       ========================================================================= */
    let scene, camera, renderer, controls, gltfLoader;
    let bodyRoot, anatomyRoot, scanRing;
    let sharedTransform = null;
    let layerGroups = {};
    let layerMeshes = {
        skeletal: [], muscular: [], visceral: [],
        nervous: [], cardiovascular: [], joints: [], lymphatic: []
    };
    let layerLoadPromises = {};
    let loadedLayers = new Set();

    let materials = {};
    let muscleBandMats = [];
    let cardiacHeartMeshes = [];
    let selectedMeshes = new Set();
    let lastSelectedMesh = null;
    let hoveredMesh = null;
    let peeledMeshes = new Set();

    let raycaster, pointer;
    let lastRaycastTime = 0;
    let clock;
    let buildUpTween = null;

    function initThreeEngine() {
        if (typeof window.THREE === 'undefined') {
            showStageError('Impossible de charger Three.js. Vous pouvez tout de même décrire vos symptômes à l\'assistant IA ci-contre.');
            return false;
        }

        const width = dom.stage.clientWidth || 640;
        const height = dom.stage.clientHeight || 620;

        try {
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true, powerPreference: 'high-performance' });
        } catch (err) {
            showStageError('WebGL est indisponible sur cet appareil. Utilisez l\'assistant IA ci-contre.');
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
        scene.fog = new THREE.FogExp2(0x0f172a, 0.08);

        camera = new THREE.PerspectiveCamera(38, width / height, 0.04, 30);
        camera.position.set(...DEFAULT_CAMERA.pos);

        if (typeof THREE.OrbitControls === 'function') {
            controls = new THREE.OrbitControls(camera, renderer.domElement);
            controls.enableDamping = true;
            controls.dampingFactor = 0.065;
            controls.enablePan = true;
            controls.panSpeed = 0.55;
            controls.minDistance = 0.45;
            controls.maxDistance = 4.8;
            controls.minPolarAngle = 0.1;
            controls.maxPolarAngle = Math.PI * 0.6;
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

        gltfLoader = createDracoGltfLoader();
        raycaster = new THREE.Raycaster();
        pointer = new THREE.Vector2(-10, -10);
        clock = new THREE.Clock();

        bindCanvasInteractions();
        window.addEventListener('resize', handleResize);

        bootAtlasLayers();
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
        icon.style.color = '#f87171';
        const p = document.createElement('p');
        p.textContent = message;
        p.style.maxWidth = '40ch';
        dom.statusOverlay.appendChild(icon);
        dom.statusOverlay.appendChild(p);
    }

    function setLayerLoadingToast(visible, text) {
        if (!dom.layerToast) return;
        if (text && dom.layerToastText) {
            dom.layerToastText.textContent = text;
        }
        dom.layerToast.classList.toggle('is-visible', Boolean(visible));
    }

    function setupStudioLighting() {
        scene.add(new THREE.HemisphereLight(0xf8fafc, 0x1e293b, 0.72));

        const keyLight = new THREE.DirectionalLight(0xfff7ed, 1.42);
        keyLight.position.set(2.8, 4.6, 3.4);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
        keyLight.shadow.bias = -0.0004;
        scene.add(keyLight);

        const fillLight = new THREE.DirectionalLight(0xdbeafe, 0.72);
        fillLight.position.set(-3.0, 2.8, 2.2);
        scene.add(fillLight);

        const rimBack = new THREE.DirectionalLight(0xfca5a5, 0.75);
        rimBack.position.set(-2.2, 3.2, -3.2);
        scene.add(rimBack);

        const rimSide = new THREE.DirectionalLight(0x93c5fd, 0.55);
        rimSide.position.set(2.5, 2.0, -2.8);
        scene.add(rimSide);
    }

    function setupClinicalPedestal() {
        const baseGroup = new THREE.Group();
        const floor = new THREE.Mesh(
            new THREE.CylinderGeometry(0.76, 0.84, 0.04, 64),
            new THREE.MeshStandardMaterial({ color: 0x162033, roughness: 0.72, metalness: 0.25 })
        );
        floor.position.y = -0.02;
        floor.receiveShadow = true;
        baseGroup.add(floor);

        [0.36, 0.54, 0.72].forEach((r, idx) => {
            const ring = new THREE.Mesh(
                new THREE.RingGeometry(r - 0.005, r + 0.005, 72),
                new THREE.MeshBasicMaterial({
                    color: 0xdc2626,
                    transparent: true,
                    opacity: 0.26 - idx * 0.06,
                    side: THREE.DoubleSide
                })
            );
            ring.rotation.x = -Math.PI / 2;
            ring.position.y = 0.002;
            baseGroup.add(ring);
        });
        scene.add(baseGroup);
    }

    function initClinicalMaterials() {
        materials.bone = new THREE.MeshStandardMaterial({
            color: 0xe9e1d2, roughness: 0.42, metalness: 0.04
        });

        // 24 vertical bands for smooth feet-to-head muscle build-up
        muscleBandMats = [];
        for (let i = 0; i < MUSCLE_BANDS; i++) {
            muscleBandMats.push({
                crimson: new THREE.MeshStandardMaterial({
                    color: 0xa82633, emissive: 0x26060a, emissiveIntensity: 0.16,
                    roughness: 0.34, metalness: 0.05, transparent: true, opacity: 0, depthWrite: false
                }),
                tendon: new THREE.MeshStandardMaterial({
                    color: 0xdfd6ca, emissive: 0x1a1714, emissiveIntensity: 0.06,
                    roughness: 0.38, metalness: 0.04, transparent: true, opacity: 0, depthWrite: false
                })
            });
        }

        // Visceral organ tones
        materials.organCardiac   = new THREE.MeshStandardMaterial({ color: 0x9b1d2c, roughness: 0.3, metalness: 0.06 });
        materials.organPulmonary = new THREE.MeshStandardMaterial({ color: 0xc9858a, roughness: 0.44, metalness: 0.04 });
        materials.organHepatic   = new THREE.MeshStandardMaterial({ color: 0x7c2d2b, roughness: 0.34, metalness: 0.06 });
        materials.organDigestive = new THREE.MeshStandardMaterial({ color: 0xc87d6b, roughness: 0.42, metalness: 0.04 });

        // Nervous system: brain pinkish-cream + golden-amber nerves
        materials.brain = new THREE.MeshStandardMaterial({
            color: 0xe7c6b8, emissive: 0x2a1812, emissiveIntensity: 0.12, roughness: 0.44, metalness: 0.03
        });
        materials.nerve = new THREE.MeshStandardMaterial({
            color: 0xeab308, emissive: 0x713f12, emissiveIntensity: 0.25, roughness: 0.36, metalness: 0.08
        });

        // Cardiovascular: arterial crimson + venous deep blue
        materials.artery = new THREE.MeshStandardMaterial({
            color: 0xdc2626, emissive: 0x450a0a, emissiveIntensity: 0.2, roughness: 0.3, metalness: 0.08
        });
        materials.vein = new THREE.MeshStandardMaterial({
            color: 0x2563eb, emissive: 0x172554, emissiveIntensity: 0.2, roughness: 0.32, metalness: 0.08
        });

        // Joints & Lymphatic
        materials.joint = new THREE.MeshStandardMaterial({
            color: 0xcbd5e1, roughness: 0.32, metalness: 0.08
        });
        materials.lymph = new THREE.MeshStandardMaterial({
            color: 0x84cc16, emissive: 0x1a2e05, emissiveIntensity: 0.22, roughness: 0.42, metalness: 0.04
        });

        // Bio-Scan X-Ray materials
        materials.xrayWire = new THREE.MeshBasicMaterial({
            color: 0x38bdf8, transparent: true, opacity: 0.42, wireframe: true
        });
        materials.xraySolid = new THREE.MeshStandardMaterial({
            color: 0x38bdf8, emissive: 0x0369a1, emissiveIntensity: 0.55,
            roughness: 0.25, transparent: true, opacity: 0.38, depthWrite: false
        });
        materials.xrayMuscle = new THREE.MeshBasicMaterial({
            color: 0x0ea5e9, transparent: true, opacity: 0.12, depthWrite: false
        });
    }

    function buildXRayScanner() {
        scanRing = new THREE.Mesh(
            new THREE.TorusGeometry(0.38, 0.005, 8, 64),
            new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.88 })
        );
        scanRing.rotation.x = Math.PI / 2;
        scanRing.position.y = 0.9;
        scanRing.visible = false;
        bodyRoot.add(scanRing);
    }

    function createDracoGltfLoader() {
        const loader = new THREE.GLTFLoader();
        if (typeof THREE.DRACOLoader === 'function') {
            const dracoLoader = new THREE.DRACOLoader();
            dracoLoader.setDecoderPath('https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/libs/draco/gltf/');
            loader.setDRACOLoader(dracoLoader);
        }
        return loader;
    }

    /* -------------------------------------------------------------------------
       Progressive Boot + On-Demand Layer Loading
       ------------------------------------------------------------------------- */
    function getLayerUrl(systemKey) {
        const attrMap = {
            skeletal: 'skeletalUrl',
            muscular: 'muscularUrl',
            visceral: 'visceralUrl',
            nervous: 'nervousUrl',
            cardiovascular: 'cardiovascularUrl',
            joints: 'jointsUrl',
            lymphatic: 'lymphaticUrl'
        };
        return (dom.stage && dom.stage.dataset[attrMap[systemKey]]) || `assets/models/${systemKey}.glb`;
    }

    function resolveRawMeshName(mesh) {
        const isClean = (s) => s && !/^(mesh|primitive|object|node|scene|root)[_\d]*$/i.test(s.trim());
        if (isClean(mesh.name)) return mesh.name;
        if (mesh.parent && isClean(mesh.parent.name)) return mesh.parent.name;
        if (mesh.parent && mesh.parent.parent && isClean(mesh.parent.parent.name)) return mesh.parent.parent.name;
        return mesh.name || 'Structure anatomique';
    }

    function pickMaterialForMesh(systemKey, rawName, bandIndex) {
        const n = rawName.toLowerCase();
        if (systemKey === 'skeletal') return materials.bone;
        if (systemKey === 'muscular') {
            const isTendon = /tendon|aponeurosis|ligament|retinaculum|cartilage/i.test(n);
            return isTendon ? muscleBandMats[bandIndex].tendon : muscleBandMats[bandIndex].crimson;
        }
        if (systemKey === 'visceral') {
            if (/heart|card|aort|vena|pericard/.test(n)) return materials.organCardiac;
            if (/lung|pulmon|bronch|trachea|pleur/.test(n)) return materials.organPulmonary;
            if (/liver|hepat|spleen|kidney|renal/.test(n)) return materials.organHepatic;
            return materials.organDigestive;
        }
        if (systemKey === 'nervous') {
            if (/brain|cereb|gyrus|cortex|lobe|pons|medulla|thalam|hippocamp|pituit|pineal|ventricle|corpus callosum|amygdala|basal|diencephal|mesencephal/.test(n)) {
                return materials.brain;
            }
            return materials.nerve;
        }
        if (systemKey === 'cardiovascular') {
            if (/vein|vena|venous|sinus|venule/.test(n)) return materials.vein;
            return materials.artery;
        }
        if (systemKey === 'joints') return materials.joint;
        if (systemKey === 'lymphatic') return materials.lymph;
        return materials.bone;
    }

    function registerLayerMeshes(root, systemKey) {
        const meshes = [];
        const tmpBox = new THREE.Box3();
        const tmpCenter = new THREE.Vector3();

        root.traverse((obj) => {
            if (!obj.isMesh) return;

            const rawName = resolveRawMeshName(obj);
            tmpBox.setFromObject(obj);
            tmpBox.getCenter(tmpCenter);
            const normY = Math.max(0, Math.min(1, tmpCenter.y / 1.78));
            const bandIndex = Math.min(MUSCLE_BANDS - 1, Math.floor(normY * MUSCLE_BANDS));
            const isOuterFascia = systemKey === 'muscular' && /fascia/i.test(rawName);

            const mat = pickMaterialForMesh(systemKey, rawName, bandIndex);
            obj.material = mat;
            obj.castShadow = systemKey === 'skeletal';
            obj.receiveShadow = true;

            obj.userData.system = systemKey;
            obj.userData.rawName = rawName;
            obj.userData.displayName = formatAnatomicalName(rawName);
            obj.userData.searchKey = normalizeSearchText(`${rawName} ${obj.userData.displayName}`);
            obj.userData.normY = normY;
            obj.userData.bandIndex = bandIndex;
            obj.userData.baseMat = mat;
            obj.userData.defaultHidden = isOuterFascia;
            obj.userData.peeled = false;
            obj.userData.worldCenter = tmpCenter.clone();
            obj.userData.baseScale = obj.scale.clone();

            if (systemKey === 'cardiovascular' && /ventricle|atrium|heart|myocard/i.test(rawName)) {
                cardiacHeartMeshes.push(obj);
            }

            if (isOuterFascia) {
                obj.visible = false;
            }

            meshes.push(obj);
        });

        layerMeshes[systemKey] = meshes;
    }

    function ensureLayerLoaded(systemKey, showToast) {
        if (loadedLayers.has(systemKey)) {
            return Promise.resolve(layerGroups[systemKey]);
        }
        if (layerLoadPromises[systemKey]) {
            return layerLoadPromises[systemKey];
        }
        if (!gltfLoader) {
            return Promise.reject(new Error('GLTFLoader unavailable'));
        }

        const url = getLayerUrl(systemKey);
        const sysMeta = SYSTEMS[systemKey] || { label: systemKey };

        if (showToast) {
            setLayerLoadingToast(true, `Chargement : ${sysMeta.label}...`);
        }

        layerLoadPromises[systemKey] = new Promise((resolve, reject) => {
            gltfLoader.load(
                url,
                (gltf) => {
                    const root = gltf.scene;
                    root.updateMatrixWorld(true);

                    if (systemKey === 'skeletal' && !sharedTransform) {
                        const box = new THREE.Box3().setFromObject(root);
                        const size = box.getSize(new THREE.Vector3());
                        const center = box.getCenter(new THREE.Vector3());
                        const scale = size.y > 0.001 ? 1.78 / size.y : 1;
                        sharedTransform = {
                            scale,
                            offset: new THREE.Vector3(
                                -center.x * scale,
                                -box.min.y * scale,
                                -center.z * scale
                            )
                        };
                    }

                    if (sharedTransform) {
                        root.scale.setScalar(sharedTransform.scale);
                        root.position.copy(sharedTransform.offset);
                        root.updateMatrixWorld(true);
                    }

                    anatomyRoot.add(root);
                    layerGroups[systemKey] = root;
                    loadedLayers.add(systemKey);
                    registerLayerMeshes(root, systemKey);

                    syncLayerVisibility();
                    if (systemKey === 'muscular') {
                        applyMuscleBuildUp(state.muscleLevel);
                    }
                    if (systemKey === 'skeletal') {
                        applySkeletonOpacity(state.skeletonOpacity);
                    }
                    if (showToast) {
                        setLayerLoadingToast(false);
                    }
                    resolve(root);
                },
                (xhr) => {
                    if (systemKey === 'skeletal' && dom.statusText && xhr.total > 0) {
                        const pct = Math.min(99, Math.round((xhr.loaded / xhr.total) * 100));
                        dom.statusText.textContent = `Chargement du squelette Z-Anatomy (${pct}%)...`;
                    }
                },
                (err) => {
                    delete layerLoadPromises[systemKey];
                    if (showToast) {
                        setLayerLoadingToast(false);
                    }
                    reject(err);
                }
            );
        });

        return layerLoadPromises[systemKey];
    }

    function bootAtlasLayers() {
        ensureLayerLoaded('skeletal', false)
            .then(() => {
                if (dom.statusOverlay) {
                    dom.statusOverlay.classList.add('is-hidden');
                }
                // Load muscular & visceral in parallel right after skeletal
                ensureLayerLoaded('muscular', false).catch(() => {});
                ensureLayerLoaded('visceral', false).catch(() => {});
            })
            .catch(() => {
                showStageError('Impossible de charger le squelette 3D Z-Anatomy. Utilisez l\'assistant IA ci-contre.');
            });
    }

    /* =========================================================================
       5. Layer Visibility, Muscle Build-Up, X-Ray, Multi-Select & Peel
       ========================================================================= */
    function getRestMaterial(mesh) {
        if (state.xrayMode) {
            if (mesh.userData.system === 'skeletal' || mesh.userData.system === 'joints') return materials.xrayWire;
            if (mesh.userData.system === 'muscular') return materials.xrayMuscle;
            return materials.xraySolid;
        }
        return mesh.userData.baseMat;
    }

    function removeSelectOutline(mesh) {
        if (mesh && mesh.userData.selectOutline) {
            mesh.remove(mesh.userData.selectOutline);
            if (mesh.userData.selectOutline.material) {
                mesh.userData.selectOutline.material.dispose();
            }
            mesh.userData.selectOutline = null;
        }
    }

    function disposeHighlightMaterial(mesh) {
        if (mesh && mesh.userData && mesh.userData.highlightMat) {
            if (typeof mesh.userData.highlightMat.dispose === 'function') {
                mesh.userData.highlightMat.dispose();
            }
            mesh.userData.highlightMat = null;
        }
    }

    function applyHighlight(mesh, mode) {
        if (!mesh) return;
        removeSelectOutline(mesh);
        disposeHighlightMaterial(mesh);
        if (mode === 'none') {
            mesh.material = getRestMaterial(mesh);
            mesh.renderOrder = 0;
            return;
        }
        const base = getRestMaterial(mesh);
        const clone = base.clone();
        mesh.userData.highlightMat = clone;
        if (mode === 'select') {
            // High-contrast surgical gold-crimson glow so selected parts pop clearly even over red muscles or ghost-glass bones
            if (clone.color) clone.color.setHex(0xffe066);
            if (clone.emissive) {
                clone.emissive.setHex(0xff2e4c);
                clone.emissiveIntensity = 1.15;
            }
            clone.transparent = false;
            clone.opacity = 1.0;
            clone.depthWrite = true;
            mesh.renderOrder = 25;

            // Add luminous wireframe/rim aura shell around the exact selected mesh
            const outlineMat = new THREE.MeshBasicMaterial({
                color: 0xfde047,
                wireframe: true,
                transparent: true,
                opacity: 0.55,
                depthTest: true
            });
            const outline = new THREE.Mesh(mesh.geometry, outlineMat);
            outline.scale.setScalar(1.022);
            outline.raycast = () => {};
            outline.renderOrder = 26;
            mesh.add(outline);
            mesh.userData.selectOutline = outline;
        } else {
            // Vivid sky-cyan hover highlight for instant high-contrast feedback
            if (clone.color) clone.color.setHex(0x7dd3fc);
            if (clone.emissive) {
                clone.emissive.setHex(0x0284c7);
                clone.emissiveIntensity = 0.78;
            }
            if (clone.transparent) {
                clone.opacity = Math.max(clone.opacity || 0.5, 0.92);
            }
            mesh.renderOrder = 15;
        }
        mesh.material = clone;
    }

    function syncLayerVisibility() {
        Object.keys(SYSTEMS).forEach((sys) => {
            const grp = layerGroups[sys];
            if (!grp) return;
            if (sys === 'muscular') {
                grp.visible = Boolean(state.activeLayers.muscular && state.muscleLevel > 0.005);
            } else {
                grp.visible = Boolean(state.activeLayers[sys]);
            }
            if (sys === 'nervous' && grp.visible) {
                (layerMeshes.nervous || []).forEach((m) => {
                    const isNerve = m.userData.baseMat === materials.nerve;
                    m.visible = !peeledMeshes.has(m) && !(state.hideNerves && isNerve);
                });
            }
        });

        // Update pill UI state
        dom.layerPills.forEach((pill) => {
            const key = pill.dataset.layer;
            const active = key === 'xray' ? state.xrayMode : Boolean(state.activeLayers[key]);
            pill.classList.toggle('is-active', active);
            pill.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (scanRing) {
            scanRing.visible = state.xrayMode;
        }

        // Refresh materials on all loaded meshes
        Object.keys(layerMeshes).forEach((sys) => {
            layerMeshes[sys].forEach((mesh) => {
                if (selectedMeshes.has(mesh)) {
                    applyHighlight(mesh, 'select');
                } else if (mesh === hoveredMesh) {
                    applyHighlight(mesh, 'hover');
                } else {
                    mesh.material = getRestMaterial(mesh);
                }
            });
        });

        applyMuscleBuildUp(state.muscleLevel);
    }

    function applySkeletonOpacity(opacity) {
        const clamped = Math.max(0.2, Math.min(1, Number(opacity) || 1));
        state.skeletonOpacity = clamped;

        const pct = Math.round(clamped * 100);
        if (dom.skeletonOpacitySlider) {
            dom.skeletonOpacitySlider.value = String(pct);
        }
        if (dom.skeletonOpacityValue) {
            dom.skeletonOpacityValue.textContent = pct < 100 ? `${pct}% · Verre` : '100%';
        }

        if (materials.bone) {
            const isGlass = clamped < 0.99;
            materials.bone.transparent = isGlass;
            materials.bone.opacity = clamped;
            materials.bone.depthWrite = !isGlass;
            materials.bone.roughness = isGlass ? 0.22 : 0.42;
            materials.bone.needsUpdate = true;
        }
    }

    function updatePresetUI(presetKey) {
        state.activePreset = presetKey;
        if (!dom.presetBtns) return;
        dom.presetBtns.forEach((btn) => {
            const active = btn.dataset.preset === presetKey;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function applyCameraPreset(presetKey) {
        const preset = CAMERA_PRESETS[presetKey];
        if (!preset || !camera || !controls) return;

        updatePresetUI(presetKey);

        // Automatic internal visibility for Head & Brain / Thorax & Heart / Abdomen
        if (preset.revealInternal) {
            state.activeLayers.muscular = false;
            if (typeof preset.skeletonOpacity === 'number') {
                state.activeLayers.skeletal = true;
                applySkeletonOpacity(preset.skeletonOpacity);
            }
            if (Array.isArray(preset.ensureLayers)) {
                preset.ensureLayers.forEach((sys) => {
                    if (!SYSTEMS[sys]) return;
                    state.activeLayers[sys] = true;
                    if (!loadedLayers.has(sys)) {
                        ensureLayerLoaded(sys, true).then(() => syncLayerVisibility()).catch(() => {});
                    }
                });
            }
            syncLayerVisibility();
        } else if (presetKey === 'full' && state.skeletonOpacity < 0.99) {
            applySkeletonOpacity(1.0);
        }

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            window.gsap.to(camera.position, {
                x: preset.pos[0], y: preset.pos[1], z: preset.pos[2],
                duration: 0.9, ease: 'power3.out'
            });
            window.gsap.to(controls.target, {
                x: preset.target[0], y: preset.target[1], z: preset.target[2],
                duration: 0.9, ease: 'power3.out',
                onUpdate: () => controls.update()
            });
        } else {
            camera.position.set(...preset.pos);
            controls.target.set(...preset.target);
            controls.update();
        }
    }

    function toggleLayer(layerKey) {
        if (layerKey === 'xray') {
            state.xrayMode = !state.xrayMode;
            syncLayerVisibility();
            return;
        }
        if (!SYSTEMS[layerKey]) return;

        const nextState = !state.activeLayers[layerKey];
        state.activeLayers[layerKey] = nextState;

        if (layerKey === 'muscular' && nextState && state.muscleLevel < 0.05) {
            state.muscleLevel = 0.65;
        }

        if (nextState && !loadedLayers.has(layerKey)) {
            syncLayerVisibility();
            ensureLayerLoaded(layerKey, true).then(() => syncLayerVisibility()).catch(() => {});
        } else {
            syncLayerVisibility();
        }
    }

    function applyMuscleBuildUp(level) {
        state.muscleLevel = Math.max(0, Math.min(1, level));

        if (dom.muscleSlider) {
            dom.muscleSlider.value = String(Math.round(state.muscleLevel * 100));
        }
        if (dom.muscleValue) {
            dom.muscleValue.textContent = `${Math.round(state.muscleLevel * 100)}%`;
        }

        for (let b = 0; b < MUSCLE_BANDS; b++) {
            const start = (b / MUSCLE_BANDS) * 0.78;
            const end = start + 0.24;
            const localT = Math.max(0, Math.min(1, (state.muscleLevel - start) / (end - start)));
            const pair = muscleBandMats[b];
            if (pair) {
                pair.crimson.opacity = localT * 0.94;
                pair.crimson.depthWrite = localT > 0.82;
                pair.tendon.opacity = localT * 0.9;
                pair.tendon.depthWrite = localT > 0.82;
            }
        }

        const muscGroup = layerGroups.muscular;
        if (muscGroup) {
            const showGroup = Boolean(state.activeLayers.muscular && state.muscleLevel > 0.005);
            muscGroup.visible = showGroup;
            if (showGroup) {
                layerMeshes.muscular.forEach((mesh) => {
                    if (mesh.userData.peeled || mesh.userData.defaultHidden) {
                        mesh.visible = false;
                        return;
                    }
                    const b = mesh.userData.bandIndex || 0;
                    const start = (b / MUSCLE_BANDS) * 0.78;
                    mesh.visible = state.muscleLevel > start + 0.005;
                });
            }
        }
    }

    function animateMuscleBuildUp() {
        if (buildUpTween) buildUpTween.kill();
        if (!state.activeLayers.muscular) {
            state.activeLayers.muscular = true;
            syncLayerVisibility();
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

    function toggleMeshSelection(mesh, forceAdd) {
        if (!mesh) return;
        if (selectedMeshes.has(mesh) && !forceAdd) {
            selectedMeshes.delete(mesh);
            applyHighlight(mesh, mesh === hoveredMesh ? 'hover' : 'none');
            if (lastSelectedMesh === mesh) {
                const arr = Array.from(selectedMeshes);
                lastSelectedMesh = arr.length ? arr[arr.length - 1] : null;
            }
        } else {
            selectedMeshes.add(mesh);
            lastSelectedMesh = mesh;
            applyHighlight(mesh, 'select');
        }
        renderSelectionUI();
    }

    function clearAllSelections() {
        selectedMeshes.forEach((m) => applyHighlight(m, 'none'));
        selectedMeshes.clear();
        lastSelectedMesh = null;
        renderSelectionUI();
    }

    function peelLastStructure() {
        const target = lastSelectedMesh || hoveredMesh;
        if (!target) return;

        target.userData.peeled = true;
        target.visible = false;
        if (selectedMeshes.has(target)) {
            selectedMeshes.delete(target);
        }
        applyHighlight(target, 'none');
        peeledMeshes.add(target);

        const arr = Array.from(selectedMeshes);
        lastSelectedMesh = arr.length ? arr[arr.length - 1] : null;
        if (hoveredMesh === target) hoveredMesh = null;

        updatePeelUI();
        renderSelectionUI();
    }

    function restoreAllPeeled() {
        peeledMeshes.forEach((mesh) => {
            mesh.userData.peeled = false;
            if (!mesh.userData.defaultHidden) {
                mesh.visible = true;
            }
        });
        peeledMeshes.clear();
        syncLayerVisibility();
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

    function renderSelectionUI() {
        const list = Array.from(selectedMeshes);
        const count = list.length;

        if (dom.hudSelCount) dom.hudSelCount.textContent = String(count);
        if (dom.aiSelCount) dom.aiSelCount.textContent = String(count);
        if (dom.peelBtn) dom.peelBtn.disabled = !lastSelectedMesh;
        if (dom.clearSelHud) dom.clearSelHud.style.display = count > 0 ? 'inline-flex' : 'none';
        if (dom.clearSelPanel) dom.clearSelPanel.style.display = count > 0 ? 'inline' : 'none';

        if (lastSelectedMesh) {
            const sysMeta = SYSTEMS[lastSelectedMesh.userData.system] || { label: 'Atlas 3D' };
            if (dom.structureName) dom.structureName.textContent = lastSelectedMesh.userData.displayName;
            if (dom.structureSystem) dom.structureSystem.textContent = sysMeta.label;
        } else {
            if (dom.structureName) dom.structureName.textContent = 'Cliquez sur une ou plusieurs structures';
            if (dom.structureSystem) dom.structureSystem.textContent = 'Atlas 7 Systèmes';
        }

        const buildChips = (container, isHud) => {
            if (!container) return;
            container.innerHTML = '';

            if (count === 0) {
                if (!isHud) {
                    const hint = document.createElement('span');
                    hint.className = 'bm-empty-selection-hint';
                    hint.textContent = 'Cliquez sur le modèle 3D ou utilisez la barre de recherche (ex : cerveau, cœur, genou...) pour sélectionner vos zones douloureuses.';
                    container.appendChild(hint);
                }
                return;
            }

            list.forEach((mesh) => {
                const sysShort = (SYSTEMS[mesh.userData.system] && SYSTEMS[mesh.userData.system].short) || '3D';
                const chip = document.createElement('span');
                chip.className = 'bm-selected-chip' + (isHud ? ' bm-selected-chip--hud' : '');
                chip.title = 'Cliquer pour centrer la caméra sur cette structure';

                const label = document.createElement('span');
                label.textContent = mesh.userData.displayName;
                chip.appendChild(label);

                const sysBadge = document.createElement('span');
                sysBadge.className = 'bm-selected-chip-sys';
                sysBadge.textContent = `· ${sysShort}`;
                chip.appendChild(sysBadge);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'bm-selected-chip-remove';
                removeBtn.setAttribute('aria-label', `Retirer ${mesh.userData.displayName}`);
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleMeshSelection(mesh, false);
                });
                chip.appendChild(removeBtn);

                chip.addEventListener('click', () => {
                    focusCameraOnMesh(mesh);
                });

                container.appendChild(chip);
            });
        };

        buildChips(dom.hudChips, true);
        buildChips(dom.panelChips, false);
    }

    /* =========================================================================
       6. Instant Body Part Search (French + Latin + On-Demand System Jump)
       ========================================================================= */
    function normalizeSearchText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    const SKELETAL_FR_EXACT = {
        'anterior cells of ethmoid bone': 'Cellules ethmoïdales antérieures',
        'middle cells of ethmoid bone': 'Cellules ethmoïdales moyennes',
        'posterior cells of ethmoid bone': 'Cellules ethmoïdales postérieures',
        'arytenoid cartilage': 'Cartilage aryténoïde',
        'atlas (c1)': 'Atlas (Vertèbre C1)',
        'axis (c2)': 'Axis (Vertèbre C2)',
        'body of sternum': 'Corps du sternum',
        'manubrium of sternum': 'Manubrium sternal',
        'xiphoid process': 'Processus xiphoïde',
        'calcaneus': 'Calcanéus (Os du talon)',
        'capitate bone': 'Capitatum (Grand os du carpe)',
        'clavicle': 'Clavicule',
        'coccyx': 'Coccyx',
        'corniculate cartilage': 'Cartilage corniculé',
        'cricoid cartilage': 'Cartilage cricoïde',
        'thyroid cartilage': 'Cartilage thyroïde',
        'cuboid bone': 'Os cuboïde',
        'ethmoid bone': 'Os ethmoïde',
        'femur': 'Fémur',
        'fibula': 'Fibula (Péroné)',
        'frontal bone': 'Os frontal',
        'hamate bone': 'Hamatum (Os crochu)',
        'hip bone': 'Os coxal (Hanche)',
        'humerus': 'Humérus',
        'hyoid bone': 'Os hyoïde',
        'incus': 'Enclume (Osselet de l’oreille)',
        'malleus': 'Marteau (Osselet de l’oreille)',
        'stapes': 'Étrier (Osselet de l’oreille)',
        'inferior nasal concha bone': 'Cornet nasal inférieur',
        'intermediate cuneiform bone': 'Os cunéiforme intermédiaire',
        'lateral cuneiform bone': 'Os cunéiforme latéral',
        'medial cuneiform bone': 'Os cunéiforme médial',
        'lacrimal bone': 'Os lacrymal',
        'lateral process of nasal septal cartilage': 'Cartilage nasal latéral',
        'major alar cartilage': 'Grand cartilage alaire du nez',
        'nasal septal cartilage': 'Cartilage de la cloison nasale',
        'lunate bone': 'Os lunatum (Semi-lunaire)',
        'mandible': 'Mandibule (Mâchoire inférieure)',
        'maxilla': 'Maxillaire (Mâchoire supérieure)',
        'nasal bone': 'Os nasal',
        'navicular bone': 'Os naviculaire',
        'occipital bone': 'Os occipital',
        'palatine bone': 'Os palatin',
        'parietal bone': 'Os pariétal',
        'patella': 'Patella (Rotule)',
        'pisiform bone': 'Os pisiforme',
        'radius': 'Radius',
        'sacrum': 'Sacrum',
        'scaphoid bone': 'Os scaphoïde',
        'scapula': 'Scapula (Omoplate)',
        'sesamoid bones of foot': 'Os sésamoïdes du pied',
        'sinus of frontal bone': 'Sinus frontal',
        'sinus of sphenoid bone': 'Sinus sphénoïdal',
        'sphenoid bone': 'Os sphénoïde',
        'talus': 'Talus (Astragale)',
        'temporal bone': 'Os temporal',
        'tibia': 'Tibia',
        'trapezium bone': 'Os trapèze',
        'trapezoid bone': 'Os trapézoïde',
        'triquetrum bone': 'Os triquetrum (Pyramidal)',
        'ulna': 'Ulna (Cubitus)',
        'vomer': 'Vomer',
        'zygomatic bone': 'Os zygomatique (Pommette)',
        'lower canine': 'Canine inférieure',
        'upper canine': 'Canine supérieure',
        'lower first molar tooth': 'Première molaire inférieure',
        'upper first molar tooth': 'Première molaire supérieure',
        'lower second molar tooth': 'Deuxième molaire inférieure',
        'upper second molar tooth': 'Deuxième molaire supérieure',
        'lower first premolar': 'Première prémolaire inférieure',
        'upper first premolar': 'Première prémolaire supérieure',
        'lower second premolar': 'Deuxième prémolaire inférieure',
        'upper second premolar': 'Deuxième prémolaire supérieure',
        'lower lateral incisor': 'Incisive latérale inférieure',
        'upper lateral incisor': 'Incisive latérale supérieure',
        'lower medial incisor': 'Incisive centrale inférieure',
        'upper medial incisor': 'Incisive centrale supérieure'
    };

    const ORDINAL_FR_FEM = {
        first: 'Première', second: 'Deuxième', third: 'Troisième', fourth: 'Quatrième',
        fifth: 'Cinquième', sixth: 'Sixième', seventh: 'Septième', eighth: 'Huitième',
        ninth: 'Neuvième', tenth: 'Dixième', eleventh: 'Onzième', twelfth: 'Douzième'
    };
    const ORDINAL_FR_MASC = {
        first: 'Premier', second: 'Deuxième', third: 'Troisième', fourth: 'Quatrième', fifth: 'Cinquième'
    };
    const FINGER_HAND_FR = {
        first: 'du pouce', second: 'de l’index', third: 'du majeur', fourth: 'de l’annulaire', fifth: 'de l’auriculaire'
    };
    const FINGER_FOOT_FR = {
        first: 'du gros orteil', second: 'du 2e orteil', third: 'du 3e orteil', fourth: 'du 4e orteil', fifth: 'du 5e orteil'
    };

    function translateSkeletalToFrench(cleanName) {
        const key = cleanName.toLowerCase();
        if (SKELETAL_FR_EXACT[key]) return SKELETAL_FR_EXACT[key];

        // Vertebra C3..C7 / T1..T12 / L1..L5
        const vMatch = key.match(/^vertebra\s+([ctl])(\d+)$/);
        if (vMatch) {
            const grp = vMatch[1] === 'c' ? 'cervicale' : (vMatch[1] === 't' ? 'thoracique' : 'lombaire');
            return `Vertèbre ${grp} ${vMatch[1].toUpperCase()}${vMatch[2]}`;
        }
        // Costal cartilage of X rib
        const ccMatch = key.match(/^costal cartilage of (\w+) rib$/);
        if (ccMatch && ORDINAL_FR_FEM[ccMatch[1]]) {
            return `Cartilage costal (${ORDINAL_FR_FEM[ccMatch[1]].toLowerCase()} côte)`;
        }
        // X rib
        const ribMatch = key.match(/^(\w+) rib$/);
        if (ribMatch && ORDINAL_FR_FEM[ribMatch[1]]) {
            return `${ORDINAL_FR_FEM[ribMatch[1]]} côte`;
        }
        // X metacarpal / metatarsal bone
        const metaMatch = key.match(/^(\w+) (metacarpal|metatarsal) bone$/);
        if (metaMatch && ORDINAL_FR_MASC[metaMatch[1]]) {
            const kind = metaMatch[2] === 'metacarpal' ? 'métacarpien' : 'métatarsien';
            return `${ORDINAL_FR_MASC[metaMatch[1]]} ${kind}`;
        }
        // Proximal / Middle / Distal phalanx of X finger of hand/foot
        const phMatch = key.match(/^(proximal|middle|distal) phalanx of (\w+) finger of (hand|foot)$/);
        if (phMatch) {
            const pos = phMatch[1] === 'proximal' ? 'Phalange proximale' : (phMatch[1] === 'middle' ? 'Phalange moyenne' : 'Phalange distale');
            const digit = phMatch[3] === 'hand' ? FINGER_HAND_FR[phMatch[2]] : FINGER_FOOT_FR[phMatch[2]];
            if (digit) return `${pos} ${digit}`;
        }
        return null;
    }

    function formatAnatomicalName(rawName) {
        let name = String(rawName || 'Structure anatomique').trim();
        let side = '';

        name = name.replace(/(\.\d{3}|_\d{3}|_primitive\d+|_mesh)$/i, '');
        if (/([._\s-])(l|left)$/i.test(name) || /^left[._\s-]+/i.test(name)) {
            side = ' (Gauche)';
            name = name.replace(/([._\s-])(l|left)$/i, '').replace(/^left[._\s-]+/i, '');
        } else if (/([._\s-])(r|right)$/i.test(name) || /^right[._\s-]+/i.test(name)) {
            side = ' (Droit)';
            name = name.replace(/([._\s-])(r|right)$/i, '').replace(/^right[._\s-]+/i, '');
        }

        name = name.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
        if (!name) return 'Structure anatomique' + side;

        // 100% French coverage for all skeletal bones & cartilages
        const skelFr = translateSkeletalToFrench(name);
        if (skelFr) return skelFr + side;

        for (let i = 0; i < FRENCH_NAME_ALIASES.length; i++) {
            const [regex, fr] = FRENCH_NAME_ALIASES[i];
            if (regex.test(name)) return fr + side;
        }
        return name.charAt(0).toUpperCase() + name.slice(1) + side;
    }

    function runAnatomySearch(query) {
        if (!dom.searchDropdown) return;
        const normQ = normalizeSearchText(query).trim();
        if (dom.searchClear) {
            dom.searchClear.classList.toggle('is-visible', normQ.length > 0);
        }

        if (normQ.length < 2) {
            dom.searchDropdown.classList.remove('is-open');
            dom.searchDropdown.innerHTML = '';
            return;
        }

        const results = [];

        // 1. Check French alias quick-jumps (especially for unloaded systems like Brain/Nerves/Heart/Joints)
        const matchingAliases = FRENCH_SEARCH_ALIASES.filter((a) =>
            a.terms.some((t) => normalizeSearchText(t).includes(normQ) || normQ.includes(normalizeSearchText(t)))
        );

        matchingAliases.forEach((alias) => {
            if (!loadedLayers.has(alias.system)) {
                results.push({ type: 'quick-load', alias });
            }
        });

        // 2. Search all currently loaded meshes across all systems
        const seenNames = new Set();
        Object.keys(layerMeshes).forEach((sys) => {
            if (results.length >= 10) return;
            const meshes = layerMeshes[sys];
            for (let i = 0; i < meshes.length && results.length < 10; i++) {
                const m = meshes[i];
                if (m.userData.defaultHidden) continue;

                const directMatch = m.userData.searchKey.includes(normQ);
                const aliasMatch = matchingAliases.some((a) => a.pattern.test(m.userData.rawName));

                if (directMatch || aliasMatch) {
                    const dedupeKey = `${sys}:${m.userData.displayName}`;
                    if (seenNames.has(dedupeKey)) continue;
                    seenNames.add(dedupeKey);
                    results.push({ type: 'mesh', mesh: m });
                }
            }
        });

        renderSearchDropdown(results.slice(0, 10));
    }

    function renderSearchDropdown(items) {
        if (!dom.searchDropdown) return;
        dom.searchDropdown.innerHTML = '';

        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'bm-search-empty';
            empty.textContent = 'Aucune structure trouvée. Essayez « cerveau », « cœur », « fémur », « estomac » ou « genou ».';
            dom.searchDropdown.appendChild(empty);
            dom.searchDropdown.classList.add('is-open');
            return;
        }

        items.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bm-search-item';
            btn.setAttribute('role', 'option');

            const nameSpan = document.createElement('span');
            nameSpan.className = 'bm-search-item-name';

            const tagSpan = document.createElement('span');

            if (item.type === 'quick-load') {
                nameSpan.textContent = item.alias.label;
                tagSpan.className = 'bm-search-item-tag bm-search-item-tag--load';
                tagSpan.textContent = 'Charger & Cibler';
                btn.addEventListener('click', () => handleQuickLoadSearch(item.alias));
            } else {
                const sysMeta = SYSTEMS[item.mesh.userData.system] || { label: '3D' };
                nameSpan.textContent = item.mesh.userData.displayName;
                tagSpan.className = 'bm-search-item-tag';
                tagSpan.textContent = sysMeta.label;
                btn.addEventListener('click', () => handleSelectSearchMesh(item.mesh));
            }

            btn.appendChild(nameSpan);
            btn.appendChild(tagSpan);
            dom.searchDropdown.appendChild(btn);
        });

        dom.searchDropdown.classList.add('is-open');
    }

    function handleSelectSearchMesh(mesh) {
        if (dom.searchDropdown) dom.searchDropdown.classList.remove('is-open');
        const sys = mesh.userData.system;
        state.activeLayers[sys] = true;
        if (mesh.userData.peeled) {
            mesh.userData.peeled = false;
            peeledMeshes.delete(mesh);
            updatePeelUI();
        }
        mesh.visible = true;

        // If targeting an internal system (brain, organs, heart, lymph), dial down muscles so it's clearly visible
        if (sys === 'nervous' || sys === 'visceral' || sys === 'cardiovascular' || sys === 'lymphatic') {
            state.activeLayers.muscular = false;
            if (sys === 'nervous' && /brain|cereb|lobe|pons|medulla|thalam/i.test(mesh.userData.rawName)) {
                state.xrayMode = false;
                // Keep skull translucent or peel cranial cap? Switching skeletal off makes brain crystal clear
                state.activeLayers.skeletal = false;
            }
        } else if (sys === 'muscular' && state.muscleLevel < 0.95) {
            state.muscleLevel = 1;
        }

        syncLayerVisibility();
        toggleMeshSelection(mesh, true);
        focusCameraOnMesh(mesh);
    }

    function handleQuickLoadSearch(alias) {
        if (dom.searchDropdown) dom.searchDropdown.classList.remove('is-open');
        const sys = alias.system;
        state.activeLayers[sys] = true;
        if (alias.revealInternal) {
            state.activeLayers.muscular = false;
            if (sys === 'nervous' && /brain|cereb/i.test(alias.pattern.source)) {
                state.activeLayers.skeletal = false;
            }
        }
        syncLayerVisibility();

        ensureLayerLoaded(sys, true).then(() => {
            syncLayerVisibility();
            const meshes = layerMeshes[sys] || [];
            const match = meshes.find((m) => alias.pattern.test(m.userData.rawName)) || meshes[0];
            if (match) {
                toggleMeshSelection(match, true);
                focusCameraOnMesh(match);
            }
        }).catch(() => {});
    }

    /* =========================================================================
       7. Camera Glide & Per-Mesh Raycasting Across All 7 Systems
       ========================================================================= */
    function focusCameraOnMesh(mesh) {
        if (!mesh || !camera || !controls) return;
        const pt = mesh.userData.worldCenter || new THREE.Vector3(0, 0.9, 0);
        const pos = [
            pt.x * 0.55 + (pt.x >= 0 ? 0.2 : -0.2),
            Math.max(0.28, Math.min(1.72, pt.y + 0.04)),
            pt.z >= -0.02 ? 1.35 : -1.35
        ];

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            window.gsap.to(camera.position, { x: pos[0], y: pos[1], z: pos[2], duration: 0.85, ease: 'power3.out' });
            window.gsap.to(controls.target, {
                x: pt.x, y: pt.y, z: pt.z, duration: 0.85, ease: 'power3.out',
                onUpdate: () => controls.update()
            });
        } else {
            camera.position.set(...pos);
            controls.target.set(pt.x, pt.y, pt.z);
            controls.update();
        }
    }

    function resetCamera() {
        applyCameraPreset('full');
    }

    function raycastVisibleAnatomy(clientX, clientY) {
        const el = renderer.domElement;
        const rect = el.getBoundingClientRect();
        pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;

        const activeGroups = Object.keys(layerGroups)
            .map((k) => layerGroups[k])
            .filter((g) => g && g.visible);

        if (!activeGroups.length) return null;

        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(activeGroups, true);

        for (let i = 0; i < hits.length; i++) {
            const obj = hits[i].object;
            if (!obj.isMesh || !obj.visible || obj.userData.peeled || obj.userData.defaultHidden) continue;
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
                    if (hoveredMesh && !selectedMeshes.has(hoveredMesh)) {
                        applyHighlight(hoveredMesh, 'none');
                    }
                    hoveredMesh = mesh;
                    if (!selectedMeshes.has(hoveredMesh)) {
                        applyHighlight(hoveredMesh, 'hover');
                    }
                }
                el.style.cursor = 'pointer';
                showTooltipForMesh(mesh, e.clientX - rect.left, e.clientY - rect.top);
            } else {
                if (hoveredMesh && !selectedMeshes.has(hoveredMesh)) {
                    applyHighlight(hoveredMesh, 'none');
                }
                hoveredMesh = null;
                el.style.cursor = 'grab';
                hideTooltip();
            }
        });

        el.addEventListener('pointerleave', () => {
            if (hoveredMesh && !selectedMeshes.has(hoveredMesh)) {
                applyHighlight(hoveredMesh, 'none');
            }
            hoveredMesh = null;
            hideTooltip();
        });

        el.addEventListener('pointerup', (e) => {
            const dx = e.clientX - pointerDownPos.x;
            const dy = e.clientY - pointerDownPos.y;
            if (Math.hypot(dx, dy) > 7) return;

            const hit = raycastVisibleAnatomy(e.clientX, e.clientY);
            if (hit && hit.object) {
                toggleMeshSelection(hit.object, false);
            }
        });
    }

    function showTooltipForMesh(mesh, x, y) {
        if (!dom.tooltip) return;
        const sysMeta = SYSTEMS[mesh.userData.system] || { label: 'Atlas 3D' };
        dom.tooltip.innerHTML = '';

        const title = document.createElement('strong');
        title.textContent = mesh.userData.displayName;
        const sub = document.createElement('span');
        sub.textContent = selectedMeshes.has(mesh)
            ? `${sysMeta.label} · Sélectionné (cliquer pour retirer)`
            : `${sysMeta.label} · Cliquer pour ajouter`;

        dom.tooltip.appendChild(title);
        dom.tooltip.appendChild(sub);
        dom.tooltip.style.left = `${x}px`;
        dom.tooltip.style.top = `${y}px`;
        dom.tooltip.classList.add('is-visible');
    }

    function hideTooltip() {
        if (dom.tooltip) dom.tooltip.classList.remove('is-visible');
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

        if (controls) controls.update();

        if (!state.reducedMotion && anatomyRoot) {
            const breath = Math.sin(t * 1.35);
            anatomyRoot.scale.set(1 + breath * 0.0025, 1 + breath * 0.0018, 1 + breath * 0.004);
            bodyRoot.rotation.y = Math.sin(t * 0.24) * 0.02;

            // Pulsing luminous glow on all multi-selected 3D structures
            if (selectedMeshes.size > 0) {
                const glowPulse = 0.92 + Math.sin(t * 4.2) * 0.35;
                selectedMeshes.forEach((m) => {
                    if (m.material && typeof m.material.emissiveIntensity === 'number') {
                        m.material.emissiveIntensity = glowPulse;
                    }
                    if (m.userData.selectOutline && m.userData.selectOutline.material) {
                        m.userData.selectOutline.material.opacity = 0.38 + Math.sin(t * 4.2) * 0.22;
                    }
                });
            }
        }

        if (scanRing && scanRing.visible && !state.reducedMotion) {
            scanRing.position.y = 0.06 + ((Math.sin(t * 1.15) + 1) * 0.5) * 1.66;
        }

        // Subtle living 72 BPM (~1.2 Hz) systolic/diastolic heartbeat pulse on cardiac meshes
        if (cardiacHeartMeshes.length > 0 && layerGroups.cardiovascular && layerGroups.cardiovascular.visible && !state.reducedMotion) {
            const cycle = (t * 1.2) % 1;
            const systole = Math.exp(-Math.pow((cycle - 0.12) / 0.055, 2));
            const diastole = 0.48 * Math.exp(-Math.pow((cycle - 0.28) / 0.065, 2));
            const pulse = 1.0 + 0.016 * Math.min(1, systole + diastole);
            for (let i = 0; i < cardiacHeartMeshes.length; i++) {
                const heartMesh = cardiacHeartMeshes[i];
                const base = heartMesh.userData.baseScale;
                if (base) {
                    heartMesh.scale.set(base.x * pulse, base.y * pulse, base.z * pulse);
                }
            }
        }

        renderer.render(scene, camera);
    }

    /* =========================================================================
       8. Rendezvouya AI Clinical Triage (POST index.php?action=api_ai_triage)
       ========================================================================= */
    function updatePainBadge() {
        if (!dom.painBadge) return;
        dom.painBadge.textContent = `${state.intensity} / 10`;
        dom.painBadge.classList.remove('level-mid', 'level-high');
        if (state.intensity >= 7) {
            dom.painBadge.classList.add('level-high');
        } else if (state.intensity >= 4) {
            dom.painBadge.classList.add('level-mid');
        }
    }

    async function runAiTriage() {
        if (state.analyzing) return;

        const parts = Array.from(selectedMeshes).map((m) => ({
            name: m.userData.displayName,
            rawName: m.userData.rawName,
            system: m.userData.system,
            normY: Number((m.userData.normY || 0).toFixed(3))
        }));

        const freeText = dom.aiInput ? dom.aiInput.value.trim() : '';
        const chipsText = Array.from(state.quickSymptoms).join(', ');
        const description = [freeText, chipsText].filter(Boolean).join(' — ');

        if (parts.length === 0 && description.length < 3) {
            if (dom.aiInput) {
                dom.aiInput.focus();
                dom.aiInput.placeholder = 'Sélectionnez au moins une structure 3D ou décrivez vos symptômes ici...';
            }
            return;
        }

        state.analyzing = true;
        state.triageSubject = (parts.map((p) => p.name).join(', ') || description).replace(/\s+/g, ' ');
        if (dom.analyzeBtn) {
            dom.analyzeBtn.disabled = true;
            dom.analyzeBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> Analyse clinique IA en cours...';
        }

        const csrfToken = (dom.stage && dom.stage.dataset.csrfToken) || '';
        const payload = {
            csrf_token: csrfToken,
            parts,
            description,
            intensity: state.intensity,
            duration: state.duration
        };

        try {
            const resp = await fetch('index.php?action=api_ai_triage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });

            if (!resp.ok) {
                throw new Error(`HTTP ${resp.status}`);
            }

            const data = await resp.json();
            renderAiResult(normalizeAiResponse(data, parts, description));
        } catch (err) {
            // Graceful client-side clinical fallback so the studio never breaks
            renderAiResult(buildClientFallbackTriage(parts, description));
        } finally {
            state.analyzing = false;
            if (dom.analyzeBtn) {
                dom.analyzeBtn.disabled = false;
                dom.analyzeBtn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Analyser mes symptômes avec l\'IA';
            }
        }
    }

    function normalizeAiResponse(data, parts, description) {
        const root = (data && typeof data === 'object' && data.triage) ? data.triage : (data || {});
        const rawUrgency = String(root.urgency || root.urgency_level || 'routine').toLowerCase();
        let urgency = 'routine';
        if (/urgent|high|emerg|samu|190|vital|crit/.test(rawUrgency)) {
            urgency = 'urgent';
        } else if (/soon|rapid|mod|medium|24|48/.test(rawUrgency)) {
            urgency = 'soon';
        }

        return {
            urgency,
            urgencyLabel: root.urgency_label || null,
            specialty: root.primary_specialty || root.specialty || root.recommended_specialty || inferFallbackSpecialty(parts, description),
            alternatives: Array.isArray(root.secondary_specialties) ? root.secondary_specialties
                : Array.isArray(root.alternatives) ? root.alternatives
                    : Array.isArray(root.alt_specialties) ? root.alt_specialties : [],
            analysis: root.analysis || root.summary || root.explanation || root.guidance || '',
            advice: Array.isArray(root.self_care_tips) ? root.self_care_tips
                : Array.isArray(root.advice) ? root.advice
                    : Array.isArray(root.immediate_advice) ? root.immediate_advice
                        : Array.isArray(root.recommendations) ? root.recommendations : [],
            questions: Array.isArray(root.questions_for_doctor) ? root.questions_for_doctor
                : Array.isArray(root.questions) ? root.questions
                    : Array.isArray(root.doctor_questions) ? root.doctor_questions : [],
            doctors: Array.isArray(data && data.doctors) ? data.doctors
                : Array.isArray(root.doctors) ? root.doctors : []
        };
    }

    function inferFallbackSpecialty(parts, description) {
        const desc = (description || '').toLowerCase();
        if (/heart|cœur|coeur|cardiac|cardiaque|palpitation|oppression|chest pain|douleur.*poitrine|douleur.*thorax|infarctus|angina/.test(desc)) {
            return 'Cardiologue';
        }
        const scores = {};
        const add = (spec, pts) => { scores[spec] = (scores[spec] || 0) + pts; };
        for (const p of (parts || [])) {
            const sys = (p.system || '').toLowerCase();
            const txt = `${p.name || ''} ${p.rawName || ''}`.toLowerCase();
            if (sys === 'cardiovascular') {
                add('Cardiologue', 8);
                if (/lung|pulmonary artery|pulmonary vein|lobar|segmental/.test(txt)) add('Pneumologue', 3);
                continue;
            }
            if (sys === 'nervous') { add('Neurologue', 8); continue; }
            if (sys === 'lymphatic') {
                add('Médecine Interne', 6);
                if (/auricular|parotid|mandibular|cervical|tonsil/.test(txt)) add('ORL', 4);
                continue;
            }
            if (/heart|cardiac|aort|coronar|ventricle|atrium|mitral|tricuspid|pericard|myocard|cœur|coeur/.test(txt)) add('Cardiologue', 6);
            else if (/brain|cerebr|cerebell|nerv|crani|skull|frontal bone|parietal bone|temporal bone|occipital bone|sphenoid|cerveau/.test(txt)) add('Neurologue', 6);
            else if (/lung|poumon|bronch|trachea|pleura|diaphragm/.test(txt)) add('Pneumologue', 6);
            else if (/stomach|estomac|liver|foie|colon|intestin|duoden|jejun|ileum|rectum|appendix|omentum|mesocolon|taenia|pancrea|gallbladder|bile|oesophag|esophag/.test(txt)) add('Gastro-entérologue', 6);
            else if (/kidney|renal|rein|vessie|bladder|ureter|urethra|prostate|testis|epididym/.test(txt)) add('Urologue / Néphrologue', 6);
            else if (/uterus|ovary|fallopian|vagina/.test(txt)) add('Gynécologue', 6);
            else if (/thyroid|parathyroid|adrenal|pituitary|pineal/.test(txt)) add('Endocrinologue', 6);
            else if (/eye|optic|retina|cornea|orbit|lacrimal|orbicularis oculi|œil|oeil/.test(txt)) add('Ophtalmologue', 6);
            else if (/tooth|teeth|dental|gingiva|mandible|maxilla|temporomandibular|masseter|pterygoid|dent|mâchoire|machoire/.test(txt)) add('Dentiste', 6);
            else if (/ear|malleus|incus|stapes|cochlea|nose|nasal|vomer|concha|larynx|pharynx|sinus|tonsil|uvula|palate|parotid|submandibular|sublingual|hyoid|oreille|gorge/.test(txt)) add('ORL', 6);
            else if (/vertebra|spine|lumbar|cervical|sacrum|coccyx|atlas|axis|intervertebral|sacroiliac|erector spinae|colonne|lombaire|dos/.test(txt)) add('Rhumatologue', 6);
            else if (sys === 'joints' || sys === 'skeletal' || sys === 'muscular') add('Orthopédiste', 5);
            else if (sys === 'visceral') add('Gastro-entérologue', 5);
        }
        if (/migraine|vertige|engourdissement|sciatique|headache|numbness/.test(desc)) add('Neurologue', 4);
        if (/toux|asthme|essoufflement|respir|cough|breathing/.test(desc)) add('Pneumologue', 4);
        if (/naus|vomiss|reflux|ventre|digest|estomac|stomach/.test(desc)) add('Gastro-entérologue', 4);
        if (/urinaire|urine|rein|vessie/.test(desc)) add('Urologue / Néphrologue', 4);
        if (/dent|gencive|mâchoire|machoire|jaw/.test(desc)) add('Dentiste', 4);
        if (/œil|oeil|yeux|vision|eye/.test(desc)) add('Ophtalmologue', 4);
        if (/oreille|gorge|nez|sinus|otite/.test(desc)) add('ORL', 4);
        if (/dos|lombaire|vertèbre|arthrose|back pain/.test(desc)) add('Rhumatologue', 4);
        if (/entorse|fracture|genou|épaule|muscle|tendon|knee|shoulder/.test(desc)) add('Orthopédiste', 4);

        const ranked = Object.entries(scores).sort((a, b) => b[1] - a[1]);
        return ranked.length ? ranked[0][0] : 'Médecin Généraliste';
    }

    function buildClientFallbackTriage(parts, description) {
        const specialty = inferFallbackSpecialty(parts, description);
        const corpus = `${parts.map((p) => p.name).join(' ')} ${description}`.toLowerCase();
        const isCardiacOrNeuroRedFlag = /oppression|cœur|coeur|irradiation|essoufflement|engourdissement|parole|malaise/.test(corpus);

        let urgency = 'routine';
        if (state.intensity >= 9 || (isCardiacOrNeuroRedFlag && state.intensity >= 7)) {
            urgency = 'urgent';
        } else if (state.intensity >= 6 || isCardiacOrNeuroRedFlag) {
            urgency = 'soon';
        }

        const partNames = parts.length ? parts.map((p) => p.name).join(', ') : 'les zones décrites';
        return {
            urgency,
            specialty,
            alternatives: specialty === 'Médecin Généraliste' ? [] : ['Médecin Généraliste'],
            analysis: `D'après votre sélection (${partNames}), une intensité de ${state.intensity}/10 et vos symptômes décrits, une orientation vers un ${specialty} est la plus pertinente.`,
            advice: [
                'Notez l\'heure exacte d\'apparition et l\'évolution de vos symptômes.',
                'Évitez toute automédication lourde avant l\'avis du praticien.',
                urgency === 'urgent'
                    ? 'Ne conduisez pas vous-même : appelez immédiatement le 190 (SAMU).'
                    : 'Hydratez-vous et privilégiez le repos jusqu\'à votre consultation.'
            ],
            questions: [
                'Quels examens complémentaires (imagerie, bilan sanguin, ECG) sont recommandés ?',
                'Quels signes d\'alerte doivent m\'amener à consulter en urgence ?'
            ],
            doctors: []
        };
    }

    function renderAiResult(res) {
        if (!dom.resultCard) return;
        dom.resultCard.style.display = 'block';
        dom.resultCard.classList.remove('urgency-routine', 'urgency-soon', 'urgency-urgent');
        dom.resultCard.classList.add(`urgency-${res.urgency}`);

        const metaMap = {
            routine: { label: res.urgencyLabel || 'Routine — Consultation programmée', icon: 'fa-circle-check' },
            soon:    { label: res.urgencyLabel || 'Consulter rapidement (24–48h)',    icon: 'fa-clock' },
            urgent:  { label: res.urgencyLabel || 'Urgence Vitale — Appelez le 190 SAMU', icon: 'fa-triangle-exclamation' }
        };
        const uMeta = metaMap[res.urgency] || metaMap.routine;

        if (dom.urgencyBadge) {
            dom.urgencyBadge.className = `bm-urgency-badge urgency-${res.urgency}`;
            dom.urgencyBadge.innerHTML = '';
            const ic = document.createElement('i');
            ic.className = `fa-solid ${uMeta.icon}`;
            ic.setAttribute('aria-hidden', 'true');
            const sp = document.createElement('span');
            sp.textContent = uMeta.label;
            dom.urgencyBadge.appendChild(ic);
            dom.urgencyBadge.appendChild(sp);
        }

        if (dom.urgentActions) {
            dom.urgentActions.style.display = res.urgency === 'urgent' ? 'flex' : 'none';
        }
        if (dom.specialtyTitle) {
            dom.specialtyTitle.textContent = res.specialty;
        }
        if (dom.specialtyAlt) {
            dom.specialtyAlt.textContent = res.alternatives.length
                ? `Spécialités complémentaires : ${res.alternatives.join(' · ')}`
                : 'Orientation personnalisée basée sur votre sélection 3D';
        }
        if (dom.aiAnalysis) {
            dom.aiAnalysis.textContent = res.analysis;
        }

        const fillList = (sectionEl, ulEl, items) => {
            if (!sectionEl || !ulEl) return;
            ulEl.innerHTML = '';
            if (!items || !items.length) {
                sectionEl.style.display = 'none';
                return;
            }
            items.forEach((txt) => {
                const li = document.createElement('li');
                li.textContent = String(txt);
                ulEl.appendChild(li);
            });
            sectionEl.style.display = 'block';
        };

        fillList(dom.aiAdviceSec, dom.aiAdviceList, res.advice);
        fillList(dom.aiQuestionsSec, dom.aiQuestionsList, res.questions);

        renderRecommendedDoctors(res.doctors, res.specialty);
        dom.resultCard.scrollIntoView({ behavior: state.reducedMotion ? 'auto' : 'smooth', block: 'nearest' });
    }

    // Motif transmis au formulaire de réservation : « Triage 3D : Fémur (Gauche) — Orthopédie »
    function buildPrefillReason(specialty) {
        const prefix = 'Triage 3D : ';
        const suffix = ` — ${specialty}`;
        const room = 150 - prefix.length - suffix.length; // le motif est limité à 150 caractères
        const subject = state.triageSubject;
        return prefix + (subject.length > room ? subject.slice(0, room - 1).trimEnd() + '…' : subject) + suffix;
    }

    function savePainSnapshotToSession() {
        try {
            if (!renderer || !scene || !camera) return;
            renderer.render(scene, camera);
            const srcCanvas = renderer.domElement;
            const maxW = 640;
            const scale = Math.min(1, maxW / (srcCanvas.width || maxW));
            const outW = Math.max(240, Math.round((srcCanvas.width || 640) * scale));
            const outH = Math.max(240, Math.round((srcCanvas.height || 640) * scale));
            const off = document.createElement('canvas');
            off.width = outW;
            off.height = outH;
            const ctx = off.getContext('2d');
            if (!ctx) return;
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, outW, outH);
            ctx.drawImage(srcCanvas, 0, 0, outW, outH);
            const dataUrl = off.toDataURL('image/png');
            const zones = Array.from(selectedMeshes)
                .map((m) => (m && m.userData ? (m.userData.displayName || m.userData.frLabel || m.name) : ''))
                .filter(Boolean);
            sessionStorage.setItem('rendezvouya_triage_snapshot', JSON.stringify({
                dataUrl,
                zones,
                capturedAt: Date.now(),
            }));
        } catch (_err) {
            // Ignore storage quota or WebGL readback restrictions
        }
    }

    function renderRecommendedDoctors(doctors, specialty) {
        if (!dom.doctorsCard || !dom.doctorsList) return;
        dom.doctorsCard.style.display = 'block';
        dom.doctorsList.innerHTML = '';

        savePainSnapshotToSession();

        if (!doctors || !doctors.length) {
            const empty = document.createElement('div');
            empty.className = 'bm-doctors-empty';

            const msg = document.createElement('div');
            msg.textContent = `Consultez tous les praticiens disponibles en « ${specialty} » dans l'annuaire Rendezvouya.`;
            empty.appendChild(msg);

            const dirLink = document.createElement('a');
            dirLink.className = 'bm-doctor-cta';
            dirLink.href = `index.php?action=directory&specialty=${encodeURIComponent(specialty)}`;
            dirLink.innerHTML = '<i class="fa-solid fa-user-doctor" aria-hidden="true"></i> ';
            dirLink.appendChild(document.createTextNode(`Voir l'annuaire (${specialty})`));
            dirLink.addEventListener('click', () => {
                savePainSnapshotToSession();
            });
            empty.appendChild(dirLink);

            dom.doctorsList.appendChild(empty);
            return;
        }

        doctors.slice(0, 6).forEach((doc) => {
            const id = doc.id ?? doc.doctor_id ?? '';
            const name = doc.display_name || doc.full_name || doc.name || 'Praticien Rendezvouya';
            const spec = doc.specialty || specialty;
            const gov = doc.governorate || doc.city || 'Tunisie';
            const fee = doc.fee ?? doc.consultation_fee ?? null;

            const card = document.createElement('article');
            card.className = 'bm-doctor-item';

            const meta = document.createElement('div');
            meta.className = 'bm-doctor-meta';

            const h4 = document.createElement('h4');
            h4.className = 'bm-doctor-name';
            h4.textContent = name;
            meta.appendChild(h4);

            const sub = document.createElement('p');
            sub.className = 'bm-doctor-sub';
            const subParts = [spec, gov];
            if (fee !== null && fee !== '') subParts.push(`${fee} TND`);
            sub.textContent = subParts.join(' · ');
            meta.appendChild(sub);

            // CNOM Décret n° 93-1155 compliance: no public star ratings
            const cnom = document.createElement('p');
            cnom.className = 'bm-doctor-cnom';
            const cnomIcon = document.createElement('i');
            cnomIcon.className = 'fa-solid fa-shield-halved';
            cnomIcon.setAttribute('aria-hidden', 'true');
            cnom.appendChild(cnomIcon);
            cnom.appendChild(document.createTextNode(' Inscrit CNOM · Tarif CNOM'));
            meta.appendChild(cnom);

            const cta = document.createElement('a');
            cta.className = 'bm-doctor-cta';
            cta.href = id !== ''
                ? `index.php?action=doctor_profile&id=${encodeURIComponent(String(id))}&prefill_reason=${encodeURIComponent(buildPrefillReason(spec))}#reserver`
                : `index.php?action=directory&specialty=${encodeURIComponent(specialty)}`;
            cta.innerHTML = '<i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Prendre RDV';
            cta.addEventListener('click', () => {
                savePainSnapshotToSession();
            });

            card.appendChild(meta);
            card.appendChild(cta);
            dom.doctorsList.appendChild(card);
        });
    }

    /* =========================================================================
       9. Bind UI Controls & Boot
       ========================================================================= */
    function bindUIControls() {
        dom.layerPills.forEach((pill) => {
            pill.addEventListener('click', () => toggleLayer(pill.dataset.layer));
        });

        if (dom.presetBtns) {
            dom.presetBtns.forEach((btn) => {
                btn.addEventListener('click', () => applyCameraPreset(btn.dataset.preset));
            });
        }

        if (dom.toggleNervesBtn) {
            dom.toggleNervesBtn.addEventListener('click', () => {
                state.hideNerves = !state.hideNerves;
                dom.toggleNervesBtn.classList.toggle('is-active', state.hideNerves);
                dom.toggleNervesBtn.setAttribute('aria-pressed', state.hideNerves ? 'true' : 'false');
                const lbl = dom.toggleNervesBtn.querySelector('span');
                if (lbl) lbl.textContent = state.hideNerves ? 'Afficher nerfs' : 'Masquer nerfs';
                syncLayerVisibility();
            });
        }
        if (dom.toggleHudBtn && dom.stage) {
            dom.toggleHudBtn.addEventListener('click', () => {
                const hidden = dom.stage.classList.toggle('is-hud-hidden');
                dom.toggleHudBtn.classList.toggle('is-active', hidden);
                dom.toggleHudBtn.setAttribute('aria-pressed', hidden ? 'true' : 'false');
                dom.toggleHudBtn.title = hidden ? 'Afficher les panneaux flottants' : 'Masquer les panneaux flottants';
                const icon = dom.toggleHudBtn.querySelector('i');
                if (icon) {
                    icon.className = hidden ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
                }
            });
        }
        if (dom.resetCamBtn) dom.resetCamBtn.addEventListener('click', resetCamera);
        if (dom.peelBtn) dom.peelBtn.addEventListener('click', peelLastStructure);
        if (dom.restorePeelBtn) dom.restorePeelBtn.addEventListener('click', restoreAllPeeled);
        if (dom.clearSelHud) dom.clearSelHud.addEventListener('click', clearAllSelections);
        if (dom.clearSelPanel) dom.clearSelPanel.addEventListener('click', clearAllSelections);

        if (dom.muscleSlider) {
            dom.muscleSlider.addEventListener('input', (e) => {
                const pct = Number(e.target.value) / 100;
                if (!state.activeLayers.muscular && pct > 0.02) {
                    state.activeLayers.muscular = true;
                    syncLayerVisibility();
                }
                applyMuscleBuildUp(pct);
            });
        }

        if (dom.skeletonOpacitySlider) {
            dom.skeletonOpacitySlider.addEventListener('input', (e) => {
                const pct = Number(e.target.value) / 100;
                if (!state.activeLayers.skeletal) {
                    state.activeLayers.skeletal = true;
                    syncLayerVisibility();
                }
                applySkeletonOpacity(pct);
            });
        }

        if (dom.animateBtn) dom.animateBtn.addEventListener('click', animateMuscleBuildUp);

        // Search bar events
        if (dom.searchInput) {
            dom.searchInput.addEventListener('input', (e) => runAnatomySearch(e.target.value));
            dom.searchInput.addEventListener('focus', (e) => {
                if (e.target.value.trim().length >= 2) runAnatomySearch(e.target.value);
            });
        }
        if (dom.searchClear) {
            dom.searchClear.addEventListener('click', () => {
                if (dom.searchInput) {
                    dom.searchInput.value = '';
                    dom.searchInput.focus();
                }
                runAnatomySearch('');
            });
        }
        document.addEventListener('click', (e) => {
            if (dom.searchDropdown && !e.target.closest('.bm-search-bar')) {
                dom.searchDropdown.classList.remove('is-open');
            }
        });

        // Quick symptoms chips
        dom.quickSymBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.symptom || btn.textContent.trim();
                if (state.quickSymptoms.has(val)) {
                    state.quickSymptoms.delete(val);
                    btn.classList.remove('is-selected');
                    btn.setAttribute('aria-pressed', 'false');
                } else {
                    state.quickSymptoms.add(val);
                    btn.classList.add('is-selected');
                    btn.setAttribute('aria-pressed', 'true');
                }
            });
        });

        if (dom.painSlider) {
            dom.painSlider.addEventListener('input', (e) => {
                state.intensity = Number(e.target.value);
                updatePainBadge();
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
            });
        });

        if (dom.analyzeBtn) {
            dom.analyzeBtn.addEventListener('click', runAiTriage);
        }
    }

    bindUIControls();
    updatePainBadge();
    renderSelectionUI();
    initThreeEngine();
})();
