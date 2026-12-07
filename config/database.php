<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DATABASE_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => env('DB_CONNECTION'),
            'host' => env('DB_HOST'),
            'port' => env('DB_PORT'),
            'database' => env('DB_DATABASE'),
            'username' => env('DB_USERNAME'),
            'password' => env('DB_PASSWORD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql1' => [
            'driver' => env('DB_CONNECTION_FIRST'),
            'host' => env('DB_HOST_FIRST'),
            'port' => env('DB_PORT_FIRST'),
            'database' => env('DB_DATABASE_FIRST'),
            'username' => env('DB_USERNAME_FIRST'),
            'password' => env('DB_PASSWORD_FIRST'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql2' => [
            'driver' => env('DB_CONNECTION_SECOND'),
            'host' => env('DB_HOST_SECOND'),
            'port' => env('DB_PORT_SECOND'),
            'database' => env('DB_DATABASE_SECOND'),
            'username' => env('DB_USERNAME_SECOND'),
            'password' => env('DB_PASSWORD_SECOND'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql3' => [
            'driver' => env('DB_CONNECTION_THIRD'),
            'host' => env('DB_HOST_THIRD'),
            'port' => env('DB_PORT_THIRD'),
            'database' => env('DB_DATABASE_THIRD'),
            'username' => env('DB_USERNAME_THIRD'),
            'password' => env('DB_PASSWORD_THIRD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],


        'mysql4' => [
            'driver' => env('DB_CONNECTION_FORTH'),
            'host' => env('DB_HOST_FORTH'),
            'port' => env('DB_PORT_FORTH'),
            'database' => env('DB_DATABASE_FORTH'),
            'username' => env('DB_USERNAME_FORTH'),
            'password' => env('DB_PASSWORD_FORTH'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql5' => [
            'driver' => env('DB_CONNECTION_FIFTH'),
            'host' => env('DB_HOST_FIFTH'),
            'port' => env('DB_PORT_FIFTH'),
            'database' => env('DB_DATABASE_FIFTH'),
            'username' => env('DB_USERNAME_FIFTH'),
            'password' => env('DB_PASSWORD_FIFTH'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql6' => [
            'driver' => env('DB_CONNECTION_SIXTH'),
            'host' => env('DB_HOST_SIXTH'),
            'port' => env('DB_PORT_SIXTH'),
            'database' => env('DB_DATABASE_SIXTH'),
            'username' => env('DB_USERNAME_SIXTH'),
            'password' => env('DB_PASSWORD_SIXTH'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mysql_web' => [
            'driver' => env('DB_CONNECTION_WEB'),
            'host' => env('DB_HOST_WEB'),
            'port' => env('DB_PORT_WEB'),
            'database' => env('DB_DATABASE_WEB'),
            'username' => env('DB_USERNAME_WEB'),
            'password' => env('DB_PASSWORD_WEB'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'fs_mortality' => [
            'driver' => env('DB_CONNECTION_FS_MORTALITY', 'mysql'),
            'host' => env('DB_HOST_FS_MORTALITY', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_FS_MORTALITY', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_FS_MORTALITY', 'fs_mortality'),
            'username' => env('DB_USERNAME_FS_MORTALITY', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_FS_MORTALITY', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'fs_geo_tree_survey' => [
            'driver' => env('DB_CONNECTION_FS_GEO_TREE_SURVEY', 'mysql'),
            'host' => env('DB_HOST_FS_GEO_TREE_SURVEY', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_FS_GEO_TREE_SURVEY', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_FS_GEO_TREE_SURVEY', 'fs_geo_tree_survey'),
            'username' => env('DB_USERNAME_FS_GEO_TREE_SURVEY', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_FS_GEO_TREE_SURVEY', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'fs_seedling_exp' => [
            'driver' => env('DB_CONNECTION_FS_SEEDLING_EXP', 'mysql'),
            'host' => env('DB_HOST_FS_SEEDLING_EXP', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_FS_SEEDLING_EXP', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_FS_SEEDLING_EXP', 'fs_seedling_exp'),
            'username' => env('DB_USERNAME_FS_SEEDLING_EXP', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_FS_SEEDLING_EXP', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'njs_seedling' => [
            'driver' => env('DB_CONNECTION_NJS_SEEDLING', 'mysql'),
            'host' => env('DB_HOST_NJS_SEEDLING', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_NJS_SEEDLING', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_NJS_SEEDLING', 'njs_seedling'),
            'username' => env('DB_USERNAME_NJS_SEEDLING', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_NJS_SEEDLING', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'hapen_tree' => [
            'driver' => env('DB_CONNECTION_HAPEN_TREE', 'mysql'),
            'host' => env('DB_HOST_HAPEN_TREE', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_HAPEN_TREE', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_HAPEN_TREE', 'hapen_tree'),
            'username' => env('DB_USERNAME_HAPEN_TREE', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_HAPEN_TREE', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'njs_mortality' => [
            'driver' => env('DB_CONNECTION_NJS_MORTALITY', 'mysql'),
            'host' => env('DB_HOST_NJS_MORTALITY', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_NJS_MORTALITY', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_NJS_MORTALITY', 'njs_mortality'),
            'username' => env('DB_USERNAME_NJS_MORTALITY', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_NJS_MORTALITY', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pty_tree' => [
            'driver' => env('DB_CONNECTION_PTY_TREE', 'mysql'),
            'host' => env('DB_HOST_PTY_TREE', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_PTY_TREE', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_PTY_TREE', 'pty_tree'),
            'username' => env('DB_USERNAME_PTY_TREE', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_PTY_TREE', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'plant_catalog' => [
            'driver' => env('DB_CONNECTION_PLANT_CATALOG', 'mysql'),
            'host' => env('DB_HOST_PLANT_CATALOG', env('DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT_PLANT_CATALOG', env('DB_PORT', '3306')),
            'database' => env('DB_DATABASE_PLANT_CATALOG', 'plant_catalog'),
            'username' => env('DB_USERNAME_PLANT_CATALOG', env('DB_USERNAME', 'root')),
            'password' => env('DB_PASSWORD_PLANT_CATALOG', env('DB_PASSWORD', '')),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', 'localhost'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', 'localhost'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],

    ],

];
