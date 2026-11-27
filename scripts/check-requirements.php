<?php

/*
 * BantayPass: checks that this PHP can run the project.
 *   php scripts/check-requirements.php         report only
 *   php scripts/check-requirements.php --fix   also enable missing extensions in php.ini (a backup is made first)
 * Exit codes: 0 ready, 1 extensions missing, 2 PHP too old.
 */

$required = ['ctype', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo_mysql', 'sodium', 'tokenizer', 'zip'];

echo '    PHP '.PHP_VERSION.' ('.PHP_BINARY.")\n";

if (PHP_VERSION_ID < 80200) {
    echo "    [X] PHP 8.2 or newer is required. Update XAMPP.\n";
    exit(2);
}

$missing = array_values(array_filter($required, fn ($ext) => ! extension_loaded($ext)));

if ($missing === []) {
    echo "    [OK] All required extensions are enabled.\n";
    exit(0);
}

echo '    [!] Missing extensions: '.implode(', ', $missing)."\n";

if (! in_array('--fix', $argv, true)) {
    exit(1);
}

$ini = php_ini_loaded_file();
if (! $ini || ! is_writable($ini)) {
    echo "    [X] Could not edit php.ini automatically. Open it from XAMPP (Apache > Config > PHP (php.ini)) and remove the ';' in front of: ".implode(', ', array_map(fn ($e) => "extension=$e", $missing))."\n";
    exit(1);
}

$text = file_get_contents($ini);
$backup = $ini.'.bantaypass-backup-'.date('Ymd-His');
copy($ini, $backup);

foreach ($missing as $ext) {
    $pattern = '/^\s*;\s*extension\s*=\s*"?(php_)?'.preg_quote($ext, '/').'(\.dll)?"?\s*$/mi';
    if (preg_match($pattern, $text)) {
        $text = preg_replace($pattern, "extension=$ext", $text, 1);
    } else {
        $text .= PHP_EOL."extension=$ext";
    }
}

file_put_contents($ini, $text);
echo "    [OK] Enabled ".implode(', ', $missing)." in $ini\n";
echo "         Backup saved as $backup\n";
echo "         If Apache is running in XAMPP, stop and start it once.\n";
exit(0);
