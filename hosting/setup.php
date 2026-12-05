<?php

/**
 * Setup for hosting without a terminal: https://domainanda.com/setup.php?token=SETUP_TOKEN
 *
 * Does what the container does on boot: app key, database, admin account, starting pages,
 * the storage link and the caches. Every step can run again, so open it again after an update
 * or after changing .env. It refuses to run while SETUP_TOKEN in .env is empty or too short.
 */

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$base = dirname(__DIR__);

function line(string $text): void
{
    echo $text, "\n";
    @ob_flush();
    flush();
}

function stop(string $text, int $status = 500): never
{
    http_response_code($status);
    line($text);
    exit;
}

// The token is read from .env before Laravel starts, so a broken install still answers.
$env = is_file("{$base}/.env") ? (string) file_get_contents("{$base}/.env") : '';
$token = preg_match('/^SETUP_TOKEN=(?:"([^"]*)"|\'([^\']*)\'|(\S*))/m', $env, $m) ? ($m[1] ?: ($m[2] ?? '') ?: ($m[3] ?? '')) : '';

if (strlen($token) < 16) {
    stop('Setup is off. Put SETUP_TOKEN (at least 16 characters) in .env to run it.', 403);
}

if (! hash_equals($token, (string) ($_GET['token'] ?? ''))) {
    stop('Wrong or missing token.', 403);
}

line('Website Instan setup');
line('');

// Requirements.
$problems = [];

if (PHP_VERSION_ID < 80400) {
    $problems[] = 'PHP 8.4 or newer is needed (this hosting runs '.PHP_VERSION.'). Change it in cPanel > Select PHP Version / MultiPHP Manager.';
}

foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'intl', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml'] as $ext) {
    if (! extension_loaded($ext)) {
        $problems[] = "PHP extension \"{$ext}\" is missing. Turn it on in Select PHP Version > Extensions.";
    }
}

$driver = preg_match('/^DB_CONNECTION=(\w+)/m', $env, $m) ? $m[1] : 'sqlite';

if (! extension_loaded('pdo_'.($driver === 'mariadb' ? 'mysql' : $driver))) {
    $problems[] = "PHP extension \"pdo_{$driver}\" is missing for DB_CONNECTION={$driver}.";
}

foreach (['.env', 'storage', 'bootstrap/cache', 'database'] as $path) {
    if (! is_writable("{$base}/{$path}")) {
        $problems[] = "{$path} is not writable (permission 755 for folders, 644 for .env).";
    }
}

if ($problems !== []) {
    stop("Fix these first:\n- ".implode("\n- ", $problems));
}

line('[ok] PHP '.PHP_VERSION.' and extensions');

if ($driver === 'sqlite' && ! preg_match('/^DB_DATABASE=\S/m', $env) && ! is_file("{$base}/database/database.sqlite")) {
    touch("{$base}/database/database.sqlite");
    line('[ok] database/database.sqlite created');
}

// A config cached by an earlier run would be loaded instead of the .env edited since, and
// config:clear later only removes the file, not what this request already loaded.
foreach (glob("{$base}/bootstrap/cache/{config,routes-v7,events}.php", GLOB_BRACE) ?: [] as $cached) {
    @unlink($cached);
}

require "{$base}/vendor/autoload.php";
$app = require "{$base}/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$run = function (string $command, array $options = []) use ($kernel): bool {
    try {
        $code = $kernel->call($command, $options);
        $output = trim($kernel->output());
    } catch (Throwable $e) {
        $code = 1;
        $output = $e->getMessage();
    }

    line(($code === 0 ? '[ok] ' : '[failed] ').$command.($output !== '' ? "\n     ".str_replace("\n", "\n     ", $output) : ''));

    return $code === 0;
};

// Settings cached by an earlier run would hide changes made to .env since. (Not optimize:clear:
// its cache:clear needs the cache table, which a new database does not have yet.)
foreach (['config:clear', 'route:clear', 'event:clear', 'view:clear'] as $command) {
    $run($command);
}

if (! preg_match('/^APP_KEY=\S+/m', $env)) {
    $run('key:generate', ['--force' => true]) || stop('Could not write APP_KEY to .env.');
}

$run('migrate', ['--force' => true]) || stop("\nThe database is not ready. Check the DB_ lines in .env.");
$run('cache:clear');
$run('compro:ensure-admin');

// With ADMIN_PASSWORD filled, the ADMIN_EMAIL account gets that password (or is created), so a
// forgotten password is reset by filling both and opening this page again.
$adminEmail = strtolower(trim((string) config('compro.admin.email')));
$adminPassword = (string) config('compro.admin.password');

if ($adminEmail !== '' && $adminPassword !== '') {
    $admin = App\Models\User::query()->firstOrNew(['email' => $adminEmail]);
    $admin->forceFill(['name' => $admin->name ?: (string) config('compro.admin.name'), 'password' => $adminPassword, 'email_verified_at' => $admin->email_verified_at ?? now()])->save();
    line("[ok] Admin password set for {$adminEmail}");
}

$admins = App\Models\User::query()->pluck('email')->all();
line($admins === []
    ? '[failed] No admin account yet. Fill ADMIN_EMAIL and ADMIN_PASSWORD in .env, then open this page again.'
    : '     Admin accounts: '.implode(', ', $admins));
$run('compro:install-content');

// Uploaded photos are served from public/storage, a link to storage/app/public.
if (! file_exists("{$base}/public/storage")) {
    $run('storage:link') || line('     Some hosting turns symlinks off: ask support to create public/storage as a link to storage/app/public.');
} else {
    line('[ok] public/storage exists');
}

$run('optimize');

line('');
line('Done. Sign in at '.rtrim((string) config('app.url'), '/').'/admin/login');
line('Once everything works, empty SETUP_TOKEN and ADMIN_PASSWORD in .env.');
