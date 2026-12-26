<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$found = null;
$asked = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($asked) {
    $code = strtoupper(preg_replace('/\s+/', '', field('code')));
    $found = preg_match('/^[0-9A-F]{16}$/', $code) ? row('SELECT score, total, finished FROM attempts WHERE code = ?', [$code]) : null;
}
top('Check a certificate');
// The name is not shown, so the page cannot be used to collect names. It can be compared with the printed certificate.
echo $asked ? ($found ? '<p class="answer good" role="status">This number is genuine. Result ' . percent((int) $found['score'], (int) $found['total']) . '%, ' . date('j F Y', (int) $found['finished']) . '.</p>' : '<p class="answer bad" role="status">No certificate has this number.</p>') : '';
?>
<form method="post" class="narrow"><?= token_field() ?><label for="code">Certificate number</label><input id="code" name="code" type="text" autocomplete="off" required><button class="button go">Check</button></form>
<?php bottom();
