<?php
/*
Session bootstrap for Maxiter runtime.

@author Victor Beser
*/

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/request.php';

if (!function_exists('maxiter_session_directory')) {
    function maxiter_session_directory()
    {
        return maxiter_project_path('src/sessions');
    }
}

if (!function_exists('maxiter_prepare_session_path')) {
    function maxiter_prepare_session_path($projectRoot)
    {
        $sessionPath = session_save_path();

        if (strpos($sessionPath, ';') !== false) {
            $parts = explode(';', $sessionPath);
            $sessionPath = end($parts);
        }

        if ($sessionPath !== '' && is_dir($sessionPath)) {
            return $sessionPath;
        }

        // Without a configured path PHP uses the system temporary folder, which is outside the public folder
        if ($sessionPath === '' && is_writable(sys_get_temp_dir())) {
            return sys_get_temp_dir();
        }

        $fallbackPath = rtrim($projectRoot, '\\/') . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'sessions';

        if (!is_dir($fallbackPath)) {
            @mkdir($fallbackPath, 0700, true);
        }

        if (is_dir($fallbackPath)) {
            session_save_path($fallbackPath);
            return $fallbackPath;
        }

        return $sessionPath;
    }
}

if (!function_exists('maxiter_configure_session_cookie')) {
    function maxiter_configure_session_cookie()
    {
        $sameSite = ucfirst(strtolower(trim((string) maxiter_config('SESSION_SAMESITE', 'Lax'))));
        if (!in_array($sameSite, array('Lax', 'Strict', 'None'), true)) {
            $sameSite = 'Lax';
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', maxiter_is_https() ? '1' : '0');

        if (PHP_VERSION_ID >= 70300) {
            ini_set('session.cookie_samesite', $sameSite);
        }

        // Projects sharing the same domain (localhost/a, localhost/b) need different names
        $sessionName = trim((string) maxiter_config('SESSION_NAME', ''));
        if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $sessionName) === 1) {
            session_name($sessionName);
        }
    }
}

if (!function_exists('maxiter_start_session')) {
    function maxiter_start_session($projectRoot)
    {
        if (session_id() !== '') {
            return;
        }

        if (!headers_sent()) {
            maxiter_prepare_session_path($projectRoot);
            maxiter_configure_session_cookie();
        }

        @session_start();
    }
}

if (!function_exists('maxiter_boot_session')) {
    /*
    Starts the session for the current request. API routes follow API_SESSION:
      on   - always starts (default, same behavior of the previous versions)
      auto - only resumes the session of clients that already have the cookie
      off  - never starts, for stateless APIs (token)
    AuthModel::login() starts the session when necessary in any mode.
    */
    function maxiter_boot_session($projectRoot, $url)
    {
        if (maxiter_is_api_url($url)) {
            $mode = strtolower(trim((string) maxiter_config('API_SESSION', 'on')));

            // parse_ini_file converts off/no/false to an empty string
            if ($mode === 'off' || $mode === '' || $mode === '0') {
                return;
            }

            if ($mode === 'auto') {
                $name = trim((string) maxiter_config('SESSION_NAME', ''));
                if (!isset($_COOKIE[$name !== '' ? $name : session_name()])) {
                    return;
                }
            }
        }

        maxiter_start_session($projectRoot);
    }
}

if (!function_exists('maxiter_release_session')) {
    /*
    Saves and unlocks the session. Call it in slow actions after the last change in
    $_SESSION, so the other requests of the same user do not wait in line.
    */
    function maxiter_release_session()
    {
        if (session_id() !== '') {
            session_write_close();
        }
    }
}
