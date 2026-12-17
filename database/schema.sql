-- ============================================================================
-- CÔNE | Projet Web 01 | Modèle physique de données (MPD) V1.6
-- Schéma initial MySQL — 17 tables | 30 novembre 2026
-- Cible : MySQL 8.0.16+ / InnoDB / utf8mb4
-- Import : MySQL Workbench > File > Import > Reverse Engineer MySQL Create Script
-- V1.6 : notes des avis par demi-étoile, migration séparée pour les bases existantes.
-- V1.4 : ajout de users.avatar_url, facultatif ; aucun changement de relation.
-- V1.3 : catégories commerciales par établissement, options et historique des options.
-- Comptes : désactivation réversible ; suppression client définitive avec orders.user_id SET NULL.
-- PHP : refuser suppression si commande ouverte ou règlement non résolu ; verrouiller le compte
-- dans la transaction de suppression et de commande ; invalider les sessions, contrôler le statut
-- sur chaque route privée. Ne jamais supprimer les commandes, lignes ou options historiques.
-- Les propriétaires liés à un établissement restent protégés par RESTRICT.
-- PHP : vérifier catégorie/produit/crèmerie et options/produit ; total = SUM(qty*(prix base + options)).
-- Les options sont des suppléments unitaires ; sauvegarder leur libellé/type/prix à la commande.
-- Les bilans utilisent orders.shop_id, payment_status, paid_at, sans INNER JOIN obligatoire sur users.
-- Panier en session PHP, catalogue avec options facultatives, retrait et paiement sur place.
-- Règle métier : products.shop_id doit correspondre à orders.shop_id pour chaque ligne.
-- Contrôle obligatoire en PHP côté serveur dans la transaction de commande ;
-- ne pas autoriser la réaffectation des produits ou commandes à une autre crèmerie.
-- Les clés étrangères simples ne garantissent pas cette règle à elles seules.
-- Prototype sans calcul fiscal ni encaissement bancaire ; pas pour des ventes réelles sans validation.
-- Aucun DROP, aucun TRUNCATE, aucun compte ni donnée de démonstration.
-- Exécuter sur un schéma neuf ; ne pas utiliser comme migration d'un schéma existant.
-- Sur WebDev : adapter le nom de base aux identifiants attribués par l'hébergeur.
-- Configurer la connexion PHP en UTC (+00:00), en mode SQL strict.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS cone
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;
USE cone;

-- 01 | A — Comptes et identité | users
CREATE TABLE users (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    first_name       VARCHAR(100)                    NOT NULL COMMENT 'Prénom de la personne.',
    last_name        VARCHAR(100)                    NOT NULL COMMENT 'Nom de famille.',
    email            VARCHAR(255)                    NOT NULL COMMENT 'Courriel unique de connexion ; normalisé côté PHP.',
    avatar_url       VARCHAR(2048)                   NULL DEFAULT NULL COMMENT 'URL publique facultative de la photo de profil ; initiales si absente.',
    password_hash    VARCHAR(255)                    NOT NULL COMMENT 'Hachage du mot de passe généré par password_hash(), jamais le mot de passe en clair.',
    role             ENUM('customer','owner','admin') NOT NULL DEFAULT 'customer' COMMENT 'Rôle exclusif : client, propriétaire ou administrateur. Le visiteur ne possède pas de compte.',
    created_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de création, en UTC selon la configuration de la connexion.',
    updated_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date et heure de la dernière modification, en UTC selon la configuration de la connexion.',
    status           ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active' COMMENT 'État du compte ; seuls les comptes actifs ont accès aux routes privées.',
    deactivated_at   DATETIME NULL COMMENT 'Date de désactivation ou suspension ; NULL si actif.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT chk_users_status_date CHECK ((status = 'active' AND deactivated_at IS NULL) OR (status IN ('inactive','suspended') AND deactivated_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Identité, authentification et rôle des utilisateurs inscrits.';

-- 02 | B — Géographie | provinces
CREATE TABLE provinces (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    name             VARCHAR(100)                    NOT NULL COMMENT 'Nom officiel de la province ou du territoire.',
    code             CHAR(2)                         NOT NULL COMMENT 'Code postal canadien à deux lettres, par exemple QC.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_provinces_name (name),
    UNIQUE KEY uq_provinces_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Référentiel des provinces et territoires canadiens.';

-- 03 | B — Géographie | cities
CREATE TABLE cities (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    province_id      INT UNSIGNED                    NOT NULL COMMENT 'Province ou territoire auquel appartient la ville.',
    name             VARCHAR(100)                    NOT NULL COMMENT 'Nom de la ville.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_cities_province_name (province_id, name),
    CONSTRAINT fk_cities_province FOREIGN KEY (province_id) REFERENCES provinces (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Référentiel des villes, rattachées à leur province ou territoire.';

-- 04 | A — Comptes et identité | customer_profiles
CREATE TABLE customer_profiles (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    user_id          INT UNSIGNED                    NOT NULL COMMENT 'Compte client auquel appartient ce profil ; unique.',
    phone            VARCHAR(25)                     NULL COMMENT 'Téléphone personnel facultatif.',
    address          VARCHAR(255)                    NULL COMMENT 'Adresse postale facultative du client.',
    birth_date       DATE                            NULL COMMENT "Date de naissance facultative ; l'âge est calculé, jamais enregistré.",
    city_id          INT UNSIGNED                    NULL COMMENT 'Ville de résidence facultative.',
    postal_code      VARCHAR(10)                     NULL COMMENT 'Code postal facultatif ; format canadien validé en PHP.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_profiles_user (user_id),
    KEY ix_profiles_city (city_id),
    CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_profiles_city FOREIGN KEY (city_id) REFERENCES cities (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Informations complémentaires du client, distinctes de son compte de connexion.';

-- 05 | C — Établissements | shops
CREATE TABLE shops (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    owner_id         INT UNSIGNED                    NOT NULL COMMENT 'Compte propriétaire responsable de la crèmerie ; rôle owner attendu.',
    city_id          INT UNSIGNED                    NOT NULL COMMENT "Ville de l'établissement ; la province est obtenue par jointure.",
    name             VARCHAR(150)                    NOT NULL COMMENT 'Nom public de la crèmerie.',
    description      TEXT                            NOT NULL COMMENT "Présentation publique de l'établissement.",
    address          VARCHAR(255)                    NOT NULL COMMENT 'Adresse physique.',
    postal_code      VARCHAR(10)                     NOT NULL COMMENT 'Code postal canadien.',
    phone            VARCHAR(25)                     NULL COMMENT 'Téléphone commercial public, facultatif.',
    website_url      VARCHAR(2048)                   NULL COMMENT 'Site Web officiel, facultatif ; URL HTTP(S) validée.',
    latitude         DECIMAL(9,6)                    NULL COMMENT 'Latitude GPS en degrés décimaux, de -90 à 90.',
    longitude        DECIMAL(9,6)                    NULL COMMENT 'Longitude GPS en degrés décimaux, de -180 à 180.',
    timezone         VARCHAR(64)                     NULL COMMENT 'Fuseau IANA local, par exemple America/Toronto ; utile pour une future indication ouvert maintenant.',
    created_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de création, en UTC selon la configuration de la connexion.',
    updated_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date et heure de la dernière modification, en UTC selon la configuration de la connexion.',
    deleted_at       DATETIME                        NULL DEFAULT NULL COMMENT "Date d'archivage logique ; NULL signifie établissement actif.",
    PRIMARY KEY (id),
    KEY ix_shops_owner_active (owner_id, deleted_at),
    KEY ix_shops_city_active (city_id, deleted_at),
    KEY ix_shops_active_name (deleted_at, name),
    KEY ix_shops_active_created (deleted_at, created_at),
    CONSTRAINT fk_shops_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_shops_city FOREIGN KEY (city_id) REFERENCES cities (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_shops_coordinates CHECK ((latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT="Fiche centrale d'une crèmerie : propriétaire, localisation, présentation et informations publiques.";

-- 06 | C — Établissements | categories
CREATE TABLE categories (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    name             VARCHAR(100)                    NOT NULL COMMENT 'Libellé affiché, par exemple Gelato ou Sorbet.',
    slug             VARCHAR(100)                    NOT NULL COMMENT 'Identifiant lisible stable utilisé dans les URL, par exemple creme-glacee.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Référentiel des types de crèmeries et de leurs offres.';

-- 07 | C — Établissements | shop_categories
CREATE TABLE shop_categories (
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie associée.',
    category_id      INT UNSIGNED                    NOT NULL COMMENT 'Catégorie associée.',
    PRIMARY KEY (shop_id, category_id),
    KEY ix_shop_categories_category (category_id),
    CONSTRAINT fk_shop_categories_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_shop_categories_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Table pivot entre crèmeries et catégories (relation N:N).';

-- 08 | C — Établissements | shop_images
CREATE TABLE shop_images (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    shop_id          INT UNSIGNED                    NOT NULL COMMENT "Crèmerie à laquelle appartient l'image.",
    image_url        VARCHAR(2048)                   NOT NULL COMMENT "Adresse HTTP(S) de l'image.",
    alt_text         VARCHAR(255)                   NULL DEFAULT NULL COMMENT "Description accessible de la photo.",
    position         TINYINT UNSIGNED                NOT NULL COMMENT "Ordre de 1 à 3 ; la position 1 correspond à l'image principale.",
    PRIMARY KEY (id),
    UNIQUE KEY uq_shop_images_position (shop_id, position),
    CONSTRAINT fk_shop_images_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT chk_shop_images_position CHECK (position BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT="Galerie d'une crèmerie, avec un ordre d'affichage.";

-- 09 | C — Établissements | shop_hours
CREATE TABLE shop_hours (
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie concernée.',
    day_of_week      TINYINT UNSIGNED                NOT NULL COMMENT 'Jour ISO : 1 = lundi, 7 = dimanche.',
    opens_at         TIME                            NOT NULL COMMENT "Heure locale d'ouverture du créneau.",
    closes_at        TIME                            NOT NULL COMMENT 'Heure locale de fermeture ; 24:00:00 représente la fin du jour.',
    PRIMARY KEY (shop_id, day_of_week, opens_at),
    CONSTRAINT fk_shop_hours_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT chk_shop_hours_day CHECK (day_of_week BETWEEN 1 AND 7),
    CONSTRAINT chk_shop_hours_interval CHECK (opens_at >= '00:00:00' AND closes_at <= '24:00:00' AND opens_at < closes_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Horaires hebdomadaires récurrents des établissements.';

-- 10 | D — Interactions | favorites
CREATE TABLE favorites (
    user_id          INT UNSIGNED                    NOT NULL COMMENT 'Client qui enregistre le favori.',
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie enregistrée.',
    created_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de création, en UTC selon la configuration de la connexion.',
    PRIMARY KEY (user_id, shop_id),
    KEY ix_favorites_shop (shop_id),
    CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_favorites_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Association entre les clients et leurs crèmeries favorites.';

-- 11 | D — Interactions | reviews
CREATE TABLE reviews (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    user_id          INT UNSIGNED                    NOT NULL COMMENT "Client auteur de l'avis.",
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie évaluée.',
    rating           DECIMAL(2,1)                   NOT NULL COMMENT 'Note de 1 à 5 par pas de 0,5.',
    comment          VARCHAR(1000)                   NOT NULL COMMENT 'Commentaire public obligatoire, non vide ; maximum 1 000 caractères.',
    created_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de création, en UTC selon la configuration de la connexion.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_user_shop (user_id, shop_id),
    KEY ix_reviews_shop_created (shop_id, created_at),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_reviews_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_reviews_rating_step CHECK (rating BETWEEN 1 AND 5 AND MOD(rating * 2, 1) = 0),
    CONSTRAINT chk_reviews_comment CHECK (CHAR_LENGTH(TRIM(comment)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Avis et notes publiés par les clients sur les crèmeries.';

-- 12 | E — Catalogue | product_categories
CREATE TABLE product_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identifiant de la catégorie.',
    shop_id INT UNSIGNED NOT NULL COMMENT 'Établissement propriétaire de cette catégorie.',
    name VARCHAR(100) NOT NULL COMMENT 'Nom personnalisé par le propriétaire.',
    description TEXT NULL COMMENT 'Description facultative.',
    position INT UNSIGNED NOT NULL DEFAULT 0 COMMENT "Ordre d'affichage.",
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Visibilité dans le catalogue.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_categories_shop_name (shop_id, name),
    CONSTRAINT fk_product_categories_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_product_categories_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catégories commerciales personnalisables par établissement.';

-- 13 | E — Catalogue | products
CREATE TABLE products (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie commercialisant le produit.',
    category_id      INT UNSIGNED                    NULL COMMENT 'Catégorie commerciale facultative ; doit appartenir à la même crèmerie (PHP).',
    name             VARCHAR(150)                    NOT NULL COMMENT 'Nom actuel du produit.',
    price            DECIMAL(10,2)                   NOT NULL COMMENT 'Prix unitaire actuel en dollars canadiens, positif ou nul.',
    description      TEXT                            NULL COMMENT 'Présentation du produit ; facultative.',
    image_url        VARCHAR(2048)                   NULL COMMENT 'URL HTTP(S) de la photo du produit.',
    is_active        BOOLEAN                         NOT NULL DEFAULT TRUE COMMENT 'Indique si le produit est actif dans le catalogue.',
    PRIMARY KEY (id),
    KEY ix_products_shop_active (shop_id, is_active),
    KEY ix_products_category (category_id),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_products_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_products_price CHECK (price >= 0),
    CONSTRAINT chk_products_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catalogue par crèmerie ; options facultatives et catégorie personnalisée.';

-- 14 | E — Catalogue | product_options
CREATE TABLE product_options (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identifiant du choix.',
    product_id INT UNSIGNED NOT NULL COMMENT 'Produit auquel le choix appartient.',
    type ENUM('size','flavor','topping') NOT NULL COMMENT 'Format, saveur ou supplément.',
    name VARCHAR(100) NOT NULL COMMENT 'Libellé du choix.',
    price_delta DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Supplément unitaire en CAD.',
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Choix disponible dans le catalogue.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_options_choice (product_id, type, name),
    CONSTRAINT fk_product_options_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT chk_product_options_delta CHECK (price_delta >= 0),
    CONSTRAINT chk_product_options_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Choix configurables par produit ; cardinalités de sélection contrôlées en PHP.';

-- 15 | E — Commandes | orders
CREATE TABLE orders (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    user_id          INT UNSIGNED                    NULL COMMENT 'Compte client ; NULL après suppression définitive, commande conservée.',
    shop_id          INT UNSIGNED                    NOT NULL COMMENT 'Crèmerie associée à la commande.',
    order_number     VARCHAR(30)                     NOT NULL COMMENT 'Numéro public unique de la commande, par exemple CONE-0001.',
    status           ENUM('pending','confirmed','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'État opérationnel de la commande.',
    created_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de création, en UTC selon la configuration de la connexion.',
    payment_status   ENUM('unpaid','paid')           NOT NULL DEFAULT 'unpaid' COMMENT 'État du paiement sur place ; aucun traitement bancaire.',
    pickup_at        DATETIME                        NULL COMMENT 'Heure de retrait souhaitée en UTC ; NULL pour retrait dès que possible.',
    paid_at          DATETIME                        NULL COMMENT 'Date de confirmation du paiement sur place, en UTC.',
    updated_at       DATETIME                        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Dernière mise à jour du statut ou de la commande.',
    checkout_token   CHAR(64)                        NOT NULL COMMENT 'Jeton aléatoire unique de validation ; empêche les commandes en double.',
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_number (order_number),
    UNIQUE KEY uq_orders_checkout_token (checkout_token),
    KEY ix_orders_user_created (user_id, created_at),
    KEY ix_orders_shop (shop_id),
    CONSTRAINT chk_orders_paid_at CHECK ((payment_status = 'unpaid' AND paid_at IS NULL) OR (payment_status = 'paid' AND paid_at IS NOT NULL)),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_orders_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Commandes du client, préparation, retrait et paiement sur place.';

-- 16 | E — Commandes | order_items
CREATE TABLE order_items (
    id               INT UNSIGNED                    NOT NULL AUTO_INCREMENT COMMENT 'Identifiant technique unique.',
    order_id         INT UNSIGNED                    NOT NULL COMMENT 'Commande à laquelle appartient la ligne.',
    product_id       INT UNSIGNED                    NOT NULL COMMENT 'Référence au produit commandé.',
    product_name     VARCHAR(150)                    NOT NULL COMMENT 'Copie du nom du produit au moment de la commande, conservée même après renommage.',
    quantity         INT UNSIGNED                    NOT NULL COMMENT 'Quantité commandée, strictement supérieure à zéro.',
    unit_price       DECIMAL(10,2)                   NOT NULL COMMENT 'Prix unitaire historique en dollars canadiens ; indépendant du prix actuel du catalogue.',
    PRIMARY KEY (id),
    KEY ix_order_items_order (order_id),
    KEY ix_order_items_product (product_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),
    CONSTRAINT chk_order_items_price CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT="Lignes historiques d'une commande, avec prix et nom au moment de la commande.";

-- 17 | E — Commandes | order_item_options
CREATE TABLE order_item_options (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identifiant historique du choix.',
    order_item_id INT UNSIGNED NOT NULL COMMENT 'Ligne de commande concernée.',
    option_name VARCHAR(100) NOT NULL COMMENT 'Nom au moment de la commande.',
    option_type ENUM('size','flavor','topping') NOT NULL COMMENT 'Type au moment de la commande.',
    price_delta DECIMAL(10,2) NOT NULL COMMENT 'Supplément unitaire historique en CAD.',
    PRIMARY KEY (id),
    KEY ix_order_item_options_item (order_item_id),
    CONSTRAINT fk_order_item_options_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_order_item_options_delta CHECK (price_delta >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Instantané des choix réellement achetés, indépendant du catalogue.';

-- Exemple de bilan : chaque ligne est agrégée une seule fois ; aucun lien obligatoire vers users.
-- SELECT o.shop_id, COUNT(DISTINCT o.id) AS nb_commandes,
-- SUM(oi.quantity * (oi.unit_price + COALESCE(opt.extra,0))) AS ventes_avant_taxes
-- FROM orders o JOIN order_items oi ON oi.order_id=o.id
-- LEFT JOIN (SELECT order_item_id, SUM(price_delta) extra FROM order_item_options
-- GROUP BY order_item_id) opt ON opt.order_item_id=oi.id
-- WHERE o.payment_status='paid' AND o.status='completed' GROUP BY o.shop_id;
-- Pour des ventes réelles : définir fiscalité, remboursements et conservation légale avant lancement.
