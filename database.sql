-- ============================================================================
-- Rendezvouya — ESPRIT 2A Technologies Web (PHP MVC)
-- Base de données MySQL / MariaDB (phpMyAdmin ready)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+01:00";

CREATE DATABASE IF NOT EXISTS `rendezvouya_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rendezvouya_db`;

-- ----------------------------------------------------------------------------
-- 1. MODULE UTILISATEURS, ROLES & FICHE PATIENT (Workshop 1 + Module 1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'doctor', 'secretary', 'clinic', 'admin') NOT NULL DEFAULT 'user',
  `employer_doctor_id` INT UNSIGNED NULL DEFAULT NULL,
  `doctor_title` ENUM('', 'Dr.', 'Pr.') NOT NULL DEFAULT '',
  `full_name` VARCHAR(120) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `governorate` VARCHAR(60) NOT NULL DEFAULT 'Tunis',
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `specialty` VARCHAR(100) NOT NULL DEFAULT '',
  `cnam_mode` VARCHAR(50) NOT NULL DEFAULT 'Conventionné CNAM',
  `consultation_fee` DECIMAL(8,2) NOT NULL DEFAULT 45.00,
  `avatar_path` VARCHAR(255) NOT NULL DEFAULT '',
  `bio` TEXT NULL,
  `blood_group` VARCHAR(10) NOT NULL DEFAULT '',
  `allergies` TEXT NULL,
  `chronic_conditions` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_specialty` (`specialty`),
  KEY `idx_users_governorate` (`governorate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`user_id`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token_hash`),
  KEY `idx_reset_user` (`user_id`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `doctor_certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `institution` VARCHAR(150) NOT NULL DEFAULT '',
  `year_obtained` VARCHAR(10) NOT NULL DEFAULT '',
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cert_doctor` (`doctor_id`),
  CONSTRAINT `fk_cert_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_fiches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `cnam_status` VARCHAR(60) NOT NULL DEFAULT 'Non vérifié',
  `blood_group` VARCHAR(10) NOT NULL DEFAULT '',
  `allergies` TEXT NULL,
  `chronic_conditions` TEXT NULL,
  `admin_notes` TEXT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fiche_doc_pat` (`doctor_id`, `patient_id`),
  KEY `idx_fiche_doctor` (`doctor_id`),
  KEY `idx_fiche_patient` (`patient_id`),
  CONSTRAINT `fk_fiche_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fiche_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fiche_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fiche_id` INT UNSIGNED NOT NULL,
  `visit_date` DATE NOT NULL,
  `vitals` VARCHAR(150) NOT NULL DEFAULT '',
  `diagnosis` TEXT NOT NULL,
  `ordonnance` TEXT NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_entry_fiche` (`fiche_id`),
  CONSTRAINT `fk_entry_fiche` FOREIGN KEY (`fiche_id`) REFERENCES `patient_fiches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. MODULE RDV & PROFILS MED.TN (Module 2)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` VARCHAR(10) NOT NULL,
  `visit_reason` VARCHAR(150) NOT NULL,
  `cnam_card_type` ENUM('jaune', 'rouge', 'apci', 'none') NOT NULL DEFAULT 'jaune',
  `estimated_reimbursement` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `patient_pay_rest` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('confirmed', 'pending', 'cancelled', 'completed') NOT NULL DEFAULT 'confirmed',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rdv_patient` (`patient_id`),
  KEY `idx_rdv_doctor` (`doctor_id`),
  KEY `idx_rdv_date` (`appointment_date`),
  CONSTRAINT `fk_rdv_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rdv_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. MODULE CLINIQUE, OFFRES & CANDIDATURES (Module 3)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clinic_offers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clinic_name` VARCHAR(120) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `contract_type` VARCHAR(40) NOT NULL DEFAULT 'CDI',
  `salary_range` VARCHAR(80) NOT NULL DEFAULT '',
  `description` TEXT NOT NULL,
  `status` ENUM('open', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_offers_gov` (`governorate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `candidatures` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `offer_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `applicant_name` VARCHAR(120) NOT NULL,
  `applicant_email` VARCHAR(120) NOT NULL,
  `applicant_phone` VARCHAR(20) NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `experience_years` INT UNSIGNED NOT NULL DEFAULT 0,
  `motivation` TEXT NOT NULL,
  `status` ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cand_offer` (`offer_id`),
  KEY `idx_cand_user` (`user_id`),
  CONSTRAINT `fk_cand_offer` FOREIGN KEY (`offer_id`) REFERENCES `clinic_offers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cand_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4 & 5. MODULES PRODUIT / CATEGORIE & COMMANDE / PANIER / PAIEMENT
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `price_tnd` DECIMAL(8,2) NOT NULL,
  `stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `cnam_reimbursable` TINYINT(1) NOT NULL DEFAULT 0,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_sku` (`sku`),
  KEY `idx_prod_cat` (`category_id`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `delivery_address` VARCHAR(255) NOT NULL,
  `payment_method` ENUM('card', 'edinar', 'cash_on_delivery', 'pickup') NOT NULL DEFAULT 'card',
  `card_holder` VARCHAR(120) NOT NULL DEFAULT '',
  `card_last4` VARCHAR(4) NOT NULL DEFAULT '',
  `total_tnd` DECIMAL(10,2) NOT NULL,
  `status` ENUM('paid', 'pending', 'shipped', 'cancelled') NOT NULL DEFAULT 'paid',
  `items_summary` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. MODULE CHAT IA + SECRETAIRE IA (Module 6)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_consultations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `age_group` ENUM('adult', 'child', 'senior') NOT NULL DEFAULT 'adult',
  `symptoms` TEXT NOT NULL,
  `recommended_specialty` VARCHAR(100) NOT NULL,
  `recommended_doctor` VARCHAR(120) NOT NULL DEFAULT '',
  `urgency_badge` VARCHAR(60) NOT NULL DEFAULT 'Consultation standard',
  `guidance_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_user` (`user_id`),
  CONSTRAINT `fk_ai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- DONNEES DE DEMONSTRATION (Mot de passe bcrypt pour tous les comptes demo : "password")
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `doctor_title`, `full_name`, `phone`, `governorate`, `address`, `latitude`, `longitude`, `specialty`, `cnam_mode`, `consultation_fee`, `avatar_path`, `bio`, `blood_group`, `allergies`, `chronic_conditions`) VALUES
(1, 'admin_esprit', 'admin@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '', 'Administrateur Rendezvouya', '71000100', 'Tunis', 'Siège Rendezvouya, Centre Urbain Nord, Tunis', 36.8465000, 10.1972000, '', 'Système Central', 0.00, '', NULL, 'O+', 'Aucune', 'Aucune'),
(2, 'patient_youssef', 'patient@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '', 'Youssef Ben Ali', '22345678', 'Tunis', '14 Avenue Habib Bourguiba, Tunis', 36.8002000, 10.1860000, '', 'Carnet Jaune CNAM', 0.00, '', NULL, 'A+', 'Pénicilline', 'Asthme léger'),
(3, 'clinique_carthage', 'clinique@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'clinic', '', 'Clinique Internationale Carthage', '71888999', 'Tunis', 'Centre Urbain Nord, Tunis', 36.8471000, 10.1981000, 'Clinique Pluridisciplinaire', 'Conventionné CNAM', 0.00, '', NULL, '', '', ''),
(4, 'dr_amira_khelifi', 'amira.khelifi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Amira Khelifi', '71234567', 'Tunis', 'Immeuble Médical Pasteur, Centre Urbain Nord, Tunis', 36.8465000, 10.1972000, 'Cardiologie', 'Conventionné CNAM', 80.00, '', 'Professeure en Cardiologie, diplômée de la Faculté de Médecine de Tunis. Spécialisée en échocardiographie, hypertension et suivi coronarien.', 'O+', '', ''),
(5, 'dr_karim_trabelsi', 'karim.trabelsi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Karim Trabelsi', '74567890', 'Sfax', 'Immeuble Dar Ettabib, Route de Tunis Km 2, Sfax', 34.7406000, 10.7603000, 'Dermatologie', 'Tiers Payant CNAM', 80.00, '', 'Dermatologue et vénérologue. Prise en charge des maladies de la peau, dermatoscopie numérique et allergologie cutanée.', 'B+', '', ''),
(6, 'dr_salma_gharbi', 'salma.gharbi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Salma Gharbi', '73445566', 'Sousse', 'Boulevard 14 Janvier, Khezama Ouest, Sousse', 35.8404000, 10.6186000, 'Pédiatrie', 'Conventionné CNAM', 80.00, '', 'Pédiatre conventionnée CNAM. Suivi du nourrisson, vaccinations, allergies respiratoires et nutrition infantile.', 'A-', '', ''),
(7, 'dr_mehdi_bouazizi', 'mehdi.bouazizi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Mehdi Bouazizi', '71654321', 'Tunis', 'Avenue du Roi Abdelaziz Al Saoud, El Manar 2, Tunis', 36.8364000, 10.1536000, 'Ophtalmologie', 'Conventionné CNAM', 80.00, '', 'Professeur en Ophtalmologie et chirurgie réfractive. Fond d\'œil, glaucome et chirurgie de la cataracte.', 'O+', '', ''),
(8, 'dr_ines_mansouri', 'ines.mansouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Ines Mansouri', '73901234', 'Monastir', 'Avenue de l\'Indépendance, Centre Ville, Monastir', 35.7643000, 10.8113000, 'ORL', 'Conventionné CNAM', 80.00, '', 'Spécialiste ORL et chirurgie cervico-faciale. Audiométrie, troubles de l\'équilibre et sinusites chroniques.', 'AB+', '', ''),
(9, 'dr_houssem_jaziri', 'houssem.jaziri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Houssem Jaziri', '71987654', 'Ariana', 'Avenue Othman Ibn Affane, El Menzah 6, Ariana', 36.8489000, 10.1658000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin de famille conventionné CNAM. Suivi global, maladies chroniques (diabète, HTA), bilans et certificats médicaux.', 'A+', '', ''),
(10, 'dr_yasmine_bensalem', 'yasmine.bensalem@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Yasmine Ben Salem', '71962110', 'Tunis', 'Rue de la Bourse, Les Berges du Lac 2, Tunis', 36.8398000, 10.2422000, 'Psychiatrie', 'Conventionné CNAM', 100.00, '', 'Psychiatre. Prise en charge de l\'anxiété, troubles du sommeil, burn-out et dépression.', 'O-', '', ''),
(11, 'dr_tarek_hammami', 'tarek.hammami@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Tarek Hammami', '71824500', 'Ariana', 'Avenue Hédi Nouira, Ennasr 2, Ariana', 36.8628000, 10.1620000, 'Neurologie', 'Conventionné CNAM', 100.00, '', 'Neurologue. Prise en charge des migraines, épilepsie, électromyogramme (EMG) et pathologies neuro-vasculaires.', 'B+', '', ''),
(12, 'dr_nadia_mansour', 'nadia.mansour@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Nadia Mansour', '71742300', 'Tunis', 'Avenue Habib Bourguiba, La Marsa, Tunis', 36.8784000, 10.3247000, 'Pédiatrie', 'Conventionné CNAM', 80.00, '', 'Pédiatre à La Marsa. Suivi néonatal, pédiatrie préventive et urgences pédiatriques.', 'A+', '', ''),
(13, 'dr_sami_benyoussef', 'sami.benyoussef@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Sami Ben Youssef', '72285400', 'Nabeul', 'Avenue Habib Thameur, Centre Ville, Nabeul', 36.4561000, 10.7376000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin généraliste à Nabeul. Consultations adultes et enfants, suivi tensionnel et diabétologie de première ligne.', 'O+', '', ''),
(14, 'dr_meriem_chouchane', 'meriem.chouchane@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Meriem Chouchane', '71861200', 'Tunis', 'Rue du Lac Léman, Les Berges du Lac 1, Tunis', 36.8325000, 10.2335000, 'Psychothérapie', 'Remboursement Direct', 120.00, '', 'Médecin psychothérapeute (TCC & thérapie familiale). Accompagnement stress chronique, phobies et traumatismes.', 'A+', '', ''),
(15, 'dr_walid_benayed', 'walid.benayed@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Walid Ben Ayed', '71753900', 'Tunis', 'Avenue Alain Savary, Cité El Khadra, Tunis', 36.8278000, 10.1869000, 'Orthopédie', 'Conventionné CNAM', 80.00, '', 'Chirurgien orthopédiste et traumatologue. Arthroscopie du genou, chirurgie du sport et prothèses articulaires.', 'O+', '', ''),
(16, 'dr_sonia_dridi', 'sonia.dridi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Sonia Dridi', '71235890', 'Tunis', 'Avenue Habib Bourguiba, Le Bardo, Tunis', 36.8092000, 10.1406000, 'Gynécologie', 'Conventionné CNAM', 80.00, '', 'Gynécologue-obstétricienne. Suivi de grossesse, échographie 3D/4D et dépistage préventif.', 'B+', '', ''),
(17, 'dr_anis_kallel', 'anis.kallel@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Anis Kallel', '71342100', 'Tunis', 'Avenue de la Liberté, Lafayette, Tunis', 36.8087000, 10.1797000, 'Gastro-entérologie', 'Conventionné CNAM', 80.00, '', 'Gastro-entérologue et hépatologue. Endoscopie digestive, reflux gastro-œsophagien et maladies inflammatoires.', 'O+', '', ''),
(18, 'dr_rym_belhaj', 'rym.belhaj@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Rym Belhaj', '71705400', 'Ariana', 'Avenue de l\'UMA, La Soukra, Ariana', 36.8796000, 10.2442000, 'Dermatologie', 'Tiers Payant CNAM', 80.00, '', 'Dermatologue à La Soukra. Acné, eczéma, dermatologie pédiatrique et laser médical.', 'A-', '', ''),
(19, 'dr_firas_mejri', 'firas.mejri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Firas Mejri', '71384500', 'Ben Arous', 'Avenue des Martyrs, El Mourouj 1, Ben Arous', 36.7336000, 10.2055000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin généraliste à El Mourouj. Médecine familiale, ECG au cabinet et suivi des personnes âgées.', 'O+', '', ''),
(20, 'dr_leila_saidi', 'leila.saidi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Leila Saidi', '71602300', 'Manouba', 'Avenue de la République, Manouba Centre', 36.8080000, 10.0972000, 'Endocrinologie', 'Conventionné CNAM', 80.00, '', 'Endocrinologue et diabétologue. Prise en charge du diabète type 1 & 2, thyroïde et troubles métaboliques.', 'A+', '', ''),
(21, 'dr_hichem_ferchichi', 'hichem.ferchichi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Hichem Ferchichi', '72432100', 'Bizerte', 'Avenue Taïeb Mhiri, Bizerte Centre', 37.2744000, 9.8739000, 'Cardiologie', 'Conventionné CNAM', 80.00, '', 'Cardiologue à Bizerte. Bilan cardiaque complet, Holter tensionnel et suivi post-infarctus.', 'B+', '', ''),
(22, 'dr_olfa_benmbarek', 'olfa.benmbarek@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Olfa Ben Mbarek', '73365400', 'Sousse', 'Avenue Yasser Arafat, Sahloul 2, Sousse', 35.8342000, 10.5945000, 'Psychiatrie', 'Conventionné CNAM', 100.00, '', 'Psychiatre à Sahloul, Sousse. Troubles anxio-dépressifs, psychiatrie de l\'adolescent et addictologie.', 'O+', '', ''),
(23, 'dr_zied_sellami', 'zied.sellami@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Zied Sellami', '74245800', 'Sfax', 'Route de Gremda Km 1.5, Sfax El Jadida', 34.7482000, 10.7512000, 'Orthopédie', 'Conventionné CNAM', 80.00, '', 'Professeur en Orthopédie à Sfax. Chirurgie du rachis, traumatologie sportive et rééducation.', 'A+', '', ''),
(24, 'dr_asma_chatti', 'asma.chatti@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Asma Chatti', '73694200', 'Mahdia', 'Avenue Farhat Hached, Mahdia Centre', 35.5047000, 11.0622000, 'Gynécologie', 'Conventionné CNAM', 80.00, '', 'Gynécologue-obstétricienne à Mahdia. Suivi obstétrical, fertilité et chirurgie gynécologique.', 'O-', '', ''),
(25, 'dr_khalil_abidi', 'khalil.abidi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Khalil Abidi', '77225100', 'Kairouan', 'Avenue de la République, Kairouan Centre', 35.6781000, 10.0963000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin de famille à Kairouan. Consultations générales, suivi pédiatrique et maladies chroniques.', 'A+', '', ''),
(26, 'dr_hela_bouzid', 'hela.bouzid@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Hela Bouzid', '75274100', 'Gabès', 'Avenue Habib Bourguiba, Gabès Centre', 33.8815000, 10.0982000, 'Ophtalmologie', 'Conventionné CNAM', 80.00, '', 'Ophtalmologue à Gabès. Examens de la vue, rétinopathie diabétique et lentilles de contact.', 'B-', '', ''),
(27, 'dr_mourad_gargouri', 'mourad.gargouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Mourad Gargouri', '72263400', 'Nabeul', 'Avenue des Nations Unies, Hammamet', 36.4000000, 10.6167000, 'ORL', 'Conventionné CNAM', 80.00, '', 'Médecin ORL à Hammamet. Troubles auditifs, vertiges, allergies nasales et ORL pédiatrique.', 'O+', '', '');

INSERT INTO `user_history` (`user_id`, `action_type`, `description`) VALUES
(2, 'AUTH_REGISTER', 'Création du dossier patient Rendezvouya'),
(2, 'RDV_BOOKED', 'Rendez-vous confirmé avec Pr. Amira Khelifi (Cardiologie)');

-- Secrétaire de démonstration assignée à Pr. Amira Khelifi (ID 4) — mot de passe : "password"
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `employer_doctor_id`, `doctor_title`, `full_name`, `phone`, `governorate`, `address`, `specialty`, `cnam_mode`, `consultation_fee`) VALUES
(500, 'sec_amira', 'secretaire@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretary', 4, '', 'Mariem Ben Othman', '71234568', 'Tunis', 'Cabinet Pr. Amira Khelifi, Centre Urbain Nord', '', '', 0.00);

-- Fiche patient privée du cabinet de Pr. Amira Khelifi pour Youssef Ben Ali (ID 2)
INSERT INTO `patient_fiches` (`id`, `doctor_id`, `patient_id`, `cnam_status`, `blood_group`, `allergies`, `chronic_conditions`, `admin_notes`, `updated_by`) VALUES
(1, 4, 2, 'Carnet Jaune CNAM (Filière privée) — vérifié', 'A+', 'Pénicilline', 'Asthme léger', 'Patient suivi régulièrement depuis 2025. Carte CNAM vérifiée à l\'accueil.', 4);

INSERT INTO `fiche_entries` (`fiche_id`, `visit_date`, `vitals`, `diagnosis`, `ordonnance`, `created_by`) VALUES
(1, CURDATE(), 'TA 12/8 • Pouls 74 bpm • Poids 74 kg', 'Bilan tensionnel normal, léger essoufflement à l\'effort lié à l\'asthme.', '1. Ventoline spray 100µg (si besoin)\n2. Bilan NFS + Glycémie à jeun à contrôler dans 3 mois.', 4);

INSERT INTO `appointments` (`patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `visit_reason`, `cnam_card_type`, `estimated_reimbursement`, `patient_pay_rest`, `status`, `notes`) VALUES
(2, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00', 'Bilan tension & ECG', 'jaune', 63.00, 27.00, 'confirmed', 'Apporter anciennes analyses'),
(2, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:30', 'Contrôle grain de beauté', 'jaune', 49.00, 21.00, 'pending', 'Consultation dermatologique');

INSERT INTO `clinic_offers` (`clinic_name`, `title`, `specialty`, `governorate`, `contract_type`, `salary_range`, `description`, `status`) VALUES
('Clinique Internationale Carthage', 'Médecin Urgentiste Senior', 'Médecine Générale', 'Tunis', 'CDI Temps Plein', '4 500 - 6 000 TND', 'Garde aux urgences médico-chirurgicales avec plateau technique complet et équipe réanimation.', 'open'),
('Polyclinique El Amen Sfax', 'Cardiologue Interventionnel', 'Cardiologie', 'Sfax', 'Contrat Libéral / Vacation', '6 500 - 9 000 TND', 'Activité de cathétérisme, échocardiographie et consultations externes conventionnées CNAM.', 'open'),
('Clinique Les Oliviers Sousse', 'Infirmier(ère) Bloc Opératoire', 'Soins Infirmiers', 'Sousse', 'CDI', '1 800 - 2 400 TND', 'Assistance au bloc opératoire pluridisciplinaire, stérilisation et suivi post-opératoire.', 'open');

INSERT INTO `candidatures` (`offer_id`, `user_id`, `applicant_name`, `applicant_email`, `applicant_phone`, `specialty`, `experience_years`, `motivation`, `status`) VALUES
(1, 9, 'Dr. Houssem Jaziri', 'houssem.jaziri@rendezvouya.tn', '71987654', 'Médecine Générale', 6, 'Expérience de 6 ans aux urgences hospitalières et maîtrise des protocoles de triage clinique.', 'pending');

INSERT INTO `product_categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Auto-Mesure & Diagnostic', 'auto-mesure', 'Tensiomètres, oxymètres et thermomètres certifiés'),
(2, 'Soins Respiratoires', 'respiratoire', 'Nébuliseurs, chambres d''inhalation et masques'),
(3, 'Premiers Secours & Orthopédie', 'secours-orthopedie', 'Trousses d''urgence, attelles et matériel de maintien');

INSERT INTO `products` (`category_id`, `name`, `sku`, `price_tnd`, `stock`, `cnam_reimbursable`, `description`) VALUES
(1, 'Tensiomètre Électronique Brassard Omron M2', 'RDV-TEN-01', 165.00, 18, 1, 'Mesure automatique précise avec détection des battements irréguliers.'),
(1, 'Oxymètre de Pouls Digital SpO2', 'RDV-OXY-02', 68.00, 35, 0, 'Mesure rapide du taux d''oxygène sanguin et de la fréquence cardiaque.'),
(2, 'Nébuliseur Aérosol Familial Silencieux', 'RDV-NEB-03', 142.00, 12, 1, 'Livré avec masque adulte, masque enfant et embout buccal.'),
(3, 'Trousse Premiers Secours Complète 45 Pièces', 'RDV-SEC-04', 49.50, 40, 0, 'Bandages stériles, antiseptique, ciseaux médicaux et couverture de survie.');

INSERT INTO `orders` (`user_id`, `customer_name`, `customer_phone`, `governorate`, `delivery_address`, `payment_method`, `card_holder`, `card_last4`, `total_tnd`, `status`, `items_summary`) VALUES
(2, 'Youssef Ben Ali', '22345678', 'Tunis', '14 Avenue Habib Bourguiba, Tunis', 'card', '', '', 165.00, 'paid', '1x Tensiomètre Électronique Brassard Omron M2');

INSERT INTO `ai_consultations` (`user_id`, `age_group`, `symptoms`, `recommended_specialty`, `recommended_doctor`, `urgency_badge`, `guidance_text`) VALUES
(2, 'adult', 'Palpitations légères et fatigue à l effort', 'Cardiologie', 'Dr. Amira Khelifi', 'Bilan recommandé sous 48h', 'Une consultation en Cardiologie est recommandée pour réaliser un ECG et un bilan tensionnel.');

COMMIT;

-- ============================================================================
-- [MODULES MED.TN] Questions, Établissements & Gardes, Médicaments, Avis & Favoris
-- Cette partie peut être ré-importée seule sur une base existante :
-- CREATE TABLE IF NOT EXISTS + INSERT IGNORE (voir config/auto_seed.php).
-- ============================================================================
START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 7. QUESTIONS MEDICALES (questions 1 -- N question_answers N -- 1 users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `body` TEXT NOT NULL,
  `medical_context` VARCHAR(500) NOT NULL DEFAULT '',
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'published', 'answered', 'closed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_question_user` (`user_id`),
  KEY `idx_question_specialty` (`specialty`, `status`),
  CONSTRAINT `fk_question_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `question_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `status` ENUM('published', 'hidden') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_answer_question` (`question_id`),
  KEY `idx_answer_doctor` (`doctor_id`),
  CONSTRAINT `fk_answer_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answer_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. ETABLISSEMENTS & PLANNING DE GARDE (facilities 1 -- N pharmacy_duties)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `facilities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` INT UNSIGNED NULL DEFAULT NULL,
  `type` ENUM('clinic', 'pharmacy', 'laboratory') NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `opening_hours` VARCHAR(120) NOT NULL DEFAULT '',
  `accepts_cnam` TINYINT(1) NOT NULL DEFAULT 0,
  `open_24_7` TINYINT(1) NOT NULL DEFAULT 0,
  `has_emergency` TINYINT(1) NOT NULL DEFAULT 0,
  `description` VARCHAR(500) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_facility_type_gov` (`type`, `governorate`),
  CONSTRAINT `fk_facility_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_duties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `facility_id` INT UNSIGNED NOT NULL,
  `duty_date` DATE NOT NULL,
  `duty_type` ENUM('garde', 'nuit') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `notes` VARCHAR(200) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_duty` (`facility_id`, `duty_date`, `duty_type`),
  KEY `idx_duty_date` (`duty_date`, `duty_type`),
  CONSTRAINT `fk_duty_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. MEDICAMENTS (medication_categories 1 -- N medications)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medication_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_medcat_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `medications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `name` VARCHAR(150) NOT NULL,
  `active_ingredient` VARCHAR(150) NOT NULL,
  `dosage` VARCHAR(60) NOT NULL,
  `form` VARCHAR(60) NOT NULL,
  `laboratory` VARCHAR(100) NOT NULL,
  `cnam_covered` TINYINT(1) NOT NULL DEFAULT 0,
  `needs_prescription` TINYINT(1) NOT NULL DEFAULT 1,
  `indications` TEXT NOT NULL,
  `contraindications` TEXT NOT NULL,
  `side_effects` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_medication` (`name`, `dosage`, `form`),
  KEY `idx_medication_category` (`category_id`),
  CONSTRAINT `fk_medication_category` FOREIGN KEY (`category_id`) REFERENCES `medication_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_medication_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. AVIS VERIFIES, FAVORIS & SERVICES DU MEDECIN
-- Un avis est lié à UN rendez-vous (UNIQUE) : impossible de noter deux fois.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` VARCHAR(1000) NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_appointment` (`appointment_id`),
  KEY `idx_review_status` (`status`),
  CONSTRAINT `fk_review_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorites` (
  `user_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `doctor_id`),
  KEY `idx_favorite_doctor` (`doctor_id`),
  CONSTRAINT `fk_favorite_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_favorite_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `doctor_services` (
  `doctor_id` INT UNSIGNED NOT NULL,
  `teleconsultation` TINYINT(1) NOT NULL DEFAULT 0,
  `home_visit` TINYINT(1) NOT NULL DEFAULT 0,
  `open_24_7` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`doctor_id`),
  CONSTRAINT `fk_services_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- DONNEES DE DEMONSTRATION DES MODULES MED.TN (établissements et avis fictifs)
-- ----------------------------------------------------------------------------
-- Patients auteurs des avis : mot de passe '*' = connexion impossible.
INSERT IGNORE INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `phone`, `governorate`) VALUES
(501, 'demo_rania', 'demo.rania@rendezvouya.tn', '*', 'user', 'Rania Ferjani', '20111222', 'Tunis'),
(502, 'demo_bilel', 'demo.bilel@rendezvouya.tn', '*', 'user', 'Bilel Chebbi', '20333444', 'Sousse'),
(503, 'demo_emna', 'demo.emna@rendezvouya.tn', '*', 'user', 'Emna Louati', '20555666', 'Sfax');

INSERT IGNORE INTO `questions` (`id`, `user_id`, `specialty`, `title`, `body`, `medical_context`, `is_anonymous`, `status`, `created_at`) VALUES
(1, 2, 'Cardiologie', 'Palpitations après le café : faut-il s''inquiéter ?', 'Depuis quelques semaines, je ressens des palpitations pendant dix minutes environ après mon deuxième café. Pas de douleur dans la poitrine. Est-ce que je dois consulter ?', '34 ans, asthme léger, non-fumeur', 0, 'answered', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 501, 'Pédiatrie', 'Fièvre à 38,5 °C après un vaccin chez un bébé de 4 mois', 'Mon bébé a été vacciné hier et sa température est de 38,5 °C ce matin. Il boit normalement et reste éveillé. Combien de temps attendre avant de voir le pédiatre ?', 'Bébé de 4 mois, 6,8 kg, aucun traitement', 1, 'answered', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(3, 503, 'Dermatologie', 'Un grain de beauté a changé de couleur', 'Un grain de beauté dans mon dos est devenu plus foncé sur un côté en trois mois. Il ne me fait pas mal. Quel examen est nécessaire ?', '41 ans, peau claire', 1, 'answered', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 502, 'Médecine Générale', 'Tension à 14/9 au réveil : est-ce trop ?', 'Mon tensiomètre affiche 14/9 presque tous les matins depuis dix jours. Je n''ai pas de traitement. Dois-je commencer un régime ou voir un médecin ?', '52 ans, père hypertendu', 0, 'answered', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 501, 'Gynécologie', 'Quand faire la première échographie de grossesse ?', 'Je viens d''avoir un test positif, avec quatre semaines de retard. À quel moment dois-je prendre rendez-vous pour la première échographie ?', '', 1, 'published', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 502, 'Ophtalmologie', 'Yeux secs devant l''écran', 'Je travaille huit heures par jour sur ordinateur et mes yeux brûlent le soir. Les larmes artificielles sont-elles sans risque tous les jours ?', 'Porteur de lunettes', 0, 'published', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 2, 'ORL', 'Bourdonnement dans une oreille depuis un concert', 'J''entends un sifflement dans l''oreille droite depuis un concert il y a trois jours. Est-ce que cela disparaît seul ?', '', 1, 'pending', NOW());

INSERT IGNORE INTO `question_answers` (`id`, `question_id`, `doctor_id`, `body`, `status`, `created_at`) VALUES
(1, 1, 4, 'Des palpitations brèves après la caféine sont fréquentes et souvent bénignes. Réduisez à un café par jour pendant deux semaines. Si elles persistent, un ECG et un Holter permettent de vérifier le rythme. Consultez en urgence (SAMU 190) en cas de malaise, de douleur thoracique ou d''essoufflement.', 'published', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(2, 2, 6, 'Une fièvre modérée dans les 48 heures après un vaccin est une réaction courante. Découvrez légèrement votre bébé et proposez-lui à boire souvent. À cet âge, consultez sans attendre si la fièvre dépasse 39 °C, dure plus de 48 heures, ou si votre bébé boit moins ou devient somnolent.', 'published', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3, 3, 5, 'Un grain de beauté qui change de couleur ou de forme doit être examiné rapidement. La dermatoscopie est indolore et dure quelques minutes ; selon le résultat, une exérèse avec analyse peut être proposée. Prenez rendez-vous dans les prochains jours.', 'published', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4, 4, 9, 'Des valeurs répétées à 14/9 à domicile dépassent le seuil habituel (13,5/8,5). Prenez trois mesures matin et soir pendant trois jours, notez-les, et apportez ce relevé en consultation. Un bilan simple décidera s''il faut un traitement ou seulement des mesures d''hygiène de vie.', 'published', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, 4, 21, 'Je confirme : le relevé sur trois jours est la bonne méthode. En attendant, limitez le sel et le café, et marchez trente minutes par jour.', 'published', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT IGNORE INTO `facilities` (`id`, `owner_id`, `type`, `name`, `governorate`, `address`, `phone`, `latitude`, `longitude`, `opening_hours`, `accepts_cnam`, `open_24_7`, `has_emergency`, `description`) VALUES
(1, 3, 'pharmacy', 'Pharmacie du Centre Urbain', 'Tunis', 'Avenue de la Terre, Centre Urbain Nord, Tunis', '71700101', 36.8468000, 10.1965000, 'Lun-Sam 08:00-19:30', 1, 0, 0, 'Pharmacie voisine de la clinique, préparations sur ordonnance.'),
(2, NULL, 'pharmacy', 'Pharmacie Bab El Khadra', 'Tunis', 'Avenue de Madrid, Bab El Khadra, Tunis', '71700102', 36.8089000, 10.1812000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(3, NULL, 'pharmacy', 'Pharmacie Ennasr', 'Ariana', 'Avenue Hédi Nouira, Ennasr 2, Ariana', '71700103', 36.8621000, 10.1630000, 'Lun-Sam 08:00-20:00', 1, 0, 0, ''),
(4, NULL, 'pharmacy', 'Pharmacie El Menzah 6', 'Ariana', 'Rue Abou Hamed El Ghazali, El Menzah 6, Ariana', '71700104', 36.8480000, 10.1667000, 'Lun-Sam 08:00-19:30', 0, 0, 0, ''),
(5, NULL, 'pharmacy', 'Pharmacie Boujaffar', 'Sousse', 'Boulevard Hédi Chaker, Boujaffar, Sousse', '73700105', 35.8325000, 10.6400000, 'Lun-Sam 08:00-20:00', 1, 0, 0, ''),
(6, NULL, 'pharmacy', 'Pharmacie Sahloul', 'Sousse', 'Avenue Yasser Arafat, Sahloul, Sousse', '73700106', 35.8346000, 10.5958000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(7, NULL, 'pharmacy', 'Pharmacie de la Médina', 'Sfax', 'Avenue Ali Belhouane, Sfax', '74700107', 34.7360000, 10.7620000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(8, NULL, 'pharmacy', 'Pharmacie Route de Gremda', 'Sfax', 'Route de Gremda Km 2, Sfax', '74700108', 34.7500000, 10.7490000, 'Lun-Sam 08:00-20:00', 1, 0, 0, ''),
(9, NULL, 'pharmacy', 'Pharmacie du Ribat', 'Monastir', 'Avenue de l''Indépendance, Monastir', '73700109', 35.7672000, 10.8265000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(10, NULL, 'pharmacy', 'Pharmacie Skanes', 'Monastir', 'Route de la Corniche, Skanes, Monastir', '73700110', 35.7610000, 10.7770000, 'Lun-Sam 08:30-19:30', 0, 0, 0, ''),
(11, NULL, 'pharmacy', 'Pharmacie du Cap Bon', 'Nabeul', 'Avenue Habib Thameur, Nabeul', '72700111', 36.4549000, 10.7352000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(12, NULL, 'pharmacy', 'Pharmacie Yasmine', 'Nabeul', 'Avenue des Nations Unies, Hammamet', '72700112', 36.4005000, 10.6150000, 'Lun-Sam 08:00-20:00', 0, 0, 0, ''),
(13, NULL, 'pharmacy', 'Pharmacie du Vieux Port', 'Bizerte', 'Quai Khemais Ternane, Bizerte', '72700113', 37.2756000, 9.8716000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(14, NULL, 'pharmacy', 'Pharmacie Corniche', 'Bizerte', 'Boulevard Habib Bouguetfa, Corniche, Bizerte', '72700114', 37.2900000, 9.8670000, 'Lun-Sam 08:00-19:30', 1, 0, 0, ''),
(20, 3, 'clinic', 'Clinique Internationale Carthage', 'Tunis', 'Centre Urbain Nord, Tunis', '71888999', 36.8471000, 10.1981000, 'Accueil 24h/24', 1, 1, 1, 'Clinique pluridisciplinaire : cardiologie, chirurgie, maternité et réanimation.'),
(21, NULL, 'clinic', 'Clinique Les Oliviers Sousse', 'Sousse', 'Boulevard du 14 Janvier, Sousse', '73700221', 35.8420000, 10.6240000, 'Accueil 24h/24', 1, 1, 1, 'Médecine, chirurgie et urgences adultes et enfants.'),
(22, NULL, 'clinic', 'Polyclinique El Amen Sfax', 'Sfax', 'Route de l''Aéroport Km 1, Sfax', '74700222', 34.7330000, 10.7480000, 'Accueil 24h/24', 1, 1, 1, 'Cardiologie interventionnelle, imagerie et maternité.'),
(23, NULL, 'clinic', 'Clinique du Cap', 'Nabeul', 'Route de Tunis, Nabeul', '72700223', 36.4610000, 10.7280000, 'Lun-Sam 08:00-20:00', 1, 0, 0, 'Consultations externes et chirurgie ambulatoire.'),
(24, NULL, 'clinic', 'Clinique de la Corniche', 'Bizerte', 'Avenue Taïeb Mhiri, Bizerte', '72700224', 37.2790000, 9.8720000, 'Accueil 24h/24', 0, 1, 1, 'Urgences, médecine interne et dialyse.'),
(30, NULL, 'laboratory', 'Laboratoire Pasteur Nord', 'Tunis', 'Avenue de la Bourse, Centre Urbain Nord, Tunis', '71700330', 36.8450000, 10.1950000, 'Lun-Sam 07:00-17:00', 1, 0, 0, 'Biochimie, hématologie et sérologie. Résultats en ligne.'),
(31, NULL, 'laboratory', 'Laboratoire Ibn Zohr', 'Ariana', 'Avenue de l''Indépendance, Ariana', '71700331', 36.8625000, 10.1956000, 'Lun-Sam 07:00-16:30', 1, 0, 0, 'Prélèvements à domicile sur rendez-vous.'),
(32, NULL, 'laboratory', 'Laboratoire du Sahel', 'Sousse', 'Avenue Léopold Sédar Senghor, Sousse', '73700332', 35.8290000, 10.6310000, 'Lun-Sam 07:00-17:00', 1, 0, 0, 'Analyses médicales et bilan de grossesse.'),
(33, NULL, 'laboratory', 'Laboratoire Avicenne', 'Sfax', 'Avenue Majida Boulila, Sfax', '74700333', 34.7440000, 10.7560000, '7j/7, 24h/24', 1, 1, 1, 'Analyses urgentes de jour comme de nuit.'),
(34, NULL, 'laboratory', 'Laboratoire Monastir Santé', 'Monastir', 'Avenue Farhat Hached, Monastir', '73700334', 35.7700000, 10.8240000, 'Lun-Ven 07:00-16:00', 0, 0, 0, 'Bilans sanguins et microbiologie.');

-- Planning de 60 jours : dans chaque gouvernorat, les deux pharmacies alternent.
-- Un jour sur deux, l'une fait la garde de jour pendant que l'autre fait la nuit.
INSERT IGNORE INTO `pharmacy_duties` (`facility_id`, `duty_date`, `duty_type`, `start_time`, `end_time`)
SELECT f.id,
       DATE_ADD(CURDATE(), INTERVAL jours.n DAY),
       IF((f.id + jours.n) % 2 = 0, 'garde', 'nuit'),
       IF((f.id + jours.n) % 2 = 0, '08:00:00', '20:00:00'),
       IF((f.id + jours.n) % 2 = 0, '20:00:00', '08:00:00')
FROM `facilities` f
CROSS JOIN (
    SELECT dizaines.d * 10 + unites.u AS n
    FROM (SELECT 0 AS d UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) AS dizaines
    CROSS JOIN (SELECT 0 AS u UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) AS unites
) AS jours
WHERE f.id BETWEEN 1 AND 14 AND f.type = 'pharmacy';

INSERT IGNORE INTO `medication_categories` (`id`, `name`, `description`) VALUES
(1, 'Antalgiques & Antipyrétiques', 'Douleur et fièvre'),
(2, 'Antibiotiques', 'Infections bactériennes, uniquement sur ordonnance'),
(3, 'Cardiologie & Hypertension', 'Tension, cholestérol et prévention cardiovasculaire'),
(4, 'Diabète & Thyroïde', 'Équilibre glycémique et hormones thyroïdiennes'),
(5, 'Allergies & Asthme', 'Antihistaminiques et bronchodilatateurs'),
(6, 'Digestion', 'Reflux, spasmes et diarrhée'),
(7, 'Anti-inflammatoires', 'Douleurs inflammatoires et articulaires');

INSERT IGNORE INTO `medications` (`id`, `category_id`, `created_by`, `name`, `active_ingredient`, `dosage`, `form`, `laboratory`, `cnam_covered`, `needs_prescription`, `indications`, `contraindications`, `side_effects`) VALUES
(1, 1, NULL, 'Doliprane', 'Paracétamol', '1000 mg', 'Comprimé', 'Sanofi', 0, 0, 'Douleurs légères à modérées et fièvre de l''adulte.', 'Allergie au paracétamol, insuffisance hépatique sévère.', 'Rares : réactions cutanées. Surdosage dangereux pour le foie.'),
(2, 1, NULL, 'Efferalgan', 'Paracétamol', '500 mg', 'Comprimé effervescent', 'UPSA', 0, 0, 'Douleurs et fièvre de l''adulte et de l''enfant de plus de 27 kg.', 'Allergie au paracétamol, insuffisance hépatique sévère. Contient du sodium.', 'Rares : réactions cutanées, troubles hépatiques en cas de surdosage.'),
(3, 1, NULL, 'Aspégic', 'Acétylsalicylate de lysine', '100 mg', 'Poudre en sachet', 'Sanofi', 1, 1, 'Prévention cardiovasculaire sur avis médical.', 'Ulcère gastrique, allergie à l''aspirine, trouble de la coagulation, 3e trimestre de grossesse.', 'Troubles digestifs, saignements.'),
(4, 2, NULL, 'Augmentin', 'Amoxicilline + acide clavulanique', '1 g / 125 mg', 'Poudre en sachet', 'GSK', 1, 1, 'Infections ORL, bronchiques, urinaires et dentaires sur prescription.', 'Allergie aux pénicillines, antécédent d''atteinte hépatique liée à ce médicament.', 'Diarrhée, nausées, candidose, éruption cutanée.'),
(5, 2, NULL, 'Clamoxyl', 'Amoxicilline', '1 g', 'Comprimé dispersible', 'GSK', 1, 1, 'Infections bactériennes sensibles à l''amoxicilline.', 'Allergie aux pénicillines ou aux céphalosporines.', 'Diarrhée, nausées, éruption cutanée.'),
(6, 2, NULL, 'Zithromax', 'Azithromycine', '250 mg', 'Gélule', 'Pfizer', 1, 1, 'Infections respiratoires et génitales sur prescription.', 'Allergie aux macrolides, insuffisance hépatique sévère.', 'Troubles digestifs, maux de tête, troubles du rythme (rares).'),
(7, 3, NULL, 'Amlor', 'Amlodipine', '5 mg', 'Gélule', 'Pfizer', 1, 1, 'Hypertension artérielle et angor stable.', 'Hypotension sévère, état de choc, allergie aux dihydropyridines.', 'Œdème des chevilles, bouffées de chaleur, maux de tête.'),
(8, 3, NULL, 'Coversyl', 'Périndopril', '5 mg', 'Comprimé', 'Servier', 1, 1, 'Hypertension artérielle et insuffisance cardiaque.', 'Grossesse, antécédent d''angio-œdème, sténose des artères rénales.', 'Toux sèche, vertiges, hausse du potassium.'),
(9, 3, NULL, 'Tahor', 'Atorvastatine', '20 mg', 'Comprimé', 'Pfizer', 1, 1, 'Excès de cholestérol et prévention cardiovasculaire.', 'Maladie hépatique active, grossesse, allaitement.', 'Douleurs musculaires, troubles digestifs, hausse des enzymes hépatiques.'),
(10, 3, NULL, 'Plavix', 'Clopidogrel', '75 mg', 'Comprimé', 'Sanofi', 1, 1, 'Prévention des accidents liés à l''athérosclérose.', 'Saignement en cours, insuffisance hépatique sévère.', 'Saignements, ecchymoses, troubles digestifs.'),
(11, 4, NULL, 'Glucophage', 'Metformine', '850 mg', 'Comprimé', 'Merck', 1, 1, 'Diabète de type 2, en complément du régime alimentaire.', 'Insuffisance rénale sévère, acidocétose, déshydratation.', 'Troubles digestifs en début de traitement, goût métallique.'),
(12, 4, NULL, 'Lantus', 'Insuline glargine', '100 UI/ml', 'Stylo injectable', 'Sanofi', 1, 1, 'Diabète nécessitant une insuline de longue durée.', 'Allergie à l''insuline glargine, hypoglycémie en cours.', 'Hypoglycémie, réaction au point d''injection.'),
(13, 4, NULL, 'Levothyrox', 'Lévothyroxine', '50 µg', 'Comprimé', 'Merck', 1, 1, 'Hypothyroïdie.', 'Hyperthyroïdie non traitée, infarctus récent.', 'En cas de surdosage : palpitations, insomnie, perte de poids.'),
(14, 5, NULL, 'Ventoline', 'Salbutamol', '100 µg/dose', 'Suspension pour inhalation', 'GSK', 1, 1, 'Crise d''asthme et prévention de l''asthme d''effort.', 'Allergie au salbutamol.', 'Tremblements, palpitations, maux de tête.'),
(15, 5, NULL, 'Zyrtec', 'Cétirizine', '10 mg', 'Comprimé', 'UCB', 0, 0, 'Rhinite allergique et urticaire.', 'Insuffisance rénale terminale, allergie à la cétirizine.', 'Somnolence, bouche sèche, fatigue.'),
(16, 5, NULL, 'Aerius', 'Desloratadine', '5 mg', 'Comprimé', 'MSD', 0, 1, 'Rhinite allergique et urticaire.', 'Allergie à la desloratadine ou à la loratadine.', 'Fatigue, bouche sèche, maux de tête.'),
(17, 6, NULL, 'Mopral', 'Oméprazole', '20 mg', 'Gélule gastro-résistante', 'AstraZeneca', 1, 1, 'Reflux gastro-œsophagien et ulcère.', 'Allergie à l''oméprazole, association au nelfinavir.', 'Maux de tête, douleurs abdominales, constipation ou diarrhée.'),
(18, 6, NULL, 'Spasfon', 'Phloroglucinol', '80 mg', 'Comprimé', 'Teva', 0, 0, 'Douleurs spasmodiques digestives, urinaires et gynécologiques.', 'Allergie au phloroglucinol.', 'Rares : réactions allergiques cutanées.'),
(19, 6, NULL, 'Smecta', 'Diosmectite', '3 g', 'Poudre en sachet', 'Ipsen', 0, 0, 'Diarrhée aiguë de l''adulte, en complément de la réhydratation.', 'Allergie à la diosmectite. Espacer de deux heures les autres médicaments.', 'Constipation, ballonnements.'),
(20, 7, NULL, 'Voltarène', 'Diclofénac', '50 mg', 'Comprimé gastro-résistant', 'Novartis', 1, 1, 'Rhumatismes inflammatoires et douleurs aiguës.', 'Ulcère, insuffisance cardiaque ou rénale sévère, grossesse à partir du 6e mois.', 'Douleurs gastriques, nausées, hausse de la tension.'),
(21, 7, NULL, 'Brufen', 'Ibuprofène', '400 mg', 'Comprimé', 'Abbott', 0, 0, 'Douleurs, règles douloureuses et fièvre.', 'Ulcère, insuffisance rénale sévère, varicelle, grossesse à partir du 6e mois.', 'Troubles digestifs, vertiges, réactions cutanées.');

-- Rendez-vous terminés : ils autorisent les avis vérifiés ci-dessous.
-- Le rendez-vous 9006 (patient Youssef) n'a pas encore d'avis : à utiliser en démonstration.
INSERT IGNORE INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `visit_reason`, `cnam_card_type`, `estimated_reimbursement`, `patient_pay_rest`, `status`, `notes`) VALUES
(9001, 501, 4, DATE_SUB(CURDATE(), INTERVAL 30 DAY), '09:00', 'Contrôle tension', 'jaune', 56.00, 24.00, 'completed', NULL),
(9002, 502, 4, DATE_SUB(CURDATE(), INTERVAL 21 DAY), '10:30', 'Échographie cardiaque', 'jaune', 56.00, 24.00, 'completed', NULL),
(9003, 503, 5, DATE_SUB(CURDATE(), INTERVAL 18 DAY), '14:00', 'Contrôle eczéma', 'jaune', 56.00, 24.00, 'completed', NULL),
(9004, 501, 9, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '08:30', 'Bilan annuel', 'jaune', 35.00, 15.00, 'completed', NULL),
(9005, 502, 6, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '11:10', 'Vaccination', 'jaune', 56.00, 24.00, 'completed', NULL),
(9006, 2, 9, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:10', 'Renouvellement traitement asthme', 'jaune', 35.00, 15.00, 'completed', NULL),
(9007, 2, 8, DATE_SUB(CURDATE(), INTERVAL 15 DAY), '15:00', 'Sinusite chronique', 'jaune', 56.00, 24.00, 'completed', NULL);

INSERT IGNORE INTO `reviews` (`id`, `appointment_id`, `rating`, `comment`, `status`) VALUES
(1, 9001, 5, 'Explications très claires sur mon traitement et rendez-vous à l''heure.', 'approved'),
(2, 9002, 4, 'Examen complet et médecin à l''écoute. Un peu d''attente à l''accueil.', 'approved'),
(3, 9003, 5, 'Mon eczéma est enfin sous contrôle. Merci pour les conseils pratiques.', 'approved'),
(4, 9004, 4, 'Bilan sérieux, le docteur prend le temps de répondre aux questions.', 'approved'),
(5, 9005, 5, 'Très douce avec les enfants, vaccination sans larmes.', 'approved'),
(6, 9007, 4, 'Bon suivi, traitement efficace en deux semaines.', 'pending');

INSERT IGNORE INTO `favorites` (`user_id`, `doctor_id`) VALUES (2, 4), (2, 9);

-- Services proposés par les médecins de démonstration (identifiants 4 à 27).
INSERT IGNORE INTO `doctor_services` (`doctor_id`, `teleconsultation`, `home_visit`, `open_24_7`)
SELECT id, id % 2 = 0, id % 3 = 0, id % 9 = 0
FROM `users`
WHERE role = 'doctor' AND id BETWEEN 4 AND 27;

COMMIT;

-- ============================================================================
-- [MODULES PRO] Ajouts importables seuls sur une base existante
-- (voir config/auto_seed.php).
-- ============================================================================
START TRANSACTION;

-- Un anticoagulant et un antiacide, pour le vérificateur d'interactions
INSERT IGNORE INTO `medications` (`category_id`, `created_by`, `name`, `active_ingredient`, `dosage`, `form`, `laboratory`, `cnam_covered`, `needs_prescription`, `indications`, `contraindications`, `side_effects`)
SELECT c.id, NULL, 'Sintrom', 'Acénocoumarol', '4 mg', 'Comprimé', 'Novartis', 1, 1, 'Prévention et traitement des caillots sanguins (anticoagulant), avec contrôle régulier de l''INR.', 'Risque de saignement, insuffisance hépatique sévère, grossesse.', 'Saignements, ecchymoses.'
FROM `medication_categories` c WHERE c.name = 'Cardiologie & Hypertension';

INSERT IGNORE INTO `medications` (`category_id`, `created_by`, `name`, `active_ingredient`, `dosage`, `form`, `laboratory`, `cnam_covered`, `needs_prescription`, `indications`, `contraindications`, `side_effects`)
SELECT c.id, NULL, 'Maalox', 'Hydroxyde d''aluminium + hydroxyde de magnésium', '400 mg / 400 mg', 'Comprimé à croquer', 'Sanofi', 0, 0, 'Brûlures d''estomac et aigreurs.', 'Insuffisance rénale sévère. Espacer de deux heures les autres médicaments.', 'Constipation ou diarrhée.'
FROM `medication_categories` c WHERE c.name = 'Digestion';

-- ----------------------------------------------------------------------------
-- 11. PASSEPORT MEDICAL & CARTE ICE (users 1 -- 1 patient_passports)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `patient_passports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Inconnu') NOT NULL DEFAULT 'Inconnu',
  `allergies` VARCHAR(150) NOT NULL DEFAULT '',
  `chronic_conditions` VARCHAR(150) NOT NULL DEFAULT '',
  `current_medications` VARCHAR(150) NOT NULL DEFAULT '',
  `emergency_contact_name` VARCHAR(80) NOT NULL,
  `emergency_contact_phone` VARCHAR(20) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_passport_user` (`user_id`),
  CONSTRAINT `fk_passport_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `patient_passports` (`user_id`, `blood_group`, `allergies`, `chronic_conditions`, `current_medications`, `emergency_contact_name`, `emergency_contact_phone`)
SELECT id, 'A+', 'Pénicilline', 'Asthme léger', 'Ventoline 100 µg si besoin', 'Leila Ben Ali (mère)', '22987654'
FROM `users` WHERE email = 'patient@rendezvouya.tn';

COMMIT;

-- ============================================================================
-- [MODULE PANIER] Lignes de commande et retrait en pharmacie, importable seul
-- sur une base existante (voir config/auto_seed.php).
-- ============================================================================
ALTER TABLE `orders`
  MODIFY `payment_method` ENUM('card', 'edinar', 'cash_on_delivery', 'pickup') NOT NULL DEFAULT 'card';

-- orders 1 -- N order_items N -- 0..1 products : le nom et le prix payés restent même si le produit change
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL DEFAULT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(8,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_item_order` (`order_id`),
  KEY `idx_item_product` (`product_id`),
  CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ligne de la commande de démonstration
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `unit_price`, `quantity`)
SELECT o.id, p.id, p.name, 165.00, 1
FROM `orders` o
JOIN `products` p ON p.sku = 'RDV-TEN-01'
WHERE o.items_summary = '1x Tensiomètre Électronique Brassard Omron M2' AND o.total_tnd = 165.00
  AND NOT EXISTS (SELECT 1 FROM `order_items` i WHERE i.order_id = o.id);

-- ============================================================================
-- [MODULE OFFRES] Propriétaire des offres, importable seul sur une base existante
-- (voir config/auto_seed.php).
-- ============================================================================
-- Une offre appartient à un compte (clinique ou médecin), plus à un nom que chacun peut modifier
ALTER TABLE `clinic_offers`
  ADD COLUMN `owner_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`,
  ADD KEY `idx_offers_owner` (`owner_id`),
  ADD CONSTRAINT `fk_offer_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Offres déjà publiées : rattachées seulement si un seul compte porte ce nom
UPDATE `clinic_offers` o
JOIN (
  SELECT label, MIN(id) AS id FROM (
    SELECT id, IF(role = 'clinic', full_name, TRIM(CONCAT('Cabinet ', TRIM(CONCAT(doctor_title, ' ', full_name))))) AS label
    FROM `users` WHERE role IN ('clinic', 'doctor') AND full_name <> ''
  ) names GROUP BY label HAVING COUNT(*) = 1
) owners ON owners.label = o.clinic_name
SET o.owner_id = owners.id;

-- ============================================================================
-- [MODULE COMPLEMENTS] Spécialités sans médecin et limite de connexion, importable seul
-- sur une base existante (voir config/auto_seed.php).
-- La présence de login_attempts indique que cette partie est importée.
-- ============================================================================
-- Un médecin fictif pour chaque spécialité du catalogue qui n'en avait pas.
-- Les identifiants 28 à 190 sont réservés à database_doctors_seed.sql.
ALTER TABLE `users` AUTO_INCREMENT = 191;
INSERT IGNORE INTO `users` (`username`, `email`, `password`, `role`, `doctor_title`, `full_name`, `phone`, `governorate`, `address`, `latitude`, `longitude`, `specialty`, `cnam_mode`, `consultation_fee`, `bio`) VALUES
('dr_rania_mansouri', 'rania.mansouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Rania Mansouri', '70001000', 'Tunis', 'Avenue Habib Bourguiba, Tunis', 36.8001, 10.1857, 'Dentiste', 'Conventionné CNAM', 80.00, 'Soins dentaires, détartrage et prothèses.'),
('dr_sami_belhadj', 'sami.belhadj@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Sami Belhadj', '70001100', 'Ariana', 'Avenue de la Liberté, Ariana', 36.8601, 10.1934, 'Pneumologie', 'Conventionné CNAM', 80.00, 'Asthme, toux chronique et troubles du sommeil.'),
('dr_anis_hammami', 'anis.hammami@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Anis Hammami', '70001200', 'Sfax', 'Route de l''Aéroport, Sfax', 34.7331, 10.748, 'Urologie', 'Conventionné CNAM', 80.00, 'Voies urinaires, calculs et prostate.'),
('dr_olfa_chebbi', 'olfa.chebbi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Olfa Chebbi', '70001300', 'Sousse', 'Avenue Léopold Senghor, Sousse', 35.8322, 10.6295, 'Rhumatologie', 'Conventionné CNAM', 80.00, 'Arthrose, polyarthrite et douleurs du dos.'),
('dr_walid_dridi', 'walid.dridi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Walid Dridi', '70001400', 'Monastir', 'Avenue de l''Environnement, Monastir', 35.7643, 10.8113, 'Néphrologie', 'Conventionné CNAM', 80.00, 'Maladies rénales et suivi de dialyse.'),
('dr_hela_saidi', 'hela.saidi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Hela Saidi', '70001500', 'Ben Arous', 'Avenue de France, Ben Arous', 36.7531, 10.2189, 'Radiologie', 'Conventionné CNAM', 80.00, 'Échographie, scanner et IRM.'),
('dr_nizar_ayari', 'nizar.ayari@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Nizar Ayari', '70001600', 'Nabeul', 'Avenue Habib Thameur, Nabeul', 36.4561, 10.7376, 'Kinésithérapie', 'Conventionné CNAM', 80.00, 'Rééducation après fracture ou opération.'),
('dr_mariem_jlassi', 'mariem.jlassi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Mariem Jlassi', '70001700', 'Tunis', 'Rue du Lac Biwa, Les Berges du Lac, Tunis', 36.8325, 10.233, 'Nutrition', 'Conventionné CNAM', 80.00, 'Surpoids, diabète et équilibre alimentaire.'),
('dr_tarek_bouzid', 'tarek.bouzid@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Tarek Bouzid', '70001800', 'Bizerte', 'Rue de Palestine, Bizerte', 37.2746, 9.8739, 'Chirurgie Générale', 'Conventionné CNAM', 50.00, 'Hernies, vésicule et suivi opératoire.'),
('dr_leila_romdhane', 'leila.romdhane@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Leila Romdhane', '70001900', 'Tunis', 'Boulevard du 9 Avril, Tunis', 36.801, 10.161, 'Oncologie', 'Conventionné CNAM', 80.00, 'Dépistage et suivi des traitements.'),
('dr_yasmine_karoui', 'yasmine.karoui@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Yasmine Karoui', '70002000', 'Manouba', 'Avenue Habib Bourguiba, La Manouba', 36.808, 10.0972, 'Allergologie', 'Conventionné CNAM', 80.00, 'Allergies respiratoires, alimentaires et cutanées.');

-- Échecs de connexion récents : 5 en 15 minutes au maximum (AuthController::login)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_key` CHAR(64) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_key` (`attempt_key`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- [MODULE PHOTOS PRODUITS] Photo de chaque produit, importable seul sur une base
-- existante (voir config/auto_seed.php). La colonne products.image indique que cette partie est importée.
-- ============================================================================
ALTER TABLE `products`
  ADD COLUMN `image` VARCHAR(255) NOT NULL DEFAULT '' AFTER `description`;

UPDATE `products` SET `image` = 'assets/img/products/tensiometre-omron-m2.webp' WHERE `sku` = 'RDV-TEN-01';
UPDATE `products` SET `image` = 'assets/img/products/oxymetre-de-pouls.webp' WHERE `sku` = 'RDV-OXY-02';
UPDATE `products` SET `image` = 'assets/img/products/nebuliseur.webp' WHERE `sku` = 'RDV-NEB-03';
UPDATE `products` SET `image` = 'assets/img/products/trousse-premiers-secours.png' WHERE `sku` = 'RDV-SEC-04';

-- ============================================================================
-- [MODULE DON DU SANG] blood_registrations JOIN blood_drives, importable seul sur une base
-- existante (voir config/auto_seed.php). Aucun lien avec users : un donneur n'a pas de compte.
-- blood_registrations reste la dernière table : sa présence indique que cette partie est importée.
-- ============================================================================
CREATE TABLE IF NOT EXISTS `blood_drives` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `address` VARCHAR(200) NOT NULL,
  `drive_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `capacity` SMALLINT UNSIGNED NOT NULL,
  `description` VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_drive_date` (`drive_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Collectes fictives, signalées « (démonstration) ». Dates relatives au jour d'import : la démonstration a des collectes à venir, dont une complète, et une passée
INSERT IGNORE INTO `blood_drives` (`id`, `title`, `governorate`, `address`, `drive_date`, `start_time`, `end_time`, `capacity`, `description`) VALUES
(1, 'Collecte de la Cité Ennasr (démonstration)', 'Ariana', 'Maison de la Culture, Avenue Hédi Nouira, Ennasr 2', CURDATE() + INTERVAL 7 DAY, '09:00', '15:00', 40, 'Collecte ouverte à tous. Prenez un petit-déjeuner léger avant de venir.'),
(2, 'Don du sang au Centre-ville (démonstration)', 'Tunis', 'Avenue Habib Bourguiba', CURDATE() + INTERVAL 14 DAY, '08:30', '13:30', 3, 'Petite unité mobile avec un nombre de places réduit.'),
(3, 'Journée solidaire de Sousse (démonstration)', 'Sousse', 'Salle des fêtes, Boulevard du 14 Janvier', CURDATE() + INTERVAL 30 DAY, '10:00', '17:00', 60, 'Une collation est offerte après le don.'),
(4, 'Collecte universitaire (démonstration)', 'Sfax', 'Campus universitaire, Route de Soukra', CURDATE() - INTERVAL 10 DAY, '09:00', '14:00', 50, 'Collecte pour les étudiants et le personnel.');

CREATE TABLE IF NOT EXISTS `blood_registrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `drive_id` INT UNSIGNED NOT NULL,
  `code` CHAR(8) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` CHAR(8) NOT NULL,
  `birth_date` DATE NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Inconnu') NOT NULL DEFAULT 'Inconnu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registration_code` (`code`),
  UNIQUE KEY `uq_drive_phone` (`drive_id`, `phone`),
  CONSTRAINT `fk_registration_drive` FOREIGN KEY (`drive_id`) REFERENCES `blood_drives` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `blood_registrations` (`drive_id`, `code`, `full_name`, `phone`, `birth_date`, `blood_group`) VALUES
(1, 'DEMO2345', 'Salma Jaziri', '22111222', '1998-04-12', 'O+'),
(1, 'DEMO2346', 'Mehdi Ayadi', '55222333', '1985-09-30', 'A-'),
(2, 'DEMO2347', 'Ines Chaabane', '98333444', '2000-01-20', 'B+'),
(2, 'DEMO2348', 'Walid Mejri', '24444555', '1979-11-05', 'O-'),
(2, 'DEMO2349', 'Rim Baccouche', '53555666', '1992-07-17', 'Inconnu'),
(4, 'DEMO2352', 'Oussama Ferjani', '29666777', '2001-03-08', 'AB+');

-- ============================================================================
-- [MODULE COMMANDES] Code de retrait, expiration, date de paiement et paiement Flouci, importable seul
-- sur une base existante (voir config/auto_seed.php). Doit rester la dernière partie du fichier :
-- la colonne orders.paid_at indique que tout est importé.
-- ============================================================================
ALTER TABLE `orders`
  MODIFY `payment_method` ENUM('card', 'edinar', 'cash_on_delivery', 'pickup', 'flouci') NOT NULL DEFAULT 'card',
  MODIFY `status` ENUM('paid', 'pending', 'shipped', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
  ADD COLUMN `pickup_facility_id` INT UNSIGNED NULL DEFAULT NULL AFTER `delivery_address`,
  ADD COLUMN `pickup_code` CHAR(6) NOT NULL DEFAULT '' AFTER `pickup_facility_id`,
  ADD COLUMN `payment_id` VARCHAR(64) NOT NULL DEFAULT '' AFTER `payment_method`,
  ADD COLUMN `payment_url` VARCHAR(255) NOT NULL DEFAULT '' AFTER `payment_id`,
  ADD COLUMN `expires_at` DATETIME NULL DEFAULT NULL,
  ADD COLUMN `paid_at` DATETIME NULL DEFAULT NULL,
  ADD KEY `idx_orders_expiry` (`status`, `expires_at`),
  ADD CONSTRAINT `fk_orders_pickup` FOREIGN KEY (`pickup_facility_id`) REFERENCES `facilities` (`id`) ON DELETE SET NULL;

UPDATE `orders` SET `paid_at` = `created_at` WHERE `payment_method` IN ('card', 'edinar') OR `status` = 'paid';
-- Les retraits déjà en attente reçoivent aussi un code et 48 h
UPDATE `orders` SET `pickup_code` = LPAD(FLOOR(RAND() * 1000000), 6, '0'), `expires_at` = NOW() + INTERVAL 48 HOUR
WHERE `payment_method` = 'pickup' AND `status` = 'pending';

-- ============================================================================
-- [MODULE CENTRES SANG] blood_centers JOIN blood_drives JOIN blood_registrations
-- ============================================================================
CREATE TABLE IF NOT EXISTS `blood_centers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `address` VARCHAR(200) NOT NULL,
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `url` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_center_gov` (`governorate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `blood_centers` (`id`, `name`, `governorate`, `address`, `phone`, `latitude`, `longitude`, `url`) VALUES
(1, 'Centre national de transfusion sanguine', 'Tunis', 'Rue Djebel Lakhdar, 1006 Tunis', '71 573 884', 36.8052000, 10.1578000, 'http://www.cnts.tn/index.php/contactez-nous'),
(2, 'Centre régional de Sousse', 'Sousse', 'Hôpital Farhat Hached, 4000 Sousse', '73 214 200', 35.8293000, 10.6275000, 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-sousse'),
(3, 'Centre régional de Sfax', 'Sfax', 'Angle Majida Boulila et route El Aïn, 3003 Sfax', '74 245 462', 34.7417000, 10.7520000, 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-sfax'),
(4, 'Centre régional de Jendouba', 'Jendouba', 'Hôpital régional, 8100 Jendouba', '78 604 558', 36.5139000, 8.7579000, 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-jendouba'),
(5, 'Centre régional de Gabès', 'Gabès', 'À côté de l''hôpital régional, Gabès', '', 33.8633000, 10.1149000, 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-gabes'),
(6, 'Centre régional de Gafsa', 'Gafsa', 'Eddouali, à côté de l''hôpital régional Houcine Bouzaiene, Gafsa', '', 34.4198000, 8.7960000, 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-gafsa');

ALTER TABLE `blood_drives`
  ADD COLUMN `center_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`,
  ADD KEY `idx_drive_center` (`center_id`),
  ADD CONSTRAINT `fk_drive_center` FOREIGN KEY (`center_id`) REFERENCES `blood_centers` (`id`) ON DELETE SET NULL;

UPDATE `blood_drives` SET `center_id` = 1 WHERE `id` IN (1, 2) AND `center_id` IS NULL;
UPDATE `blood_drives` SET `center_id` = 2 WHERE `id` = 3 AND `center_id` IS NULL;
UPDATE `blood_drives` SET `center_id` = 3 WHERE `id` = 4 AND `center_id` IS NULL;
