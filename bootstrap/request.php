<?php
/*
HTTP request helpers for route resolution.

@author Victor Beser
*/

require_once __DIR__ . '/helpers.php';

if (!function_exists('maxiter_detect_route_url')) {
    // Returns the decoded route. The value is raw: escape it before printing in HTML.
    function maxiter_detect_route_url()
    {
        if (isset($_GET['url']) && is_string($_GET['url']) && trim($_GET['url']) !== '') {
            return trim($_GET['url']);
        }

        if (PHP_SAPI === 'cli-server' && isset($_SERVER['REQUEST_URI'])) {
            $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $requestPath = trim(rawurldecode((string) $requestPath), '/');

            if ($requestPath !== '') {
                return $requestPath;
            }
        }

        return 'home';
    }
}

if (!function_exists('maxiter_is_valid_page_name')) {
    // Blocks path traversal and direct access to partials (_header, _footer...)
    function maxiter_is_valid_page_name($page)
    {
        return is_string($page) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D', $page) === 1;
    }
}

if (!function_exists('maxiter_is_api_url')) {
    function maxiter_is_api_url($url)
    {
        return $url === 'api' || strpos((string) $url, 'api/') === 0;
    }
}

if (!function_exists('maxiter_bootstrap_url')) {
    // Route being handled, or an empty string when a file was requested directly
    function maxiter_bootstrap_url()
    {
        return isset($GLOBALS['maxiter_api_route']['path']) ? $GLOBALS['maxiter_api_route']['path'] : '';
    }
}

if (!function_exists('maxiter_store_api_route')) {
    function maxiter_store_api_route($url)
    {
        // The URL is already a decoded path, so it must not be parsed again
        $GLOBALS['maxiter_api_route'] = array('path' => $url);

        return $GLOBALS['maxiter_api_route'];
    }
}

if (!function_exists('maxiter_resolve_api_route')) {
    function maxiter_resolve_api_route()
    {
        if (isset($GLOBALS['maxiter_api_route']) && is_array($GLOBALS['maxiter_api_route'])) {
            return $GLOBALS['maxiter_api_route'];
        }

        if (isset($_SESSION['api-route']) && is_array($_SESSION['api-route'])) {
            return $_SESSION['api-route'];
        }

        $currentUrl = maxiter_detect_route_url();
        if (maxiter_is_api_url($currentUrl)) {
            return array('path' => $currentUrl);
        }

        return null;
    }
}

if (!function_exists('maxiter_expects_json')) {
    // API routes and classic controllers answer JSON, pages answer HTML
    function maxiter_expects_json()
    {
        if (isset($GLOBALS['maxiter_api_route'])) {
            return true;
        }

        $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';

        return strpos($script, '/app/controllers/') !== false;
    }
}
