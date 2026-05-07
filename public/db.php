<?php
// db.php
//use think\Env;
require_once 'vendor/autoload.php';
require_once 'dbxx.php';

use Medoo\Medoo;
$config = include 'dbxx.php';
$database = new Medoo([
    'database_type' => $config['database']['type'],
    'database_name' => $config['database']['database'],
    'server' => $config['database']['host'],
    'username' => $config['database']['username'],
    'password' => $config['database']['password'],
    'charset' => $config['database']['charset'],
    'collation' => $config['database']['collation'],
    'port' => $config['database']['port']
]);

return $database;