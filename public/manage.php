<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
if (need_user()['role'] !== 'manager') {
    stop(403, 'Not for your account', 'This page is for managers.');
}
$done = rows('SELECT * FROM attempts WHERE finished IS NOT NULL ORDER BY id');
$latest = [];
foreach ($done as $a) {
    $latest[$a['person']] = $a;
}
$passed = count(array_filter($latest, fn ($a) => $a['code'] !== null));
$mails = require __DIR__ . '/../app/emails.php';
$judged = rows('SELECT email, COUNT(*) AS n, SUM(correct) AS good FROM inbox GROUP BY email');
usort($judged, fn ($a, $b) => $a['good'] / $a['n'] <=> $b['good'] / $b['n']);
top('Overview for managers');
?>
<dl class="facts">
  <div><dt>Accounts</dt><dd class="big"><?= (int) row('SELECT COUNT(*) AS n FROM people')['n'] ?></dd></div>
  <div><dt>Took the exam</dt><dd class="big"><?= count($latest) ?></dd></div>
  <div><dt>Passed the latest exam</dt><dd class="big"><?= $passed ?></dd></div>
</dl>
<?php if (count($latest) < 5): ?>
<p>Topic results appear once five people have finished an exam. With fewer, they could show how one person answered.</p>
<?php else: ?>
<h2>Where training helps most</h2><?= topic_table(by_topic(array_values($latest))) ?>
<h2>Emails people misjudge most</h2>
<table><thead><tr><th>Message</th><th>It is</th><th class="n">Judged correctly</th></tr></thead><tbody>
<?php foreach ($judged as $j): ?><tr><td><?= e($mails[$j['email']]['subject']) ?></td><td><?= $mails[$j['email']]['phishing'] ? 'Phishing' : 'Genuine' ?></td><td class="n"><?= (int) $j['good'] ?> of <?= (int) $j['n'] ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; bottom();
