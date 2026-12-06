<?php
define('BASEPATH', 1);
require 'vendor/autoload.php';

try {
    $cm = new \Webklex\PHPIMAP\ClientManager();
    $c = $cm->make([
        'host' => '127.0.0.1',
        'port' => 143,
        'encryption' => false,
        'validate_cert' => false,
        'username' => 'test',
        'password' => 'test',
        'protocol' => 'imap',
        'authentication' => null,
        'timeout' => 5,
        'extensions' => [],
        'proxy' => [
            'socket' => null,
            'request_fulluri' => false,
            'username' => null,
            'password' => null,
        ]
    ]);
    echo "MAKE SUCCESS: " . get_class($c) . "\n";
    
    // Try connect to 127.0.0.1:143
    echo "Attempting connect...\n";
    $c->connect();
    echo "CONNECTED\n";
} catch (\Throwable $e) {
    echo "CAUGHT EXCEPTION: " . get_class($e) . ": " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
    if ($e->getPrevious()) {
        echo "PREVIOUS: " . get_class($e->getPrevious()) . ": " . $e->getPrevious()->getMessage() . "\n";
    }
}
