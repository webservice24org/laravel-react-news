<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$xmlFile = $root.'/phpunit.xml';
if (! is_file($xmlFile)) {
    throw new RuntimeException('Missing phpunit.xml.');
}

$xml = simplexml_load_file($xmlFile);
if ($xml === false) {
    throw new RuntimeException('Invalid phpunit.xml.');
}

$required = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'mysql',
    'DB_DATABASE' => 'laravel_react_news_testing',
];

foreach ($required as $name => $expected) {
    $entries = $xml->xpath('/phpunit/php/env[@name="'.$name.'"]');
    if (
        ! is_array($entries)
        || count($entries) !== 1
        || (string) $entries[0]['value'] !== $expected
        || (string) $entries[0]['force'] !== 'true'
    ) {
        throw new RuntimeException('Unsafe PHPUnit setting: '.$name);
    }
}

if (is_file($root.'/bootstrap/cache/config.php')) {
    throw new RuntimeException('Laravel config is cached. Run php artisan config:clear.');
}

foreach ($required as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

// Do not bootstrap Laravel here. PHPUnit owns its error-handler lifecycle.
// Database access must be restricted at the MySQL account level.
