<?php

ini_set('display_errors', '0');

$configuredRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
$documentRoot = $configuredRoot !== '' ? realpath($configuredRoot) : false;
$portalRoot = realpath(__DIR__);
$insideDocumentRoot = $documentRoot !== false && $portalRoot !== false
    && ($portalRoot === $documentRoot || str_starts_with($portalRoot, $documentRoot.DIRECTORY_SEPARATOR));
$private = $insideDocumentRoot ? dirname($documentRoot).'/warszawa-private' : null;

if ($private === null || ! is_readable($private.'/bootstrap/http.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Portal jest chwilowo niedostępny.';

    return;
}

(require $private.'/bootstrap/http.php')(__DIR__);
