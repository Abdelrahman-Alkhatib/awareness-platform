<?php
// php tools/make-manager.php person@example.com
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/boot.php';
$changed = run("UPDATE people SET role = 'manager' WHERE email = ?", [mb_strtolower($argv[1] ?? '')])->rowCount();
echo $changed ? "Done.\n" : "No account has this address.\n";
exit($changed ? 0 : 1);
