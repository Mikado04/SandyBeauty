-- =====================================================================
-- SANDY BEAUTY S.L - Catalogue complet des produits (version française)
-- Base de données prête pour un projet Laravel
-- Genere automatiquement - Les noms de marque/variantes ('Sandy ...')
-- sont volontairement conserves tels quels (non traduits).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- SCHEMA
-- ---------------------------------------------------------------------

DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `collections`;
DROP TABLE IF EXISTS `company_info`;

CREATE TABLE `company_info` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `tagline` TEXT NULL,
  `phone_1` VARCHAR(50) NULL,
  `phone_2` VARCHAR(50) NULL,
  `email` VARCHAR(255) NULL,
  `website` VARCHAR(255) NULL,
  `address` VARCHAR(255) NULL,
  `copyright` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `collections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `positioning` TEXT NULL,
  `packaging` VARCHAR(255) NULL,
  `price_positioning` VARCHAR(255) NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `collection_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `icon` VARCHAR(10) NULL,
  `products_count` INT UNSIGNED DEFAULT 0,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT `fk_categories_collection` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `format` VARCHAR(255) NULL,
  `pao_months` INT UNSIGNED NULL COMMENT 'Periode Apres Ouverture, en mois',
  `price_min` DECIMAL(10,2) NULL,
  `price_max` DECIMAL(10,2) NULL,
  `price_currency` VARCHAR(10) DEFAULT 'FCFA',
  `positioning` TEXT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_variants` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `variant_code` VARCHAR(50) NULL,
  `variant_name` VARCHAR(255) NOT NULL COMMENT 'Nom de marque, non traduit intentionnellement',
  `formulation` VARCHAR(255) NULL,
  `attributes` JSON NULL COMMENT 'Paires cle/valeur traduites en francais (type_peau, benefice_cle, arome, texture, etc.)',
  `price_min` DECIMAL(10,2) NULL,
  `price_max` DECIMAL(10,2) NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- DONNEES : company_info
-- ---------------------------------------------------------------------
INSERT INTO `company_info` (`id`, `name`, `tagline`, `phone_1`, `phone_2`, `email`, `website`, `address`, `copyright`, `created_at`, `updated_at`) VALUES
(1, 'Sandy Beauty S.L', 'Avec la cosmétique verte de Sandy Beauty, laissez-vous dorloter et soigner par Mère Nature', '+240 222 146 938', '+240 555 971 269', 'info@sandybeautyeg.com', 'https://www.sandybeautyeg.com', 'Buena Esperanza 1 R15 (Malabo)', '© 2026 Sandy Beauty S.L. Biocosmétique Équatoguinéenne - Tous droits réservés', NOW(), NOW());

-- ---------------------------------------------------------------------
-- DONNEES : collections
-- ---------------------------------------------------------------------
INSERT INTO `collections` (`id`, `name`, `slug`, `positioning`, `packaging`, `price_positioning`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Collection Bella Ecuatoguineana', 'bella-ecuatoguineana', 'Luxe, exclusivité et haute efficacité. Formulations brevetées à base d''ingrédients autochtones de Guinée Équatoriale.', 'Verre émeraude + finitions dorées', NULL, 1, NOW(), NOW()),
(2, 'Collection Sandy Natur', 'sandy-natur', 'Soin quotidien, naturel et efficace. Ingrédients traditionnels pour une routine beauté accessible.', 'PETG recyclable + détails dorés', NULL, 2, NOW(), NOW());

-- ---------------------------------------------------------------------
-- DONNEES : categories
-- ---------------------------------------------------------------------
INSERT INTO `categories` (`id`, `collection_id`, `name`, `slug`, `icon`, `products_count`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Visage', 'bella-ecuatoguineana-visage', '🧴', 6, 1, NOW(), NOW()),
(2, 1, 'Corps', 'bella-ecuatoguineana-corps', '🧴', 4, 2, NOW(), NOW()),
(3, 1, 'Capillaire', 'bella-ecuatoguineana-capillaire', '🧴', 3, 3, NOW(), NOW()),
(4, 1, 'Savons', 'bella-ecuatoguineana-savons', '🧼', 4, 4, NOW(), NOW()),
(5, 1, 'Huiles', 'bella-ecuatoguineana-huiles', '🧴', 2, 5, NOW(), NOW()),
(6, 1, 'Essentiels', 'bella-ecuatoguineana-essentiels', '🌿', 5, 6, NOW(), NOW()),
(7, 2, 'Visage', 'sandy-natur-visage', '🧴', 5, 1, NOW(), NOW()),
(8, 2, 'Corps', 'sandy-natur-corps', '🧴', 3, 2, NOW(), NOW()),
(9, 2, 'Capillaire', 'sandy-natur-capillaire', '🧴', 2, 3, NOW(), NOW()),
(10, 2, 'Savons', 'sandy-natur-savons', '🧼', 4, 4, NOW(), NOW());

-- ---------------------------------------------------------------------
-- DONNEES : products
-- ---------------------------------------------------------------------
INSERT INTO `products` (`id`, `category_id`, `code`, `name`, `format`, `pao_months`, `price_min`, `price_max`, `price_currency`, `positioning`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'BEF-001', 'Gel Facial', 'Flacon airless 100 ml', 6, NULL, NULL, 'FCFA', 'Nettoyant facial purifiant et équilibrant', 1, NOW(), NOW()),
(2, 1, 'BEF-002', 'Crème Facial', 'Pot en verre émeraude 50 ml + couvercle doré', 6, 25000, 30000, 'FCFA', 'Crème faciale nourrissante et régénérante', 2, NOW(), NOW()),
(3, 1, 'BEF-003', 'Sérum Facial', 'Flacon en verre ambré avec compte-gouttes 30 ml', 6, NULL, NULL, 'FCFA', 'Concentré facial régénérant haute puissance', 3, NOW(), NOW()),
(4, 1, 'BEF-004', 'Eau Micellaire', 'Flacon PETG 200 ml avec bouchon flip-top', 6, NULL, NULL, 'FCFA', 'Eau nettoyante et adoucissante sans rinçage', 4, NOW(), NOW()),
(5, 1, 'BEF-005', 'Baume à Lèvres Protecteur', 'Stick tube 10 g (corps émeraude + capuchon doré)', 12, NULL, NULL, 'FCFA', 'Protecteur labial nourrissant avec SPF naturel', 5, NOW(), NOW()),
(6, 1, 'BEF-006', 'Brume Faciale', 'Flacon vaporisateur 100 ml (verre émeraude + atomiseur doré)', 6, NULL, NULL, 'FCFA', 'Spray hydratant et rafraîchissant', 6, NOW(), NOW()),
(7, 2, 'BEC-001', 'Gel Douche', 'Flacon PETG 500 ml avec doseur flip-top', 12, NULL, NULL, 'FCFA', 'Gel douche hydratant et nourrissant', 1, NOW(), NOW()),
(8, 2, 'BEC-002', 'Crème Corps', 'Pot en verre émeraude 500 ml + couvercle doré', 12, NULL, NULL, 'FCFA', 'Crème corporelle hydratante et nourrissante', 2, NOW(), NOW()),
(9, 2, 'BEC-003', 'Gommage Corps', 'Pot en verre émeraude 200 ml (large ouverture) + couvercle doré', 12, NULL, NULL, 'FCFA', 'Gommage corporel renouvelant et purifiant', 3, NOW(), NOW()),
(10, 2, 'BEC-004', 'Sérum Corps (Huiles Essentielles)', 'Flacon en verre foncé avec compte-gouttes 100 ml', 12, 22000, 28000, 'FCFA', 'Sérum corporel nourrissant et réparateur', 4, NOW(), NOW()),
(11, 3, 'BEC-001-DUAL', 'Gel Douche (Usage Double)', 'Flacon PETG 250 ml avec doseur flip-top', 12, NULL, NULL, 'FCFA', 'Gel corps et shampoing doux 2 en 1', 1, NOW(), NOW()),
(12, 3, 'BEC-004-CAP', 'Sérum Corps (Usage Capillaire)', 'Flacon en verre foncé avec compte-gouttes 100 ml', 12, NULL, NULL, 'FCFA', 'Sérum pour pointes et cuir chevelu', 2, NOW(), NOW()),
(13, 3, 'BEA-001-CAP', 'Huile de Massage (Usage Capillaire)', 'Flacon en verre foncé 100 ml avec doseur', 12, NULL, NULL, 'FCFA', 'Huile stimulante pour cuir chevelu', 3, NOW(), NOW()),
(14, 4, 'BEJ-001', 'Savon Corps', 'Emballage papier kraft + sceau doré (125 g)', 24, NULL, NULL, 'FCFA', 'Savon corporel doux et nourrissant', 1, NOW(), NOW()),
(15, 4, 'BEJ-002', 'Épices en Poudre', 'Flacon en verre émeraude 100 g avec bouchon saupoudreur', 24, NULL, NULL, 'FCFA', 'Poudre purifiante et énergisante pour le bain', 2, NOW(), NOW()),
(16, 4, 'BEJ-003', 'Sel de Bain', 'Sachet papier kraft refermable 500 g', 24, NULL, NULL, 'FCFA', 'Sel marin relaxant et détoxifiant', 3, NOW(), NOW()),
(17, 4, 'BEJ-004', 'Bombes de Bain', 'Boîte en carton avec fenêtre circulaire (3 unités)', 24, NULL, NULL, 'FCFA', 'Bombes effervescentes et aromatiques', 4, NOW(), NOW()),
(18, 5, 'BEA-001', 'Huile de Massage', 'Flacon en verre foncé 200 ml avec pompe', 12, NULL, NULL, 'FCFA', 'Huile relaxante et apaisante', 1, NOW(), NOW()),
(19, 6, 'BEE-001', 'Gel Intime', 'Flacon PETG opaque 150 ml avec pompe', 12, NULL, NULL, 'FCFA', 'Gel d''hygiène intime doux et protecteur', 1, NOW(), NOW()),
(20, 6, 'BEE-002', 'Gel Mains', 'Flacon PETG 75 ml avec doseur', 12, NULL, NULL, 'FCFA', 'Gel mains hydratant et protecteur', 2, NOW(), NOW()),
(21, 6, 'BEE-003', 'Crème Mains', 'Tube flexible 75 ml', 12, 7000, 9000, 'FCFA', 'Crème mains réparatrice et protectrice', 3, NOW(), NOW()),
(22, 6, 'BEE-004', 'Fragrance/Parfum', 'Flacon en verre émeraude 50 ml + atomiseur doré', 24, 30000, 40000, 'FCFA', 'Extrait aromatique exclusif', 4, NOW(), NOW()),
(23, 6, 'BEE-005', 'Bougie Parfumée', 'Pot en verre transparent 200 g + couvercle métallique doré', 24, NULL, NULL, 'FCFA', 'Bougie parfumée artisanale', 5, NOW(), NOW()),
(24, 7, 'SNF-001', 'Gel Facial', 'Flacon PETG 100 ml avec pompe', 6, NULL, NULL, 'FCFA', 'Nettoyant facial doux pour le quotidien', 1, NOW(), NOW()),
(25, 7, 'SNF-002', 'Crème Facial', 'Pot PETG 50 ml avec couvercle', 6, NULL, NULL, 'FCFA', 'Crème faciale nourrissante quotidienne', 2, NOW(), NOW()),
(26, 7, 'SNF-003', 'Eau Micellaire', 'Flacon PETG 200 ml', 6, NULL, NULL, 'FCFA', 'Eau nettoyante douce', 3, NOW(), NOW()),
(27, 7, 'SNF-004', 'Baume à Lèvres Protecteur', 'Stick tube 10 g', 12, NULL, NULL, 'FCFA', 'Protecteur labial nourrissant', 4, NOW(), NOW()),
(28, 7, 'SNF-005', 'Brume Faciale', 'Flacon vaporisateur 100 ml', 6, NULL, NULL, 'FCFA', 'Spray hydratant et rafraîchissant', 5, NOW(), NOW()),
(29, 8, 'SNC-001', 'Gel Douche', 'Flacon PETG 250 ml avec doseur flip-top', 12, NULL, NULL, 'FCFA', 'Gel douche hydratant et nourrissant', 1, NOW(), NOW()),
(30, 8, 'SNC-002', 'Crème Corps', 'Pot PETG 200 ml', 12, NULL, NULL, 'FCFA', 'Crème corporelle hydratante et nourrissante', 2, NOW(), NOW()),
(31, 8, 'SNC-003', 'Gommage Corps', 'Pot PETG 200 ml', 12, NULL, NULL, 'FCFA', 'Gommage corporel renouvelant', 3, NOW(), NOW()),
(32, 9, 'SNC-001-DUAL', 'Gel Douche (Usage Double)', 'Flacon PETG 250 ml', 12, NULL, NULL, 'FCFA', 'Gel corps et shampoing doux 2 en 1', 1, NOW(), NOW()),
(33, 9, 'SNA-001-CAP', 'Huile de Massage (Usage Capillaire)', 'Flacon en verre foncé 100 ml', 12, 10000, 14000, 'FCFA', 'Huile nourrissante pour cheveux', 2, NOW(), NOW()),
(34, 10, 'SNJ-001', 'Savon Corps', 'Emballage papier kraft (150 g)', 24, NULL, NULL, 'FCFA', 'Savon corporel doux et nourrissant', 1, NOW(), NOW()),
(35, 10, 'SNJ-002', 'Épices en Poudre', 'Flacon PETG 100 g', 24, NULL, NULL, 'FCFA', 'Poudre purifiante pour le bain', 2, NOW(), NOW()),
(36, 10, 'SNJ-003', 'Sel de Bain', 'Sachet kraft refermable 500 g', 24, NULL, NULL, 'FCFA', 'Sel marin relaxant', 3, NOW(), NOW()),
(37, 10, 'SNJ-004', 'Bombes de Bain', 'Boîte en carton (3 unités)', 24, NULL, NULL, 'FCFA', 'Bombes effervescentes', 4, NOW(), NOW());

-- ---------------------------------------------------------------------
-- DONNEES : product_variants
-- ---------------------------------------------------------------------
INSERT INTO `product_variants` (`id`, `product_id`, `variant_code`, `variant_name`, `formulation`, `attributes`, `price_min`, `price_max`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Sandy Centella', 'Centella asiatica', '{"type_peau": "Sensible / Réactive", "benefice_cle": "Apaisant, anti-rougeurs, régénérant"}', NULL, NULL, 1, NOW(), NOW()),
(2, 1, NULL, 'Sandy Aloe+', 'Aloe vera + extraits', '{"type_peau": "Tous types / Déshydratée", "benefice_cle": "Hydratant, réparateur, rafraîchissant"}', NULL, NULL, 2, NOW(), NOW()),
(3, 1, NULL, 'Sandy Rosi', 'Pétales de rose', '{"type_peau": "Sèche / Mature", "benefice_cle": "Adoucissant, nourrissant, aromatique"}', NULL, NULL, 3, NOW(), NOW()),
(4, 1, NULL, 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Terne", "benefice_cle": "Illuminateur, unifiant, matifiant"}', NULL, NULL, 4, NOW(), NOW()),
(5, 2, NULL, 'Sandy Antimarcas', 'Café', '{"type_peau": "Mature / Avec rides", "benefice_cle": "Anti-âge, raffermissant, tenseur"}', NULL, NULL, 1, NOW(), NOW()),
(6, 2, NULL, 'Sandy Centella', 'Centella asiatica', '{"type_peau": "Sensible / Réactive", "benefice_cle": "Apaisant, régénérant, protecteur"}', NULL, NULL, 2, NOW(), NOW()),
(7, 2, NULL, 'Sandy Rosi', 'Pétales de rose', '{"type_peau": "Sèche / Déshydratée", "benefice_cle": "Adoucissant, nourrissant, aromatique"}', NULL, NULL, 3, NOW(), NOW()),
(8, 2, NULL, 'Sandy Carotone', 'Carotte', '{"type_peau": "Terne / Sans éclat", "benefice_cle": "Illuminateur, nourrissant, revitalisant"}', NULL, NULL, 4, NOW(), NOW()),
(9, 3, NULL, 'Sandy Antimarcas', 'Café', '{"type_peau": "Mature / Avec taches", "benefice_cle": "Raffermissant, anti-âge, illuminateur"}', NULL, NULL, 1, NOW(), NOW()),
(10, 3, NULL, 'Sandy Centella', 'Centella asiatica', '{"type_peau": "Sensible / Abîmée", "benefice_cle": "Régénérant, apaisant, réparateur"}', NULL, NULL, 2, NOW(), NOW()),
(11, 3, NULL, 'Sandy Papaya', 'Papaye', '{"type_peau": "Terne / Sans éclat", "benefice_cle": "Illuminateur, renouvellement cellulaire"}', NULL, NULL, 3, NOW(), NOW()),
(12, 3, NULL, 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Avec taches", "benefice_cle": "Unifiant, illuminateur, antioxydant"}', NULL, NULL, 4, NOW(), NOW()),
(13, 4, NULL, 'Sandy Aloe+', 'Aloe vera + micelles', '{"type_peau": "Tous types", "benefice_cle": "Hydratant, apaisant, nettoyant"}', NULL, NULL, 1, NOW(), NOW()),
(14, 4, NULL, 'Sandy Rosi', 'Pétales de rose + micelles', '{"type_peau": "Sèche / Sensible", "benefice_cle": "Adoucissant, nourrissant, aromatique"}', NULL, NULL, 2, NOW(), NOW()),
(15, 4, NULL, 'Sandy Centella', 'Centella + micelles', '{"type_peau": "Réactive / Sensible", "benefice_cle": "Apaisant, réparateur, nettoyant"}', NULL, NULL, 3, NOW(), NOW()),
(16, 5, NULL, 'Sandy Honey', 'Miel + beurre', '{"benefice_cle": "Nourrissant, réparateur, protecteur", "finition": "Brillance naturelle"}', NULL, NULL, 1, NOW(), NOW()),
(17, 5, NULL, 'Sandy Shea Butter', 'Karité + beurre', '{"benefice_cle": "Protecteur, régénérant, hydratant", "finition": "Mat"}', NULL, NULL, 2, NOW(), NOW()),
(18, 5, NULL, 'Sandy Cocomilk', 'Lait de coco + beurre', '{"benefice_cle": "Hydratant, adoucissant, nourrissant", "finition": "Brillance subtile"}', NULL, NULL, 3, NOW(), NOW()),
(19, 6, NULL, 'Sandy Aloe+', 'Aloe vera', '{"type_peau": "Tous types", "benefice_cle": "Hydratant, rafraîchissant, apaisant"}', NULL, NULL, 1, NOW(), NOW()),
(20, 6, NULL, 'Sandy Rosi', 'Eau de rose', '{"type_peau": "Sèche / Sensible", "benefice_cle": "Adoucissant, aromatique, apaisant"}', NULL, NULL, 2, NOW(), NOW()),
(21, 6, NULL, 'Sandy Centella', 'Centella + aloe', '{"type_peau": "Réactive", "benefice_cle": "Apaisant, régénérant, rafraîchissant"}', NULL, NULL, 3, NOW(), NOW()),
(22, 7, NULL, 'Sandy Papaya', 'Papaye + coco', '{"type_peau": "Tous types", "benefice_cle": "Exfoliant doux, illuminateur", "arome": "Tropical"}', NULL, NULL, 1, NOW(), NOW()),
(23, 7, NULL, 'Sandy Cocomilk', 'Lait de coco', '{"type_peau": "Sèche / Sensible", "benefice_cle": "Hydratant, adoucissant", "arome": "Coco doux"}', NULL, NULL, 2, NOW(), NOW()),
(24, 7, NULL, 'Sandy Moringa', 'Moringa', '{"type_peau": "Normale / Mixte", "benefice_cle": "Nourrissant, antioxydant", "arome": "Herbacé"}', NULL, NULL, 3, NOW(), NOW()),
(25, 7, NULL, 'Sandy Neem', 'Neem + aloe', '{"type_peau": "Grasse / Avec imperfections", "benefice_cle": "Purifiant, antibactérien", "arome": "Terreux"}', NULL, NULL, 4, NOW(), NOW()),
(26, 7, NULL, 'Sandy Aloe+', 'Aloe vera + coco', '{"type_peau": "Sensible / Sèche", "benefice_cle": "Apaisant, hydratant", "arome": "Frais"}', NULL, NULL, 5, NOW(), NOW()),
(27, 8, NULL, 'Sandy Cocomilk', 'Lait de coco', '{"type_peau": "Tous types / Sèche", "benefice_cle": "Hydratant, nourrissant, adoucissant", "texture": "Crème légère"}', NULL, NULL, 1, NOW(), NOW()),
(28, 8, NULL, 'Sandy Shea Butter', 'Karité + coco', '{"type_peau": "Très sèche / Gercée", "benefice_cle": "Régénérant, protecteur, nourrissant", "texture": "Crème riche"}', NULL, NULL, 2, NOW(), NOW()),
(29, 8, NULL, 'Sandy Aloe+', 'Aloe + coco', '{"type_peau": "Sensible / Normale", "benefice_cle": "Apaisant, hydratant, rafraîchissant", "texture": "Crème fluide"}', NULL, NULL, 3, NOW(), NOW()),
(30, 8, NULL, 'Sandy Papaya', 'Papaye + karité', '{"type_peau": "Terne / Sans éclat", "benefice_cle": "Illuminateur, nourrissant, renouvelant", "texture": "Crème douce"}', NULL, NULL, 4, NOW(), NOW()),
(31, 9, NULL, 'Sandy Papaya', 'Papaye enzymatique', '{"type_peau": "Tous types", "benefice_cle": "Renouvellement cellulaire, illuminateur", "type_exfoliation": "Enzymatique"}', NULL, NULL, 1, NOW(), NOW()),
(32, 9, NULL, 'Sandy Coffee', 'Café moulu + karité', '{"type_peau": "Normale / Grasse", "benefice_cle": "Purifiant, raffermissant", "type_exfoliation": "Mécanique"}', NULL, NULL, 2, NOW(), NOW()),
(33, 9, NULL, 'Sandy Cocomilk', 'Coco + sucre', '{"type_peau": "Sèche / Sensible", "benefice_cle": "Nourrissant, adoucissant", "type_exfoliation": "Mécanique douce"}', NULL, NULL, 3, NOW(), NOW()),
(34, 9, NULL, 'Sandy Kete-Kete', 'Senna Alata + aloe', '{"type_peau": "Avec imperfections", "benefice_cle": "Purifiant, traditionnel", "type_exfoliation": "Naturelle"}', NULL, NULL, 4, NOW(), NOW()),
(35, 10, NULL, 'Sandy Cocomilk', 'Huile de coco + huiles essentielles', '{"type_peau": "Tous types", "benefice_cle": "Nourrissant, adoucissant, hydratant", "arome": "Coco sucré"}', NULL, NULL, 1, NOW(), NOW()),
(36, 10, NULL, 'Sandy Moringa', 'Huile de moringa + huiles essentielles', '{"type_peau": "Normale / Grasse", "benefice_cle": "Antioxydant, nourrissant, purifiant", "arome": "Herbacé"}', NULL, NULL, 2, NOW(), NOW()),
(37, 10, NULL, 'Sandy Neem', 'Huile de neem + huiles essentielles', '{"type_peau": "Grasse / Avec imperfections", "benefice_cle": "Purifiant, antibactérien, apaisant", "arome": "Terreux"}', NULL, NULL, 3, NOW(), NOW()),
(38, 10, NULL, 'Sandy Relax', 'Camomille + huiles essentielles', '{"type_peau": "Sensible / Sèche", "benefice_cle": "Apaisant, relaxant, adoucissant", "arome": "Floral"}', NULL, NULL, 4, NOW(), NOW()),
(39, 11, NULL, 'Sandy Cocomilk', 'Lait de coco', '{"type_cheveux": "Sec / Abîmé", "benefice_cle": "Nourrissant, adoucissant, réparateur"}', NULL, NULL, 1, NOW(), NOW()),
(40, 11, NULL, 'Sandy Moringa', 'Moringa', '{"type_cheveux": "Normal / Gras", "benefice_cle": "Purifiant, nourrissant, fortifiant"}', NULL, NULL, 2, NOW(), NOW());

INSERT INTO `product_variants` (`id`, `product_id`, `variant_code`, `variant_name`, `formulation`, `attributes`, `price_min`, `price_max`, `sort_order`, `created_at`, `updated_at`) VALUES
(41, 11, NULL, 'Sandy Neem', 'Neem', '{"type_cheveux": "Avec pellicules", "benefice_cle": "Purifiant, antibactérien, apaisant"}', NULL, NULL, 3, NOW(), NOW()),
(42, 12, NULL, 'Sandy Cocomilk', 'Huile de coco', '{"type_cheveux": "Sec / Abîmé", "benefice_cle": "Nourrit les pointes, répare, apporte de la brillance", "application": "Pointes et longueurs"}', NULL, NULL, 1, NOW(), NOW()),
(43, 12, NULL, 'Sandy Moringa', 'Huile de moringa', '{"type_cheveux": "Normal / Fragile", "benefice_cle": "Fortifie, nourrit, prévient la chute", "application": "Cuir chevelu"}', NULL, NULL, 2, NOW(), NOW()),
(44, 13, NULL, 'Sandy Relax', 'Camomille + romarin', '{"type_cheveux": "Sensible / Fin", "benefice_cle": "Apaisant, stimulant, relaxant", "arome": "Floral doux"}', NULL, NULL, 1, NOW(), NOW()),
(45, 13, NULL, 'Sandy Rosemary', 'Romarin + coco', '{"type_cheveux": "Normal / Avec chute", "benefice_cle": "Stimulant, fortifiant, tonifiant", "arome": "Herbacé"}', NULL, NULL, 2, NOW(), NOW()),
(46, 13, NULL, 'Sandy Cocomilk', 'Coco + huiles essentielles', '{"type_cheveux": "Sec / Abîmé", "benefice_cle": "Nourrissant, réparateur, hydratant", "arome": "Coco"}', NULL, NULL, 3, NOW(), NOW()),
(47, 14, 'BE-J-01', 'Sandy Lufa', 'Éponge végétale', '{"type_peau": "Normale / Mixte", "benefice_cle": "Exfoliant Naturel", "arome": "Neutre"}', NULL, NULL, 1, NOW(), NOW()),
(48, 14, 'BE-J-02', 'Sandy Naranja', 'Orange', '{"type_peau": "Normale / Terne", "benefice_cle": "Revitalisant", "arome": "Agrumes frais"}', NULL, NULL, 2, NOW(), NOW()),
(49, 14, 'BE-J-03', 'Sandy Idjabe', 'Plante autochtone', '{"type_peau": "Tous types", "benefice_cle": "Purifiant Traditionnel", "arome": "Herbacé"}', NULL, NULL, 3, NOW(), NOW()),
(50, 14, 'BE-J-04', 'Sandy Contriti', 'Extrait traditionnel', '{"type_peau": "Mature", "benefice_cle": "Régénérant", "arome": "Terreux"}', NULL, NULL, 4, NOW(), NOW()),
(51, 14, 'BE-J-05', 'Sandy Cocomilk', 'Lait de coco', '{"type_peau": "Sèche / Tous types", "benefice_cle": "Hydratant Intense", "arome": "Coco doux"}', NULL, NULL, 5, NOW(), NOW()),
(52, 14, 'BE-J-06', 'Sandy Cocomiel', 'Coco + Miel', '{"type_peau": "Sèche / Abîmée", "benefice_cle": "Nourrissant Réparateur", "arome": "Coco sucré"}', NULL, NULL, 6, NOW(), NOW()),
(53, 14, 'BE-J-07', 'Sandy Piia', 'Avocat', '{"type_peau": "Très sèche", "benefice_cle": "Régénérant Nourrissant", "arome": "Doux"}', NULL, NULL, 7, NOW(), NOW()),
(54, 14, 'BE-J-08', 'Sandy Dragon', 'Pitaya', '{"type_peau": "Terne / Normale", "benefice_cle": "Antioxydant Illuminateur", "arome": "Doux floral"}', NULL, NULL, 8, NOW(), NOW()),
(55, 14, 'BE-J-09', 'Sandy Tomat', 'Tomate', '{"type_peau": "Grasse / Mixte", "benefice_cle": "Rafraîchissant Purifiant", "arome": "Frais"}', NULL, NULL, 9, NOW(), NOW()),
(56, 14, 'BE-J-10', 'Sandy Centella', 'Centella Asiatica', '{"type_peau": "Sensible / Réactive", "benefice_cle": "Apaisant Régénérant", "arome": "Herbacé"}', NULL, NULL, 10, NOW(), NOW()),
(57, 14, 'BE-J-11', 'Sandy Relax', 'Camomille', '{"type_peau": "Sensible / Tous types", "benefice_cle": "Relaxant Apaisant", "arome": "Floral doux"}', NULL, NULL, 11, NOW(), NOW()),
(58, 14, 'BE-J-12', 'Sandy Moringa', 'Moringa', '{"type_peau": "Normale / Grasse", "benefice_cle": "Antioxydant Nourrissant", "arome": "Herbacé"}', NULL, NULL, 12, NOW(), NOW()),
(59, 14, 'BE-J-13', 'Sandy Hibiscus', 'Fleur d''Hibiscus', '{"type_peau": "Normale / Terne", "benefice_cle": "Revitalisant Aromatique", "arome": "Floral exotique"}', NULL, NULL, 13, NOW(), NOW()),
(60, 14, 'BE-J-14', 'Sandy Neem', 'Neem', '{"type_peau": "Grasse / Imperfections", "benefice_cle": "Purifiant Antibactérien", "arome": "Terreux"}', NULL, NULL, 14, NOW(), NOW()),
(61, 14, 'BE-J-15', 'Sandy Romero', 'Romarin', '{"type_peau": "Normale / Relâchée", "benefice_cle": "Stimulant Tonifiant", "arome": "Herbacé intense"}', NULL, NULL, 15, NOW(), NOW()),
(62, 14, 'BE-J-16', 'Sandy Owono', 'Plante autochtone', '{"type_peau": "Tous types", "benefice_cle": "Vitalisant Traditionnel", "arome": "Terreux"}', NULL, NULL, 16, NOW(), NOW()),
(63, 14, 'BE-J-17', 'Sandy Atanga', 'Plante autochtone', '{"type_peau": "Tous types", "benefice_cle": "Nourrissant Traditionnel", "arome": "Doux"}', NULL, NULL, 17, NOW(), NOW()),
(64, 14, 'BE-J-18', 'Sandy Chebe', 'Chébé', '{"type_peau": "Sèche / Abîmée", "benefice_cle": "Fortifiant Capillaire", "arome": "Doux"}', NULL, NULL, 18, NOW(), NOW()),
(65, 14, 'BE-J-19', 'Sandy Funagreco', 'Fenugrec', '{"type_peau": "Tous types", "benefice_cle": "Nourrissant Fortifiant", "arome": "Terreux"}', NULL, NULL, 19, NOW(), NOW()),
(66, 14, 'BE-J-20', 'Sandy Bioko', 'Charbon actif', '{"type_peau": "Grasse / Points noirs", "benefice_cle": "Détox Purifiant", "arome": "Neutre"}', NULL, NULL, 20, NOW(), NOW()),
(67, 14, 'BE-J-21', 'Sandy Cacao', 'Cacao', '{"type_peau": "Normale / Mature", "benefice_cle": "Antioxydant Nourrissant", "arome": "Chocolat"}', NULL, NULL, 21, NOW(), NOW()),
(68, 14, 'BE-J-22', 'Sandy Guava', 'Goyave', '{"type_peau": "Normale / Mixte", "benefice_cle": "Antioxydant Revitalisant", "arome": "Doux fruité"}', NULL, NULL, 22, NOW(), NOW()),
(69, 14, 'BE-J-23', 'Sandy Tola', 'Plante autochtone', '{"type_peau": "Sensible / Tous types", "benefice_cle": "Apaisant Traditionnel", "arome": "Doux"}', NULL, NULL, 23, NOW(), NOW()),
(70, 14, 'BE-J-24', 'Sandy Avena', 'Avoine', '{"type_peau": "Sensible / Sèche", "benefice_cle": "Apaisant Adoucissant", "arome": "Neutre"}', NULL, NULL, 24, NOW(), NOW()),
(71, 14, 'BE-J-25', 'Sandy Aloe+', 'Aloe Vera', '{"type_peau": "Sensible / Brûlée", "benefice_cle": "Apaisant Réparateur", "arome": "Frais"}', NULL, NULL, 25, NOW(), NOW()),
(72, 15, 'BEE-ESP-001', 'Sandy Hoja de Lufa', 'Lufa', '{"benefice_cle": "Exfoliant Naturel & Purifiant", "peau_recommandee": "Grasse/Imperfections"}', NULL, NULL, 1, NOW(), NOW()),
(73, 15, 'BEE-ESP-002', 'Sandy Cáscara de Naranja', 'Orange', '{"benefice_cle": "Revitalisant & Illuminateur", "peau_recommandee": "Terne/Sans éclat"}', NULL, NULL, 2, NOW(), NOW()),
(74, 15, 'BEE-ESP-003', 'Sandy Contriti', 'Mélange traditionnel', '{"benefice_cle": "Régénérant & Revitalisant", "peau_recommandee": "Mature/Fatiguée"}', NULL, NULL, 3, NOW(), NOW()),
(75, 15, 'BEE-ESP-004', 'Sandy Cocomilk', 'Lait de coco', '{"benefice_cle": "Nourrissant & Hydratant", "peau_recommandee": "Sèche/Sensible"}', NULL, NULL, 4, NOW(), NOW()),
(76, 15, 'BEE-ESP-005', 'Sandy Biruta de Miel', 'Miel', '{"benefice_cle": "Réparateur & Adoucissant", "peau_recommandee": "Tous types/Abîmée"}', NULL, NULL, 5, NOW(), NOW()),
(77, 15, 'BEE-ESP-006', 'Sandy Semilla Aguacate', 'Graine d''avocat', '{"benefice_cle": "Nourrissant & Régénérant", "peau_recommandee": "Mature/Sans élasticité"}', NULL, NULL, 6, NOW(), NOW()),
(78, 15, 'BEE-ESP-007', 'Sandy Moringa', 'Moringa', '{"benefice_cle": "Nourrissant & Antioxydant", "peau_recommandee": "Mixte/Sans éclat"}', NULL, NULL, 7, NOW(), NOW()),
(79, 15, 'BEE-ESP-008', 'Sandy Hibiscus', 'Fleur d''Hibiscus', '{"benefice_cle": "Illuminateur & Antioxydant", "peau_recommandee": "Terne/Avec taches"}', NULL, NULL, 8, NOW(), NOW()),
(80, 16, NULL, 'Sandy Relax', 'Sel marin + camomille', '{"benefice_cle": "Relaxant, apaisant, anti-stress", "arome": "Floral doux", "couleur": "Blanc avec fleurs"}', NULL, NULL, 1, NOW(), NOW());

INSERT INTO `product_variants` (`id`, `product_id`, `variant_code`, `variant_name`, `formulation`, `attributes`, `price_min`, `price_max`, `sort_order`, `created_at`, `updated_at`) VALUES
(81, 16, NULL, 'Sandy Detox', 'Sel marin + argile', '{"benefice_cle": "Détoxifiant, purifiant, revitalisant", "arome": "Terreux", "couleur": "Vert/argile"}', NULL, NULL, 2, NOW(), NOW()),
(82, 16, NULL, 'Sandy Rosi', 'Sel marin + rose', '{"benefice_cle": "Adoucissant, aromatique, apaisant", "arome": "Floral", "couleur": "Rose clair"}', NULL, NULL, 3, NOW(), NOW()),
(83, 17, NULL, 'Sandy Relax', 'Camomille + sels', '{"benefice_cle": "Relaxant, apaisant", "arome": "Camomille", "couleur": "Blanc"}', NULL, NULL, 1, NOW(), NOW()),
(84, 17, NULL, 'Sandy Cocomilk', 'Lait de coco + sels', '{"benefice_cle": "Nourrissant, adoucissant", "arome": "Coco", "couleur": "Blanc crémeux"}', NULL, NULL, 2, NOW(), NOW()),
(85, 17, NULL, 'Sandy Rosi', 'Pétales de rose + sels', '{"benefice_cle": "Adoucissant, aromatique", "arome": "Rose", "couleur": "Rose clair"}', NULL, NULL, 3, NOW(), NOW()),
(86, 18, NULL, 'Sandy Relax', 'Camomille + huile de base', '{"benefice_cle": "Relaxant, apaisant, anti-stress", "arome": "Floral", "texture": "Légère"}', NULL, NULL, 1, NOW(), NOW()),
(87, 18, NULL, 'Sandy Rosemary', 'Romarin + huile de base', '{"benefice_cle": "Stimulant, tonifiant, énergisant", "arome": "Herbacé", "texture": "Légère"}', NULL, NULL, 2, NOW(), NOW()),
(88, 18, NULL, 'Sandy Cocomilk', 'Coco + huile de base', '{"benefice_cle": "Nourrissant, adoucissant, hydratant", "arome": "Coco", "texture": "Moyenne"}', NULL, NULL, 3, NOW(), NOW()),
(89, 18, NULL, 'Sandy Detox', 'Mélange détox', '{"benefice_cle": "Drainant, purifiant, revitalisant", "arome": "Frais", "texture": "Légère"}', NULL, NULL, 4, NOW(), NOW()),
(90, 19, NULL, 'Sandy Aloe+', 'Aloe + extraits doux', '{"ph": "5,0-5,5", "benefice_cle": "Apaisant, hydratant, protecteur", "arome": "Neutre"}', NULL, NULL, 1, NOW(), NOW()),
(91, 19, NULL, 'Sandy Cocomilk', 'Coco + aloe', '{"ph": "5,0-5,5", "benefice_cle": "Adoucissant, hydratant, nourrissant", "arome": "Doux"}', NULL, NULL, 2, NOW(), NOW()),
(92, 19, NULL, 'Sandy Relax', 'Camomille + aloe', '{"ph": "5,0-5,5", "benefice_cle": "Apaisant, relaxant, protecteur", "arome": "Floral doux"}', NULL, NULL, 3, NOW(), NOW()),
(93, 20, NULL, 'Sandy Aloe+', 'Aloe + glycérine', '{"benefice_cle": "Hydratant, apaisant, protecteur", "arome": "Frais", "texture": "Gel léger"}', NULL, NULL, 1, NOW(), NOW()),
(94, 20, NULL, 'Sandy Honey', 'Miel + aloe', '{"benefice_cle": "Nourrissant, réparateur, adoucissant", "arome": "Sucré", "texture": "Gel nourrissant"}', NULL, NULL, 2, NOW(), NOW()),
(95, 20, NULL, 'Sandy Cocomilk', 'Coco + aloe', '{"benefice_cle": "Adoucissant, hydratant, nourrissant", "arome": "Coco doux", "texture": "Gel crémeux"}', NULL, NULL, 3, NOW(), NOW()),
(96, 21, NULL, 'Sandy Aloe+', 'Aloe + karité', '{"benefice_cle": "Hydratante, apaisante, réparatrice", "arome": "Frais", "texture": "Crème légère"}', NULL, NULL, 1, NOW(), NOW()),
(97, 21, NULL, 'Sandy Honey', 'Miel + karité', '{"benefice_cle": "Nourrissante, réparatrice, adoucissante", "arome": "Sucré", "texture": "Crème riche"}', NULL, NULL, 2, NOW(), NOW()),
(98, 21, NULL, 'Sandy Cocomilk', 'Coco + karité', '{"benefice_cle": "Adoucissante, nourrissante, hydratante", "arome": "Coco", "texture": "Crème onctueuse"}', NULL, NULL, 3, NOW(), NOW()),
(99, 21, NULL, 'Sandy Shea Butter', 'Karité + aloe', '{"benefice_cle": "Protectrice, régénérante, nourrissante", "arome": "Doux", "texture": "Crème riche"}', NULL, NULL, 4, NOW(), NOW()),
(100, 22, NULL, 'Sandy Rosi', 'Pétales de rose', '{"notes_olfactives": "Rose, jasmin, vanille", "profil": "Floral - Romantique", "duree": "6-8 heures"}', NULL, NULL, 1, NOW(), NOW()),
(101, 22, NULL, 'Sandy Limon', 'Citron + herbes', '{"notes_olfactives": "Citron, menthe, verveine", "profil": "Agrumes - Frais", "duree": "4-6 heures"}', NULL, NULL, 2, NOW(), NOW()),
(102, 22, NULL, 'Sandy Naranja', 'Orange + épices', '{"notes_olfactives": "Orange, cannelle, clou de girofle", "profil": "Agrumes - Chaud", "duree": "4-6 heures"}', NULL, NULL, 3, NOW(), NOW()),
(103, 22, NULL, 'Sandy Hibiscus', 'Hibiscus + fruits', '{"notes_olfactives": "Hibiscus, fruits rouges, vanille", "profil": "Floral - Exotique", "duree": "6-8 heures"}', NULL, NULL, 4, NOW(), NOW()),
(104, 23, NULL, 'Sandy Relax', 'Camomille + lavande', '{"notes_olfactives": "Camomille, lavande, vanille", "profil": "Relaxant - Apaisant", "duree_combustion": "40 heures"}', NULL, NULL, 1, NOW(), NOW()),
(105, 23, NULL, 'Sandy Rosi', 'Rose + jasmin', '{"notes_olfactives": "Rose, jasmin, santal", "profil": "Floral - Romantique", "duree_combustion": "40 heures"}', NULL, NULL, 2, NOW(), NOW()),
(106, 23, NULL, 'Sandy Limon', 'Citron + herbes', '{"notes_olfactives": "Citron, menthe, romarin", "profil": "Frais - Énergisant", "duree_combustion": "40 heures"}', NULL, NULL, 3, NOW(), NOW()),
(107, 23, NULL, 'Sandy Rudo', 'Pin + cannelle', '{"notes_olfactives": "Pin, cannelle, clou de girofle", "profil": "Boisé - Épicé", "duree_combustion": "40 heures"}', NULL, NULL, 4, NOW(), NOW()),
(108, 24, NULL, 'Sandy Aloe+', 'Aloe vera', '{"type_peau": "Tous types", "benefice_cle": "Hydratant, apaisant, doux"}', NULL, NULL, 1, NOW(), NOW()),
(109, 24, NULL, 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Grasse", "benefice_cle": "Illuminateur, matifiant"}', NULL, NULL, 2, NOW(), NOW()),
(110, 25, 'SNF-CR-01', 'Sandy Carotone', 'Carotte', '{"type_peau": "Normale / Sèche", "benefice_principal": "Nourrissante, Illuminatrice, Régénérante", "texture": "Fluide", "arome": "Terreux doux"}', NULL, NULL, 1, NOW(), NOW()),
(111, 25, 'SNF-CR-02', 'Sandy Rosi', 'Pétales de Rose', '{"type_peau": "Sensible / Réactive", "benefice_principal": "Adoucissante, Apaisante, Nourrissante", "texture": "Onctueuse", "arome": "Floral délicat"}', NULL, NULL, 2, NOW(), NOW()),
(112, 25, 'SNF-CR-03', 'Sandy Antimarcas', 'Café', '{"type_peau": "Mature / Avec rides", "benefice_principal": "Raffermissante, Anti-âge, Tenseur", "texture": "Riche", "arome": "Café torréfié"}', NULL, NULL, 3, NOW(), NOW()),
(113, 25, 'SNF-CR-04', 'Sandy Curcuma', 'Curcuma', '{"type_peau": "Terne / Sans éclat", "benefice_principal": "Illuminatrice, Anti-inflammatoire, Antioxydante", "texture": "Légère", "arome": "Épicé chaud"}', NULL, NULL, 4, NOW(), NOW()),
(114, 25, 'SNF-CR-05', 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Grasse", "benefice_principal": "Matifiante, Unifiante, Illuminatrice", "texture": "Gel-crème", "arome": "Neutre subtil"}', NULL, NULL, 5, NOW(), NOW()),
(115, 25, 'SNF-CR-06', 'Sandy Patatan', 'Pomme de terre', '{"type_peau": "Réactive / Irritée", "benefice_principal": "Apaisante, Réparatrice, Adoucissante", "texture": "Légère", "arome": "Neutre"}', NULL, NULL, 6, NOW(), NOW()),
(116, 25, 'SNF-CR-07', 'Sandy Papaya', 'Papaye', '{"type_peau": "Terne / Texture irrégulière", "benefice_principal": "Renouvelante, Illuminatrice, Exfoliante douce", "texture": "Crémeuse", "arome": "Tropical sucré"}', NULL, NULL, 7, NOW(), NOW()),
(117, 25, 'SNF-CR-08', 'Sandy Kete-Kete', 'Senna Alata', '{"type_peau": "Avec imperfections / Acnéique", "benefice_principal": "Purifiante, Équilibrante, Traditionnelle", "texture": "Gel-crème", "arome": "Herbacé terreux"}', NULL, NULL, 8, NOW(), NOW()),
(118, 25, 'SNF-CR-09', 'Sandy Limon', 'Citron', '{"type_peau": "Mixte / Avec taches", "benefice_principal": "Rafraîchissante, Éclaircissante, Antioxydante", "texture": "Gel-crème", "arome": "Agrumes frais"}', NULL, NULL, 9, NOW(), NOW()),
(119, 26, NULL, 'Sandy Aloe+', 'Aloe + micelles', '{"benefice_cle": "Nettoyante, hydratante, douce"}', NULL, NULL, 1, NOW(), NOW()),
(120, 27, NULL, 'Sandy Shea Butter', 'Karité + miel', '{"benefice_cle": "Protecteur, hydratant, nourrissant"}', NULL, NULL, 1, NOW(), NOW());

INSERT INTO `product_variants` (`id`, `product_id`, `variant_code`, `variant_name`, `formulation`, `attributes`, `price_min`, `price_max`, `sort_order`, `created_at`, `updated_at`) VALUES
(121, 27, NULL, 'Sandy Honey', 'Miel + karité', '{"benefice_cle": "Réparateur, adoucissant"}', NULL, NULL, 2, NOW(), NOW()),
(122, 28, NULL, 'Sandy Patatan', 'Pomme de terre', '{"benefice_cle": "Apaisant, adoucissant, rafraîchissant"}', NULL, NULL, 1, NOW(), NOW()),
(123, 29, 'SN-GD-01', 'Sandy Papaya', 'Papaye', '{"type_peau": "Tous types", "benefice_principal": "Exfoliant doux, Illuminateur, Nourrissant", "arome": "Tropical sucré", "texture": "Gel crémeux"}', NULL, NULL, 1, NOW(), NOW()),
(124, 29, 'SN-GD-02', 'Sandy Curcuma', 'Curcuma', '{"type_peau": "Terne / Sans éclat", "benefice_principal": "Illuminateur, Anti-inflammatoire, Antioxydant", "arome": "Terreux épicé", "texture": "Gel léger"}', NULL, NULL, 2, NOW(), NOW()),
(125, 29, 'SN-GD-03', 'Sandy Carotone', 'Carotte', '{"type_peau": "Normale / Sèche", "benefice_principal": "Nourrissant, Régénérant, Illuminateur", "arome": "Terreux doux", "texture": "Gel crémeux"}', NULL, NULL, 3, NOW(), NOW()),
(126, 29, 'SN-GD-04', 'Sandy Rosi', 'Pétales de Rose', '{"type_peau": "Sensible / Sèche", "benefice_principal": "Adoucissant, Apaisant, Nourrissant", "arome": "Floral délicat", "texture": "Gel doux"}', NULL, NULL, 4, NOW(), NOW()),
(127, 29, 'SN-GD-05', 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Grasse", "benefice_principal": "Matifiant, Unifiant, Purifiant", "arome": "Neutre subtil", "texture": "Gel léger"}', NULL, NULL, 5, NOW(), NOW()),
(128, 29, 'SN-GD-06', 'Sandy Patatan', 'Pomme de terre', '{"type_peau": "Réactive / Irritée", "benefice_principal": "Apaisant, Réparateur, Adoucissant", "arome": "Neutre", "texture": "Gel doux"}', NULL, NULL, 6, NOW(), NOW()),
(129, 29, 'SN-GD-07', 'Sandy Antimarcas', 'Café', '{"type_peau": "Mature / Relâchée", "benefice_principal": "Raffermissant, Stimulant, Antioxydant", "arome": "Café torréfié", "texture": "Gel exfoliant"}', NULL, NULL, 7, NOW(), NOW()),
(130, 29, 'SN-GD-08', 'Sandy Kete-Kete', 'Senna Alata', '{"type_peau": "Avec imperfections", "benefice_principal": "Purifiant, Équilibrant, Traditionnel", "arome": "Herbacé terreux", "texture": "Gel léger"}', NULL, NULL, 8, NOW(), NOW()),
(131, 29, 'SN-GD-09', 'Sandy Limon', 'Citron', '{"type_peau": "Mixte / Grasse", "benefice_principal": "Rafraîchissant, Éclaircissant, Purifiant", "arome": "Agrumes frais", "texture": "Gel léger"}', NULL, NULL, 9, NOW(), NOW()),
(132, 30, 'SN-GD-01', 'Sandy Papaya', 'Papaye', '{"produit_origine_doc": "Gel Douche", "type_peau": "Tous types", "benefice_principal": "Exfoliant doux, Illuminateur, Nourrissant", "texture": "Gel crémeux", "arome": "Tropical sucré"}', NULL, NULL, 1, NOW(), NOW()),
(133, 30, 'SN-GD-02', 'Sandy Curcuma', 'Curcuma', '{"produit_origine_doc": "Gel Douche", "type_peau": "Terne / Sans éclat", "benefice_principal": "Illuminateur, Antioxydant, Purifiant", "texture": "Gel léger", "arome": "Terreux épicé"}', NULL, NULL, 2, NOW(), NOW()),
(134, 30, 'SN-GD-03', 'Sandy Carotone', 'Carotte', '{"produit_origine_doc": "Gel Douche", "type_peau": "Normale / Sèche", "benefice_principal": "Nourrissant, Régénérant, Hydratant", "texture": "Gel crémeux", "arome": "Terreux doux"}', NULL, NULL, 3, NOW(), NOW()),
(135, 30, 'SN-GD-04', 'Sandy Rosi', 'Pétales de Rose', '{"produit_origine_doc": "Gel Douche", "type_peau": "Sensible / Sèche", "benefice_principal": "Adoucissant, Apaisant, Nourrissant", "texture": "Gel doux", "arome": "Floral délicat"}', NULL, NULL, 4, NOW(), NOW()),
(136, 30, 'SN-GD-05', 'Sandy Kete-Kete', 'Senna Alata', '{"produit_origine_doc": "Gel Douche", "type_peau": "Avec imperfections", "benefice_principal": "Purifiant, Équilibrant, Traditionnel", "texture": "Gel léger", "arome": "Herbacé terreux"}', NULL, NULL, 5, NOW(), NOW()),
(137, 30, 'SN-GD-06', 'Sandy Whitey', 'Riz', '{"produit_origine_doc": "Gel Douche", "type_peau": "Mixte / Grasse", "benefice_principal": "Matifiant, Unifiant, Rafraîchissant", "texture": "Gel léger", "arome": "Neutre subtil"}', NULL, NULL, 6, NOW(), NOW()),
(138, 30, 'SN-GD-07', 'Sandy Limon', 'Citron', '{"produit_origine_doc": "Gel Douche", "type_peau": "Mixte / Normale", "benefice_principal": "Rafraîchissant, Éclaircissant, Revitalisant", "texture": "Gel léger", "arome": "Agrumes frais"}', NULL, NULL, 7, NOW(), NOW()),
(139, 31, 'SN-EX-01', 'Sandy Papaya', 'Papaye', '{"type_peau": "Tous types", "benefice_principal": "Renouvelant, Illuminateur, Doux", "type_exfoliation": "Enzymatique (Papaïne)", "texture": "Crème douce avec microgranules", "arome": "Tropical sucré"}', NULL, NULL, 1, NOW(), NOW()),
(140, 31, 'SN-EX-02', 'Sandy Curcuma', 'Curcuma', '{"type_peau": "Terne / Sans éclat", "benefice_principal": "Purifiant, Illuminateur, Antioxydant", "type_exfoliation": "Chimique douce", "texture": "Crème légère", "arome": "Épicé chaud"}', NULL, NULL, 2, NOW(), NOW()),
(141, 31, 'SN-EX-03', 'Sandy Kete-Kete', 'Senna Alata', '{"type_peau": "Avec imperfections / Acnéique", "benefice_principal": "Purifiant, Traditionnel, Apaisant", "type_exfoliation": "Naturelle (plante autochtone)", "texture": "Gel-crème avec particules", "arome": "Herbacé terreux"}', NULL, NULL, 3, NOW(), NOW()),
(142, 31, 'SN-EX-04', 'Sandy Antimarcas', 'Café', '{"type_peau": "Normale / Grasse / Cellulite", "benefice_principal": "Purifiant, Raffermissant, Énergisant", "type_exfoliation": "Mécanique (Café moulu)", "texture": "Crème dense avec granules", "arome": "Café torréfié"}', NULL, NULL, 4, NOW(), NOW()),
(143, 31, 'SN-EX-05', 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Sensible", "benefice_principal": "Adoucissant, Unifiant, Apaisant", "type_exfoliation": "Mécanique douce (Poudre de riz)", "texture": "Crème légère", "arome": "Neutre subtil"}', NULL, NULL, 5, NOW(), NOW()),
(144, 31, 'SN-EX-06', 'Sandy Limon', 'Citron', '{"type_peau": "Grasse / Avec taches", "benefice_principal": "Rafraîchissant, Éclaircissant, Purifiant", "type_exfoliation": "Chimique (Acide citrique)", "texture": "Gel frais", "arome": "Agrumes intense"}', NULL, NULL, 6, NOW(), NOW()),
(145, 32, NULL, 'Sandy Cocomilk', 'Lait de coco', '{"type_cheveux": "Sec / Abîmé", "benefice_cle": "Nourrissant, adoucissant, réparateur"}', NULL, NULL, 1, NOW(), NOW()),
(146, 32, NULL, 'Sandy Moringa', 'Moringa', '{"type_cheveux": "Normal / Gras", "benefice_cle": "Purifiant, nourrissant, fortifiant"}', NULL, NULL, 2, NOW(), NOW()),
(147, 33, NULL, 'Sandy Cocomilk', 'Coco + huiles essentielles', '{"type_cheveux": "Sec / Abîmé", "benefice_cle": "Nourrissant, réparateur, hydratant"}', NULL, NULL, 1, NOW(), NOW()),
(148, 34, 'SNJ-01', 'Sandy Cocomilk', 'Lait de Coco', '{"type_peau": "Tous types / Sèche", "benefice_principal": "Doux, Nourrissant, Hydratant", "texture": "Crémeux", "arome": "Coco doux"}', NULL, NULL, 1, NOW(), NOW()),
(149, 34, 'SNJ-02', 'Sandy Carotone', 'Carotte', '{"type_peau": "Normale / Terne", "benefice_principal": "Nourrissant, Illuminateur, Régénérant", "texture": "Crémeux", "arome": "Terreux doux"}', NULL, NULL, 2, NOW(), NOW()),
(150, 34, 'SNJ-03', 'Sandy Papaya', 'Papaye', '{"type_peau": "Normale / Mixte", "benefice_principal": "Exfoliant doux, Illuminateur, Renouvelant", "texture": "Crémeux avec particules", "arome": "Tropical sucré"}', NULL, NULL, 3, NOW(), NOW()),
(151, 34, 'SNJ-04', 'Sandy Rosi', 'Pétales de Rose', '{"type_peau": "Sensible / Sèche", "benefice_principal": "Adoucissant, Apaisant, Aromatique", "texture": "Crémeux", "arome": "Floral délicat"}', NULL, NULL, 4, NOW(), NOW()),
(152, 34, 'SNJ-05', 'Sandy Curcuma', 'Curcuma', '{"type_peau": "Terne / Avec taches", "benefice_principal": "Illuminateur, Anti-inflammatoire, Antioxydant", "texture": "Crémeux", "arome": "Épicé chaud"}', NULL, NULL, 5, NOW(), NOW()),
(153, 34, 'SNJ-06', 'Sandy Antimarcas', 'Café', '{"type_peau": "Normale / Avec vergetures", "benefice_principal": "Raffermissant, Exfoliant, Énergisant", "texture": "Crémeux avec particules", "arome": "Café torréfié"}', NULL, NULL, 6, NOW(), NOW()),
(154, 34, 'SNJ-07', 'Sandy Patatan', 'Pomme de terre', '{"type_peau": "Sensible / Réactive", "benefice_principal": "Apaisant, Adoucissant, Réparateur", "texture": "Crémeux", "arome": "Neutre"}', NULL, NULL, 7, NOW(), NOW()),
(155, 34, 'SNJ-08', 'Sandy Kete-Kete', 'Senna Alata', '{"type_peau": "Avec imperfections / Acnéique", "benefice_principal": "Purifiant, Équilibrant, Traditionnel", "texture": "Crémeux", "arome": "Herbacé terreux"}', NULL, NULL, 8, NOW(), NOW()),
(156, 34, 'SNJ-09', 'Sandy Whitey', 'Riz', '{"type_peau": "Mixte / Grasse", "benefice_principal": "Unifiant, Illuminateur, Matifiant", "texture": "Crémeux", "arome": "Neutre subtil"}', NULL, NULL, 9, NOW(), NOW()),
(157, 35, NULL, 'Sandy Curcuma', 'Curcuma', '{"benefice_cle": "Anti-inflammatoire, illuminateur, antioxydant"}', NULL, NULL, 1, NOW(), NOW()),
(158, 36, NULL, 'Sandy Relax', 'Sel marin + camomille', '{"benefice_cle": "Relaxant, apaisant, anti-stress"}', NULL, NULL, 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;

-- Total : 2 collections, 10 categories, 37 produits, 158 variantes.