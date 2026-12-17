<?php
// Tests autonomes, aucune BDD requise. Exécuter depuis la racine du projet.
require __DIR__ . '/../providers/Validator.php';
require __DIR__ . '/../providers/Auth.php';
require __DIR__ . '/../providers/Csrf.php';
require __DIR__ . '/../providers/PasswordPolicy.php';
require __DIR__ . '/../providers/SecureTransport.php';
require __DIR__ . '/../controllers/PasswordApiController.php';

use App\Providers\Auth;
use App\Providers\PasswordPolicy;
use App\Controllers\PasswordApiController;

$tests = [
    'valide' => PasswordPolicy::valid('ConeDemo2026!'),
    'court' => !PasswordPolicy::valid('Ab1!'),
    'sans symbole' => !PasswordPolicy::valid('ConeDemo2026'),
    'sans majuscule' => !PasswordPolicy::valid('conedemo2026!'),
    'sans minuscule' => !PasswordPolicy::valid('CONEDEMO2026!'),
    'sans chiffre' => !PasswordPolicy::valid('ConeDemo!'),
    'limite 72 octets' => PasswordPolicy::valid('Aa1!' . str_repeat('x', 68)) && !PasswordPolicy::valid('Aa1!' . str_repeat('x', 69)),
    'unicode octets' => !PasswordPolicy::valid('Aa1!' . str_repeat('é', 35)),
    'nul' => !PasswordPolicy::valid("Aa1!abc\0"),
    'tableau' => !PasswordPolicy::valid(['Aa1!abcd']),
    'propriétaire autorisé' => Auth::canManageShop(['id'=>7,'role'=>'owner'], 7),
    'autre propriétaire refusé' => !Auth::canManageShop(['id'=>7,'role'=>'owner'], 8),
    'client refusé' => !Auth::canManageShop(['id'=>7,'role'=>'customer'], 7),
    'admin' => Auth::canManageShop(['id'=>7,'role'=>'admin'], 8),
    'client peut interagir' => Auth::canInteractWithShop(['id'=>7,'role'=>'customer'], 8),
    'propriétaire autre crèmerie' => Auth::canInteractWithShop(['id'=>7,'role'=>'owner'], 8),
    'propriétaire propre crèmerie refusé' => !Auth::canInteractWithShop(['id'=>7,'role'=>'owner'], 7),
    'admin propre crèmerie refusé' => !Auth::canInteractWithShop(['id'=>7,'role'=>'admin'], 7),
    'commande propre' => Auth::ownsOrder(['id'=>7,'role'=>'customer'], 7),
    'commande autre compte refusée' => !Auth::ownsOrder(['id'=>7,'role'=>'customer'], 8),
    'commande anonymisée refusée' => !Auth::ownsOrder(['id'=>7,'role'=>'customer'], null),
    'badge visiteur absent' => !Auth::isShopOwner(null, 7),
    'badge client absent même avec un lien résiduel' => !Auth::isShopOwner(['id'=>7,'role'=>'customer'], 7),
    'badge propriétaire présent après promotion' => Auth::isShopOwner(['id'=>7,'role'=>'owner'], 7),
    'badge autre propriétaire absent' => !Auth::isShopOwner(['id'=>7,'role'=>'owner'], 8),
    'badge admin absent' => !Auth::isShopOwner(['id'=>7,'role'=>'admin'], 7),
    'commande personnelle conservée après promotion' => Auth::ownsOrder(['id'=>7,'role'=>'owner'], 7),
    'commande autre compte refusée au propriétaire' => !Auth::ownsOrder(['id'=>7,'role'=>'owner'], 8),
    'admin ne consulte pas la commande personnelle par cette route' => !Auth::ownsOrder(['id'=>7,'role'=>'admin'], 7),
];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SESSION = ['csrf_token' => str_repeat('a', 64)];
foreach ([
    'API valide'=>[['password'=>'ConeDemo2026!','csrf_token'=>$_SESSION['csrf_token']],200],
    'API critères'=>[['password'=>'court','csrf_token'=>$_SESSION['csrf_token']],422],
    'API paramètre absent'=>[['csrf_token'=>$_SESSION['csrf_token']],400],
    'API CSRF'=>[['password'=>'ConeDemo2026!'],403],
] as $label=>[$input,$expected]) {
    ob_start();
    (new PasswordApiController())->validate($input);
    $response = json_decode(ob_get_clean(), true);
    $tests[$label] = http_response_code() === $expected && is_array($response) && !isset($response['password']);
}
$failed=0;
foreach($tests as $label=>$ok){ echo ($ok?'[OK] ':'[ECHEC] ').$label.PHP_EOL; if(!$ok)$failed++; }
echo 'BILAN : '.(count($tests)-$failed).'/'.count($tests).PHP_EOL;
exit($failed ? 1 : 0);
