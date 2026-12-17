<?php
/*
CORS headers, configured in env.ini/.env:

CORS_ALLOWED_ORIGINS    "*" (default) or a comma separated list: "https://app.com, https://admin.app.com"
CORS_ALLOWED_METHODS    default: GET, POST, PUT, PATCH, DELETE, OPTIONS
CORS_ALLOWED_HEADERS    default: Content-Type, Authorization, X-Requested-With
CORS_ALLOW_CREDENTIALS  "true" to accept cookies from the listed origins (never works with "*")

@author Victor Béser
*/
class CorsModel
{

    public static function setCors()
    {
        if (headers_sent()) {
            return;
        }

        $allowedOrigins = self::allowedOrigins();

        if (in_array('*', $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: *");
        } else {
            header("Vary: Origin");

            $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
            if (!self::isAllowedOrigin($origin)) {
                return;
            }

            header("Access-Control-Allow-Origin: " . $origin);
            if (in_array(strtolower((string) maxiter_config('CORS_ALLOW_CREDENTIALS', '')), array('true', '1', 'on', 'yes'), true)) {
                header("Access-Control-Allow-Credentials: true");
            }
        }

        header("Access-Control-Allow-Methods: " . maxiter_config('CORS_ALLOWED_METHODS', 'GET, POST, PUT, PATCH, DELETE, OPTIONS'));
        header("Access-Control-Allow-Headers: " . maxiter_config('CORS_ALLOWED_HEADERS', 'Content-Type, Authorization, X-Requested-With'));
        header("Access-Control-Max-Age: 600");
    }

    // True only for origins explicitly listed, "*" does not count
    public static function isAllowedOrigin($origin)
    {
        return $origin !== '' && $origin !== '*' && in_array(rtrim(strtolower((string) $origin), '/'), self::allowedOrigins(), true);
    }

    private static function allowedOrigins()
    {
        $origins = array();
        foreach (maxiter_config_list('CORS_ALLOWED_ORIGINS') as $origin) {
            $origins[] = rtrim(strtolower($origin), '/');
        }

        return count($origins) > 0 ? $origins : array('*');
    }

}
