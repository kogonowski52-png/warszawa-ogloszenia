<?php

ini_set('display_errors', '0');

// This path is relative to the portal directory inside the hosting DOCROOT.
$private = dirname(__DIR__, 2).'/warszawa-private';

if (! is_readable($private.'/bootstrap/http.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Warszawa Usługi jest chwilowo niedostępna.';

    return;
}

(require $private.'/bootstrap/http.php')(__DIR__);
