<?php

declare(strict_types=1);

// Upload temporarily into public_html/ogloszenia/. The configuration stays private.
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Content-Type: application/json; charset=UTF-8');

$private = dirname(__DIR__, 2).'/warszawa-private';
$configPath = $private.'/hosting-check.local.php';
$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTPS'] ?? '') === '1';

if (! $https || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || ! is_readable($configPath)) {
    http_response_code(404);
    exit;
}

try {
    $config = require $configPath;
} catch (Throwable) {
    http_response_code(404);
    exit;
}

if (! is_array($config) || ! is_string($config['token'] ?? null) || strlen($config['token']) < 32) {
    http_response_code(404);
    exit;
}

if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'diag' || ! hash_equals($config['token'], (string) ($_SERVER['PHP_AUTH_PW'] ?? ''))) {
    header('WWW-Authenticate: Basic realm="Warszawa Usługi - diagnostyka"');
    http_response_code(401);
    exit;
}

$extensions = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'hash', 'intl', 'mbstring', 'openssl', 'pcre', 'pdo', 'pdo_mysql', 'session', 'tokenizer', 'xml', 'xmlwriter'];
$extensionResults = [];
foreach ($extensions as $extension) {
    $extensionResults[$extension] = extension_loaded($extension);
}

$phpLimits = [];
foreach (['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size'] as $limit) {
    $value = (string) ini_get($limit);
    $phpLimits[$limit] = preg_match('/\A-?\d+[KMG]?\z/i', $value) ? $value : null;
}

$privatePath = realpath($private);
$documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
$isolated = is_string($privatePath) && is_string($documentRoot) && $privatePath !== $documentRoot
    && ! str_starts_with($privatePath, rtrim($documentRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);

$database = ['reachable' => false, 'version' => null, 'supported' => false];
$connection = $config['mysql'] ?? [];
if ($isolated && is_array($connection) && ! empty($connection['database']) && ! empty($connection['username']) && extension_loaded('pdo_mysql')) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $connection['host'], $connection['port'], $connection['database']),
            $connection['username'],
            $connection['password'],
            [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $numericVersion = preg_match('/\A[0-9]+\.[0-9]+\.[0-9]+/', $version, $matches) ? $matches[0] : null;
        $database = [
            'reachable' => true, 'version' => $numericVersion,
            'supported' => $numericVersion !== null && ! str_contains(strtolower($version), 'mariadb') && version_compare($numericVersion, '8.0.16', '>='),
        ];
    } catch (Throwable) {
        // Keep connection strings, paths and driver errors out of the report.
    }
}

$gd = extension_loaded('gd') ? gd_info() : [];
$gdWebp = function_exists('imagewebp') && ($gd['WebP Support'] ?? false);
$imagickWebp = false;
if (extension_loaded('imagick')) {
    try {
        $imagickWebp = Imagick::queryFormats('WEBP') !== [];
    } catch (Throwable) {
    }
}

$redirectOk = null;
$portalUrl = $config['portal_url'] ?? '';
if (is_string($portalUrl) && preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]{1,5})?/ogloszenia\z~i', $portalUrl) && extension_loaded('curl')) {
    $probeQuery = '?diagnostyka=1';
    $probe = curl_init($portalUrl.$probeQuery);
    curl_setopt_array($probe, [
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 3,
    ]);
    if (is_string($config['ca_bundle'] ?? null)) {
        curl_setopt($probe, CURLOPT_CAINFO, $config['ca_bundle']);
    }
    $redirectOk = curl_exec($probe) !== false
        && in_array(curl_getinfo($probe, CURLINFO_RESPONSE_CODE), [301, 302, 307, 308], true)
        && curl_getinfo($probe, CURLINFO_REDIRECT_URL) === $portalUrl.'/'.$probeQuery;
}

echo json_encode([
    'php' => ['version' => PHP_VERSION, 'supported' => PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 4],
    'extensions' => $extensionResults,
    'images' => [
        'gd' => extension_loaded('gd'), 'imagick' => extension_loaded('imagick'), 'webp' => $gdWebp || $imagickWebp, 'gd_webp' => $gdWebp,
        'gd_jpeg' => $gd['JPEG Support'] ?? false, 'gd_png' => $gd['PNG Support'] ?? false, 'exif_orientation' => function_exists('exif_read_data'),
    ],
    'limits' => $phpLimits,
    'mysql' => $database,
    'filesystem' => [
        'private_outside_docroot' => $isolated,
        'private_bootstrap_readable' => $isolated && is_readable($private.'/bootstrap/http.php'),
        'storage_writable' => $isolated && is_writable($private.'/storage'),
        'bootstrap_cache_writable' => $isolated && is_writable($private.'/bootstrap/cache'),
        'open_basedir_enabled' => ini_get('open_basedir') !== '',
    ],
    'request' => [
        'https' => true,
        'under_ogloszenia' => parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) === '/ogloszenia/hosting-check.php',
        'directory_redirect' => $redirectOk,
    ],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
