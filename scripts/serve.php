<?php

/**
 * Local development server with OPcache switched on.
 *
 * `php artisan serve` starts PHP's built-in server without OPcache (XAMPP's php.ini leaves it off for the CLI),
 * so every request recompiles the whole framework (~400 ms each). The built-in server also handles one request
 * at a time on Windows, so slow API calls queue up image requests and the storefront's image optimizer times out.
 * With OPcache a request takes ~30 ms.
 *
 * Usage: php scripts/serve.php [host] [port]   (default 127.0.0.1 8000)
 */
$host = $argv[1] ?? '127.0.0.1';
$port = $argv[2] ?? '8000';

$public = realpath(__DIR__.'/../public');
$router = realpath(__DIR__.'/../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');

if ($public === false || $router === false) {
    fwrite(STDERR, "public/ or vendor/ is missing: run composer install first.\n");
    exit(1);
}

$flags = [
    // Load the extension only when php.ini has not already done so (loading it twice prints a warning).
    ...(extension_loaded('Zend OPcache') ? [] : ['zend_extension=opcache']),
    'opcache.enable=1',
    'opcache.enable_cli=1',
    'opcache.memory_consumption=256',
    'opcache.max_accelerated_files=20000',
    // Re-check file timestamps on every request so code edits show up immediately.
    'opcache.validate_timestamps=1',
    'opcache.revalidate_freq=0',
];

$command = escapeshellarg(PHP_BINARY);
foreach ($flags as $flag) {
    $command .= ' -d '.escapeshellarg($flag);
}
$command .= ' -S '.escapeshellarg("{$host}:{$port}").' '.escapeshellarg($router);

// The router resolves static files against the working directory, so the server must run from public/.
chdir($public);
echo "Laravel development server (OPcache on): http://{$host}:{$port}\n";
passthru($command, $exitCode);
exit($exitCode);
