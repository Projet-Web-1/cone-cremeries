<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../vendor/autoload.php';
use App\Models\Order;

$db = new Order();
$users = [];
foreach (['alice','benoit','claire'] as $name) {
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute(['s2-'.$name.'@cone.example']);
    $id = $stmt->fetchColumn();
    if (!$id) { fwrite(STDERR,"Exécuter d'abord le seed Sprint 2.\n"); exit(1); }
    $users[$name] = (int)$id;
}
$tests = 0; $failed = 0;
$check = static function (bool $ok,string $name) use (&$tests,&$failed): void {
    ++$tests; if (!$ok) { ++$failed; }
    echo ($ok?'[OK] ':'[ECHEC] ') . $name . PHP_EOL;
};
$a = $db->forCustomer($users['alice']);
$b = $db->forCustomer($users['benoit']);
$check(count($a) === 2,'Alice : 2 commandes');
$check(count($b) === 1,'Benoît : 1 commande');
$check($db->forCustomer($users['claire']) === [],'Claire : 0 commande');
$byNumber = array_column($a,null,'order_number');
$id = (int)($byNumber['CONE-S2-001']['id'] ?? 0);
$d = $db->detailForCustomer($id,$users['alice']);
$check($d !== null,'Alice consulte sa commande');
$check((float)($d['total_amount'] ?? -1) === 20.0,'Total historique : 20,00 $');
$check(count($d['items'] ?? []) === 2,'Deux lignes sans doublon');
$check(count($d['items'][0]['options'] ?? []) === 2,'Deux options sur la première ligne');
$check((float)($d['items'][0]['subtotal'] ?? -1) === 15.5,'Suppléments multipliés par quantité');
$check($db->detailForCustomer($id,$users['benoit']) === null,'Benoît ne voit pas la commande Alice');
$check($db->detailForCustomer($id,$users['claire']) === null,'Claire ne voit pas la commande Alice');
$check($db->detailForCustomer(0,$users['alice']) === null,'Commande inexistante');
echo "BILAN : " . ($tests-$failed) . "/$tests\n";
exit($failed ? 1 : 0);
