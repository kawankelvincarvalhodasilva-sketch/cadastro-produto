<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Bootstrap;

$app = new Bootstrap();
$app->run();