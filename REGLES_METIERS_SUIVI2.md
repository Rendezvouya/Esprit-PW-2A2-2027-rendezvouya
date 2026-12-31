# Dossier de Préparation Coaching — Suivi 2 (ESPRIT 2A Technologies Web)

**Encadrante :** Mme IBN ELFEKIH Oumeima  
**Projet :** Rendezvouya — Plateforme Médicale Tunisienne (PHP 8+ MVC / POO / PDO MySQL)  
**Équipe GitHub :** `Rendezvouya/rendezvouya-web` (`Mostfa2006-dev`, `amenallahouaja-sudo`, `MohammedFirasOuaja`, `el3ch`)

---

## 1. CRUD de Deux Entités Liées par Jointure (Front Office & Back Office)

Chaque binôme d'entités est relié par clé étrangère (`FOREIGN KEY ... ON DELETE CASCADE`) et interrogé via des requêtes `JOIN` préparées en PDO :

| Paire d'entités liées (Jointure SQL) | Front Office | Back Office (`requireRole('admin')`) |
| :--- | :--- | :--- |
| **`users` ↔ `appointments`** (`JOIN users p ... JOIN users d ...`) | **C** : Réserver un RDV (`book_rdv`) <br>**R** : Consulter annuaire Med.tn & mes RDV (`directory`, `user_space`) <br>**U** : Modifier / reprogrammer date & heure (`reschedule_rdv`) <br>**D** : Annuler un RDV (`cancel_rdv`) | **C / R / U / D** complet sur `users` & rôles (`admin_user_create`, `admin_user_update`, `admin_user_delete`) + **R / U / D** sur `appointments` (`admin_rdv_status`, `admin_rdv_delete`). |
| **`clinic_offers` ↔ `candidatures`** (`JOIN clinic_offers o ON c.offer_id = o.id`) | **C** : Déposer une candidature (`apply_offer`) <br>**R** : Filtrer les offres & suivre mes candidatures (`offers`) | **C** : Publier une offre clinique (`admin_offer_create`) <br>**R / U** : Superviser & accepter/refuser les candidatures (`admin_candidature_status`). |
| **`product_categories` ↔ `products`** (`JOIN product_categories c ON p.category_id = c.id`) | **R** : Parcourir le catalogue par catégorie, recherche, tri et pages de 12 produits (`store`) <br>**C / U / D** : Panier & commande (`cart_add`, `cart_update`, `cart_remove`, `checkout`) | **C / R / U / D** des deux entités : catégories (`admin_category_create`, `admin_category_update`, `admin_category_delete`) et produits, tous les champs et la photo (`admin_product_create`, `admin_product_update`, `admin_product_delete`). |

### Modules inspirés de Med.tn

| Entités liées | Front Office | Back Office (`requireRole('admin')`) |
| :--- | :--- | :--- |
| **`questions` ↔ `question_answers` ↔ `users`** | **C** : poser une question (`question_save`), répondre (`answer_save`, médecin) <br>**R** : rechercher et lire (`questions`, `question_show`) <br>**U** : modifier sa question ou sa réponse <br>**D** : supprimer la sienne (`question_delete`, `answer_delete`) | **C / R / U / D** des deux entités (`admin_question_save`, `admin_question_delete`, `admin_answer_save`, `admin_answer_delete`) + modération (`admin_question_status`). |
| **`facilities` ↔ `pharmacy_duties`** (`JOIN facilities f ON d.facility_id = f.id`) | **R** : gardes et annuaire (`pharmacies`, `facilities`) <br>**C / U / D** : un compte clinique gère ses établissements et ses gardes (`facility_save`, `facility_delete`, `duty_save`, `duty_delete`) | **C / R / U / D** des deux entités (`admin_facility_*`, `admin_duty_*`). |
| **`medication_categories` ↔ `medications`** | **R** : recherche et fiche (`medications`, `medication_show`) <br>**C / U / D** : un médecin gère ses propres fiches (`medication_save`, `medication_delete`) | **C / R / U / D** des deux entités (`admin_medication_*`, `admin_medcat_*`). |
| **`reviews` ↔ `appointments` ↔ `users`** + `favorites` | **C / U / D** : son avis (`review_save`, `review_delete`), favoris (`favorite_toggle`) <br>**R** : avis approuvés sur le profil du médecin | **C / R / U / D** (`admin_review_*`) + modération (`admin_review_status`). |
| **`blood_drives` ↔ `blood_registrations`** (`JOIN blood_drives d ON r.drive_id = d.id`) | Sans compte. **C** : s'inscrire (`blood_register`) <br>**R** : collectes et places restantes (`blood_drives`), retrouver son inscription (`blood_find`) <br>**U** : la modifier (`blood_update`) <br>**D** : l'annuler (`blood_cancel`) | **C / R / U / D** des deux entités (`admin_blood_drive_*`, `admin_blood_registration_*`). |
---

## 2. Règles Métiers (Simples & Avancées)

### A. Règles Métiers Simples (Implémentées & Validées PHP + JS)
1. **Intégrité des comptes & Rôles (`AuthController`)** :
   - Unicité stricte de `email` et `username` (`existsByEmailOrUsername()`).
   - Mot de passe >= 8 caractères + confirmation obligatoire + hachage `password_hash(..., PASSWORD_DEFAULT)`.
   - Rôle `'user'` imposé côté serveur lors de toute inscription publique (aucune auto-promotion `'admin'`).
   - Protection du dernier administrateur : impossible de supprimer son propre compte admin connecté ni de supprimer/rétrograder le dernier administrateur actif.
2. **Contraintes Calendrier RDV (`FrontController`)** :
   - Date de rendez-vous obligatoirement >= date du jour.
   - **Anti-double réservation** : blocage automatique si le médecin possède déjà un RDV non annulé sur le même couple `(appointment_date, appointment_time)` (vérifié à la création ET lors de la reprogrammation). La vérification et l'écriture sont dans une même transaction, avec `SELECT ... FOR UPDATE` sur la ligne du médecin : si deux patients valident en même temps, un seul obtient le créneau.
   - **Créneaux** : ils suivent la durée de la spécialité (20 à 60 min), et un créneau déjà passé est refusé. Un rendez-vous annulé ou terminé ne peut plus être déplacé.
   - **Type de visite** : cabinet, téléconsultation ou domicile, limité aux services cochés par le médecin. Il est écrit en première ligne de `appointments.notes`.
   - **Compte clinique** : ne peut pas prendre de rendez-vous (refus dans `bookAppointment()`, formulaire masqué).
   - **Référence** : `RDV-000042`, calculée depuis l'id (`AppointmentModel::getReference()`), sans colonne en base.
   - **Export agenda** (`appointment_ics`) : fichier `.ics` réservé au patient, au médecin du rendez-vous et à l'admin. Le motif et les notes n'y figurent pas.
3. **Contraintes E-Commerce & Stock (`FrontController` / `AdminController` / `OrderController`)** :
   - Un produit d'une commande pas encore expédiée n'est pas supprimé (`AdminController::deleteProduct`), ni une catégorie qui contient des produits.
   - Si un produit est vendu pendant que l'admin le modifie, l'ancien stock n'écrase pas le nouveau.
   - 3 unités au maximum d'un même produit par panier (`FrontController::MAX_PER_PRODUCT`), contrôlées à l'ajout, à la modification et à la commande. Le compteur du panier indique le nombre de produits différents.
   - Vérification du stock avant ajout au panier et décrémentation atomique sous transaction PDO (`beginTransaction` / `commit` / `rollBack`) lors du paiement. Si un autre client a pris les dernières unités, toute la commande est annulée.
   - Livraison offerte dès 80 TND, sinon 7 TND ; retrait en pharmacie toujours gratuit. Le total est calculé par le serveur.
   - `order_items` garde le nom et le prix payés, même si le produit change ensuite. Le reçu `CMD-000042` est réservé au client et à l'admin (403).
   - Validation stricte téléphone tunisien (8 chiffres), format carte bancaire/e-Dinar (12-19 chiffres et clé de Luhn, `MM/AA` non dépassé, CVV 3-4 chiffres). La carte est simulée et jamais enregistrée.
   - **Panier à jour** (`FrontController::refreshCart`) : un prix modifié, un stock réduit ou un produit supprimé est annoncé au client, qui valide de nouveau. Un double clic sur « Valider » renvoie au même reçu.
   - **Retrait en pharmacie** : code à 6 chiffres visible par le client seulement, demandé par l'admin pour terminer la commande. 2 retraits en attente au maximum par client ; après 48 h, la commande est annulée et le stock rendu (`OrderController::expireOrders`).
   - **Statuts** (`OrderModel::nextStatuses`) : à régler ou payée, expédiée, terminée ; annulée possible avant la fin, sans retour en arrière. `orders.paid_at` garde la date du paiement. Chaque changement est écrit dans l'historique du client.
   - **Annulation** : le client annule avant l'expédition, et les articles reviennent en stock. Seule une commande annulée se supprime ; un compte avec une commande en cours ne se supprime pas (`AuthController::deleteUserByAdmin`).
   - **Paiement Flouci** (si les clés sont renseignées) : la commande est « payée » seulement quand Flouci confirme au serveur le statut, le montant et la référence. Un paiement refusé ou abandonné annule la commande et rend le stock. Une commande payée puis annulée est signalée « À rembourser ».
   - **Commandes simultanées** : produits verrouillés toujours dans le même ordre, et transaction relancée en cas de blocage MySQL (`OrderController::inTransaction`).
4. **Contraintes Recrutement Clinique (`FrontController`)** :
   - Candidature refusée si l'offre est clôturée, motivation < 15 caractères, ou années d'expérience hors `[0..50]`.

5. **Questions médicales (`QuestionController`)** :
   - Une question envoyée ou modifiée par un patient passe en `pending` : l'admin la relit avant publication.
   - L'auteur peut la modifier tant qu'aucun médecin n'a répondu. Il peut la supprimer à tout moment.
   - Seul un médecin peut répondre, et seulement à une question publiée. La question devient alors `answered`. Si la dernière réponse visible est supprimée ou masquée, elle redevient `published`.
   - Question anonyme : la requête SQL renvoie « Patient anonyme » à la place du nom.
6. **Gardes de pharmacie (`FacilityController`)** :
   - Une garde appartient à un établissement de type `pharmacy`, avec une seule garde par pharmacie, date et type (`UNIQUE`).
   - Une garde de nuit peut passer minuit. Avant 08:00, « Cette nuit » affiche donc la nuit commencée la veille.
   - Un compte clinique ne modifie que ses établissements (`owner_id`).
7. **Médicaments (`MedicationController`)** :
   - Pas de doublon nom + dosage + forme. Un médecin ne modifie que ses fiches (`created_by`).
   - Une classe thérapeutique qui contient des médicaments ne peut pas être supprimée.
8. **Avis vérifiés (`ReviewController`)** :
   - Un avis exige un rendez-vous `completed` du patient, et un seul avis est possible par rendez-vous (`UNIQUE`).
   - Un avis nouveau ou modifié est `pending`. Aucune note de médecin n'est publique (CNOM, décret n° 93-1155) : le patient ne voit que ses propres retours.
   - Un rendez-vous terminé ne peut plus être annulé.

### B. Règles Métiers Avancées (Valeur Ajoutée Thématique Santé Tunisie)
1. **Simulateur Intelligent de Remboursement CNAM (Implémenté)** :
   - Calcul automatique selon les 4 régimes tunisiens (`Carnet Jaune 70%`, `Carnet Rouge 90%`, `APCI Maladie Chronique 100%`, `Sans CNAM 0%`) côté JS (aperçu instantané) et recalculé côté serveur PHP lors de la réservation pour persister `estimated_reimbursement` et `patient_pay_rest` sans faire confiance au client.
2. **Triage IA Symptômes → Spécialiste & Détection Urgence Vitale SAMU 190 (Implémenté)** :
   - Analyse des symptômes (français / darija) + tranche d'âge (`adult`, `child`, `senior`) pour orienter le patient vers le bon spécialiste (`Cardiologie`, `Pédiatrie`, `Dermatologie`, `Ophtalmologie`, `ORL`, `Médecine Générale`) et afficher immédiatement les médecins disponibles.
   - Déclenchement d'une **alerte critique SAMU 190** en présence de signes d'urgence vitale (`douleur thoracique`, `AVC`, `détresse respiratoire`, `paralysie`).
3. **Journal d'Audit & Traçabilité Médicale (`user_history` — Implémenté)** :
   - Enregistrement automatique de chaque événement clé (`AUTH_LOGIN`, `FICHE_UPDATE`, `RDV_BOOKED`, `RDV_UPDATED`, `RDV_CANCELLED`, `CANDIDATURE_SENT`, `ORDER_PLACED`, `AI_TRIAGE`).
4. **Secrétaire IA (Implémenté)** :
   - Briefing du jour lu dans l'agenda : signe d'alerte, puis Triage 3D, puis besoin d'accessibilité, puis demande en attente.
   - « Rappel IA » : SMS, WhatsApp ou email prêt à copier. Le motif n'y figure jamais, et un patient sourd est invité à répondre par écrit.
   - Chaque compte ne voit que son cabinet ; l'admin voit tous les cabinets.
5. **Propositions Avancées à Discuter en Coaching (Suivi 2 → Suivi 3)** :
   - **Liste d'attente intelligente (Waitlist)** : notification automatique au patient suivant dès qu'un créneau est annulé.
   - **Convocation RDV PDF avec QR Code** : téléchargement d'un justificatif de rendez-vous scannable à l'accueil de la clinique.
   - **Score de compatibilité Candidat / Offre Clinique** : classement automatique des candidatures selon la spécialité et l'expérience requise.
   - **Rappels automatiques 24h avant RDV** : réduction de l'absentéisme (no-show).

---

## 3. Exigences Techniques Obligatoires (Checklist Conformité)
- [x] **Architecture MVC 3 couches** : `models/` (entités pures), `controllers/` (logique + PDO), `views/` (`layout.php` Front Office & `layout_admin.php` Back Office).
- [x] **POO stricte** : `declare(strict_types=1)`, attributs privés typés, getters/setters, héritage `Controller`.
- [x] **PDO obligatoire** : Singleton `Database::getConnexion()` + requêtes préparées (`prepare` / `execute`) partout.
- [x] **Validation PHP + JS** : Double validation sur tous les formulaires + protection CSRF (`hash_equals`) + échappement XSS (`htmlspecialchars`).
- [x] **Traçabilité Git & GitHub Project Board** : Dépôt d'équipe `Rendezvouya/rendezvouya-web` avec branches individuelles (`team/*`, `develop`, `main`) et Issues structurées pour le suivi Suivi 2.
