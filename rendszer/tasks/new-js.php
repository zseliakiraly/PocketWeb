<?php
/*
 * Új Angular vagy React projekt a mellékelt Node.js-szel (a Laravel telepítőjének mintájára):
 *  - Angular: ng new (az Angular CLI legfrissebb változatával), a csomagokat is telepíti;
 *  - React:   npm create vite@latest --template react, majd npm install.
 * Paraméterek: típus (angular | react), projekt név. Futtatja: a felügyelő, a (már létrehozott, üres) projekt mappában.
 */
require __DIR__ . '/common.php';

$type = (string)($argv[1] ?? '');
$name = (string)($argv[2] ?? '');
if (!Sites::isNode($type) || !Sites::validNewName($name) || !($dir = Sites::dir($name))) fail('A projekt mappa nem található.');
$label = Sites::TYPES[$type];
$the = $type === 'angular' ? 'Az ' : 'A ';   // névelő

function abort(string $message): void
{
    global $dir;
    Sites::deleteDir($dir);   // a félkész mappát töröljük, hogy a név újra használható legyen
    fail($message);
}

$node = Platform::node();
$npm = Platform::npmCli();
if ($node === null || $npm === null) {
    abort($the . $label . ' projekthez a mellékelt Node.js kell: másold be a rendszer\\node mappába (lásd a DOWNLOAD.me fájlt).');
}
putenv('NG_CLI_ANALYTICS=false');   // az Angular CLI ne kérdezzen rá a használati statisztikára (nincs, aki válaszoljon)

step($label . ' projekt létrehozása: ' . $name);
out('    ' . $dir, '90');
step('Letöltés és telepítés az npm-mel (1-3 perc, internet kell)...');
if ($type === 'angular') {
    // az Angular projekt neve betűvel kezdődik, és csak betű, szám, kötőjel lehet benne
    $appName = str_replace('_', '-', $name);
    if (!preg_match('/^[a-z]/', $appName)) $appName = 'app-' . $appName;
    $code = run([$node, $npm, 'exec', '--yes', '--package=@angular/cli@latest', '--', 'ng', 'new', $appName,
        '--directory=.', '--defaults', '--skip-git', '--ssr=false', '--style=css'], $dir);
    $ok = is_file(pw_path($dir, 'angular.json')) && is_dir(pw_path($dir, 'node_modules', '@angular', 'cli'));
} else {
    $code = run([$node, $npm, 'create', '--yes', 'vite@latest', '.', '--', '--template', 'react'], $dir);
    if ($code === 0 && is_file(pw_path($dir, 'package.json'))) {
        step('Csomagok telepítése: npm install...');
        $code = run([$node, $npm, 'install', '--no-fund', '--no-audit'], $dir);
    }
    $ok = is_file(pw_path($dir, 'node_modules', 'vite', 'bin', 'vite.js'));
}
if (!$ok) abort($the . $label . ' telepítése nem sikerült (kilépési kód: ' . $code . '). A hiba oka fent olvasható. Van internetkapcsolat?');

file_put_contents(pw_path($dir, '.ms-type'), $type);
done($the . $label . ' projekt elkészült! A projekt kártyáján indíthatod el a fejlesztői szerverét.');
