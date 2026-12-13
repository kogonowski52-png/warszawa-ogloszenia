<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$paths = [dirname(__DIR__, 2).'/warszawa-private/bin/queue-tick.php', dirname(__DIR__).'/warszawa-private/bin/queue-tick.php'];
$entrypoints = array_values(array_filter($paths, 'is_file'));
if (count($entrypoints) !== 1) {
    fwrite(STDERR, "Nie znaleziono jednoznacznego katalogu prywatnego portalu.\n");
    exit(1);
}
require $entrypoints[0];
