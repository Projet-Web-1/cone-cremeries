<?php
// Exécuter uniquement sur la BDD locale de démonstration (jamais sur WebDev).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (($argv[1] ?? '') !== '--local-test') {
    fwrite(STDERR, "Usage sur la BDD locale uniquement : php tests/sprint3-lot1-db.php --local-test\n");
    exit(1);
}
require __DIR__ . '/../vendor/autoload.php';
use App\Models\Shop;
use App\Models\User;
use App\Models\Review;

$checks = 0;
$failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures;
    ++$checks;
    if (!$ok) ++$failures;
    echo ($ok ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
}
function transaction(PDO $db, callable $run): void {
    $db->beginTransaction();
    try { $run($db); } finally { if ($db->inTransaction()) $db->rollBack(); }
}
try {
    $shop = new Shop();
    $fixture = $shop->query("SELECT s.id, s.owner_id FROM shops s JOIN users u ON u.id=s.owner_id WHERE s.deleted_at IS NULL AND u.role='owner' AND u.status='active' ORDER BY s.id LIMIT 1")->fetch();
    $customer = (int)$shop->query("SELECT u.id FROM users u WHERE u.role='customer' AND u.status='active' AND NOT EXISTS (SELECT 1 FROM shops s WHERE s.owner_id=u.id) ORDER BY u.id LIMIT 1")->fetchColumn();
    $admin = (int)$shop->query("SELECT id FROM users WHERE role='admin' AND status='active' ORDER BY id LIMIT 1")->fetchColumn();
    if (!$fixture || !$customer || !$admin) throw new RuntimeException('Importer le jeu de démonstration local (admin, client et crèmerie active).');
    $sid = (int)$fixture['id'];
    $owner = (int)$fixture['owner_id'];
    transaction($shop, function (Shop $db) use ($sid, $owner, $customer, $admin) {
        check(!$db->restoreManagedShop($sid, $owner), 'Refus de restaurer une crèmerie déjà active');
        check($db->archiveManagedShop($sid, $owner), 'Archivage par le propriétaire');
        check($db->findActiveById($sid) === null, 'Crèmerie masquée du public');
        check(in_array($sid, array_map('intval', array_column($db->findByOwnerId($owner, true), 'id')), true), 'Crèmerie dans la liste archivée');
        check(!$db->restoreManagedShop($sid, $customer), 'Client refusé');
        $other = (int)$db->query("SELECT id FROM users WHERE role='owner' AND status='active' AND id <> " . $owner . " LIMIT 1")->fetchColumn();
        if ($other) check(!$db->restoreManagedShop($sid, $other), 'Autre propriétaire refusé');
        check($db->restoreManagedShop($sid, $owner), 'Restauration par le propriétaire');
        check($db->findActiveById($sid) !== null, 'Crèmerie à nouveau publique');
        check($db->archiveManagedShop($sid, $owner) && $db->restoreManagedShop($sid, $admin), 'Restauration par admin');
    });
    transaction(new User(), function (User $db) use ($customer, $owner, $admin) {
        check($db->updateAccessForAdmin($admin, $customer, 'owner', 'active'), 'Promotion client vers propriétaire');
        check($db->findProfileByUserId($customer)['role'] === 'owner', 'Rôle actualisé en BDD');
        check($db->updateAccessForAdmin($admin, $customer, 'owner', 'active'), 'Modification identique acceptée');
        check($db->updateAccessForAdmin($admin, $customer, 'customer', 'active'), 'Retour client sans crèmerie');
        check(!$db->updateAccessForAdmin($admin, $owner, 'customer', 'active'), 'Rétrogradation refusée avec crèmerie liée');
        check(!$db->updateAccessForAdmin($customer, $owner, 'customer', 'active'), 'Non-admin refusé');
    });
    transaction(new Review(), function (Review $db) use ($customer, $owner, $sid) {
        // Un éventuel avis existant est restauré au rollback.
        $db->deleteForUser($customer, $sid);
        check(!$db->publishForUser($owner, $sid, 5, 'Test'), 'Pas de publication sur sa propre crèmerie');
        check($db->publishForUser($customer, $sid, 3.5, 'Test sprint 3'), 'Publication');
        check($db->updateForUser($customer, $sid, 2.5, 'Avis modifié'), 'Modification');
        $review = $db->findForUser($customer, $sid);
        check((float)($review['rating'] ?? 0) === 2.5 && ($review['comment'] ?? '') === 'Avis modifié', 'Valeurs enregistrées');
        check($db->updateForUser($customer, $sid, 2.5, 'Avis modifié'), 'Modification identique acceptée');
        check(!$db->updateForUser($owner, $sid, 1, 'Test'), 'Autre compte ne modifie pas cet avis');
        check($db->deleteForUser($customer, $sid), 'Suppression de son avis');
        check($db->findForUser($customer, $sid) === null, 'Avis supprimé');
        check(!$db->deleteForUser($customer, $sid), 'Deuxième suppression refusée');
    });
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
echo 'BILAN : ' . ($checks - $failures) . '/' . $checks . PHP_EOL;
exit($failures ? 1 : 0);
