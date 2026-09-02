<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// ────────────────────────────────────────────────────────────────────────────
// Subfolder fix.
//
// This app is deployed under a subfolder (e.g. http://localhost/verifyownersllc)
// but its routes — including /api/* — are written as if it were the document
// root. The root .htaccess forwards every request to this front controller
// without rewriting the URL, so $_SERVER['REQUEST_URI'] still carries the
// subfolder prefix (e.g. "/verifyownersllc/api/v1/plans"). Without the strip
// below, Laravel would see that as the route path, the /api/* routes would
// never match, and 404/500 responses would come back as the HTML error page
// (because the path does not start with "api/").
//
// We strip a configurable prefix (defaults to the directory name so the
// project works out-of-the-box, but it can be overridden via
// APP_URL_SUBFOLDER in the environment) before handing the request to
// Laravel. The actual HTTP request line and $_SERVER are updated so every
// downstream component (Request::path(), Request::fullUrl(), route
// generation, response generation, logging) sees the corrected path.
// ────────────────────────────────────────────────────────────────────────────
$subfolder = getenv('APP_URL_SUBFOLDER');
if ($subfolder === false || $subfolder === '') {
    $subfolder = basename(dirname(__DIR__));
}
$subfolder = '/' . trim($subfolder, '/');

// The app can be reached through two equivalent URLs:
//
//   http://localhost/verifyownersllc/api/v1/plans
//   http://localhost/verifyownersllc/public/api/v1/plans
//
// Both routes go through this front controller, so we strip either of the
// recognised prefixes (the configured subfolder and "/public", which is
// always at the same level as public/index.php) from REQUEST_URI before
// Laravel handles the request. The original HTTP request line and the
// $_SERVER superglobal are updated so every downstream component
// (Request::path(), Request::fullUrl(), route generation, response
// generation, logging) sees the corrected path.
$stripPrefixes = [];
if ($subfolder !== '/') {
    $stripPrefixes[] = $subfolder . '/public';
    $stripPrefixes[] = $subfolder;
}
$stripPrefixes[] = '/public';

if (isset($_SERVER['REQUEST_URI'])) {
    $requestUri = $_SERVER['REQUEST_URI'];
    $queryString = '';

    if (($qpos = strpos($requestUri, '?')) !== false) {
        $queryString = substr($requestUri, $qpos);
        $requestUri = substr($requestUri, 0, $qpos);
    }

    foreach ($stripPrefixes as $prefix) {
        if ($requestUri === $prefix) {
            $stripped = '/';
            $_SERVER['REQUEST_URI'] = $stripped . $queryString;
            break;
        }

        if (str_starts_with($requestUri, $prefix . '/')) {
            $stripped = substr($requestUri, strlen($prefix));
            $_SERVER['REQUEST_URI'] = $stripped . $queryString;
            break;
        }
    }
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
