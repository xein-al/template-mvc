<?php

/**
 * Front Controller + Router — semua request masuk sini.
 * ponytail: routing manual via match; upgrade ke regex router kalau perlu dynamic params (e.g. /user/{id}).
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/config/database.php';

// --- Router ---
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($uri !== '/') $uri = rtrim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];

$routes = [
    'GET' => [
        '/'      => ['HomeController', 'index'],
        '/about' => ['HomeController', 'about'],
    ],
    'POST' => [],
];

$route = $routes[$method][$uri] ?? null;

if (!$route) {
    http_response_code(404);
    require BASE_PATH . '/views/errors/404.php';
    exit;
}

[$controllerName, $action] = $route;
require BASE_PATH . "/controllers/{$controllerName}.php";

$controller = new $controllerName();
$controller->$action();
