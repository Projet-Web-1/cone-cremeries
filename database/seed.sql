-- CÔNE | Sprint 1 | PW1-5, PW1-105, PW1-106
-- Données fictives de démonstration, réservées à une base de développement / démo.
-- Sélectionner le bon schéma MySQL dans Workbench AVANT exécution.
-- Exécuter UNE SEULE FOIS sur un schéma V1.4 dont les comptes et crèmeries de démo sont absents.
-- Ne jamais utiliser ces comptes et leur mot de passe de test sur un service réel.
-- Les images sont des espaces réservés distants, à remplacer par vos photos autorisées.
-- Ne contient ni DROP, ni DELETE, ni désactivation des clés étrangères.
-- En cas d’erreur, arrêter l’exécution et exécuter ROLLBACK avant de corriger.

SET NAMES utf8mb4;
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

INSERT INTO cities (province_id, name) SELECT p.id, 'Montréal' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Montréal');
INSERT INTO cities (province_id, name) SELECT p.id, 'Québec' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Québec');
INSERT INTO cities (province_id, name) SELECT p.id, 'Laval' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Laval');
INSERT INTO cities (province_id, name) SELECT p.id, 'Longueuil' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Longueuil');
INSERT INTO cities (province_id, name) SELECT p.id, 'Sherbrooke' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Sherbrooke');
INSERT INTO cities (province_id, name) SELECT p.id, 'Gatineau' FROM provinces p WHERE p.code = 'QC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Gatineau');
INSERT INTO cities (province_id, name) SELECT p.id, 'Toronto' FROM provinces p WHERE p.code = 'ON' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Toronto');
INSERT INTO cities (province_id, name) SELECT p.id, 'Ottawa' FROM provinces p WHERE p.code = 'ON' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Ottawa');
INSERT INTO cities (province_id, name) SELECT p.id, 'Winnipeg' FROM provinces p WHERE p.code = 'MB' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Winnipeg');
INSERT INTO cities (province_id, name) SELECT p.id, 'Regina' FROM provinces p WHERE p.code = 'SK' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Regina');
INSERT INTO cities (province_id, name) SELECT p.id, 'Calgary' FROM provinces p WHERE p.code = 'AB' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Calgary');
INSERT INTO cities (province_id, name) SELECT p.id, 'Edmonton' FROM provinces p WHERE p.code = 'AB' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Edmonton');
INSERT INTO cities (province_id, name) SELECT p.id, 'Vancouver' FROM provinces p WHERE p.code = 'BC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Vancouver');
INSERT INTO cities (province_id, name) SELECT p.id, 'Victoria' FROM provinces p WHERE p.code = 'BC' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Victoria');
INSERT INTO cities (province_id, name) SELECT p.id, 'Moncton' FROM provinces p WHERE p.code = 'NB' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Moncton');
INSERT INTO cities (province_id, name) SELECT p.id, 'Halifax' FROM provinces p WHERE p.code = 'NS' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Halifax');
INSERT INTO cities (province_id, name) SELECT p.id, 'Charlottetown' FROM provinces p WHERE p.code = 'PE' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Charlottetown');
INSERT INTO cities (province_id, name) SELECT p.id, 'St. John’s' FROM provinces p WHERE p.code = 'NL' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'St. John’s');
INSERT INTO cities (province_id, name) SELECT p.id, 'Yellowknife' FROM provinces p WHERE p.code = 'NT' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Yellowknife');
INSERT INTO cities (province_id, name) SELECT p.id, 'Iqaluit' FROM provinces p WHERE p.code = 'NU' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Iqaluit');
INSERT INTO cities (province_id, name) SELECT p.id, 'Whitehorse' FROM provinces p WHERE p.code = 'YT' AND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Whitehorse');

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
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner1, c.id, 'Atelier du Cône', 'Glaces artisanales, sorbets fruités et recettes véganes.', '1 rue Démonstration (adresse fictive)', 'H2X 1A1', 'America/Toronto'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'QC' AND c.name = 'Montréal';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('creme-glacee', 'sorbet', 'vegane');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%202', 2),
    (@shop, 'https://placehold.co/900x600/png?text=Atelier%20du%20C%C3%B4ne%20-%203', 3);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 5, 'Excellente expérience, je recommande !'),
    (@client2, @shop, 4, 'Très bonnes saveurs et accueil agréable.');

-- Crèmerie fictive 2 : Nuage Vanille.
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner1, c.id, 'Nuage Vanille', 'Crème molle et classiques à partager.', '2 rue Démonstration (adresse fictive)', 'H2Y 1A1', 'America/Toronto'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'QC' AND c.name = 'Montréal';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('creme-glacee', 'creme-molle');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Nuage%20Vanille%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=Nuage%20Vanille%20-%202', 2);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 4, 'Très bonnes saveurs et accueil agréable.'),
    (@client2, @shop, 3, 'Une expérience correcte.');

-- Crèmerie fictive 3 : Gelato des Rives.
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner1, c.id, 'Gelato des Rives', 'Gelatos et sorbets de saison.', '3 rue Démonstration (adresse fictive)', 'H7N 1A1', 'America/Toronto'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'QC' AND c.name = 'Laval';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('gelato', 'sorbet');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Gelato%20des%20Rives%20-%201', 1);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 5, 'Excellente expérience, je recommande !');

-- Crèmerie fictive 4 : Le Petit Frisson.
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner2, c.id, 'Le Petit Frisson', 'Des saveurs classiques et des créations originales.', '4 rue Démonstration (adresse fictive)', 'G1K 1A1', 'America/Toronto'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'QC' AND c.name = 'Québec';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('creme-glacee', 'gelato');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Le%20Petit%20Frisson%20-%201', 1);

-- Crèmerie fictive 5 : Cône Boréal.
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner2, c.id, 'Cône Boréal', 'Desserts glacés et options végétales.', '5 rue Démonstration (adresse fictive)', 'K1P 1A1', 'America/Toronto'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'ON' AND c.name = 'Ottawa';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('vegane', 'sorbet');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=C%C3%B4ne%20Bor%C3%A9al%20-%201', 1),
    (@shop, 'https://placehold.co/900x600/png?text=C%C3%B4ne%20Bor%C3%A9al%20-%202', 2);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 4, 'Très bonnes saveurs et accueil agréable.'),
    (@client2, @shop, 5, 'Excellente expérience, je recommande !');

-- Crèmerie fictive 6 : Douceur Prairie.
INSERT INTO shops (owner_id, city_id, name, description, address, postal_code, timezone)
SELECT @owner2, c.id, 'Douceur Prairie', 'Une pause gourmande avec gelatos et crème molle.', '6 rue Démonstration (adresse fictive)', 'R3B 1A1', 'America/Winnipeg'
FROM cities c JOIN provinces p ON p.id = c.province_id WHERE p.code = 'MB' AND c.name = 'Winnipeg';
SET @shop = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id, category_id)
SELECT @shop, id FROM categories WHERE slug IN ('gelato', 'creme-molle');
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (@shop, 'https://placehold.co/900x600/png?text=Douceur%20Prairie%20-%201', 1);
INSERT INTO reviews (user_id, shop_id, rating, comment) VALUES
    (@client1, @shop, 3, 'Une expérience correcte.');

COMMIT;

-- Contrôle : six crèmeries de démo, avec nombre d’avis et moyenne (NULL sans avis).
SELECT s.name, c.name AS city, p.code AS province,
       COUNT(r.id) AS review_count, ROUND(AVG(r.rating), 2) AS average_rating
FROM shops s JOIN cities c ON c.id = s.city_id
JOIN provinces p ON p.id = c.province_id
JOIN users u ON u.id = s.owner_id
LEFT JOIN reviews r ON r.shop_id = s.id
WHERE u.email IN ('owner1@cone.example', 'owner2@cone.example')
GROUP BY s.id, s.name, c.name, p.code ORDER BY s.name;
