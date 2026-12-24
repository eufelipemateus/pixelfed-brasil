<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->runtimeDirectory = sys_get_temp_dir().'/pixelfed-entrypoint-'.bin2hex(random_bytes(8));
    mkdir($this->runtimeDirectory.'/public', 0755, true);
    mkdir($this->runtimeDirectory.'/storage/app/public/avatars', 0755, true);

    // Cache commands are outside these startup tests; no application services run.
    file_put_contents($this->runtimeDirectory.'/artisan', '<?php exit(0);');
    copy(dirname(__DIR__, 3).'/storage/app/public/avatars/default.jpg', $this->runtimeDirectory.'/storage/app/public/avatars/default.jpg');
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->runtimeDirectory);
});

function runPixelfedEntrypoint(string $directory, array $environment = [], ?string $probe = null): Process
{
    $root = dirname(__DIR__, 3);
    $probe ??= <<<'PHP'
        require getenv('TEST_PROJECT_ROOT').'/vendor/autoload.php';
        $container = new Illuminate\Container\Container;
        Illuminate\Container\Container::setInstance($container);
        $container->instance('config', new Illuminate\Config\Repository([
            'trustedproxy' => require getenv('TEST_PROJECT_ROOT').'/config/trustedproxy.php',
        ]));
        $request = Illuminate\Http\Request::create('http://localhost/', 'GET', [], [], [], [
            'REMOTE_ADDR' => getenv('TEST_REMOTE_ADDR'),
            'HTTP_X_FORWARDED_FOR' => getenv('TEST_FORWARDED_FOR'),
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        (new Illuminate\Http\Middleware\TrustProxies)->handle($request, function ($request) {
            echo json_encode(['ip' => $request->ip(), 'secure' => $request->isSecure()]);
        });
        PHP;

    $process = new Process(['sh', $root.'/docker/pixelfed-entrypoint.sh', PHP_BINARY, '-r', $probe], $directory, array_merge([
        'APP_DIR' => $directory,
        'APP_ENV' => 'testing',
        'INFISICAL_ENABLE' => 'false',
        'WAIT_FOR_DEPENDENCIES' => 'false',
        'RUN_MIGRATIONS' => 'false',
        'TEST_PROJECT_ROOT' => $root,
        'TRUST_PROXIES' => false,
        'TEST_REMOTE_ADDR' => '172.18.0.1',
        'TEST_FORWARDED_FOR' => '198.51.100.42, 173.245.48.10, ::1',
    ], $environment));
    $process->mustRun();

    return $process;
}

it('resolves the visitor through Cloudflare, nginx and Docker', function ($proxies, $remote, $forwarded, $visitor) {
    $result = runPixelfedEntrypoint($this->runtimeDirectory, [
        'TRUST_PROXIES' => $proxies,
        'TEST_REMOTE_ADDR' => $remote,
        'TEST_FORWARDED_FOR' => $forwarded,
    ]);

    expect(json_decode($result->getOutput(), true))->toBe(['ip' => $visitor, 'secure' => true]);
})->with([
    'unset proxies' => [false, '172.18.0.1', '198.51.100.42, 173.245.48.10, ::1', '198.51.100.42'],
    'legacy wildcard' => ['*', '172.18.0.1', '198.51.100.42, 173.245.48.10, ::1', '198.51.100.42'],
    'legacy double wildcard' => ['**', '::1', '198.51.100.42, 173.245.48.10, 127.0.0.1', '198.51.100.42'],
    'IPv6 visitor and edge' => ['*', '::1', '2001:db8::42, 2606:4700::1234', '2001:db8::42'],
    'nginx already resolved the visitor' => ['*', '172.18.0.1', '198.51.100.42', '198.51.100.42'],
    'forged leftmost address' => ['*', '172.18.0.1', '203.0.113.99, 198.51.100.42, 173.245.48.10, ::1', '198.51.100.42'],
    'explicit custom proxy' => ['192.0.2.10', '192.0.2.10', '198.51.100.42', '198.51.100.42'],
]);

it('ignores forwarded headers from an untrusted direct connection', function () {
    $result = runPixelfedEntrypoint($this->runtimeDirectory, [
        'TRUST_PROXIES' => '*',
        'TEST_REMOTE_ADDR' => '203.0.113.20',
        'TEST_FORWARDED_FOR' => '198.51.100.42',
    ]);

    expect(json_decode($result->getOutput(), true))->toBe(['ip' => '203.0.113.20', 'secure' => false]);
});

it('preserves explicit proxy settings including disabled trust', function ($proxies) {
    $result = runPixelfedEntrypoint($this->runtimeDirectory, ['TRUST_PROXIES' => $proxies]);

    expect(json_decode($result->getOutput(), true))->toBe(['ip' => '172.18.0.1', 'secure' => false]);
})->with(['192.0.2.10', '', 'null']);

it('makes the bundled default avatar publicly readable on every startup', function () {
    for ($attempt = 0; $attempt < 2; $attempt++) {
        runPixelfedEntrypoint($this->runtimeDirectory, [], '');

        $path = $this->runtimeDirectory.'/public/storage/avatars/default.jpg';
        expect(is_readable($path))->toBeTrue();
        expect(getimagesize($path)['mime'])->toBe('image/jpeg');
    }
});

it('repairs a storage symlink copied from another installation', function () {
    symlink('/previous-installation/storage/app/public', $this->runtimeDirectory.'/public/storage');

    runPixelfedEntrypoint($this->runtimeDirectory, [], '');

    expect(is_readable($this->runtimeDirectory.'/public/storage/avatars/default.jpg'))->toBeTrue();
});

it('preserves an existing public storage directory', function () {
    mkdir($this->runtimeDirectory.'/public/storage');
    file_put_contents($this->runtimeDirectory.'/public/storage/existing.jpg', 'existing upload');

    runPixelfedEntrypoint($this->runtimeDirectory, [], '');

    expect(file_get_contents($this->runtimeDirectory.'/public/storage/existing.jpg'))->toBe('existing upload');
});
