<?php
/*
Rules used by bash.php: who can use the local GUI and which CLI commands it can run.

@author Victor Beser
*/

require_once __DIR__ . '/config.php';

if (!function_exists('maxiter_gui_denied_reason')) {
    // Returns null when the request is allowed or the reason why it was denied
    function maxiter_gui_denied_reason($server)
    {
        if (maxiter_is_production()) {
            return 'the GUI is disabled outside the development environment.';
        }

        // Docker and similar setups can inform the host machine IP in GUI_ALLOWED_IPS
        $allowedIps = array_merge(array('127.0.0.1', '::1'), maxiter_config_list('GUI_ALLOWED_IPS'));
        $ip = isset($server['REMOTE_ADDR']) ? $server['REMOTE_ADDR'] : '';
        if (!in_array($ip, $allowedIps, true)) {
            return 'the GUI only answers the local machine (' . $ip . ' is not in GUI_ALLOWED_IPS).';
        }

        // Only local host names, so an external domain can not point to this machine
        $host = isset($server['HTTP_HOST']) ? strtolower($server['HTTP_HOST']) : '';
        $hostName = preg_replace('/:\d+$/', '', $host);
        $allowedHosts = array_merge(array('localhost', '127.0.0.1', '[::1]'), array_map('strtolower', maxiter_config_list('APP_HOST')));
        $isLocalHost = in_array($hostName, $allowedHosts, true)
            || in_array($host, $allowedHosts, true)
            || preg_match('/\.(localhost|test|local)$/', $hostName) === 1;
        if (!$isLocalHost) {
            return 'unknown host.';
        }

        // Other sites opened in the same browser can not send commands
        if (isset($server['REQUEST_METHOD']) && $server['REQUEST_METHOD'] === 'POST') {
            $origin = !empty($server['HTTP_ORIGIN']) ? $server['HTTP_ORIGIN'] : (isset($server['HTTP_REFERER']) ? $server['HTTP_REFERER'] : '');
            $parsed = parse_url($origin);
            $originHost = is_array($parsed) && isset($parsed['host']) ? strtolower($parsed['host']) : '';
            if (isset($parsed['port'])) {
                $originHost .= ':' . $parsed['port'];
            }
            if ($originHost === '' || $originHost !== preg_replace('/:(80|443)$/', '', $host)) {
                return 'the request did not come from the Maxiter GUI.';
            }
        }

        return null;
    }
}

if (!function_exists('maxiter_gui_command')) {
    // Translates a GUI action into CLI arguments. Returns null when something is invalid.
    function maxiter_gui_command($action, $input)
    {
        $name = '/^[A-Za-z0-9_][A-Za-z0-9_.-]*$/D';
        $port = '/^\d{1,5}$/D';

        // action => array(fixed arguments, array(field => array(pattern, required)), arguments after the fields)
        $commands = array(
            'changeUrlAuto' => array(array('autopath'), array('port' => array($port, false))),
            'changeUrl' => array(array('path'), array('url' => array('#^https?://[A-Za-z0-9._:/\[\]-]+$#D', true))),
            'newModel' => array(array('new', 'model'), array('modelName' => array($name, true))),
            'newController' => array(array('new', 'controller'), array('controllerName' => array($name, true))),
            'changeTemplate' => array(array('new', 'template'), array('templateName' => array($name, true))),
            'newView' => array(array('new', 'view'), array('viewName' => array($name, true), 'templateName' => array($name, false))),
            'newMiddleware' => array(array('new', 'middleware'), array('middlewareName' => array($name, true))),
            'newAPIController' => array(array('new', 'api'), array('apiControllerName' => array($name, true))),
            'newUnitTest' => array(array('new', 'unittest'), array('apiControllerName' => array($name, true), 'functionName' => array($name, true))),
            'newLog' => array(array('new', 'log'), array('databaseName' => array($name, true))),
            'newTable' => array(array('new', 'table'), array('tableName' => array($name, true))),
            'newComponent' => array(array('new', 'component'), array('componentName' => array($name, true), 'templateName' => array($name, false))),
            'server' => array(array('server'), array('port' => array($port, false))),
            'openGui' => array(array('gui'), array()),
            'pathcheck' => array(array('pathcheck'), array()),
            'testme' => array(array('testme'), array()),
            'configProd' => array(array('config', 'prod'), array()),
            'deltoprod' => array(array('deltoprod', '-d'), array()),
            'deltoprodFolder' => array(array('deltoprod', '-f'), array()),
            'deltoprodRestore' => array(array('deltoprod', '-r'), array()),
            'mirrorExport' => array(array('mirror'), array('databaseName' => array($name, true)), array('export')),
            'mirrorImport' => array(array('mirror'), array('databaseName' => array($name, true)), array('import')),
            'update' => array(array('update'), array()),
            'updateCli' => array(array('update', 'cli'), array()),
            'cro' => array(array('cro'), array()),
            'crn' => array(array('crn'), array()),
        );

        if (!is_string($action) || !isset($commands[$action])) {
            return null;
        }

        $arguments = $commands[$action][0];

        foreach ($commands[$action][1] as $field => $rule) {
            $value = isset($input[$field]) && is_string($input[$field]) ? trim($input[$field]) : '';

            // "-" is how the GUI represents "no template selected"
            if (!$rule[1] && ($value === '' || $value === '-' || ($action === 'changeUrlAuto' && $value === '80'))) {
                continue;
            }

            if (preg_match($rule[0], $value) !== 1) {
                return null;
            }

            $arguments[] = $value;
        }

        if (isset($commands[$action][2])) {
            $arguments = array_merge($arguments, $commands[$action][2]);
        }

        if ($action === 'mirrorImport' && isset($input['date']) && $input['date'] !== '') {
            if (!is_string($input['date']) || preg_match('#^\d[\d/. -]*$#D', $input['date']) !== 1) {
                return null;
            }
            $arguments[] = $input['date'];
        }

        if ($action === 'updateCli' && isset($input['force']) && $input['force'] === '1') {
            $arguments[] = '-f';
        }

        return $arguments;
    }
}
