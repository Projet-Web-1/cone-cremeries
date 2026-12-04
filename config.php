<?php
// BASE est vide en local, ou vaut le sous-dossier attribué sur WebDev.
$localConfig = is_file(__DIR__ . '/config.local.php')
    ? require __DIR__ . '/config.local.php'
    : [];
define('BASE', rtrim((string) ($localConfig['base'] ?? ''), '/'));
define('ASSET', BASE . '/public');
unset($localConfig);
