<?php
/**
 * Builds the cPanel upload package (no SSH / Composer needed on the server).
 *
 *   php scripts/build-deploy.php
 *
 * Output in ../_deploy/:
 *   1-cherryblossomretreat-laravel.zip   cbr-app/ (Laravel, outside public_html) + public_html/
 *   cbr-database.sql                     fresh database: all site content, 50 reviews, admin user
 *   cbr-admin-temp-password.txt          the admin's first (temporary) password: keep private
 *
 * Needs the local MySQL from .env (it creates and drops a temporary database).
 * See docs/DEPLOY.md.
 */

if (PHP_SAPI !== 'cli') exit(1);

$root = dirname(__DIR__);
$out = dirname($root) . DIRECTORY_SEPARATOR . '_deploy';
$stage = $out . DIRECTORY_SEPARATOR . 'cbr-build';
$app = $stage . '/cbr-app';
$web = $stage . '/public_html';

function say(string $m): void { fwrite(STDOUT, "  $m\n"); }
function fail(string $m): never { fwrite(STDERR, "  ERROR: $m\n"); exit(1); }
function rrmdir(string $d): void {
    if (! is_dir($d)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() && ! $f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($d);
}
function copyTree(string $from, string $to, array $skip = []): void {
    if (is_file($from)) { @mkdir(dirname($to), 0755, true); copy($from, $to); return; }
    @mkdir($to, 0755, true);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($from) + 1));
        foreach ($skip as $pattern) if (preg_match($pattern, $rel)) continue 2;
        $dest = $to . '/' . $rel;
        $f->isDir() ? @mkdir($dest, 0755, true) : copy($f->getPathname(), $dest);
    }
}
function run(string $cmd, string $cwd, array $env = []): string {
    // Output goes to temp files: reading two pipes one after the other can deadlock
    // when the program fills the second one (composer writes a lot to stderr).
    $o = tempnam(sys_get_temp_dir(), 'cbo'); $e = tempnam(sys_get_temp_dir(), 'cbe');
    $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $o, 'w'], 2 => ['file', $e, 'w']], $pipes, $cwd, $env ? array_merge(getenv(), $env) : null);
    fclose($pipes[0]);
    $code = proc_close($p);
    $out = file_get_contents($o) . file_get_contents($e);
    unlink($o); unlink($e);
    if ($code !== 0) fail("$cmd\n$out");
    return $out;
}
function envFile(string $f): array {
    $v = [];
    foreach (file($f, FILE_IGNORE_NEW_LINES) as $l) if (preg_match('/^([A-Z0-9_]+)=(.*)$/', $l, $m)) $v[$m[1]] = trim($m[2], '"');
    return $v;
}

/* ---------- 1. fresh copy of the app ---------- */
say('Copying the application…');
rrmdir($stage);
@mkdir($out, 0755, true);
foreach (['app', 'bootstrap', 'config', 'database', 'docs', 'resources', 'routes', 'artisan', 'composer.json', 'composer.lock'] as $item) {
    copyTree("$root/$item", "$app/$item", ['#^cache/.+\.php$#', '#_original-index\.html$#']);
}
copyTree("$root/public", "$web", ['#^uploads/\d{4}/#', '#^hot$#', '#^storage$#']);
foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $d) {
    @mkdir("$app/storage/$d", 0755, true);
}
file_put_contents("$app/storage/.htaccess", "Require all denied\n");
file_put_contents("$app/.htaccess", "# This folder must never be web-accessible.\nRequire all denied\n");

/* ---------- 2. production dependencies ---------- */
say('Installing production packages (composer --no-dev)…');
run('composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts', $app);
run('composer dump-autoload --optimize --no-dev --no-scripts', $app);

/* ---------- 3. public_html/index.php pointing at ../cbr-app ---------- */
file_put_contents("$web/index.php", <<<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The Laravel app lives one level up, outside the web root.
$base = __DIR__ . '/../cbr-app';

if (file_exists($maintenance = $base . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base . '/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
PHP);

/* ---------- 4. production .env ---------- */
$key = 'base64:' . base64_encode(random_bytes(32));
file_put_contents("$app/.env", <<<ENV
APP_NAME="Cherry Blossom Retreat"
APP_ENV=production
APP_KEY=$key
APP_DEBUG=false
APP_URL=https://cherryblossomretreat.com
APP_TIMEZONE=Asia/Kolkata
TRUSTED_HOSTS=cherryblossomretreat.com,www.cherryblossomretreat.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=180

# Fill in from cPanel → MySQL Databases
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=CHANGE_ME
DB_USERNAME=CHANGE_ME
DB_PASSWORD=CHANGE_ME

SESSION_DRIVER=database
SESSION_COOKIE=cbr_sid
SESSION_LIFETIME=15
SESSION_EXPIRE_ON_CLOSE=true
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=strict

CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log

ADMIN_PATH=dx4ze9

ENV);

/* ---------- 5. fresh database dump ---------- */
say('Creating a fresh database and dump…');
$env = envFile("$root/.env");
$db = 'cbr_build_' . bin2hex(random_bytes(3));
$pdo = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};charset=utf8mb4", $env['DB_USERNAME'], $env['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $seedOut = run('php artisan migrate:fresh --seed --force --no-interaction --no-ansi', $root, ['DB_DATABASE' => $db, 'APP_ENV' => 'production', 'CACHE_STORE' => 'array']);
    // Colour codes would otherwise stick to the end of the password.
    $seedOut = preg_replace('/\x1b\[[0-9;]*m/', '', $seedOut);
    preg_match('/Temporary password: (\S+)/', $seedOut, $m) || fail("Seeder did not print the password:\n$seedOut");
    $temp = $m[1];

    $pdo->exec("USE `$db`");
    $sql = "-- Cherry Blossom Retreat database, built " . date('Y-m-d H:i') . "\n-- Import in phpMyAdmin into an EMPTY database.\n\n"
         . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= "DROP TABLE IF EXISTS `$t`;\n$create;\n\n";
        if (in_array($t, ['sessions', 'cache', 'cache_locks', 'audit_logs'], true)) continue;
        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        foreach (array_chunk($rows, 50) as $chunk) {
            $cols = '`' . implode('`,`', array_keys($chunk[0])) . '`';
            $vals = array_map(fn ($r) => '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ')', $chunk);
            $sql .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $vals) . ";\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    file_put_contents("$out/cbr-database.sql", $sql);
} finally {
    $pdo->exec("DROP DATABASE IF EXISTS `$db`");
}
file_put_contents("$out/cbr-admin-temp-password.txt",
    "Cherry Blossom Retreat admin (built " . date('Y-m-d H:i') . ")\nAddress:  https://cherryblossomretreat.com/dx4ze9\nUsername: admin\nTemporary password: $temp\n\n"
  . "Valid only with cbr-database.sql from the same build. You must choose a new password at the first sign-in.\nDelete this file after use.\n");

/* ---------- 6. zip ---------- */
say('Writing the ZIP…');
$zipPath = "$out/1-cherryblossomretreat-laravel.zip";
@unlink($zipPath);
$zip = new ZipArchive();
$zip->open($zipPath, ZipArchive::CREATE) === true || fail('Cannot create ZIP');
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($stage) + 1));
    $f->isDir() ? $zip->addEmptyDir($rel) : $zip->addFile($f->getPathname(), $rel);
}
$zip->close();
rrmdir($stage);

say('Done:');
say("  $zipPath (" . round(filesize($zipPath) / 1048576, 1) . ' MB)');
say("  $out/cbr-database.sql");
say("  $out/cbr-admin-temp-password.txt  (keep private)");
