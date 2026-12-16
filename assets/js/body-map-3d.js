/**
 * Rendezvouya — 3D Interactive Human Skeleton -> Muscle Build-Up -> Symptom Triage Studio
 * Procedural Three.js anatomy (zero external .glb dependencies), GSAP staggered reveals,
 * raycasted pain-zone hotspots, smart clinical triage, and live doctor lookup.
 */
(function () {
    'use strict';

    /* =========================================================================
       1. Anatomical Triage Knowledge Base (8 Clickable Zones)
       ========================================================================= */
    const ZONES = {
        head: {
            id: 'head',
            label: 'Tête & Cerveau',
            shortLabel: 'Tête / Cerveau',
            primarySpecialty: 'Neurologue',
            altSpecialties: ['Médecin Généraliste'],
            position: [0, 3.16, 0.14],
            cameraPos: [0.35, 3.25, 2.05],
            cameraTarget: [0, 3.08, 0],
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
            shortLabel: 'ORL / Yeux / Dents',
            primarySpecialty: 'ORL',
            altSpecialties: ['Ophtalmologue', 'Dentiste'],
            position: [0.16, 2.94, 0.22],
            cameraPos: [0.75, 3.02, 1.9],
            cameraTarget: [0, 2.92, 0.06],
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
            shortLabel: 'Cœur / Poitrine',
            primarySpecialty: 'Cardiologue',
            altSpecialties: ['Médecin Généraliste'],
            position: [0.11, 2.36, 0.25],
            cameraPos: [0.55, 2.42, 2.25],
            cameraTarget: [0, 2.32, 0.05],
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
            shortLabel: 'Poumons / Souffle',
            primarySpecialty: 'Pneumologue',
            altSpecialties: ['Médecin Généraliste'],
            position: [-0.18, 2.42, 0.23],
            cameraPos: [-0.65, 2.48, 2.25],
            cameraTarget: [0, 2.36, 0.05],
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
            shortLabel: 'Ventre / Digestion',
            primarySpecialty: 'Gastro-entérologue',
            altSpecialties: ['Médecin Généraliste'],
            position: [0, 1.88, 0.24],
            cameraPos: [0.25, 1.95, 2.35],
            cameraTarget: [0, 1.88, 0.04],
            symptoms: [
                { id: 'brulure', label: 'Brûlures d\'estomac / reflux', specialty: 'Gastro-entérologue' },
                { id: 'crampes', label: 'Crampes / ballonnements', specialty: 'Gastro-entérologue' },
                { id: 'nausees', label: 'Nausées / vomissements', specialty: 'Gastro-entérologue' },
                { id: 'douleur_fosse', label: 'Douleur aiguë en bas à droite', specialty: 'Gastro-entérologue', redFlag: true },
                { id: 'sang_dig', label: 'Saignements digestifs / fièvre élevée', specialty: 'Gastro-entérologue', redFlag: true }
            ],
            guidance: {
                routine: 'Les troubles digestifs modérés (reflux, ballonnements) relèvent d\'un suivi en gastro-entérologie et d\'ajustements hygiéno-diététiques.',
                soon: 'Des douleurs abdominales persistantes ou des vomissements répétés justifient une consultation rapide pour éviter toute déshydratation.',
                urgent: 'Une douleur abdominale brutale, un ventre dur ou des saignements digestifs nécessitent une évaluation hospitalière urgente (190).'
            }
        },
        back: {
            id: 'back',
            label: 'Colonne Vertébrale & Lombaires',
            shortLabel: 'Dos / Colonne',
            primarySpecialty: 'Rhumatologue',
            altSpecialties: ['Orthopédiste', 'Kinésithérapeute'],
            position: [0, 2.02, -0.22],
            cameraPos: [-0.8, 2.15, -2.5],
            cameraTarget: [0, 2.02, 0],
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
            label: 'Épaules, Bras & Genoux',
            shortLabel: 'Articulations',
            primarySpecialty: 'Orthopédiste',
            altSpecialties: ['Kinésithérapeute', 'Rhumatologue'],
            position: [0.22, 0.92, 0.16],
            cameraPos: [1.15, 1.3, 2.4],
            cameraTarget: [0.1, 1.1, 0],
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
            shortLabel: 'Peau / Dermato',
            primarySpecialty: 'Dermatologue',
            altSpecialties: ['Médecin Généraliste'],
            position: [-0.46, 2.1, 0.08],
            cameraPos: [-1.45, 2.15, 2.15],
            cameraTarget: [-0.25, 2.05, 0],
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

    const DEFAULT_CAMERA = {
        pos: [0.35, 2.15, 4.35],
        target: [0, 1.82, 0]
    };

    /* =========================================================================
       2. Application State
       ========================================================================= */
    const state = {
        selectedZone: 'heart',
        intensity: 4,
        duration: 'days',
        selectedSymptoms: new Set(),
        muscleLevel: 0.35, // 0..1
        viewMode: 'muscles', // 'skeleton' | 'muscles' | 'xray'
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
        tooltip: document.getElementById('bm-3d-tooltip'),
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
       4. Three.js Procedural 3D Human Skeleton + Muscle Layers Engine
       ========================================================================= */
    let scene, camera, renderer, controls;
    let bodyRoot, skeletonGroup, muscleGroup, hotspotGroup, scanRing;
    let breathingParts = [];
    let muscleLayers = []; // Array of { index: 0..7, meshes: [], baseScales: [] }
    let hotspotMeshes = []; // Raycast targets
    let hotspotVisuals = {}; // zoneId -> { core, halo, hit }
    let boneMaterials = [];
    let muscleMaterials = [];
    let xrayBoneMat, xrayMuscleMat;
    let raycaster, pointer;
    let hoveredZoneId = null;
    let clock;
    let buildUpTween = null;

    function initThreeEngine() {
        if (typeof window.THREE === 'undefined') {
            showStageError('Impossible de charger le moteur 3D Three.js. Vous pouvez tout de même utiliser le sélecteur de zones ci-contre.');
            return false;
        }

        const width = dom.stage.clientWidth || 640;
        const height = dom.stage.clientHeight || 620;

        try {
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
        } catch (err) {
            showStageError('WebGL est indisponible sur cet appareil. Utilisez les boutons de zones anatomiques pour lancer votre triage.');
            return false;
        }

        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.outputEncoding = THREE.sRGBEncoding;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.12;

        dom.stage.appendChild(renderer.domElement);

        scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x091311, 0.065);

        camera = new THREE.PerspectiveCamera(38, width / height, 0.1, 40);
        camera.position.set(...DEFAULT_CAMERA.pos);

        if (typeof THREE.OrbitControls === 'function') {
            controls = new THREE.OrbitControls(camera, renderer.domElement);
            controls.enableDamping = true;
            controls.dampingFactor = 0.06;
            controls.enablePan = false;
            controls.minDistance = 1.65;
            controls.maxDistance = 6.2;
            controls.minPolarAngle = 0.25;
            controls.maxPolarAngle = Math.PI * 0.56;
            controls.target.set(...DEFAULT_CAMERA.target);
            controls.update();
        }

        setupStudioLighting();
        setupClinicalPedestal();

        bodyRoot = new THREE.Group();
        scene.add(bodyRoot);

        initMaterials();
        buildProceduralSkeleton();
        buildProceduralMuscles();
        buildPainHotspots();
        buildXRayScanner();

        raycaster = new THREE.Raycaster();
        pointer = new THREE.Vector2(-10, -10);
        clock = new THREE.Clock();

        bindCanvasInteractions();
        window.addEventListener('resize', handleResize);

        applyMuscleBuildUp(state.muscleLevel);
        applyViewMode(state.viewMode, false);
        highlightHotspot(state.selectedZone);

        if (dom.statusOverlay) {
            dom.statusOverlay.classList.add('is-hidden');
        }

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
        p.style.maxWidth = '38ch';
        dom.statusOverlay.appendChild(icon);
        dom.statusOverlay.appendChild(p);
    }

    function setupStudioLighting() {
        const hemi = new THREE.HemisphereLight(0xeef7f3, 0x101d1a, 0.62);
        scene.add(hemi);

        // Warm anatomical key light
        const keyLight = new THREE.DirectionalLight(0xfff4e4, 1.38);
        keyLight.position.set(3.2, 5.4, 3.6);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
        keyLight.shadow.camera.near = 1;
        keyLight.shadow.camera.far = 14;
        keyLight.shadow.bias = -0.0005;
        scene.add(keyLight);

        // Cool clinical fill light
        const fillLight = new THREE.DirectionalLight(0xcbe8df, 0.65);
        fillLight.position.set(-3.4, 3.2, 2.4);
        scene.add(fillLight);

        // Signature emerald rim light
        const emeraldRim = new THREE.DirectionalLight(0x18c494, 1.15);
        emeraldRim.position.set(-2.5, 3.6, -3.4);
        scene.add(emeraldRim);

        // Subtle warm counter-rim
        const warmRim = new THREE.DirectionalLight(0xf3a96b, 0.58);
        warmRim.position.set(2.8, 2.2, -3.0);
        scene.add(warmRim);
    }

    function setupClinicalPedestal() {
        const baseGroup = new THREE.Group();

        // Dark clinical floor disc
        const floorGeo = new THREE.CylinderGeometry(1.45, 1.55, 0.06, 64);
        const floorMat = new THREE.MeshStandardMaterial({
            color: 0x0c1a17,
            roughness: 0.72,
            metalness: 0.25
        });
        const floor = new THREE.Mesh(floorGeo, floorMat);
        floor.position.y = -0.03;
        floor.receiveShadow = true;
        baseGroup.add(floor);

        // Concentric emerald bio-scanner rings
        const ringRadii = [0.72, 1.08, 1.42];
        ringRadii.forEach((r, idx) => {
            const ringGeo = new THREE.RingGeometry(r - 0.008, r + 0.008, 72);
            const ringMat = new THREE.MeshBasicMaterial({
                color: 0x18b88c,
                transparent: true,
                opacity: 0.24 - idx * 0.05,
                side: THREE.DoubleSide
            });
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.rotation.x = -Math.PI / 2;
            ring.position.y = 0.004;
            baseGroup.add(ring);
        });

        scene.add(baseGroup);
    }

    function initMaterials() {
        const boneIvory = new THREE.MeshStandardMaterial({
            color: 0xede4d3,
            roughness: 0.46,
            metalness: 0.04
        });
        const boneCartilage = new THREE.MeshStandardMaterial({
            color: 0xd8cdb8,
            roughness: 0.56,
            metalness: 0.03
        });
        const boneSocket = new THREE.MeshStandardMaterial({
            color: 0x221e1a,
            roughness: 0.85,
            metalness: 0.0
        });
        boneMaterials = [boneIvory, boneCartilage, boneSocket];

        const musclePrimary = new THREE.MeshStandardMaterial({
            color: 0xb12835,
            emissive: 0x32070d,
            emissiveIntensity: 0.28,
            roughness: 0.36,
            metalness: 0.06,
            transparent: true,
            opacity: 0.0,
            depthWrite: false
        });
        const muscleDeep = new THREE.MeshStandardMaterial({
            color: 0x871d28,
            emissive: 0x240509,
            emissiveIntensity: 0.22,
            roughness: 0.42,
            metalness: 0.08,
            transparent: true,
            opacity: 0.0,
            depthWrite: false
        });
        muscleMaterials = [musclePrimary, muscleDeep];

        xrayBoneMat = new THREE.MeshBasicMaterial({
            color: 0x5ef2cc,
            transparent: true,
            opacity: 0.42,
            wireframe: true
        });

        xrayMuscleMat = new THREE.MeshBasicMaterial({
            color: 0x18b88c,
            transparent: true,
            opacity: 0.16,
            wireframe: false,
            depthWrite: false
        });
    }

    /* -------------------------------------------------------------------------
       Helper Geometry Builders
       ------------------------------------------------------------------------- */
    function addBoneMesh(parent, geo, matIndex, pos, rot, scale) {
        const mat = boneMaterials[matIndex || 0];
        const mesh = new THREE.Mesh(geo, mat);
        mesh.userData.baseMat = mat;
        mesh.userData.isBone = true;
        if (pos) mesh.position.set(pos[0], pos[1], pos[2]);
        if (rot) mesh.rotation.set(rot[0], rot[1], rot[2]);
        if (scale) mesh.scale.set(scale[0], scale[1], scale[2]);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    }

    function addBoneBetween(parent, p1, p2, rTop, rBottom, matIndex) {
        const v1 = new THREE.Vector3(...p1);
        const v2 = new THREE.Vector3(...p2);
        const dir = new THREE.Vector3().subVectors(v2, v1);
        const len = dir.length();
        const geo = new THREE.CylinderGeometry(rTop, rBottom, len, 12);
        const mesh = addBoneMesh(parent, geo, matIndex || 0);
        mesh.position.copy(v1).add(v2).multiplyScalar(0.5);
        mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.clone().normalize());
        return mesh;
    }

    function addTubeBone(parent, points, radius, tubularSegments, matIndex) {
        const curve = new THREE.CatmullRomCurve3(points.map((p) => new THREE.Vector3(p[0], p[1], p[2])));
        const geo = new THREE.TubeGeometry(curve, tubularSegments || 20, radius, 8, false);
        return addBoneMesh(parent, geo, matIndex || 0);
    }

    function addMuscleMesh(layerIndex, geo, matIndex, pos, rot, scale, breathes) {
        // Clone material per layer so GSAP can stagger opacity smoothly per anatomical layer
        const baseTemplate = muscleMaterials[matIndex || 0];
        const mat = baseTemplate.clone();
        const mesh = new THREE.Mesh(geo, mat);
        mesh.userData.baseMat = mat;
        mesh.userData.isMuscle = true;
        mesh.userData.layerIndex = layerIndex;
        if (pos) mesh.position.set(pos[0], pos[1], pos[2]);
        if (rot) mesh.rotation.set(rot[0], rot[1], rot[2]);
        const sx = scale ? scale[0] : 1;
        const sy = scale ? scale[1] : 1;
        const sz = scale ? scale[2] : 1;
        mesh.scale.set(sx, sy, sz);
        mesh.userData.baseScale = new THREE.Vector3(sx, sy, sz);
        mesh.castShadow = false;
        muscleGroup.add(mesh);

        if (!muscleLayers[layerIndex]) {
            muscleLayers[layerIndex] = { index: layerIndex, meshes: [], progress: 0 };
        }
        muscleLayers[layerIndex].meshes.push(mesh);

        if (breathes) {
            breathingParts.push({ mesh, baseY: mesh.position.y, baseScaleZ: sz, amp: 0.014 });
        }
        return mesh;
    }

    /* -------------------------------------------------------------------------
       Procedural Human Skeleton (~3.45 units tall, feet at y = 0)
       ------------------------------------------------------------------------- */
    function buildProceduralSkeleton() {
        skeletonGroup = new THREE.Group();
        bodyRoot.add(skeletonGroup);

        // --- 1. CRANIUM & JAW ---
        const headGroup = new THREE.Group();
        headGroup.position.set(0, 3.12, 0.01);
        skeletonGroup.add(headGroup);

        // Cranial vault
        addBoneMesh(headGroup, new THREE.SphereGeometry(0.195, 24, 20), 0, [0, 0.08, -0.02], null, [0.92, 1.08, 1.05]);
        // Brow ridge
        addBoneMesh(headGroup, new THREE.CapsuleGeometry(0.032, 0.16, 6, 12), 0, [0, 0.055, 0.155], [0, 0, Math.PI / 2], [1, 1, 0.7]);
        // Cheekbones (zygomatic arches)
        [-1, 1].forEach((side) => {
            addBoneMesh(headGroup, new THREE.SphereGeometry(0.055, 12, 10), 0, [side * 0.115, -0.02, 0.115], null, [0.95, 0.72, 0.9]);
            // Eye sockets (dark orbital cavities)
            addBoneMesh(headGroup, new THREE.SphereGeometry(0.044, 12, 10), 2, [side * 0.068, 0.015, 0.162], null, [1.05, 0.85, 0.5]);
        });
        // Nasal bridge + cavity
        addBoneMesh(headGroup, new THREE.ConeGeometry(0.025, 0.075, 6), 0, [0, -0.01, 0.185], [0.2, 0, 0]);
        addBoneMesh(headGroup, new THREE.ConeGeometry(0.022, 0.055, 6), 2, [0, -0.04, 0.175], [0, 0, 0]);
        // Maxilla & Mandible (jawbone)
        addBoneMesh(headGroup, new THREE.CylinderGeometry(0.085, 0.072, 0.07, 14), 0, [0, -0.095, 0.1], null, [1.05, 1, 0.95]);
        addTubeBone(headGroup, [
            [-0.105, -0.06, 0.03],
            [-0.092, -0.155, 0.075],
            [0, -0.178, 0.152],
            [0.092, -0.155, 0.075],
            [0.105, -0.06, 0.03]
        ], 0.024, 18, 0);

        // --- 2. SPINE (Cervical, Thoracic, Lumbar — 18 vertebrae along S-curve) ---
        const spineCount = 18;
        for (let i = 0; i < spineCount; i++) {
            const t = i / (spineCount - 1); // 0 = lumbar bottom (1.68), 1 = cervical top (2.94)
            const y = 1.68 + t * 1.26;
            const z = Math.sin(t * Math.PI * 2.15) * 0.042 - 0.075;
            const radius = 0.068 - t * 0.024;
            // Vertebral body
            addBoneMesh(skeletonGroup, new THREE.CylinderGeometry(radius, radius * 1.04, 0.048, 12), 0, [0, y, z]);
            // Intervertebral disc
            if (i < spineCount - 1) {
                addBoneMesh(skeletonGroup, new THREE.CylinderGeometry(radius * 0.94, radius * 0.94, 0.016, 10), 1, [0, y + 0.034, z]);
            }
            // Spinous process (posterior fin)
            addBoneMesh(skeletonGroup, new THREE.BoxGeometry(0.022, 0.03, 0.062), 0, [0, y - 0.008, z - radius - 0.02], [0.35, 0, 0]);
        }

        // --- 3. RIBCAGE & STERNUM (Breathing subgroup) ---
        const ribcageGroup = new THREE.Group();
        skeletonGroup.add(ribcageGroup);
        breathingParts.push({ mesh: ribcageGroup, baseY: 0, baseScaleZ: 1, amp: 0.012 });

        // Sternum (manubrium + body + xiphoid)
        addBoneMesh(ribcageGroup, new THREE.BoxGeometry(0.11, 0.085, 0.034), 0, [0, 2.62, 0.165], [-0.14, 0, 0]);
        addBoneMesh(ribcageGroup, new THREE.BoxGeometry(0.068, 0.28, 0.028), 0, [0, 2.43, 0.192], [0.05, 0, 0]);
        addBoneMesh(ribcageGroup, new THREE.ConeGeometry(0.024, 0.06, 6), 1, [0, 2.26, 0.185], [Math.PI, 0, 0]);

        // 10 Pairs of Curved Ribs
        for (let r = 0; r < 10; r++) {
            const frac = r / 9;
            const yBack = 2.66 - r * 0.068;
            const yFront = yBack - 0.055 - frac * 0.03;
            const widthFactor = Math.sin((frac * 0.78 + 0.18) * Math.PI);
            const rx = 0.18 + widthFactor * 0.155;
            const zFront = 0.185 - Math.max(0, frac - 0.6) * 0.14;
            const isFloating = r >= 8;

            [-1, 1].forEach((side) => {
                const pts = isFloating
                    ? [
                        [side * 0.04, yBack, -0.09],
                        [side * (rx * 0.85), yBack - 0.03, -0.03],
                        [side * (rx * 0.78), yFront - 0.01, 0.08]
                    ]
                    : [
                        [side * 0.042, yBack, -0.095],
                        [side * (rx * 0.92), yBack - 0.02, -0.06],
                        [side * rx, (yBack + yFront) * 0.5, 0.055],
                        [side * (rx * 0.62), yFront, zFront],
                        [side * (r < 7 ? 0.042 : 0.11), r < 7 ? yFront + 0.015 : yFront + 0.06, r < 7 ? 0.185 : 0.155]
                    ];
                addTubeBone(ribcageGroup, pts, 0.0145 - frac * 0.002, 18, r < 7 ? 0 : 1);
            });
        }

        // --- 4. CLAVICLES & SCAPULAE ---
        [-1, 1].forEach((side) => {
            // S-shaped clavicle
            addTubeBone(skeletonGroup, [
                [side * 0.05, 2.67, 0.155],
                [side * 0.18, 2.69, 0.165],
                [side * 0.31, 2.68, 0.07],
                [side * 0.41, 2.67, -0.01]
            ], 0.018, 16, 0);

            // Scapula (shoulder blade)
            addBoneMesh(
                skeletonGroup,
                new THREE.ConeGeometry(0.115, 0.26, 4),
                0,
                [side * 0.21, 2.48, -0.155],
                [Math.PI + 0.12, side * 0.25, side * -0.18],
                [0.95, 1.0, 0.24]
            );
        });

        // --- 5. PELVIS & SACRUM ---
        // Sacrum
        addBoneMesh(skeletonGroup, new THREE.ConeGeometry(0.095, 0.2, 6), 0, [0, 1.56, -0.075], [Math.PI - 0.15, 0, 0], [1.1, 1, 0.58]);
        // Pubic symphysis
        addBoneMesh(skeletonGroup, new THREE.BoxGeometry(0.12, 0.065, 0.045), 1, [0, 1.46, 0.11]);

        [-1, 1].forEach((side) => {
            // Flared Iliac wing
            addBoneMesh(
                skeletonGroup,
                new THREE.SphereGeometry(0.155, 16, 14),
                0,
                [side * 0.195, 1.62, -0.01],
                [0.15, side * 0.35, side * -0.32],
                [0.85, 1.05, 0.42]
            );
            // Iliac crest rim
            addTubeBone(skeletonGroup, [
                [side * 0.08, 1.63, -0.09],
                [side * 0.22, 1.72, -0.03],
                [side * 0.25, 1.66, 0.085],
                [side * 0.19, 1.52, 0.07]
            ], 0.022, 14, 0);
            // Ischial loop
            addTubeBone(skeletonGroup, [
                [side * 0.055, 1.46, 0.105],
                [side * 0.165, 1.41, 0.02],
                [side * 0.15, 1.48, -0.06],
                [side * 0.06, 1.52, -0.06]
            ], 0.019, 14, 0);
        });

        // --- 6. UPPER LIMBS (Shoulders, Humerus, Elbows, Radius+Ulna, Wrists, Hands) ---
        [-1, 1].forEach((side) => {
            const shoulder = [side * 0.44, 2.61, -0.01];
            const elbow = [side * 0.51, 2.04, -0.03];
            const wrist = [side * 0.57, 1.52, 0.05];

            // Shoulder joint (humeral head)
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.058, 14, 12), 1, shoulder);
            // Humerus
            addBoneBetween(skeletonGroup, shoulder, elbow, 0.032, 0.027, 0);
            // Elbow joint
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.044, 12, 10), 1, elbow, null, [1.15, 0.9, 0.9]);
            // Radius (outer) & Ulna (inner)
            addBoneBetween(
                skeletonGroup,
                [elbow[0] + side * 0.018, elbow[1], elbow[2] + 0.01],
                [wrist[0] + side * 0.016, wrist[1], wrist[2] + 0.012],
                0.017, 0.019, 0
            );
            addBoneBetween(
                skeletonGroup,
                [elbow[0] - side * 0.016, elbow[1], elbow[2] - 0.01],
                [wrist[0] - side * 0.015, wrist[1], wrist[2] - 0.008],
                0.019, 0.014, 0
            );
            // Wrist & Hand
            addBoneMesh(skeletonGroup, new THREE.BoxGeometry(0.068, 0.042, 0.032), 1, wrist);
            for (let f = -1.5; f <= 1.5; f += 1) {
                const fx = wrist[0] + f * 0.016;
                addBoneBetween(
                    skeletonGroup,
                    [fx, wrist[1] - 0.02, wrist[2]],
                    [fx + side * 0.01, wrist[1] - 0.145, wrist[2] + 0.015],
                    0.0075, 0.006, 0
                );
            }
        });

        // --- 7. LOWER LIMBS (Hips, Femur, Knees, Tibia+Fibula, Ankles, Feet) ---
        [-1, 1].forEach((side) => {
            const hipSocket = [side * 0.21, 1.51, 0.01];
            const trochanter = [side * 0.265, 1.48, 0.0];
            const knee = [side * 0.185, 0.86, 0.03];
            const ankle = [side * 0.175, 0.14, -0.02];

            // Hip joint + femoral neck
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.056, 14, 12), 1, hipSocket);
            addBoneBetween(skeletonGroup, hipSocket, trochanter, 0.026, 0.032, 0);
            // Femur shaft
            addBoneBetween(skeletonGroup, trochanter, knee, 0.038, 0.034, 0);
            // Knee condyles & patella
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.054, 14, 12), 1, knee, null, [1.15, 0.9, 0.95]);
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.032, 12, 10), 0, [knee[0], knee[1] + 0.01, knee[2] + 0.056], null, [0.95, 1.05, 0.55]);

            // Tibia (thick medial) & Fibula (thin lateral)
            addBoneBetween(
                skeletonGroup,
                [knee[0] - side * 0.012, knee[1] - 0.02, knee[2]],
                [ankle[0] - side * 0.01, ankle[1], ankle[2]],
                0.032, 0.024, 0
            );
            addBoneBetween(
                skeletonGroup,
                [knee[0] + side * 0.034, knee[1] - 0.04, knee[2] - 0.018],
                [ankle[0] + side * 0.026, ankle[1] - 0.005, ankle[2] - 0.012],
                0.013, 0.012, 0
            );

            // Ankle & Foot
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.042, 12, 10), 1, ankle);
            // Heel (calcaneus)
            addBoneMesh(skeletonGroup, new THREE.SphereGeometry(0.042, 10, 10), 0, [ankle[0], 0.055, ankle[2] - 0.055], null, [0.9, 0.9, 1.3]);
            // Forefoot / Metatarsals
            addBoneMesh(skeletonGroup, new THREE.BoxGeometry(0.095, 0.045, 0.19), 0, [ankle[0] + side * 0.01, 0.038, ankle[2] + 0.08], [0.06, side * 0.08, 0]);
        });
    }

    /* -------------------------------------------------------------------------
       Procedural Muscular Build-Up (8 Bottom-to-Top Layers)
       ------------------------------------------------------------------------- */
    function buildProceduralMuscles() {
        muscleGroup = new THREE.Group();
        bodyRoot.add(muscleGroup);

        // Layer 0: Calves (Gastrocnemius + Tibialis)
        [-1, 1].forEach((side) => {
            addMuscleMesh(0, new THREE.CapsuleGeometry(0.058, 0.34, 8, 14), 0, [side * 0.185, 0.54, -0.048], [0.08, 0, 0], [1.0, 1.0, 1.1]);
            addMuscleMesh(0, new THREE.CapsuleGeometry(0.044, 0.38, 8, 12), 1, [side * 0.195, 0.5, 0.035], [0.02, 0, 0], [0.85, 1.0, 0.8]);
        });

        // Layer 1: Thighs (Quadriceps + Hamstrings)
        [-1, 1].forEach((side) => {
            // Rectus femoris + vastus
            addMuscleMesh(1, new THREE.CapsuleGeometry(0.086, 0.42, 10, 16), 0, [side * 0.22, 1.2, 0.045], [0.02, 0, side * 0.07], [1.05, 1.0, 1.0]);
            // Vastus lateralis outer sweep
            addMuscleMesh(1, new THREE.CapsuleGeometry(0.068, 0.38, 8, 14), 1, [side * 0.27, 1.22, 0.0], [0, 0, side * 0.09], [0.85, 1.0, 0.95]);
            // Hamstrings posterior
            addMuscleMesh(1, new THREE.CapsuleGeometry(0.078, 0.4, 8, 14), 1, [side * 0.215, 1.18, -0.055], [-0.03, 0, side * 0.06], [1.0, 1.0, 0.95]);
        });

        // Layer 2: Glutes & Hip Stabilizers
        [-1, 1].forEach((side) => {
            addMuscleMesh(2, new THREE.SphereGeometry(0.145, 16, 14), 0, [side * 0.145, 1.56, -0.115], null, [1.05, 1.15, 0.85]);
            addMuscleMesh(2, new THREE.SphereGeometry(0.095, 12, 12), 1, [side * 0.24, 1.66, -0.02], null, [0.75, 1.05, 0.95]);
        });

        // Layer 3: Abdominals (6-Pack Rectus Abdominis) & Obliques
        for (let row = 0; row < 3; row++) {
            const y = 2.08 - row * 0.145;
            [-1, 1].forEach((side) => {
                addMuscleMesh(3, new THREE.SphereGeometry(0.068, 14, 12), 0, [side * 0.072, y, 0.185 - row * 0.008], null, [1.05, 0.92, 0.56]);
            });
        }
        // Lower abs + Obliques
        addMuscleMesh(3, new THREE.CapsuleGeometry(0.075, 0.11, 8, 12), 1, [0, 1.66, 0.155], null, [1.35, 1.0, 0.58]);
        [-1, 1].forEach((side) => {
            addMuscleMesh(3, new THREE.CapsuleGeometry(0.072, 0.34, 8, 14), 1, [side * 0.22, 1.92, 0.04], [0, 0, side * -0.08], [0.85, 1.0, 1.15]);
        });

        // Layer 4: Latissimus Dorsi & Erector Spinae (Back)
        [-1, 1].forEach((side) => {
            // Erector spinae columns
            addMuscleMesh(4, new THREE.CapsuleGeometry(0.062, 0.56, 8, 14), 1, [side * 0.085, 2.05, -0.145], [0.04, 0, 0], [0.95, 1.0, 0.72]);
            // Latissimus dorsi V-taper wings
            addMuscleMesh(4, new THREE.SphereGeometry(0.165, 16, 14), 0, [side * 0.21, 2.34, -0.125], [0.12, side * -0.22, side * 0.26], [0.95, 1.5, 0.56]);
        });

        // Layer 5: Pectorals & Forearms
        [-1, 1].forEach((side) => {
            // Sculpted Pectoralis Major
            addMuscleMesh(5, new THREE.SphereGeometry(0.155, 18, 16), 0, [side * 0.155, 2.46, 0.175], [0.08, side * 0.22, side * -0.12], [1.18, 0.92, 0.58], true);
            // Forearms (brachioradialis / flexors)
            addMuscleMesh(5, new THREE.CapsuleGeometry(0.048, 0.32, 8, 12), 1, [side * 0.54, 1.81, 0.01], [-0.14, 0, side * 0.11], [1.0, 1.0, 0.95]);
        });

        // Layer 6: Biceps, Triceps & Deltoids
        [-1, 1].forEach((side) => {
            // Biceps brachii
            addMuscleMesh(6, new THREE.CapsuleGeometry(0.056, 0.28, 10, 14), 0, [side * 0.475, 2.31, 0.032], [0.04, 0, side * 0.11], [0.95, 1.0, 1.05]);
            // Triceps posterior
            addMuscleMesh(6, new THREE.CapsuleGeometry(0.056, 0.29, 10, 14), 1, [side * 0.485, 2.32, -0.055], [-0.04, 0, side * 0.11], [0.95, 1.0, 1.0]);
            // Deltoid shoulder caps
            addMuscleMesh(6, new THREE.SphereGeometry(0.118, 16, 14), 0, [side * 0.43, 2.61, -0.005], [0, 0, side * -0.2], [1.05, 1.15, 1.02], true);
        });

        // Layer 7: Neck & Upper Trapezius
        [-1, 1].forEach((side) => {
            // Trapezius hood
            addMuscleMesh(7, new THREE.CapsuleGeometry(0.072, 0.22, 8, 14), 0, [side * 0.16, 2.75, -0.075], [0.22, 0, side * 0.72], [1.0, 1.0, 0.85]);
            // Sternocleidomastoid V-straps
            addMuscleMesh(7, new THREE.CapsuleGeometry(0.028, 0.2, 8, 10), 1, [side * 0.058, 2.83, 0.045], [-0.25, 0, side * -0.24], [0.9, 1.0, 0.9]);
        });
    }

    /* -------------------------------------------------------------------------
       8 Glowing 3D Pain-Zone Hotspots
       ------------------------------------------------------------------------- */
    function buildPainHotspots() {
        hotspotGroup = new THREE.Group();
        bodyRoot.add(hotspotGroup);

        Object.values(ZONES).forEach((zone) => {
            const markerGroup = new THREE.Group();
            markerGroup.position.set(...zone.position);

            // Glowing inner orb
            const coreGeo = new THREE.SphereGeometry(0.042, 16, 14);
            const coreMat = new THREE.MeshBasicMaterial({ color: 0x26e8b5 });
            const core = new THREE.Mesh(coreGeo, coreMat);
            markerGroup.add(core);

            // Pulsing outer halo ring
            const haloGeo = new THREE.RingGeometry(0.058, 0.088, 32);
            const haloMat = new THREE.MeshBasicMaterial({
                color: 0x26e8b5,
                transparent: true,
                opacity: 0.72,
                side: THREE.DoubleSide,
                depthTest: false
            });
            const halo = new THREE.Mesh(haloGeo, haloMat);
            markerGroup.add(halo);

            // Larger invisible hit sphere for effortless touch/mouse raycasting
            const hitGeo = new THREE.SphereGeometry(0.145, 10, 10);
            const hitMat = new THREE.MeshBasicMaterial({ visible: false });
            const hit = new THREE.Mesh(hitGeo, hitMat);
            hit.userData.zoneId = zone.id;
            markerGroup.add(hit);

            hotspotGroup.add(markerGroup);
            hotspotMeshes.push(hit);
            hotspotVisuals[zone.id] = { group: markerGroup, core, halo, hit };
        });
    }

    function buildXRayScanner() {
        const ringGeo = new THREE.TorusGeometry(0.68, 0.008, 8, 64);
        const ringMat = new THREE.MeshBasicMaterial({
            color: 0x3ef7ca,
            transparent: true,
            opacity: 0.85
        });
        scanRing = new THREE.Mesh(ringGeo, ringMat);
        scanRing.rotation.x = Math.PI / 2;
        scanRing.position.y = 1.8;
        scanRing.visible = false;
        bodyRoot.add(scanRing);
    }

    /* -------------------------------------------------------------------------
       Muscle Build-Up & View Mode Controls
       ------------------------------------------------------------------------- */
    function applyMuscleBuildUp(level) {
        state.muscleLevel = Math.max(0, Math.min(1, level));
        const totalLayers = muscleLayers.length;

        muscleLayers.forEach((layer, idx) => {
            // Staggered bottom-to-top window for each layer
            const start = (idx / totalLayers) * 0.72;
            const end = start + 0.34;
            const localT = Math.max(0, Math.min(1, (state.muscleLevel - start) / (end - start)));
            layer.progress = localT;

            layer.meshes.forEach((mesh) => {
                const visible = localT > 0.01;
                mesh.visible = visible;
                if (!visible) return;

                const s = 0.72 + 0.28 * localT;
                const b = mesh.userData.baseScale;
                mesh.scale.set(b.x * s, b.y * s, b.z * s);

                if (state.viewMode !== 'xray') {
                    mesh.material.opacity = localT * 0.82;
                }
            });
        });

        if (dom.muscleSlider) {
            dom.muscleSlider.value = String(Math.round(state.muscleLevel * 100));
        }
        if (dom.muscleValue) {
            dom.muscleValue.textContent = `${Math.round(state.muscleLevel * 100)}%`;
        }
    }

    function animateMuscleBuildUp() {
        if (buildUpTween) {
            buildUpTween.kill();
        }
        if (state.viewMode === 'skeleton') {
            applyViewMode('muscles', false);
        }

        const proxy = { val: 0 };
        applyMuscleBuildUp(0);

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            buildUpTween = window.gsap.to(proxy, {
                val: 1,
                duration: 2.4,
                ease: 'power2.inOut',
                onUpdate: () => applyMuscleBuildUp(proxy.val)
            });
        } else {
            applyMuscleBuildUp(1);
        }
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

        // Swap bone materials
        if (skeletonGroup) {
            skeletonGroup.traverse((obj) => {
                if (obj.isMesh && obj.userData.isBone) {
                    obj.material = isXray ? xrayBoneMat : obj.userData.baseMat;
                }
            });
        }

        // Swap muscle materials
        muscleLayers.forEach((layer) => {
            layer.meshes.forEach((mesh) => {
                mesh.material = isXray ? xrayMuscleMat : mesh.userData.baseMat;
            });
        });

        if (animateSlider) {
            const targetLevel = mode === 'skeleton' ? 0 : mode === 'muscles' ? 1 : 0.65;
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

    /* -------------------------------------------------------------------------
       Camera Glide & Hotspot Highlighting
       ------------------------------------------------------------------------- */
    function focusCameraOnZone(zoneId) {
        const zone = ZONES[zoneId];
        if (!zone || !camera || !controls) return;

        if (typeof window.gsap !== 'undefined' && !state.reducedMotion) {
            window.gsap.to(camera.position, {
                x: zone.cameraPos[0],
                y: zone.cameraPos[1],
                z: zone.cameraPos[2],
                duration: 0.95,
                ease: 'power3.out'
            });
            window.gsap.to(controls.target, {
                x: zone.cameraTarget[0],
                y: zone.cameraTarget[1],
                z: zone.cameraTarget[2],
                duration: 0.95,
                ease: 'power3.out',
                onUpdate: () => controls.update()
            });
        } else {
            camera.position.set(...zone.cameraPos);
            controls.target.set(...zone.cameraTarget);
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

    function highlightHotspot(activeId) {
        Object.entries(hotspotVisuals).forEach(([id, vis]) => {
            const isSelected = id === activeId;
            const colorHex = isSelected ? 0xd94e34 : 0x26e8b5;
            vis.core.material.color.setHex(colorHex);
            vis.halo.material.color.setHex(colorHex);
            vis.core.scale.setScalar(isSelected ? 1.38 : 1.0);
        });
    }

    /* -------------------------------------------------------------------------
       Canvas Raycasting & Tooltip Positioning
       ------------------------------------------------------------------------- */
    function bindCanvasInteractions() {
        const el = renderer.domElement;
        let pointerDownPos = { x: 0, y: 0 };

        el.addEventListener('pointerdown', (e) => {
            pointerDownPos = { x: e.clientX, y: e.clientY };
        });

        el.addEventListener('pointermove', (e) => {
            const rect = el.getBoundingClientRect();
            pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
            pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

            raycaster.setFromCamera(pointer, camera);
            const hits = raycaster.intersectObjects(hotspotMeshes, false);

            if (hits.length > 0) {
                const zId = hits[0].object.userData.zoneId;
                hoveredZoneId = zId;
                el.style.cursor = 'pointer';
                showTooltipForZone(zId, e.clientX - rect.left, e.clientY - rect.top);
            } else {
                hoveredZoneId = null;
                el.style.cursor = 'grab';
                hideTooltip();
            }
        });

        el.addEventListener('pointerleave', () => {
            hoveredZoneId = null;
            hideTooltip();
        });

        el.addEventListener('pointerup', (e) => {
            const dx = e.clientX - pointerDownPos.x;
            const dy = e.clientY - pointerDownPos.y;
            // Ignore orbit drags
            if (Math.hypot(dx, dy) > 7) return;

            const rect = el.getBoundingClientRect();
            pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
            pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

            raycaster.setFromCamera(pointer, camera);
            const hits = raycaster.intersectObjects(hotspotMeshes, false);
            if (hits.length > 0) {
                const zId = hits[0].object.userData.zoneId;
                selectZone(zId, true);
            }
        });
    }

    function showTooltipForZone(zoneId, x, y) {
        if (!dom.tooltip) return;
        const zone = ZONES[zoneId];
        if (!zone) return;

        dom.tooltip.innerHTML = '';
        const title = document.createElement('strong');
        title.textContent = zone.label;
        const spec = document.createElement('span');
        spec.textContent = `Spécialité : ${zone.primarySpecialty}`;
        dom.tooltip.appendChild(title);
        dom.tooltip.appendChild(spec);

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

    /* -------------------------------------------------------------------------
       Render Loop (Living Breathing + Pulsing Hotspots + X-Ray Sweep)
       ------------------------------------------------------------------------- */
    function animateLoop() {
        requestAnimationFrame(animateLoop);
        const t = clock ? clock.getElapsedTime() : 0;

        if (controls) {
            controls.update();
        }

        // Subtle living breathing motion
        if (!state.reducedMotion && bodyRoot) {
            const breath = Math.sin(t * 1.45);
            breathingParts.forEach((p) => {
                p.mesh.position.y = p.baseY + breath * p.amp;
                if (p.mesh.userData && p.mesh.userData.baseScale) {
                    const s = 0.72 + 0.28 * (muscleLayers[p.mesh.userData.layerIndex]?.progress || 0);
                    p.mesh.scale.z = p.baseScaleZ * s * (1 + breath * 0.028);
                }
            });
            bodyRoot.rotation.y = Math.sin(t * 0.28) * 0.035;
        }

        // Keep hotspot halos facing camera + gentle pulse
        Object.entries(hotspotVisuals).forEach(([id, vis], idx) => {
            vis.halo.lookAt(camera.position);
            if (!state.reducedMotion) {
                const isSelected = id === state.selectedZone;
                const speed = isSelected ? 4.2 : 2.5;
                const pulse = 1 + Math.sin(t * speed + idx * 0.8) * (isSelected ? 0.26 : 0.16);
                vis.halo.scale.setScalar(pulse);
                vis.halo.material.opacity = isSelected ? 0.85 : 0.55 + Math.sin(t * speed + idx) * 0.2;
            }
        });

        // X-Ray vertical bio-scan ring sweep
        if (scanRing && scanRing.visible && !state.reducedMotion) {
            scanRing.position.y = 0.25 + ((Math.sin(t * 1.15) + 1) * 0.5) * 3.05;
        }

        renderer.render(scene, camera);
    }

    /* =========================================================================
       5. Smart Triage Logic & Real Doctor API Fetch
       ========================================================================= */
    function selectZone(zoneId, glideCamera) {
        if (!ZONES[zoneId]) return;
        state.selectedZone = zoneId;
        state.selectedSymptoms.clear();

        dom.zoneChips.forEach((chip) => {
            const active = chip.dataset.zone === zoneId;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (dom.activeZonePill) {
            dom.activeZonePill.textContent = ZONES[zoneId].label;
        }

        highlightHotspot(zoneId);
        if (glideCamera) {
            focusCameraOnZone(zoneId);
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

        // Determine most specific specialty from selected symptom chips
        let recommendedSpecialty = zone.primarySpecialty;
        if (chosenSymptoms.length > 0) {
            const redFlagSym = chosenSymptoms.find((s) => s.redFlag && s.specialty);
            recommendedSpecialty = (redFlagSym || chosenSymptoms[0]).specialty || zone.primarySpecialty;
        }

        // Compute urgency tier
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
            routine: {
                label: 'Routine — Consultation programmée',
                icon: 'fa-circle-check'
            },
            soon: {
                label: 'Consulter rapidement (24–48h)',
                icon: 'fa-clock'
            },
            urgent: {
                label: 'Urgence — Appelez le 190 SAMU',
                icon: 'fa-triangle-exclamation'
            }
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

        // Update intensity badge
        if (dom.painBadge) {
            dom.painBadge.textContent = `${state.intensity} / 10`;
            dom.painBadge.classList.remove('level-mid', 'level-high');
            if (state.intensity >= 7) {
                dom.painBadge.classList.add('level-high');
            } else if (state.intensity >= 4) {
                dom.painBadge.classList.add('level-mid');
            }
        }

        // Update result card urgency styling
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

        // Fetch matching doctors only when specialty changes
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
                ? `index.php?action=doctor_profile&id=${encodeURIComponent(String(id))}`
                : `index.php?action=directory&specialty=${encodeURIComponent(specialty)}`;
            cta.innerHTML = '<i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Prendre RDV';

            card.appendChild(meta);
            card.appendChild(cta);
            dom.doctorsContainer.appendChild(card);
        });
    }

    /* =========================================================================
       6. Bind UI Controls & Boot
       ========================================================================= */
    function bindUIControls() {
        if (dom.muscleSlider) {
            dom.muscleSlider.addEventListener('input', (e) => {
                const pct = Number(e.target.value) / 100;
                if (state.viewMode === 'skeleton' && pct > 0.02) {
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

        dom.modePills.forEach((pill) => {
            pill.addEventListener('click', () => {
                applyViewMode(pill.dataset.mode, true);
            });
        });

        dom.zoneChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                selectZone(chip.dataset.zone, true);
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
    selectZone(state.selectedZone, false);
})();
