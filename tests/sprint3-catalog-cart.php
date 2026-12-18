<?php
// Tests autonomes, sans base de données.
require __DIR__ . '/../providers/Validator.php';
require __DIR__ . '/../providers/CatalogRules.php';
require __DIR__ . '/../providers/Cart.php';
require __DIR__ . '/../models/CRUD.php';
require __DIR__ . '/../models/Product.php';

use App\Models\Product;
use App\Providers\CatalogRules as Rules;
use App\Providers\Cart;

class CatalogFixture extends Product {
    public bool $active = true;
    public bool $withTopping = true;
    public string $price = '5.50';
    public ?string $image = '/public/assets/glace.jpg';
    public function available(int $shopId, int $productId): ?array {
        return $this->active ? ['id' => $productId, 'name' => 'Sorbet', 'price' => $this->price, 'owner_id' => 99, 'shop_name' => 'Cône', 'image_url' => $this->image] : null;
    }
    public function options(int $productId, bool $activeOnly = false): array {
        $options = [['id'=>1,'type'=>'size','name'=>'Grand','price_delta'=>'1.00'], ['id'=>2,'type'=>'size','name'=>'Petit','price_delta'=>'0.00'], ['id'=>3,'type'=>'flavor','name'=>'Fraise','price_delta'=>'0.25'], ['id'=>4,'type'=>'topping','name'=>'Chocolat','price_delta'=>'0.50'], ['id'=>5,'type'=>'topping','name'=>'Noix','price_delta'=>'0.75']];
        return $this->withTopping ? $options : array_values(array_filter($options, fn($o) => $o['id'] !== 4));
    }
}
$model = (new ReflectionClass(CatalogFixture::class))->newInstanceWithoutConstructor();
$checks = 0; $failures = 0;
function check(bool $condition, string $label): void {
    global $checks, $failures;
    ++$checks; if (!$condition) ++$failures;
    echo ($condition ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
}
function rejected(callable $fn): bool {
    try { $fn(); return false; } catch (InvalidArgumentException $error) { return true; }
}
foreach (['5.50'=>550,'0'=>0,'0,25'=>25,'99999999.99'=>9999999999,'5.1'=>510] as $input=>$expected) check(Rules::cents($input)===$expected, 'Prix ' . $input);
foreach (['-1','1.555','1e3','100000000.00',[],null] as $input) check(rejected(fn()=>Rules::cents($input)), 'Prix invalide ' . var_export($input,true));
check(Rules::decimal(1001)==='10.01','Conversion exacte');
check(Rules::image('/public/assets/glace.jpg')==='/public/assets/glace.jpg','Image locale');
check(Rules::image('https://example.com/glace.jpg')==='https://example.com/glace.jpg','Image distante');
check(rejected(fn()=>Rules::image('javascript:alert(1)')),'URL non HTTP refusée');
check(rejected(fn()=>Rules::image('/public/assets/../secret')),'Traversée refusée');
check(Rules::quantity('99')===99,'Quantité limite');
foreach (['0','100','1.5',[]] as $qty) check(rejected(fn()=>Rules::quantity($qty)),'Quantité invalide ' . var_export($qty,true));
$options = $model->options(1);
check(count(Rules::selection($options,['size'=>'1','flavor'=>'3',0=>'4',1=>'5']))===4,'Formats, saveur et suppléments');
check(Rules::selection($options,['size'=>'','flavor'=>''])===[],'Options facultatives');
check(rejected(fn()=>Rules::selection($options,[1,2])),'Deux formats refusés');
check(rejected(fn()=>Rules::selection($options,[4,4])),'Doublon refusé');
check(rejected(fn()=>Rules::selection($options,[200])),'Option étrangère refusée');
check(Rules::unitCents(['price'=>'5.50'], Rules::selection($options,[1,4]))===700,'Total unitaire exact');
$_SESSION = [];
Cart::add(10, 1, 2, [1,4], 2);
Cart::add(10, 1, 2, [4,1], 1);
check(count(Cart::items(10))===1,'Fusion de lignes identiques');
check(Cart::summary(10,$model)['total']==='21.00','Total quantité × prix + options');
$beforeImage = Cart::summary(10,$model);
check($beforeImage['productImages'][2]==='/public/assets/glace.jpg','Image du produit disponible pour le panier');
$model->image = null;
$afterImage = Cart::summary(10,$model);
check($afterImage['productImages'][2]===null,'Image absente gérée par la vue');
check(Cart::fingerprint($beforeImage)===Cart::fingerprint($afterImage),'Modification de photo sans effet sur le devis');

check(Cart::items(11)===[],'Isolation des comptes');
check(rejected(fn()=>Cart::add(10,2,3,[],1)),'Une seule crèmerie par panier');
check(rejected(fn()=>Cart::add(10,1,2,[1,4],99)),'Limite lors de fusion');
$key = array_key_first(Cart::items(10));
Cart::change(10,$key,2);
check(Cart::summary(10,$model)['total']==='14.00','Modification quantité');
check(rejected(fn()=>Cart::change(11,$key,1)),'Modification étrangère refusée');
$model->price = '6.50';
check(Cart::summary(10,$model)['total']==='16.00','Prix actualisé depuis catalogue');
$model->withTopping = false;
check(!Cart::summary(10,$model)['valid'],'Option désactivée bloquante');
$model->withTopping = true; $model->active = false;
check(!Cart::summary(10,$model)['valid'],'Produit désactivé bloquant');
$model->active = true;
Cart::remove(10,$key);
check(Cart::items(10)===[],'Retrait');
$removedKey = array_key_first(Cart::removed(10));
check($removedKey !== null && Cart::removed(11) === [], 'Retrait conservé par compte');
check(rejected(fn()=>Cart::restore(11,$removedKey,$model)), 'Pas de restauration intercompte');
Cart::restore(10,$removedKey,$model);
check(Cart::count(10)===2 && Cart::removed(10)===[], 'Restaurer article et options');
Cart::discard(10);
check(Cart::items(10)===[] && count(Cart::removed(10))===1, 'Vidage récupérable');
Cart::add(10,2,3,[],1);
Cart::clear(10);
check(Cart::items(10)===[],'Vidage');
Cart::add(99,1,2,[],1);
check(!Cart::summary(99,$model)['valid'],'Propriétaire de cette crèmerie bloqué');
Cart::clear(10);
Cart::add(10, 1, 2, [1], 2);
Cart::add(10, 1, 2, [3], 3);
$editKey = array_key_first(Cart::items(10));
$oldToken = Cart::checkoutToken(10, Cart::summary(10,$model));
$before = Cart::items(10);
check(rejected(fn()=>Cart::replace(11,$editKey,[3],1)), 'Impossible de modifier la ligne d’un autre compte');
check(rejected(fn()=>Cart::replace(10,$editKey,[3],98)), 'Fusion modifiée supérieure à 99 refusée');
check(Cart::items(10)===$before, 'Panier inchangé après refus');
Cart::replace(10,$editKey,[3],2);
check(count(Cart::items(10))===1 && Cart::count(10)===5, 'Modification des choix et fusion sans doublon');
check(Cart::checkoutFingerprint(10,$oldToken)===null, 'Ancienne confirmation invalidée après modification');
echo 'BILAN : ' . ($checks-$failures) . '/' . $checks . PHP_EOL;
exit($failures ? 1 : 0);
