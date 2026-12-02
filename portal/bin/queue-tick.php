<?php

use Symfony\Component\Console\Input\ArrayInput;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
exit($app->handleCommand(new ArrayInput(['command' => 'portal:cron'])));
