<?php

require_once __DIR__ . '/../controllers/PrototypeController.php';

function handlePrototypeRoutes($method, $uri, $db)
{
    $controller = new PrototypeController($db);

    if ($method === 'POST' && $uri === 'prototype-register') {
        $controller->register();
    }

    if ($method === 'POST' && $uri === 'prototype-claim') {
        $controller->claim();
    }

    if ($method === 'GET' && $uri === 'prototypes') {
        $controller->mine();
    }
}