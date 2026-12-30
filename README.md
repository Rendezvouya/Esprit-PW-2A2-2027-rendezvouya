# Rendezvouya — Plateforme Médicale PHP MVC (ESPRIT 2A)

Application web de gestion médicale en Tunisie développée en **PHP 8+**, architecture **MVC 3 couches**, **POO** et **PDO (MySQL)**, compatible **XAMPP** (Suivi 2 — Technologies Web 2A).

---

## 1. Les 6 modules de l'équipe

⨝ = jointure SQL (`JOIN`). Toutes les actions passent par `index.php?action=...`.

| Module | Entités jointes | CRUD Front Office | CRUD Back Office (admin) | Règles métier à montrer | Fichiers |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Utilisateur / Fiche** | `patient_fiches` ⨝ `users`, `fiche_entries` ⨝ `users`, `user_history` | **C** `register`, `cabinet_save_fiche` · **R** `user_space` · **U** `update_fiche`, `update_profile` | **C/R/U/D** `admin_user_create`, `admin_space`, `admin_user_update`, `admin_user_delete` | Rôle `user` imposé à l'inscription. Le dernier admin ne peut pas être supprimé. Seul le médecin écrit l'ordonnance. | `AuthController`, `UserModel`, `user_space.php` |
| **2. RDV** | `appointments` ⨝ `users` (patient) ⨝ `users` (médecin) | **C** `book_rdv` · **R** `user_space`, `doctor_space` · **U** `reschedule_rdv` · **D** `cancel_rdv` (annulation) | **R/U/D** `admin_rdv_status`, `admin_rdv_delete` | Pas de double réservation (transaction + `FOR UPDATE`). Créneaux selon la spécialité. Part CNAM calculée par le serveur. | `FrontController`, `AppointmentModel`, `doctor_profile.php` |
| **3. Clinique / Offre** | `clinic_offers` ⨝ `candidatures` | **C** `clinic_offer_create`, `apply_offer` · **R** `offers`, `clinic_space` · **U** `clinic_candidature_status` | **C/R/U** `admin_offer_create`, `admin_candidature_status` | Une clinique ne traite que ses candidatures. Offre fermée ou motivation trop courte : refus. | `FrontController`, `ClinicOfferModel`, `CandidatureModel`, `offers.php`, `clinic_space.php` |
| **4. Produit / Catégorie** | `products` ⨝ `product_categories` | **R** `store` (filtre par catégorie, recherche `q`, tri `sort`, pages `page`) | **C/R/U/D** `admin_category_create`, `admin_category_update`, `admin_category_delete` · **C/R/U/D** `admin_product_create`, `admin_product_update`, `admin_product_delete` | Référence (SKU) unique. Un produit épuisé ne s'ajoute pas au panier. Photo JPG, PNG ou WEBP de 2 Mo maximum, dont le type réel est vérifié. Alerte Back Office à partir de 5 unités en stock. Un produit d'une commande pas encore expédiée n'est pas supprimé. | `AdminController`, `ProductModel`, `store.php`, `admin_space.php` |
| **5. Panier / Commande / Paiement** | `orders` ⨝ `order_items` ⨝ `products` (et `facilities` pour le retrait) | **C** `cart_add`, `checkout` · **R** `store`, `order_receipt` · **U** `cart_update` · **D** `cart_remove`, `order_cancel` | **C/R/U/D** `admin_order_create`, `admin_order_update`, `admin_order_status`, `admin_order_pickup`, `admin_order_delete` | Livraison offerte dès 80 TND, sinon 7 TND. Stock et commande dans une seule transaction. Paiement Flouci si les clés sont renseignées, sinon carte simulée, jamais enregistrée. Retrait en pharmacie avec un code à 6 chiffres, 48 h et 2 en attente au maximum. Statuts sans retour en arrière. Reçu réservé au client et à l'admin (403). | `FrontController`, `OrderController`, `OrderModel`, `OrderLineModel`, `config/flouci.php`, `store.php`, `order_receipt.php`, `store-checkout.js` |
| **6. Chat IA + Secrétaire IA** | `ai_consultations` ; `appointments` ⨝ `users` pour la secrétaire | **C/R** `assistant` · **R** `api_secretary_ai`, `secretary_space` · **U** `secretary_rdv_status` | **R** `api_secretary_ai` (tous les cabinets) | Alerte SAMU 190. Motifs urgents et Triage 3D en premier. Chaque compte ne voit que son cabinet. Un rappel ne contient jamais le motif. Fonctionne sans Internet. | `FrontController`, `assistant.php`, `includes/secretary_ai.php`, `secretary-ai.js` |

**Démonstration rapide** (mot de passe `password`) : modules 1 à 5 avec `patient@rendezvouya.tn`, module 6 avec `secretaire@rendezvouya.tn`, Back Office avec `admin@rendezvouya.tn`.

### Modules complémentaires

| Module | Front Office | Back Office |
| :--- | :--- | :--- |
| **7. Questions médicales** (`questions` ⨝ `question_answers` ⨝ `users`) | Recherche par mot-clé, spécialité et état ; question avec option **anonyme** ; modification et suppression par l'auteur ; réponses des médecins connectés. | CRUD complet des questions et des réponses, publication, clôture, masquage. |
| **8. Pharmacies de garde & établissements** (`facilities` ⨝ `pharmacy_duties`) | Gardes d'aujourd'hui, de cette nuit et de demain par gouvernorat ; annuaire cliniques, labos et pharmacies avec filtres CNAM, 24h/24 et urgences ; un compte clinique gère ses établissements et ses gardes (`my_facilities.php`). | CRUD complet des établissements et du planning de garde. |
| **9. Médicaments** (`medications` ⨝ `medication_categories`) | Recherche instantanée par nom, molécule, classe et prise en charge CNAM ; fiche détaillée ; un médecin ajoute, modifie et supprime ses propres fiches. **Vérificateur d'interactions** (2 à 4 médicaments + alcool) et **simulateur CNAM**. | CRUD complet des médicaments et des classes thérapeutiques. |
| **10. Avis vérifiés & favoris** (`reviews` ⨝ `appointments` ⨝ `users`, `favorites`) | Avis possible seulement après un rendez-vous **terminé** ; retours confidentiels, **aucune note publique de médecin** (CNOM, décret n° 93-1155) ; favoris en un clic. | CRUD des avis et modération (approuver, refuser). |
| **11. Passeport médical & carte ICE** (`patient_passports` 1-1 `users`) | Création, modification et suppression du passeport ; carte d'urgence mise à jour en direct, avec QR code SVG généré dans le navigateur ; impression ou PDF de la carte seule. | — (donnée privée du patient) |
| **12. Aide à la décision** | Comparateur de médecins (3 au maximum) ; le triage 3D pré-remplit le motif du rendez-vous. | Statistiques (anneau SVG, barres CSS) et exports CSV protégés contre l'injection de formule. |
| **13. Don du sang** (`blood_registrations` ⨝ `blood_drives`) | Collectes à venir par gouvernorat avec places restantes ; inscription, modification et annulation **sans compte**, avec un code et le téléphone. Carte des centres de transfusion réels (source : cnts.tn). | CRUD complet des collectes et des inscriptions. Collecte complète ou terminée refusée, un téléphone par collecte, donneur de 18 à 65 ans, jamais moins de places que d'inscrits. |

La page d'accueil réunit ces recherches dans une barre à quatre onglets (médecin, pharmacie de garde, médicament, question). L'annuaire se consulte sans compte ; la connexion est demandée au moment de réserver.

---

## 2. Architecture MVC du projet

```text
Projet Web 2627/
├── index.php                     # Front Controller (?action=...), sessions, timeout 30 min, CSRF, routage par rôle
├── database.sql                  # Schéma MySQL InnoDB (24 tables + données de démonstration UTF-8)
├── database_doctors_seed.sql     # Médecins supplémentaires dans les 24 gouvernorats (optionnel)
├── README.md                     # Documentation (installation, configuration, exécution)
├── config/
│   ├── database.php              # Singleton PDO (Database::getConnexion())
│   └── auto_seed.php             # Import automatique : base vide, ou ajout des nouveaux modules
├── models/                       # Entités POO pures (attributs privés, getters/setters, fromArray)
│   ├── UserModel.php
│   ├── AppointmentModel.php
│   ├── ClinicOfferModel.php
│   ├── CandidatureModel.php
│   ├── ProductModel.php / ProductCategoryModel.php
│   ├── OrderModel.php / OrderLineModel.php
│   ├── QuestionModel.php / QuestionAnswerModel.php
│   ├── FacilityModel.php / PharmacyDutyModel.php
│   ├── MedicationModel.php / MedicationCategoryModel.php
│   ├── ReviewModel.php
│   ├── BloodDriveModel.php / BloodRegistrationModel.php
│   └── MedicalPassportModel.php
├── controllers/                  # Logique métier, requêtes PDO préparées, validation PHP & RBAC
│   ├── Controller.php            # Contrôleur de base (render, capture, échappement XSS)
│   ├── AuthController.php        # Auth, Sessions, CSRF, Fiche, Historique & CRUD Utilisateurs
│   ├── FrontController.php       # Logique des modules Front Office (Patient, Médecin, Clinique)
│   ├── AdminController.php       # Supervision Back Office (requireRole('admin'))
│   ├── QuestionController.php    # Module 7 : questions & réponses
│   ├── FacilityController.php    # Module 8 : établissements & gardes
│   ├── MedicationController.php  # Module 9 : médicaments & classes
│   ├── ReviewController.php      # Module 10 : avis & favoris
│   ├── PassportController.php    # Module 11 : passeport médical & carte ICE
│   ├── OrderController.php       # Module 5 : statuts, code de retrait, expiration & paiement Flouci
│   └── BloodDriveController.php  # Module 13 : collectes & inscriptions des donneurs
├── views/
│   ├── layout.php                # Layout Front Office + views/includes/ (head, navbar, calendar, footer, scripts)
│   ├── layout_admin.php          # Layout Back Office + views/partials/ (barre latérale, header, footer)
│   ├── home.php                  # Accueil et recherche à onglets
│   ├── login.php / register.php  # Connexion & Inscription (compte patient uniquement)
│   ├── directory.php             # Annuaire médecins & Prise de RDV
│   ├── user_space.php            # Fiche patient, historique & calendrier RDV
│   ├── doctor_space.php          # Agenda mensuel médecin & gestion des RDV patients
│   ├── clinic_space.php          # Espace clinique (médecins du gouvernorat, offres, candidatures)
│   ├── offers.php                # Offres cliniques publiques & candidatures
│   ├── offer_form.php            # Modifier une offre (admin, clinique, médecin)
│   ├── store.php                 # Produits, catégories, panier & paiement en 3 étapes
│   ├── order_receipt.php         # Reçu A4 de commande avec QR code
│   ├── secretary_space.php       # Espace secrétaire + Secrétaire IA (includes/secretary_ai.php)
│   ├── assistant.php             # Chat IA & orientation symptômes
│   ├── admin_space.php           # Console Back Office (statistiques, exports CSV et 5 onglets CRUD)
│   ├── questions.php, question_show.php, question_form.php, admin_questions.php
│   ├── pharmacies.php, facilities.php, my_facilities.php, admin_facilities.php
│   ├── medications.php, medication_show.php, medication_form.php, admin_medications.php
│   ├── blood_drives.php, admin_blood.php
│   ├── medical_passport.php      # Passeport médical & carte ICE imprimable
│   └── review_form.php, admin_reviews.php
└── assets/
    ├── css/style.css             # Variables (couleurs, polices), formulaires, cartes, calendrier
    ├── css/modules.css           # Accueil et modules 7 à 10
    ├── css/admin.css             # Back Office : mêmes composants et mêmes couleurs
    ├── css/passport.css          # Carte ICE et feuille d'impression
    ├── js/validation.js          # Validation client des formulaires
    ├── js/app.js                 # Onglets de recherche, filtre instantané, favoris, animations GSAP
    ├── js/map.js                 # Cartes Leaflet
    ├── js/slots.js               # Créneaux libres d'un médecin
    ├── js/drug-checker.js        # Vérificateur d'interactions & simulateur CNAM
    ├── js/comparator.js          # Comparateur de médecins
    ├── js/qr-svg.js              # QR code en SVG pur, sans service externe
    ├── js/store-checkout.js      # Étapes de commande et champs selon le paiement
    ├── js/secretary-ai.js        # Copilote et fenêtre « Rappel IA »
    └── js/passport.js            # Carte ICE en direct
```

---

## 3. Sécurité & Validation

- **Authentification & Sessions** : Mots de passe hachés (`password_hash` / `password_verify`), régénération d'ID de session à la connexion (`session_regenerate_id(true)`), cookies `HttpOnly` + `SameSite=Lax`, expiration automatique après 30 minutes d'inactivité.
- **Protection CSRF & XSS** : Jeton CSRF vérifié via `hash_equals()` sur toutes les requêtes `POST`, échappement `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` sur tous les affichages.
- **Contrôle d'accès par rôle (RBAC)** : `requireAuth()` sur les espaces protégés, `requireRole('admin')`, `requireRole('doctor')`, `requireRole('clinic')` (HTTP 403 en cas d'accès non autorisé).
- **Inscription publique** : le rôle `user` est écrit en dur dans la requête SQL. Les comptes médecin, clinique et admin sont créés par l'administrateur dans le Back Office.
- **En-têtes HTTP** : `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` et une `Content-Security-Policy` qui liste les seules origines externes autorisées (Google Fonts, cdnjs, unpkg, OpenStreetMap, Turnstile).
- **Anonymat des questions** : le vrai nom est remplacé dans la requête SQL (`CASE WHEN is_anonymous`), il n'arrive jamais dans la vue publique.
- **Base de données (PDO)** : 100 % des requêtes utilisent `PDO::prepare()` + `execute()` avec `ATTR_EMULATE_PREPARES => false`.
- **Paiement simulé** : le format de la carte est contrôlé en JS puis en PHP. Le numéro, la date et le CVV ne sont écrits ni en base, ni dans `$_SESSION`.
- **Double validation** : Validation côté client en JavaScript (`assets/js/validation.js`) doublée d'une validation côté serveur en PHP dans les contrôleurs.

---

## 4. Installation, Configuration & Exécution (XAMPP)

1. **Placer le projet dans XAMPP** :
   - Copier le dossier dans `C:\xampp\htdocs\Projet Web 2627`.
2. **Démarrer les services** :
   - Ouvrir **XAMPP Control Panel** et démarrer **Apache** (port 80) et **MySQL** (port 3306).
3. **Importer la base de données** :
   - Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`), onglet **Importer**, puis sélectionner `database.sql` (encodage **UTF-8** / `utf8mb4`).
   - Ou en ligne de commande :
     ```bash
     C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database.sql
     ```
   - Pour ajouter les 163 médecins supplémentaires, importer ensuite `database_doctors_seed.sql`.
   - **Base déjà installée ?** Ne ré-importez pas `database.sql`. Lancez plutôt cette commande, qui ajoute seulement les nouvelles tables et colonnes (dont `order_items` pour commander et `clinic_offers.owner_id` pour les offres) :
     ```bash
     C:\xampp\php\php.exe config\auto_seed.php
     ```
   - Le planning de garde de démonstration couvre **60 jours à partir du jour de l'import**. Ensuite, ajoutez des gardes dans le Back Office.
4. **Configuration PDO (`config/database.php`)** :
   - Par défaut : `host=localhost`, `port=3306`, `dbname=rendezvouya_db`, `user=root`, mot de passe vide `''`.
   - Facultatif : `GEMINI_API_KEY` (variable d'environnement ou `config/secrets.php`) enrichit les textes de l'IA. Sans clé, le moteur PHP local répond seul. Le Secrétaire IA n'envoie à Gemini que des nombres de rendez-vous, sans nom ni motif.
   - Facultatif : `FLOUCI_PUBLIC_KEY` et `FLOUCI_PRIVATE_KEY` (mêmes endroits) remplacent la carte simulée par la page de paiement Flouci. Ne mettez jamais ces clés sur GitHub.
5. **Lancer l'application** :
   - Ouvrir dans le navigateur : **`http://localhost/Projet%20Web%202627/`**

---

## 5. Comptes de démonstration

Mot de passe commun pour tous les comptes : **`password`**

| Rôle | Email | Espace d'accueil |
| :--- | :--- | :--- |
| **Admin** | `admin@rendezvouya.tn` | Back Office (CRUD Utilisateurs, RDV, Offres, Store) |
| **Patient** | `patient@rendezvouya.tn` | Annuaire Médecins, Fiche & Calendrier, Store, Assistant IA |
| **Médecin** | `amira.khelifi@rendezvouya.tn` | Agenda Médecin & gestion des RDV patients |
| **Clinique** | `clinique@rendezvouya.tn` | Espace Clinique (médecins du gouvernorat, offres & candidatures), mes établissements & gardes |
| **Secrétaire** | `secretaire@rendezvouya.tn` | Agenda et fiches de Pr. Amira Khelifi |

Pour montrer un avis vérifié : le patient a un rendez-vous terminé sans avis dans « Ma fiche & mes rendez-vous », et un autre avis attend l'admin dans « Avis patients ».

Les pharmacies, cliniques, laboratoires, gardes et avis sont des **données fictives** de démonstration. Les fiches de médicaments (dont la prise en charge CNAM) sont données à titre d'exemple et ne remplacent pas la notice.
