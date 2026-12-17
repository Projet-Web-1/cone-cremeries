<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../vendor/autoload.php';

use App\Models\Order;
use App\Providers\Cart;

$checks = $failed = 0;
function check(bool $ok, string $label): void {
    global $checks, $failed;
    ++$checks; if (!$ok) ++$failed;
    echo ($ok ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
}
$_SESSION = [];
$price = '5.50';
$options = [
    ['id'=>1, 'type'=>'size','name'=>'Grand','price_delta'=>'1.50'],
    ['id'=>2, 'type'=>'flavor','name'=>'Pistache','price_delta'=>'0.50'],
    ['id'=>3, 'type'=>'topping','name'=>'Coulis','price_delta'=>'0.75'],
    ['id'=>4, 'type'=>'topping','name'=>'Noix','price_delta'=>'1.00'],
];
$available = function (int $sid, int $pid) use (&$price) {
    return ['id'=>$pid, 'owner_id'=>99, 'shop_name'=>'Maison Pistache', 'name'=>'Coupe', 'price'=>$price];
};
$getOptions = fn(int $pid) => $options;
Cart::add(7, 2, 10, [1,2,3,4], 2);
$summary = fn() => Cart::summarize(7, Cart::items(7), $available, $getOptions);
$s = $summary();
check($s['valid'] && $s['total'] === '18.50', 'Montant : 2 × (5,50 + 1,50 + 0,50 + 0,75 + 1,00)');
check($s['lines'][0]['base_price'] === '5.50', 'Prix de base conservé séparément des options');
check(Cart::count(7) === 2 && Cart::count(8) === 0, 'Compteur isolé par compte');
$token = Cart::checkoutToken(7, $s);
check(is_string($token) && strlen($token) === 64, 'Jeton de validation aléatoire');
check(Cart::checkoutToken(7, $s) === $token, 'Même devis : même jeton');
check(Cart::checkoutFingerprint(7, $token) === Cart::fingerprint($s), 'Devis lié au jeton');
check(Cart::checkoutFingerprint(8, $token) === null, 'Jeton différent par compte');
$price = '6.50';
check(Cart::fingerprint($summary()) !== Cart::fingerprint($s), 'Prix modifié détecté');
$token2 = Cart::checkoutToken(7, $summary());
check($token2 !== $token && Cart::checkoutFingerprint(7, $token) === null, 'Ancien devis invalidé');
Cart::change(7, array_key_first(Cart::items(7)), 1);
check(Cart::checkoutFingerprint(7, $token2) === null, 'Quantité modifiée : jeton invalidé');
Cart::clear(7);
check(Cart::checkoutToken(7, $summary()) === null, 'Pas de commande vide');
check(Order::nextStatuses('pending', 'unpaid') === ['confirmed','cancelled'], 'Attente : confirmer ou annuler');
check(Order::nextStatuses('confirmed', 'unpaid') === ['preparing','cancelled'], 'Préparation après confirmation');
check(Order::nextStatuses('preparing', 'unpaid') === ['ready','cancelled'], 'Commande prête après préparation');
check(Order::nextStatuses('ready', 'unpaid') === ['completed'], 'Remise et règlement après préparation');
check(Order::nextStatuses('completed', 'paid') === [], 'Commande terminée non modifiable');
check(Order::nextStatuses('cancelled', 'unpaid') === [], 'Commande annulée non modifiable');
check(!in_array('cancelled', Order::nextStatuses('confirmed', 'paid'), true), 'Pas d’annulation d’une commande payée');
echo 'BILAN : ' . ($checks-$failed) . '/' . $checks . PHP_EOL;
exit($failed ? 1 : 0);
