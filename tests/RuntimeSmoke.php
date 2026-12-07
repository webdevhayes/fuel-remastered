<?php
/** Exercise an installed starter through its real front controller. */

error_reporting(E_ALL);
$root = dirname(__DIR__);
if (!is_file($root.'/fuel/vendor/autoload.php') || !is_file($root.'/fuel/core/bootstrap.php')) {
    throw new RuntimeException('Install the starter dependencies before running the HTTP smoke test.');
}

$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if ($listener === false) {
    throw new RuntimeException('Cannot allocate a loopback port: '.$error);
}
$address = stream_socket_get_name($listener, false);
fclose($listener);
$log = tempnam(sys_get_temp_dir(), 'fuel-starter-http-');
$server = proc_open(
    [PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=1', '-S', $address, '-t', $root.'/public', $root.'/public/index.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    $root.'/public'
);
if (!is_resource($server)) {
    unlink($log);
    throw new RuntimeException('Cannot start the starter HTTP fixture.');
}
fclose($pipes[0]);

try {
    $ready = false;
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @stream_socket_client('tcp://'.$address, $errno, $error, 0.1);
        if ($connection !== false) {
            fclose($connection);
            $ready = true;
            break;
        }
        if (!proc_get_status($server)['running']) {
            break;
        }
        usleep(50000);
    }
    if (!$ready) {
        throw new RuntimeException('Starter HTTP fixture failed to start: '.file_get_contents($log));
    }

    foreach ([['/', 200, 'FuelPHP'], ['/hello/PHP', 200, 'Hello, PHP'], ['/missing-runtime-fixture', 404, '404']] as [$path, $expectedStatus, $expectedBody]) {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 10, 'follow_location' => 0]]);
        $response = fopen('http://'.$address.$path, 'rb', false, $context);
        if ($response === false) {
            throw new RuntimeException('No HTTP response for '.$path);
        }
        $metadata = stream_get_meta_data($response);
        $body = stream_get_contents($response);
        fclose($response);
        $status = $metadata['wrapper_data'][0] ?? '';
        if (!preg_match('/^HTTP\/\S+ '.$expectedStatus.'\b/', $status) || !str_contains($body, $expectedBody)) {
            throw new RuntimeException('Unexpected starter response for '.$path.': '.$status."\n".$body);
        }
        if (preg_match('/(?:Deprecated|Warning|Fatal error|Parse error):/i', $body)) {
            throw new RuntimeException('PHP diagnostic in starter response: '.$body);
        }
        echo $path.': HTTP '.$expectedStatus." passed\n";
    }
} finally {
    proc_terminate($server);
    proc_close($server);
    $diagnostics = file_get_contents($log);
    unlink($log);
    if (preg_match('/PHP (?:Deprecated|Warning|Fatal error|Parse error):/i', $diagnostics)) {
        throw new RuntimeException('PHP diagnostic in starter server log: '.$diagnostics);
    }
}
echo 'Starter HTTP smoke test passed on PHP '.PHP_VERSION."\n";
