<?php
/*
This is an usefull example of how authenticate users in your project.
This is usually a common way to do it but you could try any other ways to do it as your wish.

@author Victor Béser
*/
class AuthModel
{

    // Call it after checking the password. Never set $_SESSION['logged'] by hand.
    public static function login($userContext, $authorities = null)
    {
        maxiter_start_session(maxiter_project_root());

        // A new id prevents an attacker from reusing a session created before the login
        session_regenerate_id(true);

        $_SESSION['logged'] = true;
        $_SESSION['userContext'] = $userContext;
        $_SESSION['authorities'] = $authorities;
    }

    public static function logout()
    {
        if (session_id() === '') {
            return;
        }

        $_SESSION = array();

        if (!headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public static function verify($redirectPage = null, $authority = null)
    {
        // Check if user exists
        if (!self::isLogged()) {
            return self::deny($redirectPage);
        }

        // Check if there's any authority
        if ($authority !== null) {
            // $_SESSION["authorities"] can be an array or a string
            $userAuthorities = isset($_SESSION["authorities"]) ? (array) $_SESSION["authorities"] : array();
            $userAuthorities = array_map('strtolower', $userAuthorities);
            $requiredAuthorities = array_map('strtolower', (array) $authority);

            // Check if exists any valid authority
            if (count(array_intersect($requiredAuthorities, $userAuthorities)) === 0) {
                return self::deny($redirectPage);
            }
        }

        // User is Authorized and Authenticated
        return true;
    }

    public static function getContext($contextData)
    {
        if (self::isLogged() && isset($_SESSION['userContext'][$contextData])) {
            return $_SESSION['userContext'][$contextData];
        }

        return null;
    }

    private static function isLogged()
    {
        return isset($_SESSION['logged']) && $_SESSION['logged'] === true;
    }

    private static function deny($redirectPage)
    {
        if ($redirectPage !== null) {
            header("Location: " . AppUrlModel::url($redirectPage));
            exit();
        }

        return false;
    }

}
