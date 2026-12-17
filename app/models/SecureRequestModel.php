<?php
/*
This file should be part of the header "require" in all controller files.
It will deny any url direct access.

@author Victor Béser
*/
class SecureRequestModel {

    private static function hasTrustedExecutionContext() {
        if (php_sapi_name() === 'cli') {
            return true;
        }

        if (isset($GLOBALS['maxiter_secure_controller_context']) && is_array($GLOBALS['maxiter_secure_controller_context'])) {
            return true;
        }

        return false;
    }

    private static function getHeaderValue($key) {
        if (!isset($_SERVER[$key]) || empty($_SERVER[$key])) {
            return null;
        }

        $value = trim($_SERVER[$key]);
        if (strpos($value, ',') !== false) {
            $parts = array_map('trim', explode(',', $value));
            $value = $parts[0];
        }

        return $value;
    }

    private static function normalizeHost($value) {
        if (empty($value)) {
            return null;
        }

        $parsedHost = parse_url($value, PHP_URL_HOST);
        if ($parsedHost === null) {
            $parsedHost = parse_url('//' . $value, PHP_URL_HOST);
        }

        if ($parsedHost === null || $parsedHost === false) {
            return null;
        }

        return strtolower($parsedHost);
    }

    private static function getComparableHost($host) {
        // IPs do not have subdomains
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return $host;
        }

        $parts = array_values(array_filter(explode('.', $host)));
        $partsCount = count($parts);

        if ($partsCount >= 3) {
            return implode('.', array_slice($parts, -3));
        }

        if ($partsCount >= 2) {
            return implode('.', array_slice($parts, -2));
        }

        return $host;
    }

    private static function getTrustedHosts() {
        $trustedHosts = array();
        $possibleHosts = array(
            self::getHeaderValue('HTTP_HOST'),
            self::getHeaderValue('HTTP_X_FORWARDED_HOST'),
            self::getHeaderValue('HTTP_X_ORIGINAL_HOST'),
            AppUrlModel::baseUrl()
        );

        foreach ($possibleHosts as $possibleHost) {
            $normalizedHost = self::normalizeHost($possibleHost);
            if ($normalizedHost && !in_array($normalizedHost, $trustedHosts, true)) {
                $trustedHosts[] = $normalizedHost;
            }
        }

        return $trustedHosts;
    }

    private static function isAllowedOrigin($value) {
        $originHost = self::normalizeHost($value);
        if (!$originHost) {
            return false;
        }

        foreach (self::getTrustedHosts() as $trustedHost) {
            if ($originHost === $trustedHost) {
                return true;
            }

            if (self::getComparableHost($originHost) === self::getComparableHost($trustedHost)) {
                return true;
            }
        }

        return false;
    }

    private static function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private static function comesFromTrustedOrigin() {
        // Browsers always inform Origin when another site sends a POST/AJAX, so it decides first
        $origin = self::getHeaderValue('HTTP_ORIGIN');
        if ($origin !== null) {
            return self::isAllowedOrigin($origin) || CorsModel::isAllowedOrigin($origin);
        }

        $referer = self::getHeaderValue('HTTP_REFERER');
        if ($referer !== null) {
            return self::isAllowedOrigin($referer);
        }

        // Other sites can not send this header without informing the Origin
        return self::isAjaxRequest();
    }

    // $_POST['controller'] comes from the client: constructors and magic methods are never valid
    private static function isValidAction() {
        if (!isset($_POST['controller']) || $_POST['controller'] === '') {
            return true;
        }

        return is_string($_POST['controller']) && preg_match('/^(?!__)[A-Za-z_][A-Za-z0-9_]*$/D', $_POST['controller']) === 1;
    }

    /*
    It protects against requests made by other sites (CSRF) and direct URL access.
    It is NOT authentication: any HTTP client can send these headers.
    Use AuthModel::verify() in every action that requires a logged user.
    */
    public static function init() {
        if (self::hasTrustedExecutionContext()) {
            return true;
        }

        if (self::comesFromTrustedOrigin() && self::isValidAction()) {
            return true;
        }

        http_response_code(403);
        die('Denied.');
    }

    // Runs a classic controller: $_POST['controller'] picks a public method, main() is the default
    public static function run($controller) {
        // In API routes the router calls the method, in unit tests the test does
        if (isset($GLOBALS['maxiter_secure_controller_context']) || defined('PHPUNIT_RUNNING')) {
            return;
        }

        $action = !empty($_POST['controller']) ? $_POST['controller'] : 'main';

        if (!self::isValidAction() || !is_callable(array($controller, $action)) || !method_exists($controller, $action)) {
            ResponseModel::json(false, "404 not found", 404);
            return;
        }

        $controller->{$action}();
    }

}

SecureRequestModel::init();
