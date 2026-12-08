<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {
    Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
} catch (Dotenv\Exception\InvalidFileException $exception) {
    error_log('Backend .env file could not be parsed.');
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'The server configuration is invalid.']);
    exit;
}

function appEnv($name, $default = null) {
    if (array_key_exists($name, $_ENV)) {
        return $_ENV[$name];
    }

    if (array_key_exists($name, $_SERVER)) {
        return $_SERVER[$name];
    }

    $value = getenv($name);
    return $value === false ? $default : $value;
}
