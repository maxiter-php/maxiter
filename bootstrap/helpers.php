<?php
/*
Core helper functions shared by Maxiter bootstrap files.

@author Victor Beser
*/

if (!function_exists('maxiter_project_root')) {
    function maxiter_project_root()
    {
        return dirname(__DIR__);
    }
}

if (!function_exists('maxiter_project_path')) {
    function maxiter_project_path($path)
    {
        $path = trim((string) $path, "\\/");

        if ($path === '') {
            return maxiter_project_root();
        }

        return maxiter_project_root() . DIRECTORY_SEPARATOR . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $path);
    }
}

if (!function_exists('maxiter_is_https')) {
    function maxiter_is_https()
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }

        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower($_SERVER['HTTPS']) !== 'off';
    }
}

if (!function_exists('maxiter_hash_equals')) {
    // Constant-time string comparison, with a fallback for PHP < 5.6
    function maxiter_hash_equals($known, $informed)
    {
        $known = (string) $known;
        $informed = (string) $informed;

        if (function_exists('hash_equals')) {
            return hash_equals($known, $informed);
        }

        if (strlen($known) !== strlen($informed)) {
            return false;
        }

        $difference = 0;
        for ($i = 0; $i < strlen($known); $i++) {
            $difference |= ord($known[$i]) ^ ord($informed[$i]);
        }

        return $difference === 0;
    }
}

if (!function_exists('maxiter_random_hex')) {
    // Unpredictable hexadecimal string, with a fallback for PHP < 7
    function maxiter_random_hex($bytes = 16)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($bytes));
        }

        return bin2hex(openssl_random_pseudo_bytes($bytes));
    }
}

if (!function_exists('maxiter_is_protected_path')) {
    // Internal files that must never be served by the web server.
    // Keep these rules in sync with the .htaccess file.
    function maxiter_is_protected_path($relativePath)
    {
        $path = ltrim(str_replace('\\', '/', (string) $relativePath), '/');

        $rules = array(
            '#(^|/)\.(?!well-known(/|$))#',
            '#^(bootstrap|routes|docker|bin|app/(models|middlewares)|src/(sessions|mirror|tables|temp|codeversion|versioning_backup|extra-models)|_non-prod-files|update_temp)/.#i',
            '#^(tests|vendor)/.*\.(php|json|xml|lock|neon|ya?ml|dist)$#i',
            '#^(composer\.(json|lock)|phpunit\.xml|maxiter|maxiter_update\.zip|Dockerfile|docker-compose\.ya?ml|README\.md|release_notes\.txt|maxiter-specialist-prompt\.md)$#i',
            '#\.(ini|sql|log|bak|swp|sqlite3?)$#i',
        );

        foreach ($rules as $rule) {
            if (preg_match($rule, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
