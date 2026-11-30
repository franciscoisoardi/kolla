<?php

if (file_exists(__DIR__."/../../autoload.php")) {
    $pathAutoload = __DIR__."/../../autoload.php"; // consumido como lib
} else {
    $pathAutoload = __DIR__."/vendor/autoload.php";
}

include_once $pathAutoload;

if (is_file(__DIR__.'/instalador.env')) {
    $instalador = Dotenv\Dotenv::createUnsafeImmutable(__DIR__, 'instalador.env');
    $instalador->load();
}

return
[
    'paths' => [
        'migrations' => __DIR__.'/db/migrations',
        'seeds' => __DIR__.'/db/seeds'
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'default',
        'default' => [
	        'host' => getenv('PROYECTO_DB_HOST'),
            'port' => getenv('PROYECTO_DB_PORT'),
            'name' => getenv('PROYECTO_DB_DBNAME'),
            'schema' => getenv('PROYECTO_DB_SCHEMA'),
            'adapter' => 'pgsql',
            'user' => getenv('PROYECTO_DB_USERNAME'),
            'pass' => getenv('PROYECTO_DB_PASSWORD'),
            'charset' => getenv('PROYECTO_DB_ENCODING'),
        ],
        'toba' => [
	        'host' => getenv('TOBA_DB_HOST'),
            'port' => getenv('TOBA_DB_PORT'),
            'name' => getenv('TOBA_DB_DBNAME'),
            'schema' => getenv('ENTORNO_PRODUCCION') == 0 ? 'desarrollo' : getenv('TOBA_DB_SCHEMA'),
            'adapter' => 'pgsql',
            'user' => getenv('TOBA_DB_USERNAME'),
            'pass' => getenv('TOBA_DB_PASSWORD'),
            'charset' => getenv('TOBA_DB_ENCODING'),
        ],
    ],
    'version_order' => 'creation'
];
