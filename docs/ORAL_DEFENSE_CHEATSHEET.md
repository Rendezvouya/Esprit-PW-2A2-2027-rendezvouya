# Rendezvouya — Oral Defense Technical Cheatsheet (10–15 min)

> **ESPRIT 2A — Projet Technologies Web (2026–2027)**
> Concise, high-precision answers (French explanations + English technical terms) for every question tutors ask during the final jury defense.

---

## 1. Architecture MVC 3 Couches & Front Controller

**Q : Comment est structurée votre architecture MVC ? Pourquoi un seul point d'entrée (`index.php`) ?**
- **Front Controller (`index.php`)** : Point d'entrée unique (`?action=...`). Il centralise **avant tout routage** le durcissement des cookies de session, les en-têtes HTTP (`CSP`, `X-Frame-Options: DENY`, `nosniff`), le timeout d'inactivité (30 min = `1800s`), la vérification CSRF sur 100 % des `POST`, et le pattern **PRG (Post/Redirect/Get)** avec messages flash (`flash_success`, `flash_errors`, `flash_old`).
- **Models (`models/*.php`)** : 16 entités POO pures (`UserModel`, `AppointmentModel`, `FacilityModel`, `PharmacyDutyModel`, `MedicationModel`, `QuestionModel`, `QuestionAnswerModel`, `ReviewModel`, etc.) avec attributs `private`, getters/setters typés et hydratation `fromArray()`. **Aucune requête SQL ni HTML dans les entités.**
- **Controllers (`controllers/*.php`)** : 8 contrôleurs (`AuthController`, `FrontController`, `AdminController`, `QuestionController`, `FacilityController`, `MedicationController`, `ReviewController`, `PassportController`) héritant de `Controller.php`. Ils gèrent la logique métier, la validation PHP, le RBAC et les requêtes PDO préparées.
- **Views (`views/*.php`)** : Rendu HTML uniquement (`layout.php` pour le Front Office, `layout_admin.php` pour le Back Office). Aucune logique métier ni SQL dans les vues.

---

## 2. PDO Singleton & Prévention SQL Injection (`ATTR_EMULATE_PREPARES = false`)

**Q : Pourquoi utilisez-vous un Singleton PDO et que fait `PDO::ATTR_EMULATE_PREPARES => false` ?**
- **Singleton (`config/database.php` → `Database::getConnexion()`)** : Garantit une **seule connexion MySQL** réutilisée par tous les contrôleurs durant une requête HTTP (évite l'épuisement des connexions).
- **Prepared Statements (`PDO::prepare()` + `execute()`)** : Sépare strictement la structure SQL des données utilisateur ; les paramètres ne sont jamais interprétés comme du code SQL.
- **Pourquoi `ATTR_EMULATE_PREPARES => false` ?**
  - Par défaut dans PDO MySQL, les requêtes préparées sont *émulées côté PHP* (interpolation de chaînes avant envoi).
  - En mettant `false`, on force les **vrais *native prepared statements* côté serveur MySQL** : MySQL compile le plan d'exécution *avant* de lier les valeurs, ce qui neutralise même les attaques par encodage multibyte et garantit le typage strict des colonnes.
- **`ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`** : Toute erreur SQL lève une `PDOException` capturée proprement (loggée via `error_log()`, jamais exposée en brut à l'utilisateur).

---

## 3. Hachage des Mots de Passe (`password_hash()` vs `MD5` / `SHA1`)

**Q : Pourquoi `password_hash()` et `password_verify()` au lieu de `MD5()` ou `SHA1()` ?**
- **`MD5` et `SHA1` sont cassés pour les mots de passe** :
  1. Ils sont **trop rapides** (milliards de hash/seconde sur GPU → brute-force trivial).
  2. Ils n'ont **pas de sel (*salt*) intégré** → deux utilisateurs avec le même mot de passe ont le même hash, vulnérable aux *rainbow tables*.
- **`password_hash($pwd, PASSWORD_DEFAULT)`** (bcrypt/Argon2id) :
  1. Génère automatiquement un **sel cryptographique unique** par utilisateur (stocké dans la chaîne de 60+ caractères).
  2. Intègre un **facteur de coût (*cost factor* / work factor)** qui ralentit volontairement le calcul contre le brute-force.
  3. **`password_verify()`** compare en temps constant (*constant-time*) contre les *timing attacks*.

---

## 4. Sécurité des Sessions (`session_regenerate_id`, `HttpOnly`, `SameSite=Lax`)

**Q : Comment protégez-vous les sessions contre le *Session Fixation* et le *Session Hijacking* ?**
- **`session_regenerate_id(true)`** à la connexion (`AuthController`) : Remplace l'identifiant de session et supprime l'ancien fichier sur le serveur → neutralise le **Session Fixation** (un attaquant qui aurait pré-fixé un `PHPSESSID` se retrouve avec une session morte).
- **`session.use_strict_mode = 1`** : Refuse tout `PHPSESSID` non initialisé par le serveur.
- **`session.cookie_httponly = 1`** : Interdit l'accès au cookie de session depuis JavaScript (`document.cookie`) → limite l'impact d'une éventuelle faille XSS.
- **`session.cookie_samesite = 'Lax'`** : Bloque l'envoi du cookie sur les requêtes cross-site `POST` (couche supplémentaire anti-CSRF) tout en permettant la navigation normale par liens `GET`.
- **`session.cookie_secure = 1`** (activé automatiquement en HTTPS) : Empêche l'envoi du cookie en clair sur HTTP.
- **Timeout d'inactivité (30 min)** : `index.php` vérifie `time() - $_SESSION['last_activity'] > 1800`, détruit la session et redirige vers `login&timeout=1`.

---

## 5. Protection CSRF (`hash_equals()`)

**Q : Qu'est-ce qu'une attaque CSRF et comment la bloquez-vous ?**
- **Menace (Cross-Site Request Forgery)** : Un site malveillant force le navigateur d'un utilisateur déjà connecté à soumettre un formulaire `POST` à son insu (ex. supprimer un RDV ou modifier un rôle).
- **Défense dans Rendezvouya** :
  1. Génération d'un jeton aléatoire cryptographique (`bin2hex(random_bytes(32))`) stocké en `$_SESSION['csrf_token']`.
  2. Injection dans chaque `<form method="POST">` via `<input type="hidden" name="csrf_token" ...>`.
  3. Vérification **systématique** dans `index.php` sur **toutes les requêtes `POST`** via `hash_equals($sessionToken, $submittedToken)` (comparaison en *constant time* pour éviter les *timing attacks*). En cas d'échec → **HTTP 403 Forbidden**.

---

## 6. Protection XSS (`htmlspecialchars()`) & En-têtes HTTP

**Q : Comment empêchez-vous les attaques XSS (*Cross-Site Scripting*) ?**
- **Échappement contextuel à l'affichage** : Chaque donnée dynamique affichée dans les vues passe par `$e($val)` = `htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8')`. Les caractères `<`, `>`, `"`, `'` sont convertis en entités HTML inoffensives (`&lt;`, `&gt;`, `&quot;`, `&#039;`).
- **Défense en profondeur (HTTP Headers dans `index.php`)** :
  - `Content-Security-Policy (CSP)` : Liste blanche stricte des scripts/styles autorisés (`'self'`, Leaflet, Font Awesome, Google Fonts).
  - `X-Frame-Options: DENY` + `frame-ancestors 'none'` : Bloque le **Clickjacking**.
  - `X-Content-Type-Options: nosniff` : Empêche le *MIME-type sniffing*.

---

## 7. Contrôle d'Accès par Rôle — RBAC (`requireRole('admin')` → HTTP 403)

**Q : Masquer un bouton dans la navbar suffit-il pour sécuriser le Back Office ?**
- **Non — jamais.** Cacher un lien en HTML/CSS n'est pas de la sécurité ; n'importe qui peut saisir `index.php?action=admin_space` ou envoyer un `POST` via cURL/Postman.
- **Vérification serveur systématique** :
  - `5 rôles` stricts (`ALLOWED_ROLES = ['user', 'doctor', 'secretary', 'clinic', 'admin']`).
  - `requireAuth()` redirige les visiteurs non authentifiés vers `login`.
  - `requireRole('admin')` (ainsi que `doctor`, `clinic`, `secretary`) renvoie un vrai **`http_response_code(403)`** si le rôle en session ne correspond pas.
  - **Vérification de propriété (*Ownership Check*)** : Un patient ne peut annuler que *ses propres* RDV (`WHERE id = :id AND patient_id = :uid`) et ne peut déposer un avis (`reviews`) que sur un RDV qui lui appartient **et** dont le statut est `completed`.

---

## 8. Entités CRUD avec Jointures SQL (`JOIN`)

**Q : Montrez des exemples concrets de tables liées (`FOREIGN KEY` + `JOIN`) dans vos 24 tables InnoDB.**
- **`appointments` JOIN `users` (2×)** : Relie `patient_id` et `doctor_id` à `users(id)` pour afficher le nom du patient, le médecin, la spécialité et le tarif réglementé CNOM dans les calendriers et le Back Office.
- **`pharmacy_duties` JOIN `facilities`** : Relie les gardes datées (`garde` / `nuit`, date, horaires) aux pharmacies (`facilities` avec adresse, téléphone, gouvernorat).
- **`medications` JOIN `medication_categories`** : Catalogue des médicaments avec classe thérapeutique, dosage, indications et contre-indications.
- **`questions` JOIN `question_answers` JOIN `users`** : Questions médicales (avec flag `is_anonymous` masquant l'auteur côté public) reliées aux réponses de médecins vérifiés.
- **`reviews` JOIN `appointments` JOIN `users`** : Avis 1–5 étoiles liés à un RDV `completed` (garantit l'authenticité des avis).
- **`candidatures` JOIN `clinic_offers` JOIN `users`** : Recrutement clinique filtré par gouvernorat.
- **`orders` JOIN `order_items` JOIN `products`** : Lignes de commande au prix payé, avec gestion de stock. `orders.pickup_facility_id` désigne la pharmacie de retrait (`facilities`).
- **Vie d'une commande** (`OrderController`) : un seul endroit change un statut (`changeStatus()`), avec la ligne verrouillée (`FOR UPDATE`). Code de retrait à 6 chiffres, expiration après 48 h.
- **API Flouci** (`config/flouci.php`) : `generate_payment` crée le paiement, `verify_payment` le confirme de serveur à serveur. L'adresse de retour seule ne prouve rien. Sans clés, la carte reste simulée.

---

## 9. Double Validation (Client JS + Serveur PHP)

**Q : Pourquoi valider les formulaires en JavaScript ET en PHP ?**
- **Validation Client (`assets/js/validation.js`, attributs `data-validate="true"`, `novalidate`)** : Améliore l'**UX** (retour instantané sans rechargement réseau, accessibilité `aria-live="polite"`, moins de charge serveur).
- **Validation Serveur (dans chaque Contrôleur PHP)** : Indispensable pour la **sécurité** et l'intégrité des données, car le JS s'exécute chez le client et peut être désactivé ou contourné via DevTools / Postman / cURL.
- **Règles métier validées côté serveur** : Listes blanches (`in_array(..., true)`) pour les 24 gouvernorats, rôles, groupes sanguins, modes CNAM ; tarifs régulés CNOM (`C` = 50 TND, `CS` = 80 TND, `CNPSY` = 100 TND, `PSY` = 120 TND) ; anti-doublon de créneau RDV ; conservation de la saisie via `flash_old` en filtrant `password|card_|csrf`.

---

## 10. Architecture du Triage Anatomique 3D (*3D Skeleton-to-Muscle Triage*)

**Q : Comment fonctionne techniquement le module de triage 3D ?**
1. **Couche Front-End 3D (WebGL / Three.js)** : Charge un modèle anatomique à deux couches (**squelette → muscles**) avec contrôle orbital et transition de visibilité/opacité entre couches.
2. **Interaction par *Raycasting*** : Lorsqu'un patient clique sur une zone anatomique (tête, thorax, abdomen, articulations, dos…), le raycaster identifie le mesh/zone cliqué, met en surbrillance la région, et pré-remplit les symptômes associés dans le formulaire de triage.
3. **Moteur d'Orientation Serveur (`FrontController` + `ai_consultations`)** :
   - Soumission `POST` protégée par jeton CSRF.
   - Analyse des symptômes + tranche d'âge (`adult`, `child`, `senior`).
   - **Détection des signaux d'alerte (*Red Flags*)** : Douleur thoracique aiguë, détresse respiratoire, perte de connaissance → bannière critique **Urgence SAMU 190**.
   - **Routage & Persistance** : Retourne la spécialité recommandée, un médecin suggéré, enregistre l'historique dans `ai_consultations`, et génère un lien direct vers l'annuaire filtré (`index.php?action=directory&specialty=...`).

---

## 11. Quatre Innovations (Bal des Projets)

- **Vérificateur d'interactions** (`MedicationController::findInteraction()`) : la matrice est côté serveur ; le JS envoie seulement les identifiants à `api_drug_interactions`. Une molécule absente de la matrice donne « Non vérifiable », **jamais** « Aucune interaction ». Test : `php tests/interaction_test.php`.
- **Passeport ICE** (`PassportController`, `assets/js/qr-svg.js`) : relation 1-1 (`user_id UNIQUE`) et `INSERT ... ON DUPLICATE KEY UPDATE`. Le QR code est calculé dans le navigateur (Reed-Solomon, 8 masques) : aucune donnée de santé n'est envoyée à un service externe. Test : `node tests/qr_test.js`.
- **Comparateur & triage 3D → RDV** (`assets/js/comparator.js`) : `<dialog>` natif (focus et touche Échap gérés par le navigateur), sélection gardée dans `sessionStorage`. Le triage passe `prefill_reason`, limité à 150 caractères et échappé dans `doctor_profile.php`.
- **Statistiques & CSV** (`AdminController::getAnalytics()`, `streamCsv()`) : agrégats SQL, graphiques SVG sans bibliothèque (CSP respectée). `csvCell()` ajoute `'` devant `=`, `+`, `-`, `@` : Excel affiche le texte au lieu d'exécuter la formule. Test : `php tests/csv_test.php`.

---

## 12. Repères Rapides pour la Démo Live (Carte des Fichiers)

| Question du jury | Fichier exact à ouvrir immédiatement |
| :--- | :--- |
| Front Controller, Cookies, CSP, Timeout 30m, CSRF | `index.php` (lignes 1–130) |
| Singleton PDO & `ATTR_EMULATE_PREPARES => false` | `config/database.php` |
| `password_hash`, `session_regenerate_id`, RBAC 403, Tarifs CNOM | `controllers/AuthController.php` |
| Validation JS côté client | `assets/js/validation.js` |
| Schéma 24 tables InnoDB + Clés étrangères | `database.sql` |
| Comptes démo (mot de passe commun : `password`) | `admin@rendezvouya.tn` · `patient@rendezvouya.tn` · `amira.khelifi@rendezvouya.tn` · `clinique@rendezvouya.tn` |
