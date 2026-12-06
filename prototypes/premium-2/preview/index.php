<?php

ini_set('display_errors', '0');

$variant = basename(__DIR__);
$bootstrap = dirname(__DIR__, 4).'/warszawa-private/premium/bootstrap.php';
if (! in_array($variant, ['a', 'b', 'c'], true) || ! is_readable($bootstrap)) {
    http_response_code(404);
    exit;
}

(require $bootstrap)(__DIR__, $variant);
