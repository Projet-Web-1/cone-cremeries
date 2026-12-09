<?php
// CLI uniquement. Ajoute des comptes fictifs et des commandes sans effacer l'existant.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (!in_array('--demo', $argv, true)) {
    fwrite(STDERR, "Usage : php database/seed-sprint2.php --demo\nÀ exécuter uniquement sur une BDD de démonstration.\n");
    exit(1);
}
require __DIR__ . '/../vendor/autoload.php';

use App\Models\Order;

try {
    $db = new Order();
    $db->beginTransaction();
    $insert = static function (string $sql, array $params) use ($db): int {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() !== 1) { throw new RuntimeException('Insertion incomplète.'); }
        return (int) $db->lastInsertId();
    };
    $shops = $db->query('SELECT id FROM shops WHERE deleted_at IS NULL ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    if (count($shops) < 2) { throw new RuntimeException('Importer au moins deux crèmeries avant ce seed.'); }
    $credentials = [];
    $users = [];
    foreach (['alice'=>'customer', 'benoit'=>'customer', 'claire'=>'customer', 'owner'=>'owner'] as $name => $role) {
        $email = 's2-' . $name . '@cone.example';
        $password = 'Aa9!' . bin2hex(random_bytes(12));
        // L'unicité du courriel bloque une seconde exécution sans écraser les comptes.
        $uid = $insert('INSERT INTO users (first_name,last_name,email,password_hash,role) VALUES (?,?,?,?,?)',
            [ucfirst($name), 'Démo', $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        if ($role === 'customer') {
            $insert('INSERT INTO customer_profiles (user_id) VALUES (?)', [$uid]);
        }
        $users[$name] = $uid;
        $credentials[$email] = $password;
    }
    $product = static function (int $shop, int $index) use ($db, $insert): array {
        $stmt = $db->prepare('SELECT id, name FROM products WHERE shop_id = ? AND is_active = 1 ORDER BY id');
        $stmt->execute([$shop]);
        $rows = $stmt->fetchAll();
        if (isset($rows[$index])) { return $rows[$index]; }
        $name = $index === 0 ? 'Cornet de démonstration' : 'Coupe de démonstration';
        $id = $insert('INSERT INTO products (shop_id,name,price) VALUES (?,?,?)', [$shop,$name,$index === 0 ? '6.25' : '4.50']);
        return ['id'=>$id,'name'=>$name];
    };
    $makeOrder = static function (int $uid, int $shop, string $number, string $status, bool $paid) use ($insert): int {
        return $insert('INSERT INTO orders (user_id,shop_id,order_number,status,payment_status,created_at,paid_at,checkout_token) VALUES (?,?,?,?,?,UTC_TIMESTAMP(),?,?)',
            [$uid,$shop,$number,$status,$paid?'paid':'unpaid',$paid?gmdate('Y-m-d H:i:s'):null,bin2hex(random_bytes(32))]);
    };
    $item = static function (int $orderId, array $product, int $quantity, string $price) use ($insert): int {
        return $insert('INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (?,?,?,?,?)',
            [$orderId,$product['id'],$product['name'],$quantity,$price]);
    };
    $shop1 = (int)$shops[0]; $shop2 = (int)$shops[1];
    $p1 = $product($shop1,0); $p2 = $product($shop1,1); $p3 = $product($shop2,0);
    $a = $makeOrder($users['alice'],$shop1,'CONE-S2-001','completed',true);
    $line = $item($a,$p1,2,'6.25');
    $insert('INSERT INTO order_item_options (order_item_id,option_name,option_type,price_delta) VALUES (?,?,?,?)',[$line,'Grand format','size','1.00']);
    $insert('INSERT INTO order_item_options (order_item_id,option_name,option_type,price_delta) VALUES (?,?,?,?)',[$line,'Éclats de chocolat','topping','0.50']);
    $item($a,$p2,1,'4.50'); // 2 × (6,25 + 1 + 0,50) + 4,50 = 20,00 CAD.
    $b = $makeOrder($users['alice'],$shop2,'CONE-S2-002','cancelled',false);
    $item($b,$p3,1,'5.50');
    $c = $makeOrder($users['benoit'],$shop1,'CONE-S2-003','ready',false);
    $item($c,$p1,1,'8.00');
    $db->commit();
    echo "Seed Sprint 2 ajouté. Conserve ces identifiants privés (ne pas commiter).\n";
    foreach ($credentials as $email => $password) { echo "$email : $password\n"; }
    echo "Alice : commandes $a et $b ; Benoît : $c ; Claire : aucune ; owner : rôle interdit.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    fwrite(STDERR, 'Échec du seed (aucun ajout validé) : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
