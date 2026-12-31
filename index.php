<?php

declare(strict_types=1);

/**
 * Rendezvouya — Front Controller MVC (Workshop 1 : Sessions & Sécurité PHP + Workshop 2)
 * Point d'entrée unique ?action=...
 */

// 1. DURCISSEMENT DES COOKIES DE SESSION AVANT session_start() (Workshop 1)
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

session_start();
date_default_timezone_set('Africa/Tunis');

// 2. EN-TETES HTTP DE SECURITE (Protection Clickjacking, Sniffing, XSS/CSP)
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// CSP : liste blanche des origines autorisées. unpkg = Leaflet + GSAP, jsdelivr = Three.js + GSAP, cdnjs = Font Awesome.
header('Content-Security-Policy: ' . implode('; ', [
    "default-src 'self'",
    "script-src 'self' 'wasm-unsafe-eval' https://unpkg.com https://cdn.jsdelivr.net https://challenges.cloudflare.com",
    "worker-src 'self' blob:",
    "connect-src 'self' https://cdn.jsdelivr.net http://127.0.0.1:8088 http://localhost:8088",
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://unpkg.com",
    "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com",
    "img-src 'self' data: https://*.tile.openstreetmap.org https://unpkg.com",
    'frame-src https://challenges.cloudflare.com https://maps.google.com https://www.google.com',
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self' https://checkout.flouci.com", // redirection vers le paiement Flouci
    "frame-ancestors 'none'",
]));

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FrontController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/QuestionController.php';
require_once __DIR__ . '/controllers/FacilityController.php';
require_once __DIR__ . '/controllers/MedicationController.php';
require_once __DIR__ . '/controllers/ReviewController.php';
require_once __DIR__ . '/controllers/PassportController.php';
require_once __DIR__ . '/controllers/BloodDriveController.php';
require_once __DIR__ . '/controllers/AiAssistantController.php';

$auth = new AuthController();
$front = new FrontController($auth);
$admin = new AdminController($auth);
$orderDesk = new OrderController($auth);
$questions = new QuestionController($auth);
$facilities = new FacilityController($auth);
$medications = new MedicationController($auth);
$reviews = new ReviewController($auth);
$passports = new PassportController($auth);
$aiAssistant = new AiAssistantController($auth);
$bloodDrives = new BloodDriveController();

// 3. EXPIRATION AUTOMATIQUE APRES 30 MINUTES D'INACTIVITE (1800 secondes)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $sessionLifetime) {
    $auth->logout();
    header('Location: index.php?action=login&timeout=1');
    exit;
}

// Mot de passe ou rôle modifié, ou compte supprimé : les sessions déjà ouvertes sont fermées
if ($auth->isAuthenticated() && !$auth->isSessionCurrent()) {
    $auth->logout();
    header('Location: index.php?action=login&changed=1');
    exit;
}

if ($auth->isAuthenticated()) {
    $_SESSION['last_activity'] = time();
}

$csrfToken = $auth->getCsrfToken();
$cartCount = $front->getCartSummary()['count']; // nombre de produits différents

$homeForRole = static function (string $role): string {
    return match ($role) {
        'admin'     => 'admin_space',
        'doctor'    => 'doctor_space',
        'secretary' => 'secretary_space',
        'clinic'    => 'clinic_space',
        default     => 'directory',
    };
};

$defaultAction = $auth->isAuthenticated() ? $homeForRole((string) ($_SESSION['role'] ?? 'user')) : 'home';
$action = (string) ($_GET['action'] ?? $defaultAction);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// 4. VERIFICATION CSRF SYSTEMATIQUE SUR TOUTES LES REQUETES POST
$jsonBody = null;
if ($method === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!is_string($submittedToken) || $submittedToken === '') {
        $rawInput = file_get_contents('php://input');
        $decoded = is_string($rawInput) && $rawInput !== '' ? json_decode($rawInput, true) : null;
        if (is_array($decoded)) {
            $jsonBody = $decoded;
            $submittedToken = $decoded['csrf_token'] ?? null;
        }
    }
    if (!$auth->verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
        http_response_code(403);
        if (str_starts_with($action, 'api_')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Erreur de sécurité (403) : jeton CSRF invalide ou expiré. Rechargez la page et réessayez.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exit('Erreur de sécurité (403) : jeton CSRF invalide ou expiré. Rechargez la page et réessayez.');
    }
}

// Flash messages stockés temporairement en session après PRG (Post/Redirect/Get)
$flashSuccess = (string) ($_SESSION['flash_success'] ?? '');
$flashErrors = is_array($_SESSION['flash_errors'] ?? null) ? $_SESSION['flash_errors'] : [];
$flashOld = is_array($_SESSION['flash_old'] ?? null) ? $_SESSION['flash_old'] : [];
unset($_SESSION['flash_success'], $_SESSION['flash_errors'], $_SESSION['flash_old']);

// Helper pour redirection Post/Redirect/Get avec flash.
// En cas d'erreur, la saisie est gardée dans flash_old pour re-remplir le formulaire.
$redirectWithFlash = static function (string $targetUrl, array $result): void {
    if (!empty($result['success'])) {
        $_SESSION['flash_success'] = (string) ($result['message'] ?? 'Opération réussie.');
    } else {
        $_SESSION['flash_errors'] = is_array($result['errors'] ?? null) ? $result['errors'] : ['Une erreur est survenue.'];
        // Jamais de mot de passe ni de carte bancaire en session
        $_SESSION['flash_old'] = array_filter(
            $_POST,
            static fn ($value, $key): bool => is_string($value) && !preg_match('/password|card_|csrf/', (string) $key),
            ARRAY_FILTER_USE_BOTH
        );
    }
    header('Location: ' . $targetUrl);
    exit;
};

// Une action qui modifie la base n'accepte que POST (sinon retour à la page indiquée)
$requirePost = static function (string $fallbackUrl) use ($method): void {
    if ($method !== 'POST') {
        header('Location: ' . $fallbackUrl);
        exit;
    }
};

// Retour à la parapharmacie en gardant la catégorie, la recherche, le tri et la page envoyés par le formulaire
$storeUrl = static function (string $anchor = ''): string {
    $post = static fn (string $key): string => is_string($_POST[$key] ?? null) ? mb_substr(trim($_POST[$key]), 0, 100) : '';
    $filters = ['category' => (int) $post('category'), 'q' => $post('q'), 'sort' => $post('sort'), 'page' => (int) $post('page')];
    return 'index.php?' . http_build_query(['action' => 'store'] + array_filter($filters)) . $anchor;
};

// Lit un filtre texte dans l'URL (?q=...)
$getText = static fn (string $key): string => trim(is_string($_GET[$key] ?? null) ? $_GET[$key] : '');

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

// Variables communes à toutes les vues des modules Med.tn
$common = [
    'csrfToken'     => $csrfToken,
    'cartCount'     => $cartCount,
    'flashSuccess'  => $flashSuccess,
    'errors'        => $flashErrors,
    'old'           => $flashOld,
    'governorates'  => AuthController::ALLOWED_GOVERNORATES,
    'specialties'   => array_keys($front->getMedSpecialtyCatalog()),
    'currentUserId' => $currentUserId,
    'currentRole'   => (string) ($_SESSION['role'] ?? ''),
];

// Avant toute page qui montre le stock ou une commande : libère les commandes dont le délai est dépassé
if ($auth->isAuthenticated() && preg_match('/^(store|cart_|checkout|order_|user_space|admin_space|admin_order_|admin_product_|admin_user_delete)/', $action)) {
    $orderDesk->expireOrders();
}

// 5. ROUTAGE DES ACTIONS FRONT OFFICE & BACK OFFICE
switch ($action) {
    case 'home':
        $allDoctors = $front->getDoctors();
        $front->render('home', [
            'pageTitle'       => 'Rendezvouya — Prenez rendez-vous médical en ligne en Tunisie',
            'currentPage'     => 'home',
            'doctors'         => array_slice($allDoctors, 0, 6),
            'doctorCount'     => count($allDoctors),
            'doctorFilters'   => FrontController::DOCTOR_FILTERS,
            'nightDuties'     => array_slice($facilities->getDuties('Tunis', 'tonight'), 0, 3),
            'latestQuestions' => array_slice($questions->searchQuestions('', '', 'answered'), 0, 3),
            'categories'      => $medications->getCategories(),
            'isLogged'        => $auth->isAuthenticated(),
        ] + $common, 'layout');
        break;

    case 'login':
        // Page à rouvrir après la connexion (ex : profil médecin avec son motif pré-rempli)
        $next = AuthController::safeNextUrl($_POST['next'] ?? $_GET['next'] ?? '');
        if ($auth->isAuthenticated()) {
            $dest = $next ?: 'index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user'));
            header('Location: ' . $dest);
            exit;
        }
        $errors = [];
        $old = [];
        if ($method === 'POST') {
            $res = $auth->login($_POST);
            if (!empty($res['success'])) {
                $dest = $next ?: 'index.php?action=' . $homeForRole((string) ($res['role'] ?? 'user'));
                header('Location: ' . $dest);
                exit;
            }
            $errors = $res['errors'] ?? ['Identifiants invalides.'];
            $old = $res['old'] ?? [];
        }
        $auth->render('login', [
            'pageTitle'        => 'Connexion — Rendezvouya MVC',
            'currentPage'      => 'login',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'next'             => $next,
            'flashSuccess'     => $flashSuccess,
        ], 'layout');
        break;

    case 'forgot_password':
        if ($auth->isAuthenticated()) {
            $dest = 'index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user'));
            header('Location: ' . $dest);
            exit;
        }
        $errors = [];
        $old = ['email' => trim((string) ($_GET['email'] ?? ''))];
        $resetMessage = '';
        if ($method === 'POST') {
            $res = $auth->requestPasswordReset($_POST);
            if (!empty($res['success'])) {
                $resetMessage = (string) ($res['message'] ?? '');
                $old = ['email' => (string) ($res['email'] ?? '')];
            } else {
                $errors = $res['errors'] ?? [];
                $old = $res['old'] ?? [];
            }
        }
        $auth->render('forgot_password', [
            'pageTitle'        => 'Mot de passe oublié — Rendezvouya MVC',
            'currentPage'      => 'login',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'resetMessage'     => $resetMessage,
        ], 'layout');
        break;

    case 'reset_password':
        $token = trim((string) ($_POST['token'] ?? ($_GET['token'] ?? '')));
        $errors = [];
        if ($method === 'POST') {
            $res = $auth->resetPasswordWithToken($token, $_POST);
            if (!empty($res['success'])) {
                $_SESSION['flash_success'] = (string) ($res['message'] ?? 'Mot de passe mis à jour.');
                header('Location: index.php?action=login');
                exit;
            }
            $errors = $res['errors'] ?? ['Impossible de réinitialiser le mot de passe.'];
        }
        $auth->render('reset_password', [
            'pageTitle'   => 'Nouveau mot de passe — Rendezvouya',
            'currentPage' => 'login',
            'csrfToken'   => $csrfToken,
            'cartCount'   => $cartCount,
            'token'       => $token,
            'tokenValid'  => $auth->isValidResetToken($token),
            'errors'      => $errors,
        ], 'layout');
        break;

    case 'register':
        if ($auth->isAuthenticated()) {
            header('Location: index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user')));
            exit;
        }
        $errors = [];
        $old = [];
        if ($method === 'POST') {
            $res = $auth->register($_POST);
            if (!empty($res['success'])) {
                header('Location: index.php?action=login&registered=1');
                exit;
            }
            $errors = $res['errors'] ?? [];
            $old = $res['old'] ?? [];
        }
        $auth->render('register', [
            'pageTitle'        => 'Inscription Sécurisée — Rendezvouya MVC',
            'currentPage'      => 'register',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'governorates'     => AuthController::ALLOWED_GOVERNORATES,
        ], 'layout');
        break;

    case 'profile':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $user = $auth->findById($uid);
        if ($user === null) {
            $auth->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $front->render('profile', [
            'pageTitle'    => 'Mon Profil — Rendezvouya',
            'currentPage'  => 'profile',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'user'         => $user,
            'certificates' => $user->getRole() === 'doctor' ? $auth->getDoctorCertificates($uid) : [],
            'tariffInfo'   => $user->getRole() === 'doctor' ? AuthController::getRegulatedConsultationFee($user->getSpecialty()) : null,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'specialties'  => array_keys($front->getMedSpecialtyCatalog()),
            'doctorTitles' => AuthController::ALLOWED_DOCTOR_TITLES,
            'cnamModes'    => AuthController::ALLOWED_CNAM_MODES,
            'services'     => $user->getRole() === 'doctor' ? $front->getDoctorById($uid) : null,
            'sessionMinutes' => intdiv($sessionLifetime, 60),
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
            'old'          => $flashOld,
        ], 'layout');
        break;

    case 'update_services':
        $auth->requireRole('doctor');
        $requirePost('index.php?action=profile');
        $redirectWithFlash('index.php?action=profile', $front->saveDoctorServices($currentUserId, $_POST));
        break;

    case 'update_profile':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $auth->updateUserProfile((int) $_SESSION['user_id'], $_POST, $_FILES);
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'add_certificate':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->addDoctorCertificate((int) $_SESSION['user_id'], $_POST, $_FILES);
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'delete_certificate':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->deleteDoctorCertificate((int) $_SESSION['user_id'], (int) ($_POST['certificate_id'] ?? 0));
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'doctor_slots':
        header('Content-Type: application/json; charset=UTF-8');
        $docId = (int) ($_GET['doctor_id'] ?? 0);
        $date = trim((string) ($_GET['date'] ?? date('Y-m-d', strtotime('+1 day'))));
        $doc = $auth->findById($docId);
        if ($doc === null || $doc->getRole() !== 'doctor') {
            echo json_encode(['error' => 'Médecin introuvable', 'slots' => []]);
            exit;
        }
        echo json_encode($front->getDoctorScheduleSlots($docId, $doc->getSpecialty(), $date));
        exit;

    case 'user_profile':
        $targetId = (int) ($_GET['id'] ?? 0);
        $profileUser = $targetId > 0 ? $auth->findById($targetId) : null;
        if ($profileUser === null) {
            $redirectWithFlash('index.php?action=home', ['errors' => ['Profil utilisateur introuvable.']]);
        }
        $isSelf = $currentUserId > 0 && $currentUserId === $profileUser->getId();
        $canSeePrivate = $isSelf || $auth->hasRole('admin') || $auth->hasRole('doctor');
        $employerDoctor = $profileUser->getEmployerDoctorId()
            ? $auth->findById((int) $profileUser->getEmployerDoctorId())
            : null;
        $publicPosts = array_values(array_filter(
            $questions->searchQuestions('', '', '', $profileUser->getId()),
            static fn (QuestionModel $q): bool => !$q->isAnonymous() && in_array($q->getStatus(), ['published', 'answered', 'closed'], true)
        ));
        $front->render('user_profile', [
            'pageTitle'      => $profileUser->getDisplayName() . ' — Profil Rendezvouya',
            'currentPage'    => 'profile',
            'profileUser'    => $profileUser,
            'employerDoctor' => $employerDoctor,
            'publicPosts'    => $publicPosts,
            'canSeePrivate'  => $canSeePrivate,
            'isSelf'         => $isSelf,
        ] + $common, 'layout');
        break;

    case 'doctor_profile':
        $docId = (int) ($_GET['id'] ?? 0);
        $doctor = $front->getDoctorById($docId);
        if ($doctor === null) {
            header('Location: index.php?action=directory');
            exit;
        }
        // Rendez-vous terminé avec ce médecin et pas encore noté : affiche « Donner mon avis »
        $reviewableHere = array_filter(
            $reviews->getReviewableAppointments($currentUserId),
            static fn (AppointmentModel $rdv): bool => $rdv->getDoctorId() === $docId
        );
        $front->render('doctor_profile', [
            'pageTitle'    => $doctor->getDisplayName() . ' — Profil Médecin Rendezvouya',
            'currentPage'  => 'directory',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'doctor'       => $doctor,
            'certificates' => $auth->getDoctorCertificates($doctor->getId()),
            'tariffInfo'   => AuthController::getRegulatedConsultationFee($doctor->getSpecialty()),
            'reviews'      => $reviews->getDoctorReviews($docId),
            'isFavorite'   => in_array($docId, $reviews->getFavoriteIds($currentUserId), true),
            'reviewableRdv' => reset($reviewableHere) ?: null,
            'answeredQuestions' => $questions->getQuestionsAnsweredBy($docId),
            // Motif transmis par le triage 3D (body-map-3d.js), limité comme le champ du formulaire
            'prefillReason' => mb_substr($getText('prefill_reason'), 0, 150),
        ] + $common, 'layout');
        break;

    case 'logout':
        if ($method === 'POST') {
            $auth->logout();
            header('Location: index.php?action=login&logout=1');
            exit;
        }
        header('Location: index.php?action=login');
        break;

    // --- MODULE 1 : FICHE MEDICALE & HISTORIQUE ---
    case 'user_space':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $user = $auth->findById($uid);
        if ($user === null) {
            $auth->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $tab = $getText('tab');
        if (!in_array($tab, ['rdv', 'fiche', 'commandes', 'favoris', 'questions', 'avis'], true)) {
            $tab = 'rdv';
        }
        $front->render('user_space', [
            'tab'          => $tab,
            'pageTitle'    => 'Ma Fiche Santé — Rendezvouya',
            'currentPage'  => 'user_space',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'user'         => $user,
            'history'      => $auth->getUserHistory($uid),
            'appointments'  => $front->getUserAppointments($uid, 'user'),
            'calendarMonth' => preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m'),
            'orderPager'   => $orderDesk->getOrderPage($uid, (int) $getText('orders_page')),
            'bloodGroups'  => AuthController::ALLOWED_BLOOD_GROUPS,
            'favorites'    => $reviews->getFavoriteDoctors($uid),
            'myReviews'    => $reviews->getPatientReviews($uid),
            'reviewable'   => $reviews->getReviewableAppointments($uid),
            'myQuestions'  => $questions->searchQuestions('', '', '', $uid),
        ] + $common, 'layout');
        break;

    case 'update_fiche':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $auth->updatePatientFiche((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=user_space&tab=fiche', $res);
        }
        header('Location: index.php?action=user_space&tab=fiche');
        break;

    // --- MODULE 2 : PROFILS MED.TN SIMPLIFIES & PRISE DE RDV ---
    // Consultation libre : la connexion n'est demandée qu'au moment de réserver (book_rdv).
    case 'specialties':
        $allDoctors = $front->getDoctors();
        $specialtyCounts = [];
        foreach ($allDoctors as $doc) {
            $sp = $doc->getSpecialty() ?: 'Médecine Générale';
            $specialtyCounts[$sp] = ($specialtyCounts[$sp] ?? 0) + 1;
        }
        $front->render('specialties', [
            'pageTitle'        => 'Toutes les spécialités médicales — Rendezvouya',
            'currentPage'      => 'directory',
            'specialtyCatalog' => $front->getMedSpecialtyCatalog(),
            'specialtyCounts'  => $specialtyCounts,
            'specialtyQuery'   => $getText('q'),
        ] + $common, 'layout');
        break;

    case 'directory':
        $spec = $getText('specialty');
        $gov = $getText('governorate');
        $q = $getText('q');
        $uid = $currentUserId;
        // Filtres cochés dans l'URL (?cnam=1&home_visit=1), limités à la liste autorisée
        $activeFilters = array_values(array_filter(
            array_keys(FrontController::DOCTOR_FILTERS),
            static fn (string $key): bool => $getText($key) === '1'
        ));
        // Position GPS utilisateur (depuis ?lat=&lng= ou session, défaut Tunis)
        if (isset($_GET['lat'], $_GET['lng']) && is_numeric($_GET['lat']) && is_numeric($_GET['lng'])) {
            $gLat = (float) $_GET['lat'];
            $gLng = (float) $_GET['lng'];
            if ($gLat >= -90 && $gLat <= 90 && $gLng >= -180 && $gLng <= 180) {
                $_SESSION['user_lat'] = $gLat;
                $_SESSION['user_lng'] = $gLng;
            }
        }
        $hasGps = isset($_SESSION['user_lat'], $_SESSION['user_lng']);
        $userLat = $hasGps ? (float) $_SESSION['user_lat'] : 36.8065;
        $userLng = $hasGps ? (float) $_SESSION['user_lng'] : 10.1815;

        $userAppointments = $front->getUserAppointments($uid, (string) ($_SESSION['role'] ?? 'user'));
        $upcomingCount = 0;
        foreach ($userAppointments as $a) {
            if ($a->getStatus() !== 'cancelled' && $a->getAppointmentDate() >= date('Y-m-d')) {
                $upcomingCount++;
            }
        }

        $front->render('directory', [
            'pageTitle'     => 'Annuaire Médecins & RDV — Rendezvouya',
            'currentPage'   => 'directory',
            'csrfToken'     => $csrfToken,
            'cartCount'     => $cartCount,
            'doctors'       => $front->getDoctors($spec, $gov, $q, $userLat, $userLng, $activeFilters),
            'doctorFilters' => FrontController::DOCTOR_FILTERS,
            'activeFilters' => $activeFilters,
            'favoriteIds'   => $reviews->getFavoriteIds($uid),
            'isLogged'      => $auth->isAuthenticated(),
            'catalog'       => $front->getMedSpecialtyCatalog(),
            'filterSpec'    => $spec,
            'filterGov'     => $gov,
            'filterQuery'   => $q,
            'userLat'       => $userLat,
            'userLng'       => $userLng,
            'hasGps'        => $hasGps,
            'governorates'  => AuthController::ALLOWED_GOVERNORATES,
            'upcomingCount' => $upcomingCount,
            'userName'      => (string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? '')),
            'userRole'      => (string) ($_SESSION['role'] ?? 'user'),
            'flashSuccess'  => $flashSuccess,
            'errors'        => $flashErrors,
            'old'           => $flashOld,
        ], 'layout');
        break;

    case 'book_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->bookAppointment((int) $_SESSION['user_id'], $_POST);
            // En cas d'erreur, retour au formulaire d'origine (profil du médecin ou annuaire)
            $formUrl = ($_POST['back'] ?? '') === 'profile'
                ? 'index.php?action=doctor_profile&id=' . (int) ($_POST['doctor_id'] ?? 0)
                : 'index.php?action=directory';
            $redirectWithFlash(!empty($res['success']) ? 'index.php?action=user_space' : $formUrl, $res);
        }
        header('Location: index.php?action=directory');
        break;

    // Télécharge le rendez-vous au format .ics (Google Agenda, Apple Calendrier, Outlook)
    case 'appointment_ics':
        $auth->requireAuth();
        $rdv = $front->findAppointmentForUser((int) $getText('id'), $currentUserId, $auth->hasRole('admin'));
        $rdvDoctor = $rdv !== null ? $auth->findById($rdv->getDoctorId()) : null;
        if ($rdv === null || $rdvDoctor === null) {
            http_response_code(404);
            exit('Rendez-vous introuvable ou non autorisé (404).');
        }
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $rdv->getReference() . '.ics"');
        header('Cache-Control: private, no-store');
        echo FrontController::buildAppointmentIcs($rdv, $rdvDoctor);
        exit;

    // Récapitulatif A4 imprimable : réservé au patient, au médecin du rendez-vous et à l'admin.
    // Même réponse 403 si le numéro n'existe pas : on ne révèle pas quels rendez-vous existent.
    case 'consultation_summary':
        $auth->requireAuth();
        $rdv = $front->findAppointmentForUser((int) $getText('id'), $currentUserId, $auth->hasRole('admin'));
        $rdvDoctor = $rdv !== null ? $auth->findById($rdv->getDoctorId()) : null;
        if ($rdv === null || $rdvDoctor === null) {
            http_response_code(403);
            exit('Accès refusé (403) : ce récapitulatif est réservé au patient et au médecin du rendez-vous.');
        }
        header('Cache-Control: private, no-store');
        $front->render('consultation_summary', [
            'pageTitle'   => 'Récapitulatif ' . $rdv->getReference() . ' — Rendezvouya',
            'currentPage' => 'user_space',
            'rdv'         => $rdv,
            'doctor'      => $rdvDoctor,
            'verifyUrl'   => app_base_url() . '/index.php?action=consultation_summary&id=' . $rdv->getId(),
            'backUrl'     => 'index.php?action=' . ($rdv->getPatientId() === $currentUserId ? 'user_space' : $homeForRole((string) $_SESSION['role'])),
        ] + $common, 'layout');
        break;

    case 'reschedule_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->rescheduleAppointment((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=user_space', $res);
        }
        header('Location: index.php?action=user_space');
        break;

    case 'cancel_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->cancelAppointment((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=user_space', $res);
        }
        header('Location: index.php?action=user_space');
        break;

    // --- MODULE 3 : CLINIQUES / OFFRES / CANDIDATURES ---
    case 'offers':
        $auth->requireAuth();
        $gov = trim((string) ($_GET['governorate'] ?? ''));
        $front->render('offers', [
            'pageTitle'    => 'Offres Cliniques & Candidatures — Rendezvouya',
            'currentPage'  => 'offers',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'offers'       => $front->getClinicOffers($gov),
            'candidatures' => $front->getUserCandidatures((int) $_SESSION['user_id']),
            'old'          => $flashOld,
            'filterGov'    => $gov,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    // Modifier / supprimer une offre : page commune à l'admin, à la clinique et au médecin
    case 'offer_edit':
    case 'offer_update':
    case 'offer_delete':
        $auth->requireAuth();
        $actor = $auth->findById((int) $_SESSION['user_id']);
        $offersUrl = match ($actor->getRole()) {
            'admin'  => 'index.php?action=admin_space&tab=clinics',
            'clinic' => 'index.php?action=clinic_space',
            'doctor' => 'index.php?action=doctor_space&tab=secretary',
            default  => 'index.php?action=offers',
        };
        if ($action !== 'offer_edit') {
            if ($method !== 'POST') {
                header('Location: ' . $offersUrl);
                exit;
            }
            $offerId = (int) ($_POST['offer_id'] ?? 0);
            if ($action === 'offer_delete') {
                $redirectWithFlash($offersUrl, $front->deleteOffer($offerId, $actor));
            }
            $res = $front->updateOffer($offerId, $actor, $_POST);
            $redirectWithFlash($res['success'] ? $offersUrl : 'index.php?action=offer_edit&id=' . $offerId, $res);
        }

        $offer = $front->findManageableOffer((int) $getText('id'), $actor);
        if ($offer === null) {
            $redirectWithFlash($offersUrl, ['errors' => $flashErrors ?: ['Offre introuvable ou non autorisée.']]);
        }
        $front->render('offer_form', [
            'pageTitle'   => 'Modifier une offre — Rendezvouya',
            'pageHeading' => 'Modifier une offre',
            'currentPage' => 'offers',
            'activeTab'   => 'clinics',
            'offer'       => $offer,
            'backUrl'     => $offersUrl,
        ] + $common, $actor->getRole() === 'admin' ? 'layout_admin' : 'layout');
        break;

    case 'candidature_delete':
        $auth->requireAuth();
        $actor = $auth->findById((int) $_SESSION['user_id']);
        $backUrl = $actor->getRole() === 'admin' ? 'index.php?action=admin_space&tab=clinics' : 'index.php?action=offers';
        if ($method === 'POST') {
            $redirectWithFlash($backUrl, $front->deleteCandidature((int) ($_POST['candidature_id'] ?? 0), $actor));
        }
        header('Location: ' . $backUrl);
        break;

    case 'apply_offer':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->submitCandidature((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=offers', $res);
        }
        header('Location: index.php?action=offers');
        break;

    // --- MODULES 4 & 5 : PARAPHARMACIE / PANIER / PAIEMENT ---
    case 'store':
        $auth->requireAuth();
        $catId = (int) ($_GET['category'] ?? 0);
        $storeSearch = mb_substr($getText('q'), 0, 100);
        $storeSort = isset(FrontController::PRODUCT_SORTS[$getText('sort')]) ? $getText('sort') : '';
        $front->render('store', [
            'pageTitle'        => 'Parapharmacie & Paiement — Rendezvouya',
            'currentPage'      => 'store',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'categories'       => $front->getCategories(),
            'pager'            => $front->getProductPage($catId, $storeSearch, $storeSort, (int) $getText('page')),
            'selectedCategory' => $catId,
            'search'           => $storeSearch,
            'sort'             => $storeSort,
            'cartNotices'      => $front->refreshCart(),
            'cart'             => $front->getCartSummary(),
            'orderPager'       => $orderDesk->getOrderPage($currentUserId, (int) $getText('orders_page')),
            'pharmacies'       => $facilities->searchFacilities('pharmacy', '', '', []),
            'user'             => $auth->findById((int) $_SESSION['user_id']),
            'old'              => $flashOld,
            'governorates'     => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess'     => $flashSuccess,
            'errors'           => $flashErrors,
        ], 'layout');
        break;

    case 'cart_add':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->addToCart((int) ($_POST['product_id'] ?? 0), (int) ($_POST['qty'] ?? 1));
            $redirectWithFlash($storeUrl(), $res);
        }
        header('Location: index.php?action=store');
        break;

    case 'cart_update':
        $auth->requireAuth();
        $requirePost('index.php?action=store');
        $redirectWithFlash($storeUrl('#panier'), $front->updateCartQty((int) ($_POST['product_id'] ?? 0), (int) ($_POST['qty'] ?? 0)));
        break;

    case 'cart_remove':
        $auth->requireAuth();
        if ($method === 'POST') {
            $front->removeFromCart((int) ($_POST['product_id'] ?? 0));
            $_SESSION['flash_success'] = 'Article retiré du panier.';
        }
        header('Location: ' . $storeUrl('#panier'));
        break;

    case 'checkout':
        $auth->requireAuth();
        $requirePost('index.php?action=store');
        $res = $front->checkoutOrder((int) $_SESSION['user_id'], $_POST);
        $placed = !empty($res['success']) ? $orderDesk->findOrder($res['order_id']) : null;
        if ($placed?->getPaymentMethod() === 'flouci' && $placed->getStatus() === 'pending') {
            $payment = $orderDesk->startPayment($placed->getId());
            if ($payment['success']) {
                header('Location: ' . $payment['redirect']);
                exit;
            }
            $res = $payment;
        }
        $redirectWithFlash(!empty($res['success']) ? 'index.php?action=order_receipt&id=' . $res['order_id'] : 'index.php?action=store#panier', $res);
        break;

    // Retour de la page Flouci (paiement réussi ou non) : le résultat est demandé à Flouci, jamais lu dans l'adresse
    case 'flouci_return':
        $auth->requireAuth();
        $order = $front->findOrderForUser((int) $getText('id'), $currentUserId, false);
        if ($order === null) {
            http_response_code(403);
            exit('Accès refusé (403) : cette commande n\'est pas la vôtre.');
        }
        $redirectWithFlash('index.php?action=order_receipt&id=' . $order->getId(), $orderDesk->finishPayment($order));
        break;

    // Appelé par le serveur de Flouci, sans connexion : voir OrderController::receiveWebhook()
    case 'flouci_webhook':
        $orderDesk->receiveWebhook($getText('payment_id'));
        http_response_code(204);
        break;

    case 'order_cancel':
        $auth->requireAuth();
        $requirePost('index.php?action=user_space&tab=commandes');
        $res = $orderDesk->cancelOwnOrder((int) ($_POST['order_id'] ?? 0), $currentUserId);
        $redirectWithFlash('index.php?action=user_space&tab=commandes', $res);
        break;

    // Etape 3 : reçu A4 imprimable, réservé au client et à l'admin.
    // Même réponse 403 si le numéro n'existe pas : on ne révèle pas quelles commandes existent.
    case 'order_receipt':
        $auth->requireAuth();
        $order = $front->findOrderForUser((int) $getText('id'), $currentUserId, $auth->hasRole('admin'));
        if ($order === null) {
            http_response_code(403);
            exit('Accès refusé (403) : ce reçu est réservé au client de la commande.');
        }
        header('Cache-Control: private, no-store');
        $front->render('order_receipt', [
            'pageTitle'   => 'Reçu ' . $order->getReference() . ' — Rendezvouya',
            'currentPage' => 'store',
            'order'       => $order,
            'lines'       => $front->getOrderLines($order->getId()),
            'verifyUrl'   => app_base_url() . '/index.php?action=order_receipt&id=' . $order->getId(),
        ] + $common, 'layout');
        break;

    // --- MODULE 6 : CHAT IA ORIENTATION SYMPTOMES + SECRETAIRE IA ---
    case 'assistant':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $aiResult = null;
        $errors = $flashErrors;
        if ($method === 'POST') {
            $res = $front->analyzeSymptomsAndOrient($uid, $_POST);
            if (!empty($res['success'])) {
                $aiResult = $res;
            } else {
                $errors = $res['errors'] ?? [];
            }
        }
        $front->render('assistant', [
            'pageTitle'           => 'Assistant Symptômes IA & Secrétaire — Rendezvouya',
            'currentPage'         => 'assistant',
            'csrfToken'           => $csrfToken,
            'cartCount'           => $cartCount,
            'aiResult'            => $aiResult,
            'recentConsultations' => $front->getRecentAiConsultations($uid),
            'old'                 => $_POST,
            'errors'              => $errors,
        ], 'layout');
        break;

    // --- BACK OFFICE STRICTEMENT RESERVE AU ROLE 'admin' ---
    case 'admin_cert_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->addDoctorCertificate((int) ($_POST['doctor_id'] ?? 0), $_POST, $_FILES);
            $redirectWithFlash('index.php?action=admin_space&tab=certificates', $res);
        }
        header('Location: index.php?action=admin_space&tab=certificates');
        break;

    case 'admin_cert_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCertificate((int) ($_POST['certificate_id'] ?? 0), $_POST);
            $redirectWithFlash($res['success'] ? 'index.php?action=admin_space&tab=certificates' : 'index.php?action=admin_space&tab=certificates&edit_cert=' . (int) ($_POST['certificate_id'] ?? 0), $res);
        }
        header('Location: index.php?action=admin_space&tab=certificates');
        break;

    case 'admin_cert_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->deleteDoctorCertificate((int) ($_POST['doctor_id'] ?? 0), (int) ($_POST['certificate_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=certificates', $res);
        }
        header('Location: index.php?action=admin_space&tab=certificates');
        break;

    case 'admin_space':
        $auth->requireRole('admin');
        $tab = trim((string) ($_GET['tab'] ?? 'users'));
        if (!in_array($tab, ['analytics', 'users', 'certificates', 'rdv', 'clinics', 'store'], true)) {
            $tab = 'users';
        }
        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = trim((string) ($_GET['role_filter'] ?? ''));
        $dashboard = $admin->getDashboardData($search, $roleFilter);
        $productSearch = mb_substr($getText('product_q'), 0, 100);
        $orderSearch = mb_substr($getText('order_q'), 0, 100);
        $orderStatus = isset(FrontController::ORDER_STATUSES[$getText('order_status')]) ? $getText('order_status') : '';
        $dashboard['analytics']['night_pharmacies'] = count($facilities->getDuties('', 'tonight'));

        $admin->render('admin_space', [
            'pageTitle'    => 'Back Office Administration — Rendezvouya',
            'pageHeading'  => 'Gestion Utilisateurs, Rôles & Supervision Modules',
            'activeTab'    => $tab,
            'csrfToken'    => $csrfToken,
            'search'       => $search,
            'roleFilter'   => $roleFilter,
            'productSearch' => $productSearch,
            'productPager' => $tab === 'store' ? $front->getProductPage(0, $productSearch, 'newest', (int) $getText('product_page')) : null,
            'orderSearch'  => $orderSearch,
            'orderStatus'  => $orderStatus,
            'orderPager'   => $tab === 'store' ? $orderDesk->getOrderPage(null, (int) $getText('order_page'), $orderSearch, $orderStatus) : null,
            'editOrder'    => $tab === 'store' ? $orderDesk->findOrder((int) $getText('edit_order')) : null,
            'old'          => $flashOld,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ] + $dashboard, 'layout_admin');
        break;

    case 'admin_export_csv':
        $auth->requireRole('admin');
        $dataset = $getText('dataset');
        if (!isset(AdminController::CSV_EXPORTS[$dataset])) {
            $redirectWithFlash('index.php?action=admin_space&tab=analytics', ['errors' => ['Export inconnu.']]);
        }
        $admin->streamCsv($dataset, $currentUserId);
        exit;

    case 'admin_user_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->createUserByAdmin($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_user_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->updateUserByAdmin($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_user_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->deleteUserByAdmin((int) ($_POST['user_id'] ?? 0), (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_rdv_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $front->bookAppointmentByAdmin((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_rdv_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $front->updateAppointmentByAdmin((int) ($_POST['appointment_id'] ?? 0), $currentUserId, $_POST);
            $redirectWithFlash($res['success'] ? 'index.php?action=admin_space&tab=rdv' : 'index.php?action=admin_space&tab=rdv&edit_rdv=' . (int) ($_POST['appointment_id'] ?? 0), $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_rdv_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteAppointment((int) ($_POST['appointment_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_category_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createCategory($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_product_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateProduct($_POST, $_FILES);
            $redirectWithFlash($res['success'] ? 'index.php?action=admin_space&tab=store' : 'index.php?action=admin_space&tab=store&edit_product=' . (int) ($_POST['product_id'] ?? 0), $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_rdv_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $front->updateAppointmentStatus((int) ($_POST['appointment_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_offer_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createClinicOffer($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_candidature_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->findById((int) ($_POST['user_id'] ?? 0)) === null
                ? ['success' => false, 'errors' => ['Choisissez le compte du candidat.']]
                : $front->submitCandidature((int) $_POST['user_id'], $_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_candidature_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCandidature((int) ($_POST['candidature_id'] ?? 0), $_POST);
            $redirectWithFlash($res['success'] ? 'index.php?action=admin_space&tab=clinics' : 'index.php?action=admin_space&tab=clinics&edit_cand=' . (int) ($_POST['candidature_id'] ?? 0), $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_candidature_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCandidatureStatus((int) ($_POST['candidature_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_category_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCategory((int) ($_POST['category_id'] ?? 0), $_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_category_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteCategory((int) ($_POST['category_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_product_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createProduct($_POST, $_FILES);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_product_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteProduct((int) ($_POST['product_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_order_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createOrder($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_order_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateOrder((int) ($_POST['order_id'] ?? 0), $_POST);
            $redirectWithFlash($res['success'] ? 'index.php?action=admin_space&tab=store' : 'index.php?action=admin_space&tab=store&edit_order=' . (int) ($_POST['order_id'] ?? 0), $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_order_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $orderDesk->deleteOrder((int) ($_POST['order_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_order_pickup':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_space&tab=store');
        $res = $orderDesk->confirmPickup((int) ($_POST['order_id'] ?? 0), is_string($_POST['pickup_code'] ?? null) ? $_POST['pickup_code'] : '');
        $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        break;

    case 'admin_order_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $orderDesk->updateOrderStatus((int) ($_POST['order_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    // --- ESPACE MEDECIN : AGENDA, SECRETAIRE & FICHES PATIENTS ---
    case 'doctor_space':
        $auth->requireRole('doctor');
        $uid = (int) $_SESSION['user_id'];
        $doctor = $auth->findById($uid);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m');
        $tab = (string) ($_GET['tab'] ?? 'agenda');
        if (!in_array($tab, ['agenda', 'fiches', 'secretary'], true)) {
            $tab = 'agenda';
        }
        $ficheSearch = trim((string) ($_GET['fq'] ?? ''));
        $selectedFicheId = (int) ($_GET['fiche_id'] ?? 0);
        $secRecruit = $front->getDoctorSecretaryRecruitment($doctor);

        $front->render('doctor_space', [
            'pageTitle'             => 'Mon Cabinet Médecin — Rendezvouya',
            'currentPage'           => 'doctor_space',
            'doctorTab'             => $tab,
            'csrfToken'             => $csrfToken,
            'cartCount'             => $cartCount,
            'doctor'                => $doctor,
            'appointments'          => $front->getUserAppointments($uid, 'doctor'),
            'secretaries'           => $auth->getDoctorSecretaries($uid),
            'cabinetFiches'         => $front->getCabinetFiches($uid, $ficheSearch),
            'ficheSearch'           => $ficheSearch,
            'selectedFicheId'       => $selectedFicheId,
            'old'                   => $flashOld,
            'secretaryOffers'       => $secRecruit['offers'],
            'secretaryCandidatures' => $secRecruit['candidatures'],
            'patientsList'          => $front->getSelectablePatientsForCabinet($uid),
            'bloodGroups'           => AuthController::ALLOWED_BLOOD_GROUPS,
            'calendarMonth'         => $month,
            'flashSuccess'          => $flashSuccess,
            'errors'                => $flashErrors,
        ], 'layout');
        break;

    case 'doctor_secretary_offer_create':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $doctor = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->createSecretaryOfferByDoctor($doctor, $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_hire_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $doctor = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->hireSecretaryFromCandidature($doctor, (int) ($_POST['candidature_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_rdv_status':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->updateDoctorAppointmentStatus(
                (int) ($_POST['appointment_id'] ?? 0),
                (int) $_SESSION['user_id'],
                (string) ($_POST['status'] ?? '')
            );
            $redirectWithFlash('index.php?action=doctor_space&tab=agenda', $res);
        }
        header('Location: index.php?action=doctor_space&tab=agenda');
        break;

    case 'doctor_assign_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->assignSecretaryByDoctor((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_link_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->linkExistingSecretaryByEmail((int) $_SESSION['user_id'], (string) ($_POST['secretary_email'] ?? ''));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_remove_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->removeSecretaryByDoctor((int) $_SESSION['user_id'], (int) ($_POST['secretary_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'cabinet_save_fiche':
        $auth->requireAuth();
        if ($method !== 'POST') {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'secretary' ? 'secretary_space' : 'doctor_space&tab=fiches'));
            exit;
        }
        $role = (string) ($_SESSION['role'] ?? '');
        $uid = (int) $_SESSION['user_id'];
        if ($role === 'doctor') {
            $res = $front->saveCabinetFiche($uid, $uid, $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        } elseif ($role === 'secretary') {
            $sec = $auth->findById($uid);
            $empDocId = $sec?->getEmployerDoctorId() ?? 0;
            if ($empDocId <= 0) {
                $redirectWithFlash('index.php?action=secretary_space', ['success' => false, 'errors' => ['Aucun médecin employeur associé.']]);
            }
            $res = $front->saveCabinetFiche($empDocId, $uid, $_POST);
            $redirectWithFlash('index.php?action=secretary_space', $res);
        }
        http_response_code(403);
        exit('Accès refusé (403).');

    case 'doctor_add_ordonnance':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->addOrdonnanceEntry((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        }
        header('Location: index.php?action=doctor_space&tab=fiches');
        break;

    // --- ESPACE SECRETAIRE : AGENDA DU MEDECIN & FICHES ADMINISTRATIVES ---
    case 'secretary_space':
        $auth->requireRole('secretary');
        $uid = (int) $_SESSION['user_id'];
        $secretary = $auth->findById($uid);
        $empDocId = $secretary?->getEmployerDoctorId() ?? 0;
        $employerDoctor = $empDocId > 0 ? $auth->findById($empDocId) : null;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m');
        $front->render('secretary_space', [
            'pageTitle'      => 'Espace Secrétaire Médicale — Rendezvouya',
            'currentPage'    => 'secretary_space',
            'csrfToken'      => $csrfToken,
            'cartCount'      => $cartCount,
            'secretary'      => $secretary,
            'employerDoctor' => $employerDoctor,
            'old'            => $flashOld,
            'appointments'   => $empDocId > 0 ? $front->getUserAppointments($empDocId, 'doctor') : [],
            'cabinetFiches'  => $empDocId > 0 ? $front->getCabinetFiches($empDocId) : [],
            'patientsList'   => $empDocId > 0 ? $front->getSelectablePatientsForCabinet($empDocId) : [],
            'bloodGroups'    => AuthController::ALLOWED_BLOOD_GROUPS,
            'calendarMonth'  => $month,
            'flashSuccess'   => $flashSuccess,
            'errors'         => $flashErrors,
        ], 'layout');
        break;

    case 'secretary_rdv_status':
        $auth->requireRole('secretary');
        if ($method === 'POST') {
            $sec = $auth->findById((int) $_SESSION['user_id']);
            $empDocId = $sec?->getEmployerDoctorId() ?? 0;
            $res = $empDocId > 0
                ? $front->updateDoctorAppointmentStatus((int) ($_POST['appointment_id'] ?? 0), $empDocId, (string) ($_POST['status'] ?? ''))
                : ['success' => false, 'errors' => ['Aucun médecin associé à votre compte.']];
            $redirectWithFlash('index.php?action=secretary_space', $res);
        }
        header('Location: index.php?action=secretary_space');
        break;

    // Secrétaire IA (JSON) : chaque compte ne voit que son cabinet, l'admin voit tous les cabinets
    case 'api_secretary_ai':
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        $actor = $auth->hasAnyRole(['secretary', 'doctor', 'admin']) ? $auth->findById($currentUserId) : null;
        if ($actor === null) {
            http_response_code($auth->isAuthenticated() ? 403 : 401);
            $result = ['success' => false, 'errors' => ['Accès réservé au secrétariat, au médecin et à l\'administrateur. Reconnectez-vous.']];
        } elseif ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            $result = ['success' => false, 'errors' => ['Cette adresse n\'accepte que POST.']];
        } else {
            $payload = $jsonBody ?? json_decode((string) file_get_contents('php://input'), true);
            $result = $front->askSecretaryAi($actor, is_string($payload['question'] ?? null) ? $payload['question'] : '');
            if (!$result['success']) {
                http_response_code(422);
            }
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;

    // --- ESPACE CLINIQUE : MEDECINS, OFFRES & CANDIDATURES ---
    case 'clinic_space':
        $auth->requireRole('clinic');
        $uid = (int) $_SESSION['user_id'];
        $clinic = $auth->findById($uid);
        $dash = $front->getClinicDashboardData($clinic);
        $front->render('clinic_space', [
            'pageTitle'    => 'Espace Clinique — Rendezvouya',
            'currentPage'  => 'clinic_space',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'clinic'       => $clinic,
            'old'          => $flashOld,
            'doctors'      => $dash['doctors'],
            'offers'       => $dash['offers'],
            'candidatures' => $dash['candidatures'],
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    case 'clinic_offer_create':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->createOfferByClinic($clinic, $_POST);
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    case 'clinic_candidature_status':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->updateCandidatureStatusByClinic(
                $clinic,
                (int) ($_POST['candidature_id'] ?? 0),
                (string) ($_POST['status'] ?? '')
            );
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    // ========================================================================
    // MODULE 7 : QUESTIONS MEDICALES (questions JOIN question_answers JOIN users)
    // ========================================================================
    case 'questions':
        $showMine = $getText('mine') === '1' && $auth->isAuthenticated();
        $feedQuestions = $questions->searchQuestions($getText('specialty'), $getText('q'), $getText('state'), $showMine ? $currentUserId : 0);
        $qIds = array_map(static fn (QuestionModel $q): int => $q->getId(), $feedQuestions);
        $questions->render('questions', [
            'pageTitle'         => 'Communauté & Questions — Rendezvouya',
            'questions'         => $feedQuestions,
            'answersByQuestion' => $questions->getAnswersByQuestionIds($qIds),
            'filterSpec'        => $getText('specialty'),
            'filterQuery'       => $getText('q'),
            'filterState'       => $getText('state'),
            'showMine'          => $showMine,
        ] + $common, 'layout');
        break;

    case 'question_show':
        $question = $questions->findVisibleQuestion((int) $getText('id'), $currentUserId, $auth->hasRole('admin'));
        if ($question === null) {
            $redirectWithFlash('index.php?action=questions', ['errors' => ['Question introuvable ou pas encore publiée.']]);
        }
        $questions->render('question_show', [
            'pageTitle'   => $question->getTitle() . ' — Rendezvouya',
            'currentPage' => 'questions',
            'question'    => $question,
            'answers'     => $questions->getAnswers($question->getId()),
            'editAnswer'  => (int) $getText('edit_answer'),
        ] + $common, 'layout');
        break;

    case 'question_form':
        $auth->requireAuth();
        $editId = (int) $getText('id');
        $question = $editId > 0 ? $questions->findEditableQuestion($editId, $currentUserId) : null;
        if ($editId > 0 && $question === null) {
            $redirectWithFlash('index.php?action=questions&mine=1', ['errors' => ['Cette question ne peut plus être modifiée.']]);
        }
        $questions->render('question_form', [
            'pageTitle'   => 'Poser une question médicale — Rendezvouya',
            'currentPage' => 'questions',
            'question'    => $question,
        ] + $common, 'layout');
        break;

    case 'question_save':
        $auth->requireAuth();
        $requirePost('index.php?action=questions');
        $res = $questions->saveQuestion($_POST, $currentUserId);
        $editId = (int) ($_POST['question_id'] ?? 0);
        $fromFeed = ($_POST['redirect_to'] ?? '') === 'questions';
        $formUrl = $fromFeed ? 'index.php?action=questions' : 'index.php?action=question_form' . ($editId > 0 ? '&id=' . $editId : '');
        $redirectWithFlash(!empty($res['success']) ? 'index.php?action=questions' : $formUrl, $res);
        break;

    case 'question_delete':
        $auth->requireAuth();
        $requirePost('index.php?action=questions');
        $redirectWithFlash('index.php?action=questions', $questions->deleteQuestion((int) ($_POST['question_id'] ?? 0), $currentUserId));
        break;

    case 'answer_save':
        $auth->requireAuth();
        $requirePost('index.php?action=questions');
        $qid = (int) ($_POST['question_id'] ?? 0);
        $dest = ($_POST['redirect_to'] ?? '') === 'questions'
            ? 'index.php?action=questions#post-' . $qid
            : 'index.php?action=question_show&id=' . $qid;
        $redirectWithFlash($dest, $questions->saveAnswer($_POST, $currentUserId));
        break;

    case 'answer_delete':
        $auth->requireAuth();
        $requirePost('index.php?action=questions');
        $qid = (int) ($_POST['question_id'] ?? 0);
        $dest = ($_POST['redirect_to'] ?? '') === 'questions'
            ? 'index.php?action=questions#post-' . $qid
            : 'index.php?action=question_show&id=' . $qid;
        $redirectWithFlash($dest, $questions->deleteAnswer((int) ($_POST['answer_id'] ?? 0), $currentUserId));
        break;

    // --- Back Office ---
    case 'admin_questions':
        $auth->requireRole('admin');
        $questions->render('admin_questions', [
            'pageTitle'    => 'Questions médicales — Back Office',
            'pageHeading'  => 'Questions & réponses médicales',
            'activeTab'    => 'questions',
            'questions'    => $questions->getAllQuestions($getText('status'), $getText('q')),
            'answers'      => $questions->getAllAnswers(),
            'doctors'      => $front->getDoctors(),
            'filterStatus' => $getText('status'),
            'filterQuery'  => $getText('q'),
            'editId'       => (int) $getText('edit'),
            'editAnswerId' => (int) $getText('edit_answer'),
        ] + $common, 'layout_admin');
        break;

    case 'admin_question_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_questions');
        $res = $questions->saveQuestionByAdmin($_POST, $currentUserId);
        $editId = empty($res['success']) ? (int) ($_POST['question_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_questions' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'admin_question_status':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_questions');
        $redirectWithFlash('index.php?action=admin_questions', $questions->setQuestionStatus((int) ($_POST['question_id'] ?? 0), (string) ($_POST['status'] ?? '')));
        break;

    case 'admin_question_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_questions');
        $redirectWithFlash('index.php?action=admin_questions', $questions->deleteQuestion((int) ($_POST['question_id'] ?? 0), null));
        break;

    case 'admin_answer_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_questions');
        $res = $questions->saveAnswerByAdmin($_POST);
        $editId = empty($res['success']) ? (int) ($_POST['answer_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_questions' . ($editId > 0 ? '&edit_answer=' . $editId : ''), $res);
        break;

    case 'admin_answer_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_questions');
        $redirectWithFlash('index.php?action=admin_questions', $questions->deleteAnswer((int) ($_POST['answer_id'] ?? 0), null));
        break;

    // ========================================================================
    // MODULE 8 : PHARMACIES DE GARDE & ETABLISSEMENTS (facilities JOIN pharmacy_duties)
    // ========================================================================
    case 'pharmacies':
        $when = in_array($getText('when'), ['today', 'tonight', 'tomorrow'], true) ? $getText('when') : 'today';
        $facilities->render('pharmacies', [
            'pageTitle' => 'Pharmacies de garde et de nuit — Rendezvouya',
            'duties'    => $facilities->getDuties($getText('governorate'), $when),
            'when'      => $when,
            'filterGov' => $getText('governorate'),
        ] + $common, 'layout');
        break;

    case 'facilities':
        $activeBadges = array_values(array_filter(
            array_keys(FacilityController::BADGES),
            static fn (string $key): bool => $getText($key) === '1'
        ));
        $facilities->render('facilities', [
            'pageTitle'    => 'Cliniques, laboratoires et pharmacies — Rendezvouya',
            'facilities'   => $facilities->searchFacilities($getText('type'), $getText('governorate'), $getText('q'), $activeBadges),
            'filterType'   => $getText('type'),
            'filterGov'    => $getText('governorate'),
            'filterQuery'  => $getText('q'),
            'activeBadges' => $activeBadges,
        ] + $common, 'layout');
        break;

    // Un compte clinique gère ses propres établissements et ses gardes
    case 'my_facilities':
        $auth->requireRole('clinic');
        $facilities->render('my_facilities', [
            'pageTitle'  => 'Mes établissements — Rendezvouya',
            'facilities' => $facilities->getOwnedFacilities($currentUserId),
            'duties'     => $facilities->getUpcomingDuties($currentUserId),
            'editId'     => (int) $getText('edit'),
            'editDutyId' => (int) $getText('edit_duty'),
        ] + $common, 'layout');
        break;

    case 'facility_save':
        $auth->requireRole('clinic');
        $requirePost('index.php?action=my_facilities');
        $res = $facilities->saveFacility($_POST, $currentUserId);
        $editId = empty($res['success']) ? (int) ($_POST['facility_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=my_facilities' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'facility_delete':
        $auth->requireRole('clinic');
        $requirePost('index.php?action=my_facilities');
        $redirectWithFlash('index.php?action=my_facilities', $facilities->deleteFacility((int) ($_POST['facility_id'] ?? 0), $currentUserId));
        break;

    case 'duty_save':
        $auth->requireRole('clinic');
        $requirePost('index.php?action=my_facilities');
        $res = $facilities->saveDuty($_POST, $currentUserId);
        $editId = empty($res['success']) ? (int) ($_POST['duty_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=my_facilities' . ($editId > 0 ? '&edit_duty=' . $editId : ''), $res);
        break;

    case 'duty_delete':
        $auth->requireRole('clinic');
        $requirePost('index.php?action=my_facilities');
        $redirectWithFlash('index.php?action=my_facilities', $facilities->deleteDuty((int) ($_POST['duty_id'] ?? 0), $currentUserId));
        break;

    // --- Back Office ---
    case 'admin_facilities':
        $auth->requireRole('admin');
        $facilities->render('admin_facilities', [
            'pageTitle'   => 'Établissements & gardes — Back Office',
            'pageHeading' => 'Établissements & planning de garde',
            'activeTab'   => 'facilities',
            'facilities'  => $facilities->searchFacilities($getText('type'), $getText('governorate'), $getText('q'), []),
            'pharmacies'  => $facilities->searchFacilities('pharmacy', '', '', []),
            'duties'      => $facilities->getUpcomingDuties(null),
            'filterType'  => $getText('type'),
            'filterGov'   => $getText('governorate'),
            'filterQuery' => $getText('q'),
            'editId'      => (int) $getText('edit'),
            'editDutyId'  => (int) $getText('edit_duty'),
        ] + $common, 'layout_admin');
        break;

    case 'admin_facility_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_facilities');
        $res = $facilities->saveFacility($_POST, null);
        $editId = empty($res['success']) ? (int) ($_POST['facility_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_facilities' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'admin_facility_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_facilities');
        $redirectWithFlash('index.php?action=admin_facilities', $facilities->deleteFacility((int) ($_POST['facility_id'] ?? 0), null));
        break;

    case 'admin_duty_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_facilities');
        $res = $facilities->saveDuty($_POST, null);
        $editId = empty($res['success']) ? (int) ($_POST['duty_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_facilities' . ($editId > 0 ? '&edit_duty=' . $editId : ''), $res);
        break;

    case 'admin_duty_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_facilities');
        $redirectWithFlash('index.php?action=admin_facilities', $facilities->deleteDuty((int) ($_POST['duty_id'] ?? 0), null));
        break;

    // ========================================================================
    // MODULE 13 : DON DU SANG (blood_registrations JOIN blood_drives), sans compte
    // ========================================================================
    case 'blood_drives':
        if ($getText('close') !== '') {
            unset($_SESSION['blood_registration_id']);
        }
        $selectedDrive = $bloodDrives->findDrive((int) $getText('drive'));
        $bloodDrives->render('blood_drives', [
            'pageTitle'     => 'Don du sang — Rendezvouya',
            'drives'        => $bloodDrives->getDrives($getText('governorate'), true),
            'centers'       => $bloodDrives->getCenters(),
            'selectedDrive' => $selectedDrive !== null && !$selectedDrive->isOver() ? $selectedDrive : null,
            'registration'  => $bloodDrives->findRegistration((int) ($_SESSION['blood_registration_id'] ?? 0)),
            'filterGov'     => $getText('governorate'),
        ] + $common);
        break;

    case 'blood_register':
        $requirePost('index.php?action=blood_drives');
        $res = $bloodDrives->saveRegistration($_POST);
        if (!empty($res['success'])) {
            $_SESSION['blood_registration_id'] = $res['id'];
        }
        $redirectWithFlash('index.php?action=blood_drives' . (empty($res['success']) ? '&drive=' . (int) ($_POST['drive_id'] ?? 0) : ''), $res);
        break;

    case 'blood_find':
        $requirePost('index.php?action=blood_drives');
        $found = $bloodDrives->findRegistrationByCode((string) ($_POST['code'] ?? ''), (string) ($_POST['phone'] ?? ''));
        if ($found !== null) {
            $_SESSION['blood_registration_id'] = $found->getId();
        }
        $redirectWithFlash('index.php?action=blood_drives', $found !== null
            ? ['success' => true, 'message' => 'Inscription retrouvée.']
            : ['success' => false, 'errors' => ['Aucune inscription ne correspond à ce code et à ce téléphone.']]);
        break;

    // L'inscription modifiée ou annulée vient de la session, jamais du formulaire
    case 'blood_update':
    case 'blood_cancel':
        $requirePost('index.php?action=blood_drives');
        $registrationId = (int) ($_SESSION['blood_registration_id'] ?? 0);
        if ($registrationId === 0) {
            $redirectWithFlash('index.php?action=blood_drives', ['success' => false, 'errors' => ['Retrouvez d\'abord votre inscription avec votre code.']]);
        }
        $redirectWithFlash('index.php?action=blood_drives', $action === 'blood_update'
            ? $bloodDrives->saveRegistration($_POST, $registrationId)
            : $bloodDrives->deleteRegistration($registrationId));
        break;

    case 'admin_blood':
        $auth->requireRole('admin');
        $bloodDrives->render('admin_blood', [
            'pageTitle'        => 'Don du sang — Back Office',
            'pageHeading'      => 'Don du sang : centres, collectes & inscriptions',
            'activeTab'        => 'blood',
            'centers'          => $bloodDrives->getCenters(),
            'drives'           => $bloodDrives->getDrives(),
            'registrations'    => $bloodDrives->getRegistrations((int) $getText('drive')),
            'editCenter'       => $bloodDrives->findCenter((int) $getText('edit_center')),
            'editDrive'        => $bloodDrives->findDrive((int) $getText('edit')),
            'editRegistration' => $bloodDrives->findRegistration((int) $getText('edit_registration')),
            'filterDrive'      => (int) $getText('drive'),
        ] + $common, 'layout_admin');
        break;

    case 'admin_blood_center_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $res = $bloodDrives->saveCenter($_POST);
        $editId = empty($res['success']) ? (int) ($_POST['center_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_blood' . ($editId > 0 ? '&edit_center=' . $editId : '') . '#centers', $res);
        break;

    case 'admin_blood_center_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $redirectWithFlash('index.php?action=admin_blood#centers', $bloodDrives->deleteCenter((int) ($_POST['center_id'] ?? 0)));
        break;

    case 'admin_blood_drive_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $res = $bloodDrives->saveDrive($_POST);
        $editId = empty($res['success']) ? (int) ($_POST['drive_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_blood' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'admin_blood_drive_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $redirectWithFlash('index.php?action=admin_blood', $bloodDrives->deleteDrive((int) ($_POST['drive_id'] ?? 0)));
        break;

    case 'admin_blood_registration_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $registrationId = (int) ($_POST['registration_id'] ?? 0);
        $res = $bloodDrives->saveRegistration($_POST, $registrationId, true);
        $redirectWithFlash('index.php?action=admin_blood' . (empty($res['success']) && $registrationId > 0 ? '&edit_registration=' . $registrationId : ''), $res);
        break;

    case 'admin_blood_registration_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_blood');
        $redirectWithFlash('index.php?action=admin_blood', $bloodDrives->deleteRegistration((int) ($_POST['registration_id'] ?? 0), true));
        break;

    // ========================================================================
    // MODULE 9 : MEDICAMENTS (medications JOIN medication_categories)
    // ========================================================================
    case 'medications':
        $medications->render('medications', [
            'pageTitle'      => 'Répertoire des médicaments — Rendezvouya',
            'medications'    => $medications->searchMedications($getText('q'), (int) $getText('category'), $getText('cnam') === '1'),
            'categories'     => $medications->getCategories(),
            'filterQuery'    => $getText('q'),
            'filterCategory' => (int) $getText('category'),
            'filterCnam'     => $getText('cnam') === '1',
            // Vérificateur d'interactions : tout le catalogue, même si la liste est filtrée
            'allMedications' => $medications->searchMedications('', 0, false),
            'cnamRates'      => array_map(
                static fn (string $card): int => $front->simulateCnam(0, $card)['rate_percent'],
                ['jaune' => 'jaune', 'rouge' => 'rouge', 'apci' => 'apci']
            ),
        ] + $common, 'layout');
        break;

    // Lecture seule, sans donnée personnelle : accessible sans compte comme le répertoire
    case 'api_drug_interactions':
        header('Content-Type: application/json; charset=utf-8');
        $result = $medications->checkInteractions($_GET['ids'] ?? [], $getText('alcohol') === '1');
        if (!$result['success']) {
            http_response_code(422);
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;

    case 'medication_show':
        $medication = $medications->findMedication((int) $getText('id'));
        if ($medication === null) {
            $redirectWithFlash('index.php?action=medications', ['errors' => ['Médicament introuvable.']]);
        }
        $medications->render('medication_show', [
            'pageTitle'   => $medication->getName() . ' ' . $medication->getDosage() . ' — Rendezvouya',
            'currentPage' => 'medications',
            'medication'  => $medication,
        ] + $common, 'layout');
        break;

    // Un médecin peut ajouter une fiche, puis modifier ou supprimer SES fiches
    case 'medication_form':
        $auth->requireRole('doctor');
        $editId = (int) $getText('id');
        $medication = $editId > 0 ? $medications->findMedication($editId) : null;
        if ($editId > 0 && ($medication === null || $medication->getCreatedBy() !== $currentUserId)) {
            $redirectWithFlash('index.php?action=medications', ['errors' => ['Vous ne pouvez modifier que vos propres fiches.']]);
        }
        $medications->render('medication_form', [
            'pageTitle'   => 'Fiche médicament — Rendezvouya',
            'currentPage' => 'medications',
            'medication'  => $medication,
            'categories'  => $medications->getCategories(),
        ] + $common, 'layout');
        break;

    case 'medication_save':
        $auth->requireRole('doctor');
        $requirePost('index.php?action=medication_form');
        $res = $medications->saveMedication($_POST, $currentUserId, false);
        $editId = (int) ($_POST['medication_id'] ?? 0);
        $formUrl = 'index.php?action=medication_form' . ($editId > 0 ? '&id=' . $editId : '');
        $redirectWithFlash(!empty($res['success']) ? 'index.php?action=medications' : $formUrl, $res);
        break;

    case 'medication_delete':
        $auth->requireRole('doctor');
        $requirePost('index.php?action=medications');
        $redirectWithFlash('index.php?action=medications', $medications->deleteMedication((int) ($_POST['medication_id'] ?? 0), $currentUserId, false));
        break;

    // --- Back Office ---
    case 'admin_medications':
        $auth->requireRole('admin');
        $medications->render('admin_medications', [
            'pageTitle'      => 'Médicaments — Back Office',
            'pageHeading'    => 'Médicaments & classes thérapeutiques',
            'activeTab'      => 'medications',
            'medications'    => $medications->searchMedications($getText('q'), (int) $getText('category'), false),
            'categories'     => $medications->getCategories(),
            'filterQuery'    => $getText('q'),
            'filterCategory' => (int) $getText('category'),
            'editId'         => (int) $getText('edit'),
            'editCategoryId' => (int) $getText('edit_category'),
        ] + $common, 'layout_admin');
        break;

    case 'admin_medication_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_medications');
        $res = $medications->saveMedication($_POST, $currentUserId, true);
        $editId = empty($res['success']) ? (int) ($_POST['medication_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_medications' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'admin_medication_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_medications');
        $redirectWithFlash('index.php?action=admin_medications', $medications->deleteMedication((int) ($_POST['medication_id'] ?? 0), $currentUserId, true));
        break;

    case 'admin_medcat_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_medications');
        $res = $medications->saveCategory($_POST);
        $editId = empty($res['success']) ? (int) ($_POST['category_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_medications' . ($editId > 0 ? '&edit_category=' . $editId : ''), $res);
        break;

    case 'admin_medcat_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_medications');
        $redirectWithFlash('index.php?action=admin_medications', $medications->deleteCategory((int) ($_POST['category_id'] ?? 0)));
        break;

    // ========================================================================
    // MODULE 10 : AVIS VERIFIES & FAVORIS (reviews JOIN appointments JOIN users)
    // ========================================================================
    case 'review_form':
        $auth->requireAuth();
        // ?appointment_id=... pour un nouvel avis, ?id=... pour modifier son avis
        $review = $reviews->findPatientReview((int) $getText('id'), $currentUserId);
        $appointment = $reviews->findReviewableAppointment((int) $getText('appointment_id'), $currentUserId);
        if ($review === null && $appointment === null) {
            $redirectWithFlash('index.php?action=user_space', ['errors' => ['Un avis est possible uniquement après un rendez-vous terminé, une seule fois.']]);
        }
        $reviews->render('review_form', [
            'pageTitle'   => 'Donner mon avis — Rendezvouya',
            'currentPage' => 'user_space',
            'review'      => $review,
            'appointment' => $appointment,
        ] + $common, 'layout');
        break;

    case 'review_save':
        $auth->requireAuth();
        $requirePost('index.php?action=user_space');
        $res = $reviews->saveReview($_POST, $currentUserId);
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        $formUrl = 'index.php?action=review_form&' . ($reviewId > 0 ? 'id=' . $reviewId : 'appointment_id=' . (int) ($_POST['appointment_id'] ?? 0));
        $redirectWithFlash(!empty($res['success']) ? 'index.php?action=user_space&tab=avis' : $formUrl, $res);
        break;

    case 'review_delete':
        $auth->requireAuth();
        $requirePost('index.php?action=user_space');
        $redirectWithFlash('index.php?action=user_space&tab=avis', $reviews->deleteReview((int) ($_POST['review_id'] ?? 0), $currentUserId));
        break;

    case 'favorite_toggle':
        $auth->requireAuth();
        $requirePost('index.php?action=directory');
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $backUrl = match ((string) ($_POST['back'] ?? '')) {
            'profile'    => 'index.php?action=doctor_profile&id=' . $doctorId,
            'user_space' => 'index.php?action=user_space&tab=favoris',
            default      => 'index.php?action=directory',
        };
        $redirectWithFlash($backUrl, $reviews->toggleFavorite($currentUserId, $doctorId));
        break;

    // --- Back Office ---
    case 'admin_reviews':
        $auth->requireRole('admin');
        $reviews->render('admin_reviews', [
            'pageTitle'    => 'Avis patients — Back Office',
            'pageHeading'  => 'Modération des avis patients',
            'activeTab'    => 'reviews',
            'reviews'      => $reviews->getAllReviews($getText('status')),
            'reviewable'   => $reviews->getReviewableAppointments(null),
            'filterStatus' => $getText('status'),
            'editId'       => (int) $getText('edit'),
        ] + $common, 'layout_admin');
        break;

    case 'admin_review_save':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_reviews');
        $res = $reviews->saveReview($_POST, null);
        $editId = empty($res['success']) ? (int) ($_POST['review_id'] ?? 0) : 0;
        $redirectWithFlash('index.php?action=admin_reviews' . ($editId > 0 ? '&edit=' . $editId : ''), $res);
        break;

    case 'admin_review_status':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_reviews');
        $redirectWithFlash('index.php?action=admin_reviews', $reviews->setReviewStatus((int) ($_POST['review_id'] ?? 0), (string) ($_POST['status'] ?? '')));
        break;

    case 'admin_review_delete':
        $auth->requireRole('admin');
        $requirePost('index.php?action=admin_reviews');
        $redirectWithFlash('index.php?action=admin_reviews', $reviews->deleteReview((int) ($_POST['review_id'] ?? 0), null));
        break;

    // ========================================================================
    // MODULE 11 : PASSEPORT MEDICAL & CARTE D'URGENCE ICE (patient_passports)
    // ========================================================================
    case 'medical_passport':
        $auth->requireAuth();
        $user = $auth->findById($currentUserId);
        if ($user === null) {
            $auth->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $passports->render('medical_passport', [
            'pageTitle'   => 'Mon passeport médical — Rendezvouya',
            'user'        => $user,
            'passport'    => $passports->findPassport($currentUserId),
            'bloodGroups' => PassportController::BLOOD_GROUPS,
            'maxText'     => PassportController::MAX_TEXT,
        ] + $common, 'layout');
        break;

    case 'passport_save':
        $auth->requireAuth();
        $requirePost('index.php?action=medical_passport');
        $redirectWithFlash('index.php?action=medical_passport', $passports->savePassport($currentUserId, $_POST));
        break;

    case 'passport_delete':
        $auth->requireAuth();
        $requirePost('index.php?action=medical_passport');
        $redirectWithFlash('index.php?action=medical_passport', $passports->deletePassport($currentUserId));
        break;

    case 'cnam_simulator':
        $front->render('cnam_simulator', [
            'pageTitle' => 'Simulateur de remboursement CNAM — Rendezvouya',
            'grid'      => FrontController::CNAM_GRID,
        ] + $common, 'layout');
        break;

    case 'legal':
        $front->render('legal', [
            'pageTitle'   => 'Conformité CNOM & INPDP — Mentions légales | Rendezvouya',
            'currentPage' => 'legal',
        ] + $common, 'layout');
        break;

    case 'accessibility':
        $front->render('accessibility_hub', [
            'pageTitle'   => 'Accessibilité & Soins Inclusifs — Rendezvouya',
            'currentPage' => 'accessibility',
        ] + $common, 'layout');
        break;

    case 'body_map':
        $pageTitle = 'Corps Humain 3D & Triage Symptômes — Rendezvouya';
        $currentPage = 'body_map';
        extract($common, EXTR_SKIP);
        require __DIR__ . '/views/body_map.php';
        break;

    case 'api_triage_doctors':
        header('Content-Type: application/json; charset=utf-8');
        $rawSpec = $getText('specialty');
        $specialtyMap = [
            'cardiologue'         => 'Cardiologie',
            'neurologue'          => 'Neurologie',
            'dermatologue'        => 'Dermatologie',
            'ophtalmologue'       => 'Ophtalmologie',
            'gastro-entérologue'  => 'Gastro-entérologie',
            'gastro-enterologue'  => 'Gastro-entérologie',
            'orthopédiste'        => 'Orthopédie',
            'orthopediste'        => 'Orthopédie',
            'pédiatre'            => 'Pédiatrie',
            'pediatre'            => 'Pédiatrie',
            'gynécologue'         => 'Gynécologie',
            'gynecologue'         => 'Gynécologie',
            'endocrinologue'      => 'Endocrinologie',
            'psychiatre'          => 'Psychiatrie',
            'psychothérapeute'    => 'Psychothérapie',
            'orl'                 => 'ORL',
            'médecin généraliste' => 'Médecine Générale',
            'medecin generaliste' => 'Médecine Générale',
            'rhumatologue'        => 'Rhumatologie',
            'kinésithérapeute'    => 'Kinésithérapie',
            'kinesitherapeute'    => 'Kinésithérapie',
            'pneumologue'         => 'Pneumologie',
            'urologue'            => 'Urologie',
            'néphrologue'         => 'Néphrologie',
            'nephrologue'         => 'Néphrologie',
            'dentiste'            => 'Dentiste',
        ];
        $specKey = mb_strtolower($rawSpec, 'UTF-8');
        $mappedSpec = $specialtyMap[$specKey] ?? $rawSpec;
        $userLat = isset($_SESSION['user_lat']) ? (float) $_SESSION['user_lat'] : 36.8065;
        $userLng = isset($_SESSION['user_lng']) ? (float) $_SESSION['user_lng'] : 10.1815;
        $matched = $front->getDoctors($mappedSpec, '', '', $userLat, $userLng);
        if (empty($matched) && $rawSpec !== '') {
            $matched = $front->getDoctors('', '', $rawSpec, $userLat, $userLng);
        }
        if (empty($matched) && $mappedSpec !== 'Médecine Générale') {
            $matched = $front->getDoctors('Médecine Générale', '', '', $userLat, $userLng);
        }
        $payload = array_map(static fn (UserModel $doc): array => [
            'id'               => $doc->getId(),
            'display_name'     => $doc->getDisplayName(),
            'full_name'        => $doc->getFullName(),
            'specialty'        => $doc->getSpecialty() ?: 'Médecine Générale',
            'governorate'      => $doc->getGovernorate(),
            'fee'              => (int) round($doc->getConsultationFee()),
            'consultation_fee' => (int) round($doc->getConsultationFee()),
            'cnam_mode'        => $doc->getCnamMode(),
        ], array_slice($matched, 0, 6));
        echo json_encode([
            'specialty' => $mappedSpec !== '' ? $mappedSpec : $rawSpec,
            'doctors'   => $payload,
        ], JSON_UNESCAPED_UNICODE);
        exit;

    case 'api_ai_triage':
        header('Content-Type: application/json; charset=utf-8');
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Méthode POST requise.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $payload = is_array($jsonBody) ? $jsonBody : null;
        if ($payload === null) {
            $rawInput = file_get_contents('php://input');
            $decoded = is_string($rawInput) && $rawInput !== '' ? json_decode($rawInput, true) : null;
            $payload = is_array($decoded) ? $decoded : $_POST;
        }
        $result = $front->analyzeAnatomyTriage($payload);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;

    case 'api_ai_context':
        header('Content-Type: application/json; charset=utf-8');
        if (!$auth->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentification requise.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $currentUser = $auth->findById((int) $_SESSION['user_id']);
        if ($currentUser === null) {
            http_response_code(401);
            echo json_encode(['error' => 'Utilisateur introuvable.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode($aiAssistant->getRoleContext($currentUser, $front), JSON_UNESCAPED_UNICODE);
        exit;

    case 'api_ai_execute':
        header('Content-Type: application/json; charset=utf-8');
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'errors' => ['Méthode POST requise.']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!$auth->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'errors' => ['Authentification requise.']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $currentUser = $auth->findById((int) $_SESSION['user_id']);
        if ($currentUser === null) {
            http_response_code(401);
            echo json_encode(['success' => false, 'errors' => ['Utilisateur introuvable.']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $payload = is_array($jsonBody) ? $jsonBody : null;
        if ($payload === null) {
            $rawInput = file_get_contents('php://input');
            $decoded = is_string($rawInput) && $rawInput !== '' ? json_decode($rawInput, true) : null;
            $payload = is_array($decoded) ? $decoded : $_POST;
        }
        echo json_encode($aiAssistant->executeApprovedAction($currentUser, $payload, $front), JSON_UNESCAPED_UNICODE);
        exit;

    default:
        header('Location: index.php?action=' . $defaultAction);
        break;
}
