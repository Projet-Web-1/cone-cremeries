<?php
// CÔNE — reset LOCAL uniquement. Exécution CLI, jamais dans le navigateur.
// Copier ce fichier dans database/seed-reset-demo.php.
// php database/seed-reset-demo.php --check       (lecture seule)
// php database/seed-reset-demo.php --reset-demo  (efface toutes les données métier)
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$mode = $argv[1] ?? '--check';
if (!in_array($mode, ['--check', '--reset-demo'], true) || $argc > 2) {
    fwrite(STDERR, "Usage : php database/seed-reset-demo.php --check|--reset-demo\n");
    exit(1);
}
$pdo = null;
$step = 0;
$context = 'connexion';
try {
    $file = dirname(__DIR__) . '/config.local.php';
    if (!is_file($file)) throw new RuntimeException('config.local.php absent : placer le script dans database/ du projet.');
    $cfg = require $file;
    $dsn = $cfg['dsn'] ?? '';
    if (!preg_match('/^mysql:host=(localhost|127\.0\.0\.1)(?:;|$)/i', $dsn)) {
        throw new RuntimeException('DSN non local ou non reconnu : arrêt de sécurité.');
    }
    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]);
    unset($cfg, $dsn);
    $identity = $pdo->query('SELECT DATABASE() AS db, @@hostname AS serveur, @@port AS port, VERSION() AS version')->fetch();
    echo json_encode($identity, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
    $counts = static function (PDO $db): array {
        $queries = ['cremeries' => 'SELECT COUNT(*) FROM shops', 'actives' => 'SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL', 'visibles' => 'SELECT COUNT(*) FROM shops s JOIN cities c ON c.id=s.city_id JOIN provinces p ON p.id=c.province_id WHERE s.deleted_at IS NULL', 'photos' => 'SELECT COUNT(*) FROM shop_images', 'produits' => 'SELECT COUNT(*) FROM products', 'categories_menu' => 'SELECT COUNT(*) FROM product_categories', 'horaires' => 'SELECT COUNT(*) FROM shop_hours', 'avis' => 'SELECT COUNT(*) FROM reviews', 'favoris' => 'SELECT COUNT(*) FROM favorites', 'comptes' => 'SELECT COUNT(*) FROM users', 'commandes' => 'SELECT COUNT(*) FROM orders'];
        $out = [];
        foreach ($queries as $name => $query) $out[$name] = (int)$db->query($query)->fetchColumn();
        return $out;
    };
    $print = static function (array $data): void {
        foreach ($data as $k => $v) echo "$k : $v\n";
    };
    if ($mode === '--check') {
        $print($counts($pdo));
        exit(0);
    }
    if ($identity['db'] !== 'cone') throw new RuntimeException('Reset refuse : la base selectionnee doit etre cone.');
    $context = 'verification des tables InnoDB';
    $tables = ['users', 'provinces', 'cities', 'customer_profiles', 'shops', 'categories', 'shop_categories', 'shop_images', 'shop_hours', 'favorites', 'reviews', 'product_categories', 'products', 'product_options', 'orders', 'order_items', 'order_item_options'];
    $engines = $pdo->query('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($tables as $table) if (strtoupper($engines[$table] ?? '') !== 'INNODB') throw new RuntimeException("Table absente ou non transactionnelle : $table");
    echo "AVANT :\n";
    $print($counts($pdo));
    $pdo->exec('SET NAMES utf8mb4');
    $pdo->exec('SET SESSION SQL_SAFE_UPDATES=0');
    $pdo->exec('SET SESSION innodb_lock_wait_timeout=5');
    $pdo->exec("SET SESSION sql_mode=IF(FIND_IN_SET('STRICT_ALL_TABLES',@@SESSION.sql_mode),@@SESSION.sql_mode,CONCAT_WS(',',NULLIF(@@SESSION.sql_mode,''),'STRICT_ALL_TABLES'))");
    $statements = json_decode(
        <<<'CONE_SQL_JSON'
[
  "DELETE FROM order_item_options",
  "DELETE FROM order_items",
  "DELETE FROM orders",
  "DELETE FROM product_options",
  "DELETE FROM products",
  "DELETE FROM product_categories",
  "DELETE FROM reviews",
  "DELETE FROM favorites",
  "DELETE FROM shop_hours",
  "DELETE FROM shop_images",
  "DELETE FROM shop_categories",
  "DELETE FROM shops",
  "DELETE FROM customer_profiles",
  "DELETE FROM users",
  "INSERT INTO provinces (name, code) VALUES\n    ('Alberta', 'AB'),\n    ('Colombie-Britannique', 'BC'),\n    ('Île-du-Prince-Édouard', 'PE'),\n    ('Manitoba', 'MB'),\n    ('Nouveau-Brunswick', 'NB'),\n    ('Nouvelle-Écosse', 'NS'),\n    ('Ontario', 'ON'),\n    ('Québec', 'QC'),\n    ('Saskatchewan', 'SK'),\n    ('Terre-Neuve-et-Labrador', 'NL'),\n    ('Territoires du Nord-Ouest', 'NT'),\n    ('Nunavut', 'NU'),\n    ('Yukon', 'YT')\nON DUPLICATE KEY UPDATE id = id",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Montréal' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Montréal')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Québec' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Québec')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Laval' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Laval')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Longueuil' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Longueuil')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Sherbrooke' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Sherbrooke')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Gatineau' FROM provinces p\nWHERE p.code = 'QC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Gatineau')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Toronto' FROM provinces p\nWHERE p.code = 'ON'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Toronto')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Ottawa' FROM provinces p\nWHERE p.code = 'ON'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Ottawa')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Winnipeg' FROM provinces p\nWHERE p.code = 'MB'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Winnipeg')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Regina' FROM provinces p\nWHERE p.code = 'SK'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Regina')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Calgary' FROM provinces p\nWHERE p.code = 'AB'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Calgary')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Edmonton' FROM provinces p\nWHERE p.code = 'AB'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Edmonton')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Vancouver' FROM provinces p\nWHERE p.code = 'BC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Vancouver')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Victoria' FROM provinces p\nWHERE p.code = 'BC'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Victoria')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Moncton' FROM provinces p\nWHERE p.code = 'NB'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Moncton')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Halifax' FROM provinces p\nWHERE p.code = 'NS'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Halifax')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Charlottetown' FROM provinces p\nWHERE p.code = 'PE'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Charlottetown')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'St. John’s' FROM provinces p\nWHERE p.code = 'NL'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'St. John’s')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Yellowknife' FROM provinces p\nWHERE p.code = 'NT'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Yellowknife')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Iqaluit' FROM provinces p\nWHERE p.code = 'NU'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Iqaluit')",
  "INSERT INTO cities (province_id, name)\nSELECT p.id, 'Whitehorse' FROM provinces p\nWHERE p.code = 'YT'\nAND NOT EXISTS (SELECT 1 FROM cities c WHERE c.province_id = p.id AND c.name = 'Whitehorse')",
  "INSERT INTO categories (name, slug) VALUES\n    ('Crème glacée', 'creme-glacee'),\n    ('Gelato', 'gelato'),\n    ('Sorbet', 'sorbet'),\n    ('Végane', 'vegane'),\n    ('Crème molle', 'creme-molle')\nON DUPLICATE KEY UPDATE id = id",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Alice','Démo','s2-alice@cone.example','$2y$12$2ryvaKi3Nawj2IGFN.WrB.qEJei0MABdzUPTiZ6G4vFH5D8seKWle','customer','active')",
  "SET @alice = LAST_INSERT_ID()",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Benoît','Démo','s2-benoit@cone.example','$2y$12$15mOl2t78bmARUocAmdJtu3c8CHeKZQko/nlVfK0nLwLdwVrkKUTW','customer','active')",
  "SET @benoit = LAST_INSERT_ID()",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Claire','Démo','s2-claire@cone.example','$2y$12$svKN/VESe9JtEdM9unfWQeePdl63v/m0TVxJsQNOItvvc81orPCx6','customer','active')",
  "SET @claire = LAST_INSERT_ID()",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Camille','Démo','s2-owner@cone.example','$2y$12$iFEvtJJDzP5yGZ2Wv67BduqM2blL9m/dcUsSetB8V0LrjgS9jdTc6','owner','active')",
  "SET @owner = LAST_INSERT_ID()",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Alex','Démo','s2-owner2@cone.example','$2y$12$Xm84CTdy/Zu5oj2cjv7EKONorPvfjSSeMAreeyWgmzc13bKm1iK3y','owner','active')",
  "SET @owner2 = LAST_INSERT_ID()",
  "INSERT INTO users (first_name,last_name,email,password_hash,role,status) VALUES ('Morgan','Démo','s2-admin@cone.example','$2y$12$aOqYOzVAH7BWVnR4PhNVOOJPtcQ6jWSCHuI4hUVR7yGM.UZPX.RWa','admin','active')",
  "SET @admin = LAST_INSERT_ID()",
  "INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@alice, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2A 2V7')",
  "INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@benoit, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2A 2V7')",
  "INSERT INTO customer_profiles (user_id, city_id, postal_code) VALUES (@claire, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'H2A 2V7')",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'Atelier du Cône', 'Glaces artisanales et sorbets de saison. Une adresse gourmande pour découvrir des saveurs originales.', '1 rue Démonstration (adresse fictive)', 'H2X 1A1', 'America/Toronto')",
  "SET @s1 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s1,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s1,(SELECT id FROM categories WHERE slug='sorbet')), (@s1,(SELECT id FROM categories WHERE slug='vegane'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s1,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp',1), (@s1,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp',2), (@s1,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s1,1,'12:00:00','21:00:00'), (@s1,2,'12:00:00','21:00:00'), (@s1,3,'12:00:00','21:00:00'), (@s1,4,'12:00:00','21:00:00'), (@s1,5,'12:00:00','22:00:00'), (@s1,6,'11:00:00','22:00:00'), (@s1,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s1,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1)",
  "SET @p1_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p1_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s1,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1)",
  "SET @p1_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s1,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p1_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p1_1,'size','Grand format',1.00),(@p1_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Montréal'), 'Nuage Vanille', 'Une ambiance rétro et des classiques à la vanille, au chocolat et aux fruits.', '2 rue Démonstration (adresse fictive)', 'H2Y 1A1', 'America/Toronto')",
  "SET @s2 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s2,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s2,(SELECT id FROM categories WHERE slug='creme-molle'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s2,'/public/assets/images/photo/cremerie/Rose/Rose1.webp',1), (@s2,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp',2), (@s2,'/public/assets/images/photo/cremerie/Rose/Rose2.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s2,1,'12:00:00','21:00:00'), (@s2,2,'12:00:00','21:00:00'), (@s2,3,'12:00:00','21:00:00'), (@s2,4,'12:00:00','21:00:00'), (@s2,5,'12:00:00','22:00:00'), (@s2,6,'11:00:00','22:00:00'), (@s2,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s2,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1)",
  "SET @p2_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p2_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s2,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1)",
  "SET @p2_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s2,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1)",
  "SET @p2_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p2_1,'size','Grand format',1.00),(@p2_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Laval'), 'Gelato des Rives', 'Gelatos onctueux, recettes inspirées de l’Italie et sorbets rafraîchissants.', '3 rue Démonstration (adresse fictive)', 'H7N 1A1', 'America/Toronto')",
  "SET @s3 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s3,(SELECT id FROM categories WHERE slug='gelato')), (@s3,(SELECT id FROM categories WHERE slug='sorbet'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s3,'/public/assets/images/photo/cremerie/Rouge/Rouge1.webp',1), (@s3,'/public/assets/images/photo/cremerie/Rose/meumeu-Wide.webp',2), (@s3,'/public/assets/images/photo/cremerie/Rose/Rose3.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s3,1,'12:00:00','21:00:00'), (@s3,2,'12:00:00','21:00:00'), (@s3,3,'12:00:00','21:00:00'), (@s3,4,'12:00:00','21:00:00'), (@s3,5,'12:00:00','22:00:00'), (@s3,6,'11:00:00','22:00:00'), (@s3,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s3,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1)",
  "SET @p3_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1)",
  "SET @p3_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s3,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p3_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s3,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1)",
  "SET @p3_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p3_1,'size','Grand format',1.00),(@p3_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Québec'), 'Le Petit Frisson', 'Cornets colorés et coupes gourmandes à partager en famille.', '4 rue Démonstration (adresse fictive)', 'G1K 1A1', 'America/Toronto')",
  "SET @s4 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s4,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s4,(SELECT id FROM categories WHERE slug='gelato'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s4,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp',1), (@s4,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp',2), (@s4,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s4,1,'12:00:00','21:00:00'), (@s4,2,'12:00:00','21:00:00'), (@s4,3,'12:00:00','21:00:00'), (@s4,4,'12:00:00','21:00:00'), (@s4,5,'12:00:00','22:00:00'), (@s4,6,'11:00:00','22:00:00'), (@s4,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s4,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p4_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1)",
  "SET @p4_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s4,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1)",
  "SET @p4_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s4,@pc,'Coupe glacée rose',6.50,'Une coupe glacée aux notes fruitées.','/public/assets/images/Creme_Glace/1_Boule/favori-rose.jpg',1)",
  "SET @p4_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p4_1,'size','Grand format',1.00),(@p4_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='ON' AND c.name='Ottawa'), 'Cône Boréal', 'Une sélection fruitée et des options sans produits laitiers.', '5 rue Démonstration (adresse fictive)', 'K1P 1A1', 'America/Toronto')",
  "SET @s5 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s5,(SELECT id FROM categories WHERE slug='vegane')), (@s5,(SELECT id FROM categories WHERE slug='sorbet'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s5,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp',1), (@s5,'/public/assets/images/photo/cremerie/Rose/Rose2.webp',2), (@s5,'/public/assets/images/photo/cremerie/active-Cremerie/meumeu-full-wide.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s5,1,'12:00:00','21:00:00'), (@s5,2,'12:00:00','21:00:00'), (@s5,3,'12:00:00','21:00:00'), (@s5,4,'12:00:00','21:00:00'), (@s5,5,'12:00:00','22:00:00'), (@s5,6,'11:00:00','22:00:00'), (@s5,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s5,'Sorbets classiques',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p5_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1)",
  "SET @p5_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s5,'Grands formats',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet mangue grand format',7.25,'Une portion généreuse de sorbet mangue.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p5_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s5,@pc,'Sorbet fraise grand format',7.50,'Une portion généreuse de sorbet fraise.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1)",
  "SET @p5_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p5_1,'size','Grand format',1.00),(@p5_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='MB' AND c.name='Winnipeg'), 'Douceur Prairie', 'Des glaces généreuses et des classiques glacés pour les amateurs de douceurs.', '6 rue Démonstration (adresse fictive)', 'R3C 1A1', 'America/Winnipeg')",
  "SET @s6 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s6,(SELECT id FROM categories WHERE slug='gelato')), (@s6,(SELECT id FROM categories WHERE slug='creme-molle'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s6,'/public/assets/images/photo/cremerie/Rose/meumeu-Wide.webp',1), (@s6,'/public/assets/images/photo/cremerie/Rose/Rose3.webp',2), (@s6,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s6,1,'12:00:00','21:00:00'), (@s6,2,'12:00:00','21:00:00'), (@s6,3,'12:00:00','21:00:00'), (@s6,4,'12:00:00','21:00:00'), (@s6,5,'12:00:00','22:00:00'), (@s6,6,'11:00:00','22:00:00'), (@s6,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s6,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1)",
  "SET @p6_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1)",
  "SET @p6_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s6,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p6_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s6,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1)",
  "SET @p6_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p6_1,'size','Grand format',1.00),(@p6_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Longueuil'), 'Fleur de Pistache', 'Pistache, chocolat noir et saveurs crémeuses dans un décor accueillant.', '7 rue Démonstration (adresse fictive)', 'J4K 1A1', 'America/Toronto')",
  "SET @s7 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s7,(SELECT id FROM categories WHERE slug='gelato')), (@s7,(SELECT id FROM categories WHERE slug='creme-glacee'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s7,'/public/assets/images/photo/cremerie/Menthe/Verte2.webp',1), (@s7,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp',2), (@s7,'/public/assets/images/photo/cremerie/Rose/Rose1.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s7,1,'12:00:00','21:00:00'), (@s7,2,'12:00:00','21:00:00'), (@s7,3,'12:00:00','21:00:00'), (@s7,4,'12:00:00','21:00:00'), (@s7,5,'12:00:00','22:00:00'), (@s7,6,'11:00:00','22:00:00'), (@s7,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s7,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1)",
  "SET @p7_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1)",
  "SET @p7_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s7,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1)",
  "SET @p7_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s7,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p7_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p7_1,'size','Grand format',1.00),(@p7_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Sherbrooke'), 'La Fabrique des Sorbets', 'Des sorbets aux fruits et une carte de desserts véganes.', '8 rue Démonstration (adresse fictive)', 'J1H 1A1', 'America/Toronto')",
  "SET @s8 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s8,(SELECT id FROM categories WHERE slug='sorbet')), (@s8,(SELECT id FROM categories WHERE slug='vegane'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s8,'/public/assets/images/photo/cremerie/Rose/Rose2.webp',1), (@s8,'/public/assets/images/photo/cremerie/active-Cremerie/meumeu-full-wide.webp',2), (@s8,'/public/assets/images/photo/cremerie/Rouge/Rouge1.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s8,1,'12:00:00','21:00:00'), (@s8,2,'12:00:00','21:00:00'), (@s8,3,'12:00:00','21:00:00'), (@s8,4,'12:00:00','21:00:00'), (@s8,5,'12:00:00','22:00:00'), (@s8,6,'11:00:00','22:00:00'), (@s8,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s8,'Sorbets classiques',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet mangue',5.25,'Une douceur glacée aux notes tropicales.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p8_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet fraise',5.50,'Une recette de démonstration aux fruits.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1)",
  "SET @p8_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s8,'Grands formats',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet mangue grand format',7.25,'Une portion généreuse de sorbet mangue.','/public/assets/images/Creme_Glace/1_Boule/sorbet-mangue.jpg',1)",
  "SET @p8_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s8,@pc,'Sorbet fraise grand format',7.50,'Une portion généreuse de sorbet fraise.','/public/assets/images/Creme_Glace/1_Boule/fraise.jpg',1)",
  "SET @p8_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p8_1,'size','Grand format',1.00),(@p8_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='QC' AND c.name='Gatineau'), 'Le Cornet Rose', 'Cornets à la fraise, coupes glacées et desserts à partager.', '9 rue Démonstration (adresse fictive)', 'J8X 1A1', 'America/Toronto')",
  "SET @s9 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s9,(SELECT id FROM categories WHERE slug='creme-glacee')), (@s9,(SELECT id FROM categories WHERE slug='creme-molle'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s9,'/public/assets/images/photo/cremerie/Rose/Rose3.webp',1), (@s9,'/public/assets/images/photo/cremerie/Menthe/Verte1.webp',2), (@s9,'/public/assets/images/photo/cremerie/Rose/meumeu-Square.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s9,1,'12:00:00','21:00:00'), (@s9,2,'12:00:00','21:00:00'), (@s9,3,'12:00:00','21:00:00'), (@s9,4,'12:00:00','21:00:00'), (@s9,5,'12:00:00','22:00:00'), (@s9,6,'11:00:00','22:00:00'), (@s9,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s9,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Cornet fraise',5.50,'Un cornet fruité à la fraise.','/public/assets/images/Creme_Glace/Cornet/cornet-fraise.jpg',1)",
  "SET @p9_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Vanille Madagascar',4.50,'Un classique doux et parfumé.','/public/assets/images/Creme_Glace/1_Boule/vanille-madagascar.jpg',1)",
  "SET @p9_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s9,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Coupe glacée rose',6.50,'Une coupe glacée aux notes fruitées.','/public/assets/images/Creme_Glace/1_Boule/favori-rose.jpg',1)",
  "SET @p9_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s9,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1)",
  "SET @p9_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p9_1,'size','Grand format',1.00),(@p9_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO shops (owner_id,city_id,name,description,address,postal_code,timezone) VALUES (@owner2, (SELECT c.id FROM cities c JOIN provinces p ON p.id=c.province_id WHERE p.code='ON' AND c.name='Toronto'), 'Éclat Glacé', 'Des créations glacées gourmandes, du gelato et des boissons fraîches.', '10 rue Démonstration (adresse fictive)', 'M5V 1A1', 'America/Toronto')",
  "SET @s10 = LAST_INSERT_ID()",
  "INSERT INTO shop_categories (shop_id,category_id) VALUES (@s10,(SELECT id FROM categories WHERE slug='gelato')), (@s10,(SELECT id FROM categories WHERE slug='creme-glacee'))",
  "INSERT INTO shop_images (shop_id,image_url,position) VALUES (@s10,'/public/assets/images/photo/cremerie/Rouge/Rouge2.webp',1), (@s10,'/public/assets/images/photo/cremerie/Rose/Rose1.webp',2), (@s10,'/public/assets/images/photo/cremerie/active-Cremerie/Chaeban.webp',3)",
  "INSERT INTO shop_hours (shop_id,day_of_week,opens_at,closes_at) VALUES (@s10,1,'12:00:00','21:00:00'), (@s10,2,'12:00:00','21:00:00'), (@s10,3,'12:00:00','21:00:00'), (@s10,4,'12:00:00','21:00:00'), (@s10,5,'12:00:00','22:00:00'), (@s10,6,'11:00:00','22:00:00'), (@s10,7,'11:00:00','22:00:00')",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s10,'Glaces artisanales',1,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Duo pistache chocolat',7.25,'Deux boules de glace gourmandes.','/public/assets/images/Creme_Glace/2_Boule/commande-pistache-chocolat.jpg',1)",
  "SET @p10_1 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Gelato pistache',6.25,'Une glace crémeuse à la pistache.','/public/assets/images/Creme_Glace/1_Boule/pistache.jpg',1)",
  "SET @p10_2 = LAST_INSERT_ID()",
  "INSERT INTO product_categories (shop_id,name,position,is_active) VALUES (@s10,'Desserts et spécialités',2,1)",
  "SET @pc = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Chocolat noir',5.75,'Un chocolat intense et onctueux.','/public/assets/images/Creme_Glace/1_Boule/chocolat-noir.jpg',1)",
  "SET @p10_3 = LAST_INSERT_ID()",
  "INSERT INTO products (shop_id,category_id,name,price,description,image_url,is_active) VALUES (@s10,@pc,'Lait frappé vanille',7.50,'Une boisson glacée à la vanille.','/public/assets/images/Creme_Glace/MilkShake/lait-frappe-vanille.jpg',1)",
  "SET @p10_4 = LAST_INSERT_ID()",
  "INSERT INTO product_options (product_id,type,name,price_delta) VALUES (@p10_1,'size','Grand format',1.00),(@p10_1,'topping','Éclats de chocolat',0.50)",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s1,5,'Une bonne découverte, je reviendrai.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s1,4,'Des portions généreuses et une texture crémeuse.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s2,4,'Des portions généreuses et une texture crémeuse.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s2,5,'Très bon dessert, un peu d’attente.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s3,3,'Très bon dessert, un peu d’attente.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s3,4,'J’ai apprécié les choix proposés.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s4,5,'J’ai apprécié les choix proposés.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s4,4,'Une expérience sympathique en famille.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s5,4,'Une expérience sympathique en famille.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s5,5,'Un accueil agréable et de belles saveurs.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s6,2,'Un accueil agréable et de belles saveurs.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s6,3,'Une bonne découverte, je reviendrai.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s7,5,'Une bonne découverte, je reviendrai.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s7,4,'Des portions généreuses et une texture crémeuse.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s8,4,'Des portions généreuses et une texture crémeuse.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s8,3,'Très bon dessert, un peu d’attente.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@alice,@s9,3,'Très bon dessert, un peu d’attente.')",
  "INSERT INTO reviews (user_id,shop_id,rating,comment) VALUES (@benoit,@s9,5,'J’ai apprécié les choix proposés.')",
  "INSERT INTO favorites (user_id,shop_id) VALUES (@alice,@s1),(@alice,@s3),(@alice,@s7),(@benoit,@s2),(@benoit,@s5)",
  "INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@alice,@s1,'CONE-S2-001','completed','paid','2026-12-03 18:00:00','2026-12-03 18:00:00','690615f9b32e47ecad1d9e08288175a5bd393a8e165c183f843de69e2f8cd17a')",
  "SET @ord = LAST_INSERT_ID()",
  "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_1,'Gelato pistache',2,6.25)",
  "SET @line = LAST_INSERT_ID()",
  "INSERT INTO order_item_options (order_item_id,option_name,option_type,price_delta) VALUES (@line,'Grand format','size',1.00),(@line,'Éclats de chocolat','topping',0.50)",
  "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_2,'Vanille Madagascar',1,4.50)",
  "INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@alice,@s2,'CONE-S2-002','cancelled','unpaid','2026-12-05 16:00:00',NULL,'18fb3b24b6f59a8956e35fe5a53942e51e194a3966280a0f7b992f58ad2290d6')",
  "SET @ord = LAST_INSERT_ID()",
  "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p2_1,'Cornet fraise',1,5.50)",
  "INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (@benoit,@s1,'CONE-S2-003','ready','unpaid','2026-12-07 20:00:00',NULL,'bd247fdadd4122cd8dac9645a650b0d156b90bec702e30cd16e4af22a5a9eebe')",
  "SET @ord = LAST_INSERT_ID()",
  "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (@ord,@p1_1,'Gelato pistache',1,8.00)"
]
CONE_SQL_JSON,
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    $pdo->beginTransaction();
    foreach ($statements as $sql) {
        ++$step;
        // Afficher seulement le type de requete, jamais les hashes ni les jetons.
        preg_match('/^(?:INSERT INTO|DELETE FROM)\s+\w+|^SET @\w+/', $sql, $m);
        $context = $m[0] ?? 'instruction';
        $pdo->exec($sql);
    }
    $context = 'validation des quantites';
    $actual = $counts($pdo);
    $expected = ['cremeries' => 10, 'actives' => 10, 'visibles' => 10, 'photos' => 30, 'produits' => 40, 'categories_menu' => 20, 'horaires' => 70, 'avis' => 18, 'favoris' => 5, 'comptes' => 6, 'commandes' => 3];
    echo "APRES (avant COMMIT) :\n";
    $print($actual);
    foreach ($expected as $k => $n) if ($actual[$k] !== $n) throw new RuntimeException("Quantite incorrecte : $k attendu $n, obtenu {$actual[$k]}");
    $main = (int)$pdo->query('SELECT COUNT(*) FROM shops s JOIN shop_images i ON i.shop_id=s.id AND i.position=1 WHERE s.deleted_at IS NULL')->fetchColumn();
    if ($main !== 10) throw new RuntimeException('Photos principales incompletes.');
    $pdo->commit();
    echo "COMMIT OK : 10 cremeries visibles, 10 photos principales.\n";
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
        echo "ROLLBACK : aucune modification de cette tentative conservee.\n";
    }
    // Le message MySQL donne le code et la cause precise ; ne pas publier de secrets.
    fwrite(STDERR, "ERREUR etape $step ($context) : " . $e->getMessage() . PHP_EOL);
    exit(1);
}
