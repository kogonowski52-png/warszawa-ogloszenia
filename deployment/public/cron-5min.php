<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$private = dirname(__DIR__, 2).'/warszawa-private';
require $private.'/bin/queue-tick.php';
