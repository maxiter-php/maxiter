<?php
/*
This model resolves the application base URL dynamically at runtime,
so the framework does not depend on a configured APP_BASE_URL.

@author Victor Beser
*/
class AppUrlModel
{

    public static function scheme()
    {
        return maxiter_is_https() ? 'https' : 'http';
    }

    public static function host()
    {
        $requestHost = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';

        // The Host header is sent by the client. In production inform the valid
        // domains in APP_HOST (comma separated), the first one is the default.
        $allowedHosts = array_map('strtolower', maxiter_config_list('APP_HOST'));
        if (count($allowedHosts) > 0) {
            return in_array($requestHost, $allowedHosts, true) ? $requestHost : $allowedHosts[0];
        }

        if (preg_match('/^([a-z0-9._-]+|\[[a-f0-9:.]+\])(:\d{1,5})?$/D', $requestHost) === 1) {
            return $requestHost;
        }

        return 'localhost';
    }

    public static function basePath()
    {
        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : '';
        $projectRoot = dirname(dirname(__DIR__));

        $normalizedDocumentRoot = self::normalizeDirectory($documentRoot);
        $normalizedProjectRoot = self::normalizeDirectory($projectRoot);

        if (
            $normalizedDocumentRoot !== '' &&
            $normalizedProjectRoot !== '' &&
            self::isInsideDirectory($normalizedProjectRoot, $normalizedDocumentRoot)
        ) {
            $relativePath = substr($normalizedProjectRoot, strlen($normalizedDocumentRoot));
            $relativePath = trim($relativePath, '/');

            if ($relativePath === '') {
                return '/';
            }

            return '/' . $relativePath . '/';
        }

        $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
        $directory = rtrim(dirname($scriptName), '/');

        if ($directory === '' || $directory === '.') {
            return '/';
        }

        if (substr($directory, -4) === '/app') {
            $directory = dirname($directory);
        } elseif (substr($directory, -16) === '/app/controllers') {
            $directory = dirname(dirname($directory));
        }

        $directory = str_replace('\\', '/', $directory);
        $directory = trim($directory, '/');

        if ($directory === '') {
            return '/';
        }

        return '/' . $directory . '/';
    }

    public static function baseUrl()
    {
        return self::scheme() . '://' . self::host() . self::basePath();
    }

    public static function url($path)
    {
        return self::baseUrl() . ltrim($path, '/');
    }

    public static function asset($path)
    {
        return self::url($path);
    }

    private static function normalizeDirectory($path)
    {
        if (empty($path)) {
            return '';
        }

        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path);

        return rtrim($path, '/');
    }

    private static function isInsideDirectory($path, $directory)
    {
        // Only Windows ignores the case, in Linux it is part of the URL
        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $directory = strtolower($directory);
        }

        return strpos($path . '/', $directory . '/') === 0;
    }

}
