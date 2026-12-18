<?php

// Local disposable-only Newman runner. Never reads or resets a development schema.
use App\Models\Konser;
use App\Models\Promotor;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$server = null;
$name = 'tiketwar_http_test_'.bin2hex(random_bytes(6));
$created = false;
$directory = sys_get_temp_dir().'/tiketwar-http-'.bin2hex(random_bytes(8));
mkdir($directory);
$code = 2;
try {
    if ($app->configurationIsCached() || config('database.default') !== 'mysql'
        || config('database.connections.mysql.host') !== '127.0.0.1'
        || config('database.connections.mysql.port') != 13379 || getenv('DB_URL')) {
        throw new RuntimeException('Use the dedicated local QA MariaDB instance on port 13379.');
    }
    $expected = realpath(getenv('TIKETWAR_QA_MARIADB_DATADIR') ?: '');
    $actual = DB::selectOne('SELECT @@datadir AS path, @@port AS port');
    if (! $expected || realpath($actual->path) !== $expected || $actual->port != 13379) {
        throw new RuntimeException('MariaDB identity mismatch.');
    }
    $socket = @stream_socket_server('tcp://127.0.0.1:18081', $errno, $error);
    if (! $socket) {
        throw new RuntimeException('Isolated HTTP port is occupied.');
    }
    fclose($socket);
    DB::statement("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    config(['database.connections.mysql.database' => $name]);
    DB::purge();
    if (DB::selectOne('SELECT DATABASE() AS name')->name !== $name) {
        throw new RuntimeException('Unexpected schema.');
    }
    $app->make(Kernel::class)->call('migrate', ['--force' => true], new NullOutput);
    $password = bin2hex(random_bytes(16));
    $admin = User::factory()->create(['email' => 'release.qa@example.test', 'password' => $password]);
    $promoter = Promotor::create(['nama' => 'Release QA promoter', 'kontak' => 'qa@example.test']);
    foreach ([['Release QA concert', 30], ['Release QA scarce', 1]] as [$title, $stock]) {
        $concert = Konser::create(['promotor_id' => $promoter->id, 'nama' => $title, 'kota' => 'Bandung', 'harga' => 200000, 'sisa' => 0, 'tanggal' => '2027-06-01']);
        TicketType::create(['konser_id' => $concert->id, 'nama' => 'VIP', 'harga' => 200000, 'sisa' => $stock]);
    }
    $environment = json_decode(file_get_contents(base_path('docs/postman/TiketWar-Local.postman_environment.json')), true);
    $values = ['base_url' => 'http://127.0.0.1:18081/api', 'admin_email' => $admin->email, 'admin_password' => $password,
        'readonly_token' => $admin->createToken('release-readonly', ['pesanan:baca'])->plainTextToken, 'promotor_id' => $promoter->id];
    foreach ($environment['values'] as &$value) {
        if (isset($values[$value['key']])) {
            $value['value'] = $values[$value['key']];
        }
    }
    unset($value);
    file_put_contents($directory.'/environment.json', json_encode($environment));
    $nonce = bin2hex(random_bytes(24));
    $router = '<?php if (parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) === "/__release_identity") { header("Content-Type: application/json"); echo json_encode(["nonce" => getenv("TIKETWAR_HTTP_NONCE"), "schema" => getenv("DB_DATABASE")]); return; } require '.var_export(base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'), true).';';
    file_put_contents($directory.'/router.php', $router);
    $env = ['DB_DATABASE' => $name, 'APP_ENV' => 'testing', 'APP_URL' => 'http://127.0.0.1:18081', 'APP_DEBUG' => 'false',
        'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'TIKETWAR_HTTP_NONCE' => $nonce];
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:18081', '-t', public_path(), $directory.'/router.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server.log', 'a'], 2 => ['file', $directory.'/server.log', 'a']],
        $pipes, public_path(), array_merge(getenv(), $env), ['bypass_shell' => true]);
    if (! is_resource($server)) {
        throw new RuntimeException('Cannot start isolated HTTP server.');
    }
    fclose($pipes[0]);
    $identity = null;
    for ($i = 0; $i < 60; $i++) {
        $identity = json_decode(@file_get_contents('http://127.0.0.1:18081/__release_identity') ?: '', true);
        if ($identity) {
            break;
        }
        usleep(100000);
    }
    if (($identity['nonce'] ?? '') !== $nonce || ($identity['schema'] ?? '') !== $name) {
        throw new RuntimeException('HTTP instance identity mismatch.');
    }
    echo "Verified dedicated MariaDB datadir/port, new schema, and HTTP nonce before collection requests.\n";
    $newman = getenv('TIKETWAR_NEWMAN_JS');
    if (! $newman || ! is_file($newman)) {
        throw new RuntimeException('Set TIKETWAR_NEWMAN_JS to the installed Newman CLI.');
    }
    $process = new Process(['node', $newman, 'run', base_path('docs/postman/TiketWar.postman_collection.json'), '-e', $directory.'/environment.json', '--reporters', 'cli', '--reporter-cli-no-console'], base_path());
    $process->setTimeout(120);
    $code = $process->run(fn ($type, $text) => print ($text));

    if ($code === 0 && getenv('TIKETWAR_RUN_HTTP_SMOKE') === '1') {
        $smoke = new Process(['node', base_path('tests/http-smoke.mjs')], base_path(), ['DB_DATABASE' => $name, 'TIKETWAR_HTTP_SMOKE_DATABASE' => $name]);
        $smoke->setTimeout(60);
        $code = $smoke->run(fn ($type, $text) => print ($text));
    }

} catch (Throwable $error) {
    fwrite(STDERR, 'Disposable HTTP QA blocked/failed: '.get_class($error).".\n");
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if ($created) {
        DB::purge();
        config(['database.connections.mysql.database' => 'mysql']);
        DB::statement("DROP DATABASE `$name`");
        echo "Removed only this runner's new HTTP QA schema.\n";
    }
    foreach (glob($directory.'/*') as $path) {
        unlink($path);
    }
    rmdir($directory);
}
exit($code);
