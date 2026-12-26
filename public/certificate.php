<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$user = need_user();
$attempt = row('SELECT * FROM attempts WHERE id = ? AND person = ? AND code IS NOT NULL', [filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0, $user['id']]) ?? stop(404, 'No certificate', 'A certificate is available after you pass the exam.');
top('Certificate');
?>
<section class="certificate"><p>This confirms that</p><p class="person"><?= e($user['name']) ?></p><p>passed the security awareness exam with <?= percent((int) $attempt['score'], (int) $attempt['total']) ?>% on <?= date('j F Y', (int) $attempt['finished']) ?>.</p>
<p>Certificate number <code><?= e(implode(' ', str_split($attempt['code'], 4))) ?></code></p><p class="muted">A practice certificate from a personal project. It is not a professional qualification.</p></section>
<p class="muted noprint">Print this page, or save it as a PDF from the print window. Anyone can check the number under <a href="verify.php">Check a certificate</a>.</p>
<?php bottom();
