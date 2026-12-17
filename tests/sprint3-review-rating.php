<?php
require __DIR__ . '/../providers/Validator.php';
use App\Providers\Validator;
$valid = ['1'=>1.0, '1.5'=>1.5, '2,5'=>2.5, '3.5'=>3.5, '4.5'=>4.5, '5'=>5.0, '5.0'=>5.0, '3.0'=>3.0];
$invalid = ['0.5', '0', '6', '5.5', '2.3', '3.55', '3.50', '1e0', ' 3', "3\n", '', null, [], true];
$checks = 0; $failed = 0;
foreach ($valid as $input => $expected) {
    ++$checks;
    if (Validator::reviewRating($input) !== $expected) { ++$failed; echo "ECHEC : $input\n"; }
}
foreach ($invalid as $input) {
    ++$checks;
    if (Validator::reviewRating($input) !== null) { ++$failed; echo 'ECHEC : ' . var_export($input, true) . PHP_EOL; }
}
echo ($checks - $failed) . '/' . $checks . " tests de notes réussis.\n";
exit($failed ? 1 : 0);
