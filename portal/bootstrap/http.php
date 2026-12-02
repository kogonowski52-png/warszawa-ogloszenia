<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require dirname(__DIR__).'/vendor/autoload.php';

return static function (string $publicPath): void {
    $app = require __DIR__.'/app.php';
    $app->usePublicPath($publicPath);
    $app->handleRequest(Request::capture());
};
