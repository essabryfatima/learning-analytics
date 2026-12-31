<?php

/**
 * Contrôle PHP et ses extensions avant l'installation (appelé par les fichiers .bat).
 * Avec l'option --activer, écrit un fichier ini d'appoint qui active les extensions manquantes.
 */
if (PHP_VERSION_ID < 80200) {
    echo 'ERREUR : PHP 8.2 ou plus est necessaire. Version trouvee : '.PHP_VERSION.PHP_EOL;
    exit(1);
}

$required = ['curl', 'dom', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip'];
$missing = array_values(array_filter($required, fn (string $name) => ! extension_loaded($name)));

if ($missing === []) {
    exit(0);
}

if (($argv[1] ?? '') === '--activer') {
    $directory = dirname(__DIR__).'/storage/app/php-ini';
    is_dir($directory) || mkdir($directory, 0777, true);
    $lines = array_map(fn (string $name) => "extension={$name}", $missing);

    // Sans php.ini, PHP pour Windows cherche ses extensions dans C:\php\ext.
    if (! is_dir((string) ini_get('extension_dir')) && is_dir(dirname(PHP_BINARY).'/ext')) {
        array_unshift($lines, 'extension_dir="'.dirname(PHP_BINARY).'/ext"');
    }

    file_put_contents($directory.'/extensions.ini', implode(PHP_EOL, $lines).PHP_EOL);
    exit(0);
}

echo 'ERREUR : extensions PHP a activer : '.implode(', ', $missing).PHP_EOL;
echo 'Dans '.(php_ini_loaded_file() ?: 'php.ini').', retirez le ; devant extension=...'.PHP_EOL;
exit(1);
