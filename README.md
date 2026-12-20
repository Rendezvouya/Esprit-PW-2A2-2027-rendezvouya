# Rendezvouya — Plateforme Médicale PHP MVC (ESPRIT 2A)

Application web de gestion médicale en Tunisie développée en **PHP 8+**, architecture **MVC 3 couches**, **POO** et **PDO (MySQL)**, compatible **XAMPP** (Suivi 2 — Technologies Web 2A).

---

## 1. Modules implémentés

| Module | Front Office | Back Office |
| :--- | :--- | :--- |
| **1. Gestion Utilisateurs (Fiche & Historique)** | Inscription, Connexion, Fiche médicale patient (groupe sanguin, allergies, antécédents), Historique d'activité (`user_history`). | CRUD complet Utilisateurs & Rôles (`user`, `doctor`, `clinic`, `admin`), recherche et filtre par rôle. |
| **2. Gestion RDV & Calendrier** | Annuaire médecins (filtre spécialité / gouvernorat), réservation anti-doublon, **Calendrier mensuel** pour le patient (`user_space.php`) et **Agenda mensuel** pour le médecin (`doctor_space.php`). | Liste des rendez-vous, mise à jour des statuts (`confirmed`, `pending`, `completed`, `cancelled`) et suppression. |
| **3. Gestion Clinique / Offre / Candidature** | Offres d'emploi publiques (`offers.php`), dépôt de candidature, et **Espace Clinique** dédié (`clinic_space.php` : médecins du gouvernorat de la clinique, publication d'offres, acceptation/refus des candidatures). | Publication d'offres et validation des candidatures. |
| **4. Gestion Produit / Catégorie & Panier / Paiement** | Catalogue parapharmacie filtré par catégorie, gestion de stock, panier en session et paiement (**Carte Bancaire**, **e-Dinar**, **Espèces à la livraison**) + historique des commandes (`store.php`). | CRUD Catégories & Produits, suivi et mise à jour des commandes. |
| **5. Gestion Chat IA + Secrétaire IA** | Orientation des symptômes vers la spécialité adaptée, alerte urgence **SAMU 190**, recommandation de médecin et historique (`assistant.php`). | — |
| **7. Questions médicales** (`questions` ⨝ `question_answers` ⨝ `users`) | Recherche par mot-clé, spécialité et état ; question avec option **anonyme** ; modification et suppression par l'auteur ; réponses des médecins connectés. | CRUD complet des questions et des réponses, publication, clôture, masquage. |
| **8. Pharmacies de garde & établissements** (`facilities` ⨝ `pharmacy_duties`) | Gardes d'aujourd'hui, de cette nuit et de demain par gouvernorat ; annuaire cliniques, labos et pharmacies avec filtres CNAM, 24h/24 et urgences ; un compte clinique gère ses établissements et ses gardes (`my_facilities.php`). | CRUD complet des établissements et du planning de garde. |
| **9. Médicaments** (`medications` ⨝ `medication_categories`) | Recherche instantanée par nom, molécule, classe et prise en charge CNAM ; fiche détaillée ; un médecin ajoute, modifie et supprime ses propres fiches. **Vérificateur d'interactions** (2 à 4 médicaments + alcool) et **simulateur CNAM**. | CRUD complet des médicaments et des classes thérapeutiques. |
| **10. Avis vérifiés & favoris** (`reviews` ⨝ `appointments` ⨝ `users`, `favorites`) | Avis possible seulement après un rendez-vous **terminé** ; note moyenne affichée sur les médecins ; favoris en un clic. | CRUD des avis et modération (approuver, refuser). |
| **11. Passeport médical & carte ICE** (`patient_passports` 1-1 `users`) | Création, modification et suppression du passeport ; carte d'urgence mise à jour en direct, avec QR code SVG généré dans le navigateur ; impression ou PDF de la carte seule. | — (donnée privée du patient) |
| **12. Aide à la décision** | Comparateur de médecins (3 au maximum) ; le triage 3D pré-remplit le motif du rendez-vous. | Statistiques (anneau SVG, barres CSS) et exports CSV protégés contre l'injection de formule. |

La page d'accueil réunit ces recherches dans une barre à quatre onglets (médecin, pharmacie de garde, médicament, question). L'annuaire se consulte sans compte ; la connexion est demandée au moment de réserver.
---

## 2. Architecture MVC du projet

```text
Projet Web 2627/
├── index.php                     # Front Controller (?action=...), sessions, timeout 30 min, CSRF, routage par rôle
├── database.sql                  # Schéma MySQL InnoDB (23 tables + données de démonstration UTF-8)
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
│   ├── ProductModel.php
│   ├── OrderModel.php
│   ├── QuestionModel.php / QuestionAnswerModel.php
│   ├── FacilityModel.php / PharmacyDutyModel.php
│   ├── MedicationModel.php / MedicationCategoryModel.php
│   ├── ReviewModel.php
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
│   └── PassportController.php    # Module 11 : passeport médical & carte ICE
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
│   ├── store.php                 # Produits, catégories, panier & paiement
│   ├── assistant.php             # Chat IA & orientation symptômes
│   ├── admin_space.php           # Console Back Office (statistiques, exports CSV et 4 onglets CRUD)
│   ├── questions.php, question_show.php, question_form.php, admin_questions.php
│   ├── pharmacies.php, facilities.php, my_facilities.php, admin_facilities.php
│   ├── medications.php, medication_show.php, medication_form.php, admin_medications.php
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
   - **Base déjà installée ?** Ne ré-importez pas `database.sql`. Lancez plutôt cette commande, qui ajoute seulement les nouvelles tables :
     ```bash
     C:\xampp\php\php.exe config\auto_seed.php
     ```
   - Le planning de garde de démonstration couvre **60 jours à partir du jour de l'import**. Ensuite, ajoutez des gardes dans le Back Office.
4. **Configuration PDO (`config/database.php`)** :
   - Par défaut : `host=localhost`, `port=3306`, `dbname=rendezvouya_db`, `user=root`, mot de passe vide `''`.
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
