<?php
/*
Local bridge between gui.html and the Maxiter CLI.
Development only: it answers just the local machine and must not be deployed (php maxiter deltoprod).

@author Victor Béser
*/
header('Content-Type: text/plain; charset=utf-8');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/bootstrap/config.php';
require_once __DIR__ . '/bootstrap/gui.php';

$denied = maxiter_gui_denied_reason($_SERVER);
if ($denied !== null) {
    http_response_code(403);
    echo 'Forbidden: ' . $denied;
    exit();
}

chdir(__DIR__);

function runCommand($arguments) {
    $cmd = 'php maxiter';
    foreach ($arguments as $argument) {
        $cmd .= ' ' . escapeshellarg($argument);
    }

    exec($cmd, $output, $returnCode);
    if ($returnCode === 0) {
        echo implode("\n", $output);
    } else {
        echo "Error: $returnCode";
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['bash'])) {
    echo "Invalid Request!";
    exit();
}

if ($_POST['bash'] === 'loadTemplates') {
    $templates = array();
    $folders = glob(__DIR__ . '/src/template/*', GLOB_ONLYDIR);

    foreach (is_array($folders) ? $folders : array() as $folder) {
        $name = basename($folder);
        if ($name !== 'maxiter') {
            $templates[] = array('name' => $name, 'value' => $name);
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($templates);
    exit();
}

$arguments = maxiter_gui_command($_POST['bash'], $_POST);

if ($arguments === null) {
    http_response_code(422);
    echo "Error: unknown command or invalid value. Use only letters, numbers, - and _ in names.";
    exit();
}

runCommand($arguments);
