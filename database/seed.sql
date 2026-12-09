-- CÔNE | Sprint 1 | PW1-5, PW1-105, PW1-106
-- Données fictives de démonstration, réservées à une base de développement / démo.
-- Sélectionner le bon schéma MySQL dans Workbench AVANT exécution.
-- Exécuter UNE SEULE FOIS sur un schéma V1.4 dont les comptes et crèmeries de démo sont absents.
-- Ne jamais utiliser ces comptes et leur mot de passe de test sur un service réel.
-- Les images sont des espaces réservés distants, à remplacer par vos photos autorisées.
-- Ne contient ni DROP, ni DELETE, ni désactivation des clés étrangères.
-- Activer l'arrêt sur erreur dans Workbench AVANT de lancer le script.
-- En cas d'erreur : ne pas exécuter COMMIT ; exécuter ROLLBACK puis
-- SET SESSION sql_mode = @seed_previous_sql_mode; dans la même connexion.
-- Correction : les références manquantes provoquent une erreur (mode strict).
-- Chaque ID de crèmerie est récupéré uniquement après une insertion d'une ligne.

SET NAMES utf8mb4;
-- Imposer le mode strict uniquement pour cette session, sans perdre les autres modes.
SET @seed_previous_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = IF(
    FIND_IN_SET('STRICT_ALL_TABLES', @seed_previous_sql_mode) > 0,
    @seed_previous_sql_mode,
    CONCAT_WS(',', NULLIF(@seed_previous_sql_mode, ''), 'STRICT_ALL_TABLES')
);
START TRANSACTION;

-- PW1-5 : provinces et territoires (référentiel complet), villes (échantillon).
INSERT INTO provinces (name, code) VALUES
    ('Alberta', 'AB'),
    ('Colombie-Britannique', 'BC'),
    ('Île-du-Prince-Édouard', 'PE'),
    ('Manitoba', 'MB'),
    ('Nouveau-Brunswick', 'NB'),
    ('Nouvelle-Écosse', 'NS'),
    ('Ontario', 'ON'),
    ('Québec', 'QC'),
    ('Saskatchewan', 'SK'),
    ('Terre-Neuve-et-Labrador', 'NL'),
    ('Territoires du Nord-Ouest', 'NT'),
    ('Nunavut', 'NU'),
    ('Yukon', 'YT')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Montréal')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Québec')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Laval')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Longueuil')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Sherbrooke')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'QC'), 'Gatineau')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'ON'), 'Toronto')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'ON'), 'Ottawa')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'MB'), 'Winnipeg')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'SK'), 'Regina')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'AB'), 'Calgary')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'AB'), 'Edmonton')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'BC'), 'Vancouver')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'BC'), 'Victoria')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'NB'), 'Moncton')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'NS'), 'Halifax')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'PE'), 'Charlottetown')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'NL'), "St. John's")
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'NT'), 'Yellowknife')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'NU'), 'Iqaluit')
ON DUPLICATE KEY UPDATE id = id;
INSERT INTO cities (province_id, name)
VALUES ((SELECT id FROM provinces WHERE code = 'YT'), 'Whitehorse')
ON DUPLICATE KEY UPDATE id = id;

-- PW1-105 : catégories de recherche.
INSERT INTO categories (name, slug) VALUES
    ('Crème glacée', 'creme-glacee'),
    ('Gelato', 'gelato'),
    ('Sorbet', 'sorbet'),
    ('Végane', 'vegane'),
    ('Crème molle', 'creme-molle')
ON DUPLICATE KEY UPDATE id = id;

-- PW1-106 : comptes fictifs. Mot de passe local de démo : ConeDemo2026!
INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES
    ('Camille', 'Démo', 'owner1@cone.example', '$2y$12$sunBJVRTT/cHxz4Z0dkXLeepJJzqIDAlfq1aPek4nMYS1k0NUAz2S', 'owner'),
    ('Alex', 'Démo', 'owner2@cone.example', '$2y$12$sunBJVRTT/cHxz4Z0dkXLeepJJzqIDAlfq1aPek4nMYS1k0NUAz2S', 'owner'),
    ('Marie', 'Démo', 'client1@cone.example', '$2y$12$sunBJVRTT/cHxz4Z0dkXLeepJJzqIDAlfq1aPek4nMYS1k0NUAz2S', 'customer'),
    ('Sam', 'Démo', 'client2@cone.example', '$2y$12$sunBJVRTT/cHxz4Z0dkXLeepJJzqIDAlfq1aPek4nMYS1k0NUAz2S', 'customer');

SET @owner1 = (SELECT id FROM users WHERE email = 'owner1@cone.example');
SET @owner2 = (SELECT id FROM users WHERE email = 'owner2@cone.example');
SET @client1 = (SELECT id FROM users WHERE email = 'client1@cone.example');
SET @client2 = (SELECT id FROM users WHERE email = 'client2@cone.example');
INSERT INTO customer_profiles (user_id) VALUES (@client1), (@client2);

-- Crèmerie fictive 1 : Atelier du Cône.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner1,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'QC' AND c.name = 'Montréal'),
    'Atelier du Cône', 'Glaces artisanales, sorbets fruités et recettes véganes.', '1 rue Démonstration (adresse fictive)', 'H2X 1A1', 'America/Toronto'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'creme-glacee')),
    (@shop, (SELECT id FROM categories WHERE slug = 'sorbet')),
    (@shop, (SELECT id FROM categories WHERE slug = 'vegane'));
INSERT INTO shop_images (shop_id, image_url, alt_text VARCHAR(255) NULL, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%202', 2),
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%203', 3);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 5, 'Excellente expérience, je recommande !'),
    (@client2, @shop, 4, 'Très bonnes saveurs et accueil agréable.');

-- Crèmerie fictive 2 : Nuage Vanille.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner1,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'QC' AND c.name = 'Montréal'),
    'Nuage Vanille', 'Crème molle et classiques à partager.', '2 rue Démonstration (adresse fictive)', 'H2Y 1A1', 'America/Toronto'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'creme-glacee')),
    (@shop, (SELECT id FROM categories WHERE slug = 'creme-molle'));
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Nuage%20Vanille%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=Nuage%20Vanille%20-%202', 2);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 4, 'Très bonnes saveurs et accueil agréable.'),
    (@client2, @shop, 3, 'Une expérience correcte.');

-- Crèmerie fictive 3 : Gelato des Rives.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner1,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'QC' AND c.name = 'Laval'),
    'Gelato des Rives', 'Gelatos et sorbets de saison.', '3 rue Démonstration (adresse fictive)', 'H7N 1A1', 'America/Toronto'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'gelato')),
    (@shop, (SELECT id FROM categories WHERE slug = 'sorbet'));
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Gelato%20des%20Rives%20-%201', 1);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 5, 'Excellente expérience, je recommande !');

-- Crèmerie fictive 4 : Le Petit Frisson.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner2,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'QC' AND c.name = 'Québec'),
    'Le Petit Frisson', 'Des saveurs classiques et des créations originales.', '4 rue Démonstration (adresse fictive)', 'G1K 1A1', 'America/Toronto'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'creme-glacee')),
    (@shop, (SELECT id FROM categories WHERE slug = 'gelato'));
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Le%20Petit%20Frisson%20-%201', 1);

-- Crèmerie fictive 5 : Cône Boréal.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner2,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'ON' AND c.name = 'Ottawa'),
    'Cône Boréal', 'Desserts glacés et options végétales.', '5 rue Démonstration (adresse fictive)', 'K1P 1A1', 'America/Toronto'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'vegane')),
    (@shop, (SELECT id FROM categories WHERE slug = 'sorbet'));
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=C%C3%B4ne%20Bor%C3%A9al%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=C%C3%B4ne%20Bor%C3%A9al%20-%202', 2);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 4, 'Très bonnes saveurs et accueil agréable.'),
    (@client2, @shop, 5, 'Excellente expérience, je recommande !');

-- Crèmerie fictive 6 : Douceur Prairie.
-- Une sous-requête sans résultat donne NULL : city_id NOT NULL bloque l'insertion.
SET @shop = NULL;
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
VALUES (
    @owner2,
    (SELECT c.id FROM cities c JOIN provinces p ON p.id = c.province_id
     WHERE p.code = 'MB' AND c.name = 'Winnipeg'),
    'Douceur Prairie', 'Une pause gourmande avec gelatos et crème molle.', '6 rue Démonstration (adresse fictive)', 'R3B 1A1', 'America/Winnipeg'
);
-- Vérifier immédiatement le nombre de lignes insérées avant de récupérer l'ID.
SET @shop = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
INSERT INTO shop_categories (shop_id, category_id) VALUES
    (@shop, (SELECT id FROM categories WHERE slug = 'gelato')),
    (@shop, (SELECT id FROM categories WHERE slug = 'creme-molle'));
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Douceur%20Prairie%20-%201', 1);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 3, 'Une expérience correcte.');

COMMIT;
SET SESSION sql_mode = @seed_previous_sql_mode;

-- Contrôle : six crèmeries de démo, avec nombre d'avis et moyenne (NULL sans avis).
SELECT s.name, c.name AS city, p.code AS province,
       COUNT(r.id) AS review_count, ROUND(AVG(r.rating), 2) AS average_rating
FROM shops s JOIN cities c ON c.id = s.city_id
JOIN provinces p ON p.id = c.province_id
JOIN users u ON u.id = s.owner_id
LEFT JOIN reviews r ON r.shop_id = s.id
WHERE u.email IN ('owner1@cone.example', 'owner2@cone.example')
GROUP BY s.id, s.name, c.name, p.code ORDER BY s.name;
