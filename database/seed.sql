-- Cône — Sprint 2 : données fictives de démonstration.
-- 10 crèmeries, 30 images, 40 produits, 18 avis, 5 favoris, 3 commandes.
-- Les photos locales sont illustratives ; droits de publication à confirmer.
-- Sélectionner explicitement la base cible. Le schéma doit déjà exister (alt_text inclus).
-- Exécuter en entier avec le client mysql en mode batch, sans --force.
-- En cas d'erreur, le client s'arrête et la transaction est annulée à la déconnexion.
-- Ne jamais exécuter sur des données réelles.
SET NAMES utf8mb4;
SET @old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = IF(FIND_IN_SET('STRICT_ALL_TABLES',@@SESSION.sql_mode),@@SESSION.sql_mode,CONCAT_WS(',',NULLIF(@@SESSION.sql_mode,''),'STRICT_ALL_TABLES'));
SET @old_safe_updates = @@SESSION.SQL_SAFE_UPDATES;
SET SESSION SQL_SAFE_UPDATES = 0;
START TRANSACTION;

-- Initialisation sur une base vide de données métier (aucune suppression).

-- Provinces, villes et catégories
INSERT INTO provinces (name, code) VALUES     ('Alberta', 'AB'),     ('Colombie-Britannique', 'BC'),     ('Île-du-Prince-Édouard', 'PE'),     ('Manitoba', 'MB'),     ('Nouveau-Brunswick', 'NB'),     ('Nouvelle-Écosse', 'NS'),     ('Ontario', 'ON'),     ('Québec', 'QC'),     ('Saskatchewan', 'SK'),     ('Terre-Neuve-et-Labrador', 'NL'),     ('Territoires du Nord-Ouest', 'NT'),     ('Nunavut', 'NU'),     ('Yukon', 'YT') ON DUPLICATE KEY UPDATE id = id;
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
INSERT INTO categories (name, slug) VALUES     ('Crème glacée', 'creme-glacee'),     ('Gelato', 'gelato'),     ('Sorbet', 'sorbet'),     ('Végane', 'vegane'),     ('Crème molle', 'creme-molle') ON DUPLICATE KEY UPDATE id = id;

-- Utilisateurs et profils
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Alice','Démo','s2-alice@cone.example','$2y$12$1Qbt7wtQXGeyDOK7HxXUTe8ioUwEiLItbLBo0q.quSAmh2MwVMp2K','customer','active');
SET @alice = LAST_INSERT_ID();
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Benoît','Démo','s2-benoit@cone.example','$2y$12$ttNyAwwVSDA7zoy4YlScG.pSNifw6j2A8yiMjRzBOG1gi8CAor/oO','customer','active');
SET @benoit = LAST_INSERT_ID();
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Claire','Démo','s2-claire@cone.example','$2y$12$ooWr.0DAp0Y9KEWpojTmlu8qFXFuSUGhj4x73I7goNo1b3YldJOn6','customer','active');
SET @claire = LAST_INSERT_ID();
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Camille','Démo','s2-owner@cone.example','$2y$12$sqUONJHSFd.GpdfN.1jnN.waNRNz9x2VW5xb/HJfSLfQxdCje/hU.','owner','active');
SET @owner = LAST_INSERT_ID();
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Alex','Démo','s2-owner2@cone.example','$2y$12$HFWYeXgEzTIhHNFKabG8TOMtfjjw0nouPD8qJzT7RAvO5cceEjr.m','owner','active');
SET @owner2 = LAST_INSERT_ID();
INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Morgan','Démo','s2-admin@cone.example','$2y$12$tic.B4VzsC7nKaFIycWqeuz0gdNuQCX0NdiCIlY9xJvZRqdM8MZw2','admin','active');
SET @admin = LAST_INSERT_ID();
INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@alice, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2X 1A1');
INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@benoit, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2X 1A1');
INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@claire, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2X 1A1');

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'Atelier du Cône', 'Glaces artisanales et sorbets de saison. Une adresse gourmande pour découvrir des saveurs originales.', '1 rue Démonstration (adresse fictive)', 'H2X 1A1', 'America/Toronto');
SET @s1 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s1,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s1,(SELECT id FROM categories WHERE slug='sorbet')), (@s1,(SELECT id FROM categories WHERE slug='vegane'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s1,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp','Photo illustrative 1 - Atelier du Cône',1), (@s1,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp','Photo illustrative 2 - Atelier du Cône',2), (@s1,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp','Photo illustrative 3 - Atelier du Cône',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s1,1,'12:00:00','21:00:00'), (@s1,2,'12:00:00','21:00:00'), (@s1,3,'12:00:00','21:00:00'), (@s1,4,'12:00:00','21:00:00'), (@s1,5,'12:00:00','22:00:00'), (@s1,6,'11:00:00','22:00:00'), (@s1,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s1,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1);
SET @p1_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p1_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s1,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1);
SET @p1_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p1_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p1_1,'size','Grand format',1.00),(@p1_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'Nuage Vanille', 'Une ambiance rétro et des classiques à la vanille, au chocolat et aux fruits.', '2 rue Démonstration (adresse fictive)', 'H2Y 1A1', 'America/Toronto');
SET @s2 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s2,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s2,(SELECT id FROM categories WHERE slug='creme-molle'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s2,'/public/assets/images/photo/cremerie/Rose/Rose1.webp','Photo illustrative 1 - Nuage Vanille',1), (@s2,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp','Photo illustrative 2 - Nuage Vanille',2), (@s2,'/public/assets/images/photo/cremerie/Rose/Rose2.webp','Photo illustrative 3 - Nuage Vanille',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s2,1,'12:00:00','21:00:00'), (@s2,2,'12:00:00','21:00:00'), (@s2,3,'12:00:00','21:00:00'), (@s2,4,'12:00:00','21:00:00'), (@s2,5,'12:00:00','22:00:00'), (@s2,6,'11:00:00','22:00:00'), (@s2,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s2,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1);
SET @p2_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p2_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s2,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1);
SET @p2_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1);
SET @p2_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p2_1,'size','Grand format',1.00),(@p2_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Laval'), 'Gelato des Rives', 'Gelatos onctueux, recettes inspirées de l’Italie et sorbets rafraîchissants.', '3 rue Démonstration (adresse fictive)', 'H7N 1A1', 'America/Toronto');
SET @s3 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s3,(SELECT id FROM categories WHERE slug='gelato')), (@s3,(SELECT id FROM categories WHERE slug='sorbet'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s3,'/public/assets/images/photo/cremerie/Rouge/Rouge1.webp','Photo illustrative 1 - Gelato des Rives',1), (@s3,'/public/assets/images/photo/cremerie/Rose/meumeu-Wide.webp','Photo illustrative 2 - Gelato des Rives',2), (@s3,'/public/assets/images/photo/cremerie/Rose/Rose3.webp','Photo illustrative 3 - Gelato des Rives',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s3,1,'12:00:00','21:00:00'), (@s3,2,'12:00:00','21:00:00'), (@s3,3,'12:00:00','21:00:00'), (@s3,4,'12:00:00','21:00:00'), (@s3,5,'12:00:00','22:00:00'), (@s3,6,'11:00:00','22:00:00'), (@s3,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s3,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1);
SET @p3_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1);
SET @p3_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s3,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p3_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1);
SET @p3_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p3_1,'size','Grand format',1.00),(@p3_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Québec'), 'Le Petit Frisson', 'Cornets colorés et coupes gourmandes à partager en famille.', '4 rue Démonstration (adresse fictive)', 'G1K 1A1', 'America/Toronto');
SET @s4 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s4,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s4,(SELECT id FROM categories WHERE slug='gelato'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s4,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp','Photo illustrative 1 - Le Petit Frisson',1), (@s4,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp','Photo illustrative 2 - Le Petit Frisson',2), (@s4,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp','Photo illustrative 3 - Le Petit Frisson',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s4,1,'12:00:00','21:00:00'), (@s4,2,'12:00:00','21:00:00'), (@s4,3,'12:00:00','21:00:00'), (@s4,4,'12:00:00','21:00:00'), (@s4,5,'12:00:00','22:00:00'), (@s4,6,'11:00:00','22:00:00'), (@s4,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s4,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p4_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1);
SET @p4_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s4,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1);
SET @p4_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Coupe glacée rose',6.50,'Une coupe glacée aux notes fruitées.','/public/assets/images/Creme_Glace/1_Boule/favori-rose.jpg',1);
SET @p4_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p4_1,'size','Grand format',1.00),(@p4_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='ON' AND c.name='Ottawa'), 'Cône Boréal', 'Une sélection fruitée et des options sans produits laitiers.', '5 rue Démonstration (adresse fictive)', 'K1P 1A1', 'America/Toronto');
SET @s5 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s5,(SELECT id FROM categories WHERE slug='vegane')), (@s5,(SELECT id FROM categories WHERE slug='sorbet'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s5,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp','Photo illustrative 1 - Cône Boréal',1), (@s5,'/public/assets/images/photo/cremerie/Rose/Rose2.webp','Photo illustrative 2 - Cône Boréal',2), (@s5,'/public/assets/images/photo/cremerie/active-Cremerie/meumeu-full-wide.webp','Photo illustrative 3 - Cône Boréal',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s5,1,'12:00:00','21:00:00'), (@s5,2,'12:00:00','21:00:00'), (@s5,3,'12:00:00','21:00:00'), (@s5,4,'12:00:00','21:00:00'), (@s5,5,'12:00:00','22:00:00'), (@s5,6,'11:00:00','22:00:00'), (@s5,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s5,'Sorbets classiques',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p5_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1);
SET @p5_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s5,'Grands formats',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet mangue grand format',7.25,'Une portion généreuse de sorbet mangue.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p5_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet fraise grand format',7.50,'Une portion généreuse de sorbet fraise.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1);
SET @p5_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p5_1,'size','Grand format',1.00),(@p5_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='MB' AND c.name='Winnipeg'), 'Douceur Prairie', 'Des glaces généreuses et des classiques glacés pour les amateurs de douceurs.', '6 rue Démonstration (adresse fictive)', 'R3C 1A1', 'America/Winnipeg');
SET @s6 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s6,(SELECT id FROM categories WHERE slug='gelato')), (@s6,(SELECT id FROM categories WHERE slug='creme-molle'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s6,'/public/assets/images/photo/cremerie/Rose/meumeu-Wide.webp','Photo illustrative 1 - Douceur Prairie',1), (@s6,'/public/assets/images/photo/cremerie/Rose/Rose3.webp','Photo illustrative 2 - Douceur Prairie',2), (@s6,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp','Photo illustrative 3 - Douceur Prairie',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s6,1,'12:00:00','21:00:00'), (@s6,2,'12:00:00','21:00:00'), (@s6,3,'12:00:00','21:00:00'), (@s6,4,'12:00:00','21:00:00'), (@s6,5,'12:00:00','22:00:00'), (@s6,6,'11:00:00','22:00:00'), (@s6,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s6,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1);
SET @p6_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1);
SET @p6_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s6,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p6_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1);
SET @p6_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p6_1,'size','Grand format',1.00),(@p6_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Longueuil'), 'Fleur de Pistache', 'Pistache, chocolat noir et saveurs crémeuses dans un décor accueillant.', '7 rue Démonstration (adresse fictive)', 'J4K 1A1', 'America/Toronto');
SET @s7 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s7,(SELECT id FROM categories WHERE slug='gelato')), (@s7,(SELECT id FROM categories WHERE slug='creme-glacee'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s7,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp','Photo illustrative 1 - Fleur de Pistache',1), (@s7,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp','Photo illustrative 2 - Fleur de Pistache',2), (@s7,'/public/assets/images/photo/cremerie/Rose/Rose1.webp','Photo illustrative 3 - Fleur de Pistache',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s7,1,'12:00:00','21:00:00'), (@s7,2,'12:00:00','21:00:00'), (@s7,3,'12:00:00','21:00:00'), (@s7,4,'12:00:00','21:00:00'), (@s7,5,'12:00:00','22:00:00'), (@s7,6,'11:00:00','22:00:00'), (@s7,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s7,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1);
SET @p7_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1);
SET @p7_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s7,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1);
SET @p7_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p7_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p7_1,'size','Grand format',1.00),(@p7_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Sherbrooke'), 'La Fabrique des Sorbets', 'Des sorbets aux fruits et une carte de desserts véganes.', '8 rue Démonstration (adresse fictive)', 'J1H 1A1', 'America/Toronto');
SET @s8 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s8,(SELECT id FROM categories WHERE slug='sorbet')), (@s8,(SELECT id FROM categories WHERE slug='vegane'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s8,'/public/assets/images/photo/cremerie/Rose/Rose2.webp','Photo illustrative 1 - La Fabrique des Sorbets',1), (@s8,'/public/assets/images/photo/cremerie/active-Cremerie/meumeu-full-wide.webp','Photo illustrative 2 - La Fabrique des Sorbets',2), (@s8,'/public/assets/images/photo/cremerie/Rouge/Rouge1.webp','Photo illustrative 3 - La Fabrique des Sorbets',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s8,1,'12:00:00','21:00:00'), (@s8,2,'12:00:00','21:00:00'), (@s8,3,'12:00:00','21:00:00'), (@s8,4,'12:00:00','21:00:00'), (@s8,5,'12:00:00','22:00:00'), (@s8,6,'11:00:00','22:00:00'), (@s8,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s8,'Sorbets classiques',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p8_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1);
SET @p8_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s8,'Grands formats',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet mangue grand format',7.25,'Une portion généreuse de sorbet mangue.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1);
SET @p8_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet fraise grand format',7.50,'Une portion généreuse de sorbet fraise.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1);
SET @p8_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p8_1,'size','Grand format',1.00),(@p8_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Gatineau'), 'Le Cornet Rose', 'Cornets à la fraise, coupes glacées et desserts à partager.', '9 rue Démonstration (adresse fictive)', 'J8X 1A1', 'America/Toronto');
SET @s9 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s9,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s9,(SELECT id FROM categories WHERE slug='creme-molle'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s9,'/public/assets/images/photo/cremerie/Rose/Rose3.webp','Photo illustrative 1 - Le Cornet Rose',1), (@s9,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp','Photo illustrative 2 - Le Cornet Rose',2), (@s9,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp','Photo illustrative 3 - Le Cornet Rose',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s9,1,'12:00:00','21:00:00'), (@s9,2,'12:00:00','21:00:00'), (@s9,3,'12:00:00','21:00:00'), (@s9,4,'12:00:00','21:00:00'), (@s9,5,'12:00:00','22:00:00'), (@s9,6,'11:00:00','22:00:00'), (@s9,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s9,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1);
SET @p9_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1);
SET @p9_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s9,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Coupe glacée rose',6.50,'Une coupe glacée aux notes fruitées.','/public/assets/images/Creme_Glace/1_Boule/favori-rose.jpg',1);
SET @p9_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1);
SET @p9_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p9_1,'size','Grand format',1.00),(@p9_1,'topping','Éclats de chocolat',0.50);

-- Crèmerie, galerie, horaires et menu
INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='ON' AND c.name='Toronto'), 'Éclat Glacé', 'Des créations glacées gourmandes, du gelato et des boissons fraîches.', '10 rue Démonstration (adresse fictive)', 'M5V 1A1', 'America/Toronto');
SET @s10 = LAST_INSERT_ID();
INSERT INTO shop_categories (shop_id,category_id) VALUES (@s10,(SELECT id FROM categories WHERE slug='gelato')), (@s10,(SELECT id FROM categories WHERE slug='creme-glacee'));
INSERT INTO shop_images (shop_id,image_url,alt_text,position) VALUES (@s10,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp','Photo illustrative 1 - Éclat Glacé',1), (@s10,'/public/assets/images/photo/cremerie/Rose/Rose1.webp','Photo illustrative 2 - Éclat Glacé',2), (@s10,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp','Photo illustrative 3 - Éclat Glacé',3);
INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s10,1,'12:00:00','21:00:00'), (@s10,2,'12:00:00','21:00:00'), (@s10,3,'12:00:00','21:00:00'), (@s10,4,'12:00:00','21:00:00'), (@s10,5,'12:00:00','22:00:00'), (@s10,6,'11:00:00','22:00:00'), (@s10,7,'11:00:00','22:00:00');
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s10,'Glaces artisanales',1,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1);
SET @p10_1 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1);
SET @p10_2 = LAST_INSERT_ID();
INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s10,'Desserts et spécialités',2,1);
SET @pc = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1);
SET @p10_3 = LAST_INSERT_ID();
INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1);
SET @p10_4 = LAST_INSERT_ID();
INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p10_1,'size','Grand format',1.00),(@p10_1,'topping','Éclats de chocolat',0.50);

-- Avis et favoris
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s1,5,'Une bonne découverte, je reviendrai.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s1,4,'Des portions généreuses et une texture crémeuse.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s2,4,'Des portions généreuses et une texture crémeuse.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s2,5,'Très bon dessert, un peu d’attente.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s3,3,'Très bon dessert, un peu d’attente.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s3,4,'J’ai apprécié les choix proposés.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s4,5,'J’ai apprécié les choix proposés.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s4,4,'Une expérience sympathique en famille.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s5,4,'Une expérience sympathique en famille.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s5,5,'Un accueil agréable et de belles saveurs.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s6,2,'Un accueil agréable et de belles saveurs.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s6,3,'Une bonne découverte, je reviendrai.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s7,5,'Une bonne découverte, je reviendrai.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s7,4,'Des portions généreuses et une texture crémeuse.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s8,4,'Des portions généreuses et une texture crémeuse.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s8,3,'Très bon dessert, un peu d’attente.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s9,3,'Très bon dessert, un peu d’attente.');
INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s9,5,'J’ai apprécié les choix proposés.');
INSERT INTO favorites (user_id,shop_id) VALUES (@alice,@s1),(@alice,@s3),(@alice,@s7),(@benoit,@s2),(@benoit,@s5);

-- Commandes de démonstration
INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@alice,@s1,'CONE-S2-001','completed','paid','2026-12-03 18:00:00','2026-12-03 18:00:00','1a6d572b762ebf86c7d4c5edb5ae9a6784aa8e5af6566d08cc70441173f9996b');
SET @ord = LAST_INSERT_ID();
INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_1,'Gelato pistache',2,6.25);
SET @line = LAST_INSERT_ID();
INSERT INTO order_item_options (order_item_id,option_name,option_type,price_delta) VALUES (@line,'Grand format','size',1.00),(@line,'Éclats de chocolat','topping',0.50);
INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_2,'Vanille Madagascar',1,4.50);
INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@alice,@s2,'CONE-S2-002','cancelled','unpaid','2026-12-05 16:00:00',NULL,'fef51a72a2768fe0d6dc8af4090114beec8aefb88e8c9431fe3e5c343b3830c3');
SET @ord = LAST_INSERT_ID();
INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p2_1,'Cornet fraise',1,5.50);
INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@benoit,@s1,'CONE-S2-003','ready','unpaid','2026-12-07 20:00:00',NULL,'08c382ac286e2cb6fcb08693ac9682588b9a70955fed8167a26e79fd74f5efb0');
SET @ord = LAST_INSERT_ID();
INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_1,'Gelato pistache',1,8.00);

SELECT (SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL) AS cremeries, (SELECT COUNT(*) FROM shop_images) AS photos, (SELECT COUNT(*) FROM products) AS produits, (SELECT COUNT(*) FROM product_categories) AS categories_menu, (SELECT COUNT(*) FROM shop_hours) AS horaires, (SELECT COUNT(*) FROM reviews) AS avis, (SELECT COUNT(*) FROM favorites) AS favoris, (SELECT COUNT(*) FROM users) AS comptes, (SELECT COUNT(*) FROM orders) AS commandes;
COMMIT;
SET SESSION SQL_SAFE_UPDATES = @old_safe_updates;
SET SESSION sql_mode = @old_sql_mode;
