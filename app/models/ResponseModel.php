<?php
/*
ResponseModel it's going to facilitate your life, it returns back a
JSON encode with two args, 'status' and 'data'. Status should be
a bool true or false and data you should send arrays or strings or
whatever you want to. Use it like ResponseModel::json(true, $my_array_data)
or something.

@author Victor Béser
*/
class ResponseModel {

    private static $status;
    private static $data;
    private static $code;

    public static function json($status, $data, $code = null) {
        self::$status = $status;
        self::$data = $data;
        self::$code = $code;

        $json = self::encode(array(
            "status" => self::$status,
            "data" => self::$data,
        ));

        if ($json === false) {
            error_log('[maxiter] ResponseModel could not encode the response as JSON');
            self::$code = 500;
            $json = '{"status":false,"data":"Response encoding error"}';
        }

        // The JSON content type also prevents the browser from rendering data as HTML (XSS)
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        self::sendCode();
        echo $json;

        if (php_sapi_name() !== 'cli' || !defined('PHPUNIT_RUNNING')) {
            exit();
        } 

    }

    public static function http($code) {
        self::$code = $code;

        self::sendCode();

        if (php_sapi_name() !== 'cli' || !defined('PHPUNIT_RUNNING')) {
            exit();
        } 

    }

    private static function sendCode() {
        if (self::$code !== null && !headers_sent()) {
            http_response_code((int) self::$code);
        }
    }

    private static function encode($payload) {
        // Invalid UTF-8 characters are replaced instead of losing the whole response (PHP 7.2+)
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            return json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
        }

        return json_encode($payload);
    }

}
