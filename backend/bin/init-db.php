<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Config\Config;
use App\Database\Connection;

$pdo = Connection::create(Config::dbConfig());
$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
$pdo->exec($sql);

fwrite(STDOUT, "Banco PostgreSQL inicializado com sucesso.\n");