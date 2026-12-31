# Diagrammes UML — Rendezvouya PHP MVC (ESPRIT 2A)

Ce document présente les diagrammes UML corrigés conformément aux remarques d'encadrement :
1. **Diagramme de Cas d'Utilisation (Use Case Diagram)** corrigé : frontière système explicite, séparation stricte **Front Office / Back Office**, relations `<<include>>` obligatoires vers `S'authentifier` et `<<extend>>` pour les actions optionnelles (simulation CNAM, alerte urgence SAMU 190, changement de mot de passe).
2. **Diagramme de Classes (Class Diagram)** aligné à 100 % sur le code PHP MVC (`Database` Singleton, 18 `Models` purs, 11 `Controllers` et leur classe mère).

---

### Correspondance avec les 6 modules de l'équipe

| Module | Cas d'utilisation | Entités | Méthodes principales |
| :--- | :--- | :--- | :--- |
| **1. Utilisateur / Fiche** | S'inscrire, Gérer Fiche Santé, Gérer Utilisateurs | `UserModel` | `AuthController::register()`, `updatePatientFiche()`, `updateUserByAdmin()` |
| **2. RDV** | Consulter Profils & Prendre RDV | `AppointmentModel` | `FrontController::bookAppointment()`, `cancelAppointment()` |
| **3. Clinique / Offre** | Postuler aux Offres, Superviser Offres | `ClinicOfferModel`, `CandidatureModel` | `FrontController::submitCandidature()`, `AdminController::createClinicOffer()` |
| **4. Produit / Catégorie** | Consulter le catalogue, Gérer Produits et Catégories | `ProductModel`, `ProductCategoryModel` | `FrontController::getProductPage()`, `AdminController::createProduct()`, `createCategory()` |
| **5. Panier / Paiement** | Commander, Payer (Flouci), Annuler, Retirer avec un code, Imprimer le reçu | `OrderModel`, `OrderLineModel` | `FrontController::checkoutOrder()`, `OrderController::updateOrderStatus()`, `confirmPickup()`, `startPayment()` |
| **6. Chat IA + Secrétaire IA + Rendezvouya AI** | Décrire ses symptômes, Interroger le Secrétaire IA, Préparer un rappel, Dialoguer avec Rendezvouya AI et approuver son action | `AppointmentModel` (table `ai_consultations`), `UserModel` | `FrontController::analyzeSymptomsAndOrient()`, `askSecretaryAi()`, `AiAssistantController::getRoleContext()`, `executeApprovedAction()` |

---

## 1. Diagramme de Cas d'Utilisation Corrigé (Use Case Diagram)

### Corrections intégrées suite aux remarques d'encadrement :
- **Frontière du système** explicite : `Système Web Rendezvouya (Front Office & Back Office)`.
- **Acteurs clairement hiérarchisés** :
  - `Visiteur` (non authentifié : Inscription, Connexion)
  - `Utilisateur Authentifié` (généralisation de `Patient`, `Médecin`, `Clinique`, `Secrétaire`)
  - `Administrateur` (Back Office uniquement, protégé par RBAC `admin`)
  - `Système CNAM / Passerelle Paiement` (acteur secondaire)
- **Relations `<<include>>`** : Toute opération métier Front Office inclut obligatoirement `S'authentifier`, et toute soumission inclut `Valider les saisies & Jeton CSRF`.
- **Relations `<<extend>>`** : `Simuler remboursement CNAM` étend `Prendre un rendez-vous`; `Déclencher alerte SAMU 190` étend `Consulter Assistant IA Symptômes`.

```mermaid
flowchart LR
    V(["👤 Visiteur"])
    P(["🧑‍⚕️ Patient / Utilisateur"])
    M(["👨‍⚕️ Médecin / Clinique"])
    S(["🧑‍💼 Secrétaire médicale"])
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
            UC_STORE(("Commander Parapharmacie<br/>Panier, Livraison, Paiement"))
            UC_CARD(("Contrôler la carte<br/>e-Dinar simulée"))
            UC_RECEIPT(("Imprimer le reçu<br/>avec QR code"))
            UC_AI(("Décrire Symptômes<br/>au Chat IA"))
            UC_SECIA(("Interroger le<br/>Secrétaire IA"))
            UC_BUBBLE(("Dialoguer avec<br/>Rendezvouya AI"))
            UC_APPROVE(("Approuver l'action proposée<br/>(patient : RDV, admin : compte)"))
            UC_REMIND(("Préparer un rappel<br/>SMS / WhatsApp / Email"))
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
    P --> UC_BUBBLE
    P --> UC_ASK
    P --> UC_REVIEW
    P --> UC_FAV
    M --> UC_OFFER
    M --> UC_BUBBLE
    M --> UC_DIR
    M --> UC_ANSWER
    M --> UC_OWN
    S --> UC_SECIA
    S --> UC_BUBBLE

    UC_FICHE -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_DIR -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_OFFER -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_STORE -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_AI -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_SECIA -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_BUBBLE -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_APPROVE -.->|"&lt;&lt;extend&gt;&gt;"| UC_BUBBLE

    UC_ASK -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_ANSWER -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_REVIEW -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_FAV -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH
    UC_OWN -.->|"&lt;&lt;include&gt;&gt;"| UC_AUTH

    UC_CNAM -.->|"&lt;&lt;extend&gt;&gt;"| UC_DIR
    UC_SAMU -.->|"&lt;&lt;extend&gt;&gt;"| UC_AI
    UC_REMIND -.->|"&lt;&lt;extend&gt;&gt;"| UC_SECIA
    UC_CARD -.->|"&lt;&lt;extend&gt;&gt;"| UC_STORE
    UC_RECEIPT -.->|"&lt;&lt;extend&gt;&gt;"| UC_STORE

    A --> UC_CRUD_USER
    A --> UC_BUBBLE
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
        +deleteCandidature(int $candidatureId, UserModel $actor) array
        +findManageableOffer(int $offerId, UserModel $actor) ?ClinicOfferModel
        +updateOffer(int $offerId, UserModel $actor, array $post) array
        +deleteOffer(int $offerId, UserModel $actor) array
        +bookAppointmentByAdmin(int $adminId, array $post) array
        +updateAppointmentByAdmin(int $appointmentId, int $adminId, array $post) array
        +getCategories() ProductCategoryModel[]
        +searchWords(string $search)$ array
        +getProductPage(int $categoryId, string $search, string $sort, int $page) array
        +addToCart(int $productId, int $qty) array
        +updateCartQty(int $productId, int $qty) array
        +getDeliveryFee(float $subtotal, string $paymentMethod)$ float
        +checkoutOrder(int $userId, array $post) array
        +findOrderForUser(int $orderId, int $userId, bool $isAdmin) ?OrderModel
        +getOrderLines(int $orderId) OrderLineModel[]
        +refreshCart() string[]
        +analyzeSymptomsAndOrient(int $userId, array $post) array
        +buildSecretaryBriefing(array $appointments, ?string $today)$ array
        +buildReminderMessages(AppointmentModel $rdv, ?UserModel $doctor, ?string $today)$ array
        +askSecretaryAi(UserModel $actor, string $question) array
        +updateAppointmentStatus(int $appointmentId, string $status, ?int $doctorId) array
    }

    class OrderController {
        -PDO $db
        -AuthController $auth
        +inTransaction(PDO $db, callable $work)$ array
        +updateOrderStatus(int $id, string $status) array
        +cancelOwnOrder(int $id, int $userId) array
        +confirmPickup(int $id, string $code) array
        +expireOrders() void
        +startPayment(int $id) array
        +finishPayment(OrderModel $order) array
        +getOrderPage(?int $userId, int $page, string $search, string $status) array
        +deleteOrder(int $id) array
    }

    class AiAssistantController {
        -PDO $db
        -AuthController $auth
        +getRoleContext(UserModel $user, FrontController $front) array
        +executeApprovedAction(UserModel $user, array $payload, FrontController $front) array
        -buildSystemPrompt(array $ctx) string
    }

    class AdminController {
        -PDO $db
        -AuthController $auth
        +getDashboardData(string $search, string $roleFilter) array
        +createClinicOffer(array $post) array
        +updateCandidatureStatus(int $id, string $status) array
        +createCategory(array $post) array
        +updateCategory(int $id, array $post) array
        +deleteCategory(int $id) array
        +createProduct(array $post, array $files) array
        +updateProduct(array $post, array $files) array
        +deleteProduct(int $id) array
        +createOrder(array $post) array
        +updateOrder(int $id, array $post) array
        +updateCandidature(int $id, array $post) array
        +updateCertificate(int $id, array $post) array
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

    class ProductCategoryModel {
        -int $id
        -string $name
        -string $slug
        -string $description
        -int $productCount
        +fromArray(array $row)$ ProductCategoryModel
    }

    class ProductModel {
        -int $id
        -int $categoryId
        -string $name
        -string $sku
        -float $priceTnd
        -int $stock
        -bool $cnamReimbursable
        -string $image
        +isLowStock() bool
        +fromArray(array $row)$ ProductModel
    }

    class OrderModel {
        -int $id
        -int $userId
        -string $customerName
        -string $deliveryAddress
        -string $paymentMethod
        -float $totalTnd
        -string $status
        -string $itemsSummary
        -?int $pickupFacilityId
        -string $pickupCode
        -string $paymentId
        -string $expiresAt
        -string $paidAt
        +getReference() string
        +nextStatuses() string[]
        +canCustomerCancel() bool
        +fromArray(array $row)$ OrderModel
    }

    class OrderLineModel {
        -int $id
        -int $orderId
        -?int $productId
        -string $productName
        -float $unitPrice
        -int $quantity
        +getTotal() float
        +fromArray(array $row)$ OrderLineModel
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

    class BloodDriveModel {
        -int $id
        -string $title
        -string $governorate
        -string $address
        -string $driveDate
        -string $startTime
        -string $endTime
        -int $capacity
        -string $description
        -int $registeredCount
        +getPlacesLeft() int
        +isOver(?string $now) bool
        +fromArray(array $row)$ BloodDriveModel
    }

    class BloodRegistrationModel {
        -int $id
        -int $driveId
        -string $code
        -string $fullName
        -string $phone
        -string $birthDate
        -string $bloodGroup
        -?BloodDriveModel $drive
        +fromArray(array $row)$ BloodRegistrationModel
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

    class MedicalPassportModel {
        -int $userId
        -string $bloodGroup
        -string $allergies
        +fromArray(array $row)$ MedicalPassportModel
    }

    class PassportController {
        -PDO $db
        -AuthController $auth
        +findPassport(int $userId) ?MedicalPassportModel
        +savePassport(int $userId, array $post) array
        +deletePassport(int $userId) array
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

    class BloodDriveController {
        -PDO $db
        +getDrives(string $governorate, bool $onlyUpcoming) array
        +findDrive(int $id) ?BloodDriveModel
        +saveDrive(array $post) array
        +deleteDrive(int $id) array
        +getRegistrations(int $driveId) array
        +findRegistration(int $id) ?BloodRegistrationModel
        +findRegistrationByCode(string $code, string $phone) ?BloodRegistrationModel
        +saveRegistration(array $post, int $id, bool $isAdmin) array
        +deleteRegistration(int $id, bool $isAdmin) array
        +checkDonor(string $name, string $phone, string $birthDate, string $bloodGroup, string $driveDate)$ array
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
    Controller <|-- OrderController
    Controller <|-- BloodDriveController
    Controller <|-- MedicationController
    Controller <|-- ReviewController
    Controller <|-- PassportController
    Controller <|-- FrontController
    Controller <|-- AdminController
    Controller <|-- AiAssistantController

    AuthController --> Database : utilise
    FrontController --> Database : utilise
    AdminController --> Database : utilise
    FrontController --> AuthController : vérifie session/RBAC
    AdminController --> AuthController : requireRole('admin')
    QuestionController --> Database : utilise
    FacilityController --> Database : utilise
    OrderController --> Database : utilise
    BloodDriveController --> Database : utilise
    MedicationController --> Database : utilise
    ReviewController --> Database : utilise
    PassportController --> Database : utilise
    AiAssistantController --> Database : utilise
    AiAssistantController --> AuthController : crée un compte (admin)
    AiAssistantController --> FrontController : créneaux et réservation

    UserModel "1" -- "0..*" QuestionModel : pose
    QuestionModel "1" -- "0..*" QuestionAnswerModel : reçoit
    UserModel "1" -- "0..*" QuestionAnswerModel : répond (médecin)
    UserModel "0..1" -- "0..*" FacilityModel : gère (clinique)
    FacilityModel "1" -- "0..*" PharmacyDutyModel : assure
    BloodDriveModel "1" -- "0..*" BloodRegistrationModel : accueille
    MedicationCategoryModel "1" -- "0..*" MedicationModel : classe
    AppointmentModel "1" -- "0..1" ReviewModel : autorise
    UserModel "0..*" -- "0..*" UserModel : favoris (table favorites)

    UserModel "1" -- "0..*" AppointmentModel : réserve / consulte
    UserModel "1" -- "0..*" CandidatureModel : dépose
    ClinicOfferModel "1" -- "0..*" CandidatureModel : reçoit
    UserModel "1" -- "0..*" OrderModel : passe commande
    ProductCategoryModel "1" -- "0..*" ProductModel : classe
    OrderModel "1" *-- "1..*" OrderLineModel : contient
    ProductModel "0..1" -- "0..*" OrderLineModel : vendu dans
    FacilityModel "0..1" -- "0..*" OrderModel : pharmacie de retrait
    UserModel "1" -- "0..1" MedicalPassportModel : possède
    UserModel "0..1" -- "0..*" UserModel : emploie (médecin et secrétaire)
```
