<?php
/*
A middleware is a function that processes incoming requests 
before they reach the main application or route handler. 
It can modify requests, responses, or handle tasks like 
authentication, logging, and error handling.

@author Victor Béser
*/
class BearerAuthorizationMiddleware {

    public static function handle() {
        $expected = self::normalize(EnvModel::env('BEARER_TOKEN', ''));
        $informed = self::normalize(self::authorizationHeader());

        // Without a real token configured nobody is authorized
        if ($expected === '' || $expected === 'your-token-here' || $informed === '') {
            return false;
        }

        return maxiter_hash_equals($expected, $informed);
    }

    // BEARER_TOKEN can be configured with or without the "Bearer " prefix
    private static function normalize($value) {
        return trim(preg_replace('/^Bearer\s+/i', '', trim((string) $value)));
    }

    private static function authorizationHeader() {
        foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION') as $key) {
            if (!empty($_SERVER[$key])) {
                return $_SERVER[$key];
            }
        }

        if (function_exists('getallheaders')) {
            // Header names are case-insensitive (HTTP/2 sends them in lowercase)
            $headers = array_change_key_case((array) getallheaders(), CASE_LOWER);
            if (isset($headers['authorization'])) {
                return $headers['authorization'];
            }
        }

        return '';
    }

}
