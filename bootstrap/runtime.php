<?php
/*
Runtime initialization for timezone, CORS and shared app state.

@author Victor Beser
*/

if (!function_exists('maxiter_bootstrap_runtime')) {
    function maxiter_bootstrap_runtime()
    {
        if (defined('MAXITER_RUNTIME_BOOTSTRAPPED')) {
            return;
        }

        define('MAXITER_RUNTIME_BOOTSTRAPPED', true);

        if (maxiter_is_production()) {
            // Errors go to the PHP log, never to the visitor
            ini_set('display_errors', '0');
            ini_set('log_errors', '1');
        }

        if (function_exists('header_remove') && !headers_sent()) {
            header_remove('X-Powered-By');
        }

        $timezone = EnvModel::env('DEFAULT_TIMEZONE', '');
        if ($timezone !== '') {
            date_default_timezone_set($timezone);
        }

        CorsModel::setCors();
    }
}
