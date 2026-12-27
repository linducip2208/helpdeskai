<?php

$publicRoot = realpath(__DIR__.'/../../public');
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($uri, '/\\'));
$requestedFile = realpath($publicRoot.DIRECTORY_SEPARATOR.$relativePath);

if (
    $requestedFile !== false
    && str_starts_with($requestedFile, $publicRoot.DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    return false;
}

require $publicRoot.'/index.php';
