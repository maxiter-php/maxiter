<?php
/*

This is the Route system of your project.
Suggestion: DON'T CHANGE ANYTHING HERE.

@ author Victor Béser
*/

require_once __DIR__ . '/bootstrap/session.php';
require_once __DIR__ . '/bootstrap/request.php';

$url = maxiter_detect_route_url();

maxiter_boot_session(__DIR__, $url);

class Routes {
    
    public function routes($url) {
        $pageUrl = !empty($url) ? $url : "home";
        $part = explode('/', $pageUrl);
        $page = $part[0];

        if($page === "api") {
            maxiter_store_api_route($url);
            $pagePath = __DIR__ . "/bootstrap/api.php";
        } elseif (maxiter_is_valid_page_name($page)) {
            $pagePath = __DIR__ . "/resources/views/pages/$page/$page.php";
        } else {
            $pagePath = '';
        }
        
        if ($pagePath !== '' && is_file($pagePath)) {
            include $pagePath;
        } else {
            // Create the page resources/views/pages/error/error.php to customize it
            header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.1') . ' 404 Not Found');
            $errorPage = __DIR__ . "/resources/views/pages/error/error.php";

            if (is_file($errorPage)) {
                include $errorPage;
            } else {
                echo '<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>404 - Page not found</title></head><body><h1>404</h1><p>Page not found.</p></body></html>';
            }
            exit();
        }
    }
}

$routes = new Routes();
$routes->routes($url); // Remove this line for PHP Legacy Versions and add the $url variable to the new Routes() above: $routes new Routes($url);
