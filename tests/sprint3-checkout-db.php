<?php
// Test d'intégration local : crée des commandes de test puis retire seulement ces commandes.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (($argv[1] ?? '') !== '--local-test') {
    fwrite(STDERR, "Usage BDD locale de démonstration : php tests/sprint3-checkout-db.php --local-test\n");
    exit(1);
}
$config = require __DIR__ . '/../config.local.php';
if (!preg_match('/(?:^mysql:|;)host=(localhost|127\\.0\\.0\\.1|::1)(?:;|$)/i', $config['dsn'] ?? '')) {
    fwrite(STDERR, "Test refusé : connexion MySQL non locale.\n"); exit(1);
}
require __DIR__ . '/../vendor/autoload.php';

use App\Models\Order;
use App\Models\Product;
use App\Providers\Cart;

$db = new Order();
$count = $failed = 0;
function check(bool $ok, string $label): void {
    global $count, $failed;
    ++$count; if (!$ok) ++$failed;
    echo ($ok ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
}
function rejected(callable $run): bool {
    try { $run(); return false; } catch (InvalidArgumentException) { return true; }
}
$tokens = [bin2hex(random_bytes(32)), bin2hex(random_bytes(32)), bin2hex(random_bytes(32))];
try {
    $customer = (int) $db->query("SELECT id FROM users WHERE role='customer' AND status='active' ORDER BY id LIMIT 1")->fetchColumn();
    $fixture = $db->query("SELECT p.id AS pid, s.id AS sid, s.owner_id FROM products p JOIN shops s ON s.id=p.shop_id JOIN users u ON u.id=s.owner_id WHERE u.role='owner' AND u.status='active' AND s.deleted_at IS NULL AND p.is_active=1 AND (p.category_id IS NULL OR EXISTS (SELECT 1 FROM product_categories c WHERE c.id=p.category_id AND c.shop_id=s.id AND c.is_active=1)) ORDER BY p.id LIMIT 1")->fetch();
    if (!$customer || !$fixture) throw new RuntimeException('Il faut un client et une crèmerie active avec au moins un produit.');
    $sid = (int) $fixture['sid']; $pid = (int) $fixture['pid']; $owner = (int) $fixture['owner_id'];
    $catalog = new Product();
    $options = $catalog->options($pid, true);
    $selected = []; $seen = [];
    foreach ($options as $opt) {
        if (isset($seen[$opt['type']])) continue;
        $selected[] = (int) $opt['id'];
        $seen[$opt['type']] = true;
    }
    $_SESSION = [];
    Cart::add($customer, $sid, $pid, $selected, 2);
    $summary = Cart::summary($customer, $catalog);
    $items = Cart::items($customer);
    $hash = Cart::fingerprint($summary);
    check(rejected(fn() => $db->place($customer, $tokens[2], $items, str_repeat('0', 64))), 'Devis devenu invalide refusé');
    check(rejected(fn() => $db->place($owner, $tokens[2], $items, $hash)), 'Propriétaire bloqué dans sa crèmerie');
    $id = $db->place($customer, $tokens[0], $items, $hash);
    check($db->place($customer, $tokens[0], $items, $hash) === $id, 'Double envoi : même commande');
    $order = $db->detailForCustomer($id, $customer);
    check($order !== null && $order['status'] === 'pending' && $order['payment_status'] === 'unpaid', 'Création en attente, non payée');
    check(abs((float) $order['total_amount'] - (float) $summary['total']) < 0.001, 'Montant historique exact');
    check(count($order['items']) === 1 && count($order['items'][0]['options']) === count($selected), 'Lignes et choix historiques');
    check($db->detailForCustomer($id, $owner) === null, 'Pas d’accès à la commande personnelle d’un autre compte');
    check($db->detailForShop($id, $sid) !== null && $db->detailForShop($id, 0) === null, 'Détail limité à la bonne crèmerie');
    check(rejected(fn() => $db->updateForShop($sid, $id, $customer, 'confirmed')), 'Un client ne peut pas changer le statut');
    check(rejected(fn() => $db->updateForShop($sid, $id, $owner, 'completed')), 'Impossible de sauter directement à terminée');
    foreach (['confirmed','preparing','ready','completed'] as $status) {
        $db->updateForShop($sid, $id, $owner, $status);
        check($db->detailForCustomer($id, $customer)['status'] === $status, 'Historique client : ' . $status);
    }
    check($db->detailForCustomer($id, $customer)['payment_status'] === 'paid', 'Paiement confirmé après retrait');
    check(rejected(fn() => $db->updateForShop($sid, $id, $owner, 'cancelled')), 'Commande payée et terminée non annulable');
    $cancel = $db->place($customer, $tokens[1], $items, $hash);
    $db->updateForShop($sid, $cancel, $owner, 'cancelled');
    $cancelled = $db->detailForCustomer($cancel, $customer);
    check($cancelled['status'] === 'cancelled' && $cancelled['payment_status'] === 'unpaid', 'Annulation avant règlement');
} catch (Throwable $error) {
    ++$failed;
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
} finally {
    // Ne supprimer ni catalogue, ni compte, ni commande préexistante.
    $db->beginTransaction();
    try {
        foreach ($tokens as $token) {
            $stmt = $db->prepare('DELETE x FROM order_item_options x JOIN order_items i ON i.id=x.order_item_id JOIN orders o ON o.id=i.order_id WHERE o.checkout_token=?');
            $stmt->execute([$token]);
            $stmt = $db->prepare('DELETE i FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.checkout_token=?');
            $stmt->execute([$token]);
            $stmt = $db->prepare('DELETE FROM orders WHERE checkout_token=?');
            $stmt->execute([$token]);
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack(); ++$failed; fwrite(STDERR, 'Nettoyage échoué : '. $error->getMessage() . PHP_EOL);
    }
}
echo 'BILAN : ' . max(0, $count-$failed) . '/' . $count . PHP_EOL;
exit($failed ? 1 : 0);
