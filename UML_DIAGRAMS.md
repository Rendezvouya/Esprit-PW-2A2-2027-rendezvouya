# Diagrammes UML — Rendezvouya PHP MVC (ESPRIT 2A)

Ce document présente les diagrammes UML corrigés conformément aux remarques d'encadrement :
1. **Diagramme de Cas d'Utilisation (Use Case Diagram)** corrigé : frontière système explicite, séparation stricte **Front Office / Back Office**, relations `<<include>>` obligatoires vers `S'authentifier` et `<<extend>>` pour les actions optionnelles (simulation CNAM, alerte urgence SAMU 190, changement de mot de passe).
2. **Diagramme de Classes (Class Diagram)** aligné à 100 % sur le code PHP MVC (`Database` Singleton, 13 `Models` purs, 7 `Controllers` et leur classe mère).

---

## 1. Diagramme de Cas d'Utilisation Corrigé (Use Case Diagram)

### Corrections intégrées suite aux remarques d'encadrement :
- **Frontière du système** explicite : `Système Web Rendezvouya (Front Office & Back Office)`.
- **Acteurs clairement hiérarchisés** :
  - `Visiteur` (non authentifié : Inscription, Connexion)
  - `Utilisateur Authentifié` (généralisation de `Patient`, `Médecin`, `Clinique`)
  - `Administrateur` (Back Office uniquement, protégé par RBAC `admin`)
  - `Système CNAM / Passerelle Paiement` (acteur secondaire)
- **Relations `<<include>>`** : Toute opération métier Front Office inclut obligatoirement `S'authentifier`, et toute soumission inclut `Valider les saisies & Jeton CSRF`.
- **Relations `<<extend>>`** : `Simuler remboursement CNAM` étend `Prendre un rendez-vous`; `Déclencher alerte SAMU 190` étend `Consulter Assistant IA Symptômes`.

```mermaid
flowchart LR
    V(["👤 Visiteur"])
    P(["🧑‍⚕️ Patient / Utilisateur"])
    M(["👨‍⚕️ Médecin / Clinique"])
    A(["🛡️ Administrateur"])
    CNAM(["🏥 Service CNAM / Paiement"])

    subgraph SYS["Système Web Rendezvouya PHP MVC"]
        UC_AUTH(("S'authentifier<br/>& Vérifier Session"))
        UC_REG(("S'inscrire<br/>(Rôle user imposé)"))
        UC_VALID(("Valider saisies PHP/JS<br/>& Jeton CSRF"))

        subgraph FO["Espace Front Office"]
            UC_FICHE(("Gérer Fiche Santé<br/>& Historique"))
            UC_DIR(("Consulter Profils Med.tn<br/>& Prendre RDV"))
            UC_CNAM(("Simuler Carte CNAM<br/>Jaune / Rouge / APCI"))
            UC_OFFER(("Postuler aux Offres<br/>Cliniques"))
            UC_STORE(("Commander Parapharmacie<br/>& Payer Carte/e-Dinar"))
            UC_AI(("Décrire Symptômes au Chat IA<br/>& Secrétaire IA"))
            UC_SAMU(("Afficher Alerte<br/>Urgence SAMU 190"))
            UC_GARDE(("Trouver une pharmacie<br/>de garde"))
            UC_MED(("Consulter un médicament"))
            UC_QA(("Lire les questions<br/>médicales"))
            UC_ASK(("Poser une question<br/>(anonyme possible)"))
            UC_ANSWER(("Répondre à une question"))
            UC_REVIEW(("Donner un avis après<br/>un RDV terminé"))
            UC_FAV(("Gérer ses favoris"))
            UC_OWN(("Gérer ses établissements<br/>& ses gardes"))
        end

        subgraph BO["Espace Back Office (Rôle Admin)"]
            UC_CRUD_USER(("Gérer Utilisateurs & Rôles<br/>CRUD Complet"))
            UC_ADMIN_MOD(("Superviser RDV, Offres,<br/>Candidatures, Produits & Commandes"))
            UC_ADMIN_QA(("Modérer questions,<br/>réponses & avis"))
            UC_ADMIN_REF(("Gérer établissements, gardes<br/>& médicaments"))
        end
    end

    V --> UC_REG
    V --> UC_AUTH
    V --> UC_DIR
    V --> UC_GARDE
    V --> UC_MED
    V --> UC_QA
    UC_REG -.->|"&lt;&lt;include&gt;&gt;"| UC_VALID

    P --> UC_FICHE
    P --> UC_DIR
    P --> UC_STORE
    P --> UC_AI
    P --> UC_ASK
    P --> UC_REVIEW
    P --> UC_FAV
    M --> UC_OFFER
    M --> UC_DIR
    M --> UC_ANSWER
    M --> UC_OWN

    UC_FICHE -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_DIR -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_OFFER -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_STORE -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_AI -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH

    UC_ASK -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_ANSWER -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_REVIEW -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_FAV -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_OWN -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH

    UC_CNAM -.->|"&lt;&lt;extend&gt;&gt;"| UC_DIR
    UC_SAMU -.->|"&lt;&lt;extend&gt;&gt;"| UC_AI

    A --> UC_CRUD_USER
    A --> UC_ADMIN_MOD
    A --> UC_ADMIN_QA
    A --> UC_ADMIN_REF
    UC_ADMIN_QA -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_ADMIN_REF -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_CRUD_USER -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_CRUD_USER -.->|"&lt;&lt;include&gt;&gt;"| UC_VALID

    UC_CNAM --- CNAM
    UC_STORE --- CNAM
```

---

## 2. Diagramme de Classes Complet (Architecture MVC Stricte)

Respect strict du **Workshop 1** :
- Les **Entités (`models/`)** contiennent uniquement les attributs privés, getters/setters et `fromArray()`.
- Les **Contrôleurs (`controllers/`)** portent toute la logique métier, les requêtes PDO préparées via `Database::getConnexion()`, la sécurité CSRF et le contrôle d'accès par rôle.

```mermaid
classDiagram
    class Database {
        -PDO $pdo$
        -__construct()
        +getConnexion()$ PDO
    }

    class Controller {
        <<abstract>>
        #capture(string $filePath, array $data) string
        +render(string $view, array $data, string $layout) void
        +e(?string $value)$ string
    }

    class AuthController {
        -PDO $db
        +ALLOWED_ROLES$ array
        +ALLOWED_BLOOD_GROUPS$ array
        +ALLOWED_GOVERNORATES$ array
        +isAuthenticated() bool
        +requireAuth() void
        +hasRole(string $role) bool
        +requireRole(string $role) void
        +getCsrfToken() string
        +verifyCsrfToken(?string $token) bool
        +register(array $post) array
        +login(array $post) array
        +logout() void
        +getAllUsers(string $search, string $roleFilter) UserModel[]
        +createUserByAdmin(array $post) array
        +updateUserByAdmin(array $post) array
        +deleteUserByAdmin(int $targetId, int $adminId) array
        +updatePatientFiche(int $userId, array $post) array
        +getUserHistory(int $userId) array
    }

    class FrontController {
        -PDO $db
        -AuthController $auth
        +getMedSpecialtyCatalog() array
        +getDoctors(string $spec, string $gov, string $search) UserModel[]
        +simulateCnam(float $fee, string $cardType) array
        +bookAppointment(int $patientId, array $post) array
        +cancelAppointment(int $appointmentId, int $userId) array
        +getClinicOffers(string $gov) ClinicOfferModel[]
        +submitCandidature(int $userId, array $post) array
        +getProducts(int $categoryId) ProductModel[]
        +addToCart(int $productId, int $qty) array
        +checkoutOrder(int $userId, array $post) array
        +analyzeSymptomsAndOrient(int $userId, array $post) array
    }

    class AdminController {
        -PDO $db
        -AuthController $auth
        +getDashboardData(string $search, string $roleFilter) array
        +updateAppointmentStatus(int $id, string $status) array
        +createClinicOffer(array $post) array
        +updateCandidatureStatus(int $id, string $status) array
        +createProduct(array $post) array
        +deleteProduct(int $id) array
        +updateOrderStatus(int $id, string $status) array
    }

    class UserModel {
        -int $id
        -string $username
        -string $email
        -string $password
        -string $role
        -string $fullName
        -string $phone
        -string $governorate
        -string $specialty
        -float $consultationFee
        -string $bloodGroup
        -string $allergies
        -string $chronicConditions
        +fromArray(array $row)$ UserModel
    }

    class AppointmentModel {
        -int $id
        -int $patientId
        -int $doctorId
        -string $appointmentDate
        -string $appointmentTime
        -string $visitReason
        -string $cnamCardType
        -float $estimatedReimbursement
        -float $patientPayRest
        -string $status
        +fromArray(array $row)$ AppointmentModel
    }

    class ClinicOfferModel {
        -int $id
        -string $clinicName
        -string $title
        -string $specialty
        -string $governorate
        -string $contractType
        -string $salaryRange
        -string $status
        +fromArray(array $row)$ ClinicOfferModel
    }

    class CandidatureModel {
        -int $id
        -int $offerId
        -int $userId
        -string $applicantName
        -string $applicantEmail
        -string $applicantPhone
        -int $experienceYears
        -string $status
        +fromArray(array $row)$ CandidatureModel
    }

    class ProductModel {
        -int $id
        -int $categoryId
        -string $name
        -string $sku
        -float $priceTnd
        -int $stock
        -bool $cnamReimbursable
        +fromArray(array $row)$ ProductModel
    }

    class OrderModel {
        -int $id
        -int $userId
        -string $customerName
        -string $paymentMethod
        -string $cardLast4
        -float $totalTnd
        -string $status
        +fromArray(array $row)$ OrderModel
    }

    class QuestionModel {
        -int $id
        -int $userId
        -string $specialty
        -string $title
        -string $body
        -string $medicalContext
        -bool $isAnonymous
        -string $status
        -string $createdAt
        +fromArray(array $row)$ QuestionModel
    }

    class QuestionAnswerModel {
        -int $id
        -int $questionId
        -int $doctorId
        -string $body
        -string $status
        -string $createdAt
        +fromArray(array $row)$ QuestionAnswerModel
    }

    class FacilityModel {
        -int $id
        -?int $ownerId
        -string $type
        -string $name
        -string $governorate
        -string $address
        -string $phone
        -?float $latitude
        -?float $longitude
        -string $openingHours
        -bool $acceptsCnam
        -bool $open247
        -bool $hasEmergency
        -string $description
        +fromArray(array $row)$ FacilityModel
    }

    class PharmacyDutyModel {
        -int $id
        -int $facilityId
        -string $dutyDate
        -string $dutyType
        -string $startTime
        -string $endTime
        -string $notes
        +fromArray(array $row)$ PharmacyDutyModel
    }

    class MedicationModel {
        -int $id
        -int $categoryId
        -?int $createdBy
        -string $name
        -string $activeIngredient
        -string $dosage
        -string $form
        -string $laboratory
        -bool $cnamCovered
        -bool $needsPrescription
        -string $indications
        -string $contraindications
        -string $sideEffects
        +fromArray(array $row)$ MedicationModel
    }

    class MedicationCategoryModel {
        -int $id
        -string $name
        -string $description
        +fromArray(array $row)$ MedicationCategoryModel
    }

    class ReviewModel {
        -int $id
        -int $appointmentId
        -int $rating
        -string $comment
        -string $status
        -string $createdAt
        +fromArray(array $row)$ ReviewModel
    }

    class QuestionController {
        -PDO $db
        -AuthController $auth
        +searchQuestions(string $specialty, string $search, string $state, int $authorId) array
        +findVisibleQuestion(int $id, int $viewerId, bool $isAdmin) ?QuestionModel
        +findEditableQuestion(int $id, int $userId) ?QuestionModel
        +getAnswers(int $questionId) array
        +saveQuestion(array $post, int $userId) array
        +deleteQuestion(int $id, ?int $userId) array
        +saveAnswer(array $post, int $doctorId) array
        +deleteAnswer(int $id, ?int $doctorId) array
        +getAllQuestions(string $status, string $search) array
        +getAllAnswers() array
        +saveQuestionByAdmin(array $post, int $adminId) array
        +setQuestionStatus(int $id, string $status) array
        +saveAnswerByAdmin(array $post) array
    }

    class FacilityController {
        -PDO $db
        -AuthController $auth
        +getDuties(string $governorate, string $when) array
        +searchFacilities(string $type, string $governorate, string $search, array $badges) array
        +getOwnedFacilities(int $ownerId) array
        +getUpcomingDuties(?int $ownerId) array
        +saveFacility(array $post, ?int $ownerId) array
        +deleteFacility(int $id, ?int $ownerId) array
        +saveDuty(array $post, ?int $ownerId) array
        +deleteDuty(int $id, ?int $ownerId) array
    }

    class MedicationController {
        -PDO $db
        -AuthController $auth
        +searchMedications(string $search, int $categoryId, bool $cnamOnly) array
        +findMedication(int $id) ?MedicationModel
        +getCategories() array
        +saveMedication(array $post, int $userId, bool $isAdmin) array
        +deleteMedication(int $id, int $userId, bool $isAdmin) array
        +saveCategory(array $post) array
        +deleteCategory(int $id) array
    }

    class ReviewController {
        -PDO $db
        -AuthController $auth
        +getDoctorReviews(int $doctorId) array
        +getPatientReviews(int $patientId) array
        +getAllReviews(string $status) array
        +getReviewableAppointments(?int $patientId) array
        +findReviewableAppointment(int $appointmentId, int $patientId) ?AppointmentModel
        +findPatientReview(int $reviewId, int $patientId) ?ReviewModel
        +saveReview(array $post, ?int $patientId) array
        +deleteReview(int $id, ?int $patientId) array
        +setReviewStatus(int $id, string $status) array
        +toggleFavorite(int $userId, int $doctorId) array
        +getFavoriteIds(int $userId) array
        +getFavoriteDoctors(int $userId) array
    }

    Controller <|-- AuthController
    Controller <|-- QuestionController
    Controller <|-- FacilityController
    Controller <|-- MedicationController
    Controller <|-- ReviewController
    Controller <|-- FrontController
    Controller <|-- AdminController

    AuthController --> Database : utilise
    FrontController --> Database : utilise
    AdminController --> Database : utilise
    FrontController --> AuthController : vérifie session/RBAC
    AdminController --> AuthController : requireRole('admin')
    QuestionController --> Database : utilise
    FacilityController --> Database : utilise
    MedicationController --> Database : utilise
    ReviewController --> Database : utilise

    UserModel "1" -- "0..*" QuestionModel : pose
    QuestionModel "1" -- "0..*" QuestionAnswerModel : reçoit
    UserModel "1" -- "0..*" QuestionAnswerModel : répond (médecin)
    UserModel "0..1" -- "0..*" FacilityModel : gère (clinique)
    FacilityModel "1" -- "0..*" PharmacyDutyModel : assure
    MedicationCategoryModel "1" -- "0..*" MedicationModel : classe
    AppointmentModel "1" -- "0..1" ReviewModel : autorise
    UserModel "0..*" -- "0..*" UserModel : favoris (table favorites)

    UserModel "1" -- "0..*" AppointmentModel : réserve / consulte
    UserModel "1" -- "0..*" CandidatureModel : dépose
    ClinicOfferModel "1" -- "0..*" CandidatureModel : reçoit
    UserModel "1" -- "0..*" OrderModel : passe commande
    OrderModel "1" ..> "1..*" ProductModel : contient
```
